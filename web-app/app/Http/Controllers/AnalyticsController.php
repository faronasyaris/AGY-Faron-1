<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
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
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function index(Request $request, RustFinanceClient $rust): View
    {
        $user = $request->user();
        $tab = in_array($request->query('tab'), ['analytics', 'budgets', 'goals'])
            ? $request->query('tab')
            : 'analytics';

        $month = $request->query('month', now('Asia/Jakarta')->format('Y-m'));
        $refDate = Carbon::parse($month . '-01', 'Asia/Jakarta');
        $start = $refDate->copy()->startOfMonth();
        $end = $refDate->copy()->endOfMonth();
        $prevStart = $refDate->copy()->subMonthNoOverflow()->startOfMonth();
        $prevEnd = $refDate->copy()->subMonthNoOverflow()->endOfMonth();

        $currentTxs = $user->transactions()
            ->whereBetween('transacted_at', [$start, $end])
            ->get(['id', 'type', 'amount', 'category_id', 'wallet_id', 'transacted_at'])
            ->map(fn ($t) => [
                'id' => $t->id,
                'type' => $t->type,
                'amount' => (int) $t->amount,
                'category_id' => $t->category_id,
                'wallet_id' => $t->wallet_id,
                'transacted_at' => $t->transacted_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
            ])->values()->all();

        $prevTxs = $user->transactions()
            ->whereBetween('transacted_at', [$prevStart, $prevEnd])
            ->get(['id', 'type', 'amount', 'category_id', 'wallet_id', 'transacted_at'])
            ->map(fn ($t) => [
                'id' => $t->id,
                'type' => $t->type,
                'amount' => (int) $t->amount,
                'category_id' => $t->category_id,
                'wallet_id' => $t->wallet_id,
                'transacted_at' => $t->transacted_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
            ])->values()->all();

        $budgets = $user->budgets()->where('month', $month)->get();
        $periodRes = $rust->periodSummary([
            'period' => 'monthly',
            'reference_date' => $refDate->toDateString(),
            'current_transactions' => $currentTxs,
            'previous_transactions' => $prevTxs,
            'budgets' => $budgets->map(fn ($b) => [
                'category_id' => $b->category_id,
                'limit_amount' => (int) $b->limit_amount,
            ])->values()->all(),
        ]);

        $goals = $user->savingsGoals()->orderByDesc('created_at')->get();
        $goalsRes = $rust->goalsSummary([
            'reference_date' => now('Asia/Jakarta')->toDateString(),
            'goals' => $goals->map(fn ($g) => [
                'id' => $g->id,
                'target_amount' => (int) $g->target_amount,
                'current_amount' => (int) $g->current_amount,
                'target_date' => $g->target_date?->format('Y-m-d'),
                'status' => $g->status,
            ])->values()->all(),
        ]);

        $goalStats = [];
        if ($goalsRes['available']) {
            foreach ($goalsRes['data']['items'] ?? [] as $item) {
                $goalStats[$item['id']] = $item;
            }
        }

        return view('analytics.index', [
            'tab' => $tab,
            'month' => $month,
            'periodSummary' => $periodRes['available'] ? $periodRes['data'] : null,
            'categories' => $user->categories()->get()->keyBy('id'),
            'wallets' => $user->wallets()->get()->keyBy('id'),
            'budgets' => $budgets->keyBy('category_id'),
            'goals' => $goals,
            'goalStats' => $goalStats,
            'goalsSummary' => $goalsRes['available'] ? $goalsRes['data'] : null,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $vaultUnlocked = $request->session()->has('debt_vault_unlocked_at')
            && (now()->timestamp - (int) $request->session()->get('debt_vault_unlocked_at')) <= 300;

        $txs = $user->transactions()->with(['wallet', 'category'])->orderByDesc('transacted_at')->get();

        return response()->streamDownload(function () use ($txs, $vaultUnlocked) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal (WIB)', 'Tipe', 'Nominal', 'Dompet', 'Kategori', 'Catatan', 'Sumber']);
            foreach ($txs as $tx) {
                $note = ($tx->input_source === 'debt_sync' && ! $vaultUnlocked) ? 'Mutasi Brankas' : ($tx->note ?? '');
                fputcsv($out, [
                    $tx->transacted_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                    $tx->type,
                    $tx->amount,
                    $tx->wallet?->name ?? '-',
                    $tx->category?->name ?? '-',
                    $note,
                    $tx->input_source,
                ]);
            }
            fclose($out);
        }, 'cakeku-transaksi-' . now('Asia/Jakarta')->format('Ymd') . '.csv');
    }

    public function storeBudget(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer'],
            'month' => ['required', 'date_format:Y-m'],
            'limit_amount' => ['required', 'integer', 'min:1000'],
        ]);

        $user = $request->user();
        $cat = $user->categories()->where('id', $data['category_id'])->firstOrFail();

        Budget::updateOrCreate(
            ['user_id' => $user->id, 'category_id' => $cat->id, 'month' => $data['month']],
            ['limit_amount' => $data['limit_amount']]
        );

        return back()->with('toast', 'Anggaran disimpan.');
    }

    public function storeGoal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'target_amount' => ['required', 'integer', 'min:1000'],
            'target_date' => ['nullable', 'date'],
            'wallet_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        SavingsGoal::create([
            'user_id' => $user->id,
            'wallet_id' => $data['wallet_id'] ?? null,
            'name' => $data['name'],
            'target_amount' => $data['target_amount'],
            'current_amount' => 0,
            'target_date' => $data['target_date'] ?? null,
            'status' => 'active',
        ]);

        return back()->with('toast', 'Target tabungan dibuat.');
    }

    public function contributeGoal(
        Request $request,
        SavingsGoal $goal,
        WalletBalanceService $balanceService,
        ReceiptStorageService $receiptService
    ): RedirectResponse {
        Gate::authorize('update', $goal);

        $data = $request->validate([
            'type' => ['required', 'in:deposit,withdraw'],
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

        DB::transaction(function () use ($user, $goal, $data, $receiptPath, $balanceService) {
            $txId = null;
            if (! empty($data['sync_wallet']) && ! empty($data['wallet_id'])) {
                $wallet = Wallet::where('id', $data['wallet_id'])->where('user_id', $user->id)->firstOrFail();
                $tx = Transaction::create([
                    'user_id' => $user->id,
                    'wallet_id' => $wallet->id,
                    'type' => $data['type'] === 'deposit' ? 'expense' : 'income',
                    'amount' => $data['amount'],
                    'note' => "Target: {$goal->name}",
                    'receipt_path' => $receiptPath,
                    'input_source' => 'goal_sync',
                    'transacted_at' => now('Asia/Jakarta'),
                ]);
                $balanceService->recalculate($wallet);
                $txId = $tx->id;
            }

            SavingsContribution::create([
                'savings_goal_id' => $goal->id,
                'wallet_id' => $data['wallet_id'] ?? null,
                'transaction_id' => $txId,
                'type' => $data['type'],
                'amount' => $data['amount'],
                'receipt_path' => $receiptPath,
                'contributed_at' => now('Asia/Jakarta'),
                'note' => $data['note'] ?? null,
            ]);

            $newAmount = $data['type'] === 'deposit'
                ? $goal->current_amount + $data['amount']
                : max(0, $goal->current_amount - $data['amount']);

            $goal->update([
                'current_amount' => $newAmount,
                'status' => $newAmount >= $goal->target_amount ? 'completed' : 'active',
            ]);
        });

        return back()->with('toast', 'Setoran target tabungan dicatat.');
    }
}
