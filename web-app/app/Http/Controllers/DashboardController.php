<?php

namespace App\Http\Controllers;

use App\Services\RustFinanceClient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, RustFinanceClient $rust): View
    {
        $user = $request->user();
        $period = in_array($request->query('period'), ['daily', 'weekly', 'monthly'])
            ? $request->query('period')
            : 'monthly';

        $refDateStr = $request->query('date', now('Asia/Jakarta')->toDateString());
        try {
            $refDate = Carbon::parse($refDateStr, 'Asia/Jakarta');
        } catch (\Throwable $e) {
            $refDate = now('Asia/Jakarta');
        }

        [$start, $end, $prevStart, $prevEnd] = match ($period) {
            'daily' => [
                $refDate->copy()->startOfDay(),
                $refDate->copy()->endOfDay(),
                $refDate->copy()->subDay()->startOfDay(),
                $refDate->copy()->subDay()->endOfDay(),
            ],
            'weekly' => [
                $refDate->copy()->startOfWeek(Carbon::MONDAY),
                $refDate->copy()->endOfWeek(Carbon::SUNDAY),
                $refDate->copy()->subWeek()->startOfWeek(Carbon::MONDAY),
                $refDate->copy()->subWeek()->endOfWeek(Carbon::SUNDAY),
            ],
            default => [
                $refDate->copy()->startOfMonth(),
                $refDate->copy()->endOfMonth(),
                $refDate->copy()->subMonthNoOverflow()->startOfMonth(),
                $refDate->copy()->subMonthNoOverflow()->endOfMonth(),
            ],
        };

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

        $rustRes = $rust->periodSummary([
            'period' => $period,
            'reference_date' => $refDate->toDateString(),
            'current_transactions' => $currentTxs,
            'previous_transactions' => $prevTxs,
            'budgets' => [],
        ]);

        $summary = $rustRes['available'] ? $rustRes['data'] : [
            'total_income' => collect($currentTxs)->where('type', 'income')->sum('amount'),
            'total_expense' => collect($currentTxs)->where('type', 'expense')->sum('amount'),
            'net_balance' => collect($currentTxs)->where('type', 'income')->sum('amount') - collect($currentTxs)->where('type', 'expense')->sum('amount'),
            'daily_series' => [],
            'rust_offline' => true,
        ];

        $wallets = $user->wallets()->get();
        $categories = $user->categories()->get();
        $recentTransactions = $user->transactions()
            ->with(['wallet', 'destinationWallet', 'category'])
            ->orderByDesc('transacted_at')
            ->limit(8)
            ->get();

        $goals = $user->savingsGoals()->where('status', 'active')->limit(3)->get();
        $vaultUnlocked = $request->session()->has('debt_vault_unlocked_at')
            && (now()->timestamp - (int) $request->session()->get('debt_vault_unlocked_at')) <= 300;

        return view('dashboard', [
            'period' => $period,
            'refDate' => $refDate,
            'summary' => $summary,
            'rustAvailable' => $rustRes['available'],
            'wallets' => $wallets,
            'totalWalletBalance' => $wallets->sum('current_balance'),
            'categories' => $categories,
            'recentTransactions' => $recentTransactions,
            'goals' => $goals,
            'vaultUnlocked' => $vaultUnlocked,
        ]);
    }
}
