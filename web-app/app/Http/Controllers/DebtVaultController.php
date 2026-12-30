<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\ReceiptStorageService;
use App\Services\RustFinanceClient;
use App\Services\WalletBalanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class DebtVaultController extends Controller
{
    public function showLock(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $unlockedAt = $request->session()->get('debt_vault_unlocked_at');

        if ($user->debt_vault_password && $unlockedAt && (now()->timestamp - (int) $unlockedAt) <= 300) {
            return redirect()->route('debts.index');
        }

        return view('debts.lock', [
            'hasVaultPassword' => (bool) $user->debt_vault_password,
        ]);
    }

    public function unlock(Request $request): RedirectResponse
    {
        $user = $request->user();
        $key = 'vault-unlock:' . $user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->withErrors(['vault_password' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik."]);
        }

        if (! $user->debt_vault_password) {
            $data = $request->validate([
                'vault_password' => ['required', 'string', 'min:4', 'confirmed'],
            ], [
                'vault_password.required' => 'Masukkan password brankas baru terlebih dahulu.',
                'vault_password.min' => 'Password brankas minimal 4 karakter.',
                'vault_password.confirmed' => 'Konfirmasi password brankas tidak cocok.',
            ]);
            $user->update(['debt_vault_password' => Hash::make($data['vault_password'])]);
            $request->session()->put('debt_vault_unlocked_at', now()->timestamp);
            return redirect()->route('debts.index')->with('toast', 'Password Brankas dibuat & Brankas dibuka.');
        }

        $data = $request->validate([
            'vault_password' => ['required', 'string'],
        ], [
            'vault_password.required' => 'Masukkan password brankas Anda.',
        ]);

        if (! Hash::check($data['vault_password'], $user->debt_vault_password)) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['vault_password' => 'Password Brankas salah.']);
        }

        RateLimiter::clear($key);
        $request->session()->put('debt_vault_unlocked_at', now()->timestamp);

        return redirect()->route('debts.index');
    }

    public function lockNow(Request $request): RedirectResponse
    {
        $request->session()->forget('debt_vault_unlocked_at');
        return redirect()->route('debts.lock')->with('toast', 'Brankas Hutang dikunci.');
    }

    public function resetVaultPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login_password' => ['required', 'string'],
            'new_vault_password' => ['required', 'string', 'min:4', 'confirmed'],
        ]);

        $user = $request->user();
        if (! Hash::check($data['login_password'], $user->password)) {
            return back()->withErrors(['login_password' => 'Password login akun Anda salah.']);
        }

        $user->update(['debt_vault_password' => Hash::make($data['new_vault_password'])]);
        $request->session()->put('debt_vault_unlocked_at', now()->timestamp);

        return redirect()->route('debts.index')->with('toast', 'Password Brankas berhasil direset.');
    }

    public function index(Request $request, RustFinanceClient $rust): View
    {
        $user = $request->user();
        $debts = $user->debts()->with('payments')->orderByDesc('created_at')->get();

        $rustRes = $rust->debtsSummary([
            'reference_date' => now('Asia/Jakarta')->toDateString(),
            'debts' => $debts->map(fn ($d) => [
                'id' => $d->id,
                'type' => $d->type,
                'total_amount' => (int) $d->total_amount,
                'paid_amount' => (int) $d->paid_amount,
                'installment_period' => $d->installment_period,
                'total_installments' => $d->total_installments,
                'paid_installments' => (int) $d->paid_installments,
                'due_date' => $d->due_date?->format('Y-m-d'),
                'next_due_date' => $d->next_due_date?->format('Y-m-d'),
                'status' => $d->status,
            ])->values()->all(),
        ]);

        $debtStats = [];
        if ($rustRes['available']) {
            foreach ($rustRes['data']['items'] ?? [] as $item) {
                $debtStats[$item['id']] = $item;
            }
        }

        return view('debts.index', [
            'debts' => $debts,
            'debtStats' => $debtStats,
            'summary' => $rustRes['available'] ? $rustRes['data'] : null,
            'wallets' => $user->wallets()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:payable,receivable'],
            'counterparty_name' => ['required', 'string', 'max:100'],
            'total_amount' => ['required', 'integer', 'min:1000'],
            'installment_period' => ['required', 'in:once,weekly,monthly'],
            'total_installments' => ['nullable', 'integer', 'min:1', 'max:120'],
            'due_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $dueDate = ! empty($data['due_date']) ? Carbon::parse($data['due_date'], 'Asia/Jakarta') : null;

        Debt::create([
            'user_id' => $request->user()->id,
            'type' => $data['type'],
            'counterparty_name' => $data['counterparty_name'],
            'total_amount' => $data['total_amount'],
            'paid_amount' => 0,
            'installment_period' => $data['installment_period'],
            'total_installments' => $data['installment_period'] === 'once' ? 1 : ($data['total_installments'] ?? 1),
            'paid_installments' => 0,
            'due_date' => $dueDate,
            'next_due_date' => $dueDate,
            'status' => 'unpaid',
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('toast', 'Catatan Brankas disimpan.');
    }

    public function pay(
        Request $request,
        Debt $debt,
        WalletBalanceService $balanceService,
        ReceiptStorageService $receiptService
    ): RedirectResponse {
        Gate::authorize('update', $debt);

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'sync_wallet' => ['nullable', 'boolean'],
            'wallet_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
            'receipt' => ['nullable', 'file', 'max:5120'],
        ]);

        $user = $request->user();
        $receiptPath = $request->hasFile('receipt')
            ? $receiptService->store($request->file('receipt'), $user->id)
            : null;

        DB::transaction(function () use ($user, $debt, $data, $receiptPath, $balanceService) {
            $txId = null;
            if (! empty($data['sync_wallet']) && ! empty($data['wallet_id'])) {
                $wallet = Wallet::where('id', $data['wallet_id'])->where('user_id', $user->id)->firstOrFail();
                // Mask counterparty name & debt details in transactions table
                $tx = Transaction::create([
                    'user_id' => $user->id,
                    'wallet_id' => $wallet->id,
                    'type' => $debt->type === 'payable' ? 'expense' : 'income',
                    'amount' => $data['amount'],
                    'note' => 'Mutasi Brankas',
                    'receipt_path' => $receiptPath,
                    'input_source' => 'debt_sync',
                    'transacted_at' => now('Asia/Jakarta'),
                ]);
                $balanceService->recalculate($wallet);
                $txId = $tx->id;
            }

            DebtPayment::create([
                'debt_id' => $debt->id,
                'wallet_id' => $data['wallet_id'] ?? null,
                'transaction_id' => $txId,
                'amount' => $data['amount'],
                'receipt_path' => $receiptPath,
                'paid_at' => now('Asia/Jakarta'),
                'note' => $data['note'] ?? null,
            ]);

            $newPaid = $debt->paid_amount + $data['amount'];
            $newInstallments = $debt->paid_installments + 1;
            $status = $newPaid >= $debt->total_amount ? 'paid' : 'partial';

            $nextDue = $debt->next_due_date;
            if ($status !== 'paid' && $nextDue) {
                if ($debt->installment_period === 'weekly') {
                    $nextDue = $nextDue->copy()->addWeek();
                } elseif ($debt->installment_period === 'monthly') {
                    $nextDue = $nextDue->copy()->addMonthNoOverflow();
                }
            }

            $debt->update([
                'paid_amount' => $newPaid,
                'paid_installments' => $newInstallments,
                'status' => $status,
                'next_due_date' => $nextDue,
            ]);
        });

        return back()->with('toast', 'Cicilan berhasil dicatat.');
    }
}
