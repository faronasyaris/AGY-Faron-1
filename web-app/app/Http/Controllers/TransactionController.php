<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\ReceiptStorageService;
use App\Services\WalletBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = $user->transactions()->with(['wallet', 'destinationWallet', 'category']);

        if ($walletId = $request->query('wallet_id')) {
            $query->where(function ($q) use ($walletId) {
                $q->where('wallet_id', $walletId)->orWhere('destination_wallet_id', $walletId);
            });
        }
        if ($type = $request->query('type')) {
            if (in_array($type, ['income', 'expense', 'transfer'])) {
                $query->where('type', $type);
            }
        }
        if ($request->boolean('has_receipt')) {
            $query->whereNotNull('receipt_path');
        }
        if ($search = trim((string) $request->query('q'))) {
            $query->where('note', 'like', "%{$search}%");
        }

        $transactions = $query->orderByDesc('transacted_at')->paginate(25)->withQueryString();

        $vaultUnlocked = $request->session()->has('debt_vault_unlocked_at')
            && (now()->timestamp - (int) $request->session()->get('debt_vault_unlocked_at')) <= 300;

        return view('transactions.index', [
            'transactions' => $transactions,
            'wallets' => $user->wallets()->get(),
            'categories' => $user->categories()->get(),
            'vaultUnlocked' => $vaultUnlocked,
        ]);
    }

    public function store(
        Request $request,
        WalletBalanceService $balanceService,
        ReceiptStorageService $receiptService
    ) {
        $data = $request->validate([
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'integer', 'min:1'],
            'wallet_id' => ['required', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
            'transacted_at' => ['nullable', 'date'],
            'client_request_id' => ['nullable', 'string', 'max:64'],
            'receipt' => ['nullable', 'file', 'max:5120'],
        ]);

        $user = $request->user();

        if (! empty($data['client_request_id'])) {
            $existing = Transaction::where('user_id', $user->id)
                ->where('client_request_id', $data['client_request_id'])
                ->first();
            if ($existing) {
                return $request->expectsJson()
                    ? response()->json(['ok' => true, 'transaction' => $existing, 'duplicate' => true])
                    : back()->with('toast', 'Transaksi sudah tercatat.');
            }
        }

        $wallet = Wallet::where('id', $data['wallet_id'])->where('user_id', $user->id)->firstOrFail();

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $receiptService->store($request->file('receipt'), $user->id);
        }

        $tx = DB::transaction(function () use ($user, $wallet, $data, $receiptPath, $balanceService) {
            $tx = Transaction::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'category_id' => $data['category_id'] ?? null,
                'type' => $data['type'],
                'amount' => $data['amount'],
                'note' => $data['note'] ?? null,
                'receipt_path' => $receiptPath,
                'input_source' => 'manual',
                'client_request_id' => $data['client_request_id'] ?? null,
                'transacted_at' => $data['transacted_at'] ?? now('Asia/Jakarta'),
            ]);

            $balanceService->recalculate($wallet);
            return $tx;
        });

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'transaction' => $tx]);
        }

        return back()->with('toast', 'Transaksi berhasil dicatat.');
    }

    public function destroy(
        Request $request,
        Transaction $transaction,
        WalletBalanceService $balanceService,
        ReceiptStorageService $receiptService
    ): RedirectResponse {
        Gate::authorize('delete', $transaction);

        if ($transaction->input_source === 'debt_sync') {
            $vaultUnlocked = $request->session()->has('debt_vault_unlocked_at')
                && (now()->timestamp - (int) $request->session()->get('debt_vault_unlocked_at')) <= 300;
            if (! $vaultUnlocked) {
                abort(403, 'Mutasi Brankas hanya dapat dikelola saat Brankas terbuka.');
            }
        }

        DB::transaction(function () use ($transaction, $balanceService, $receiptService) {
            $wallet = $transaction->wallet;
            $destWallet = $transaction->destinationWallet;
            $receiptPath = $transaction->receipt_path;

            $transaction->delete();
            $balanceService->recalculate($wallet);
            if ($destWallet) {
                $balanceService->recalculate($destWallet);
            }
            $receiptService->delete($receiptPath);
        });

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('toast', 'Transaksi dihapus.');
    }
}
