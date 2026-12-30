<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\WalletBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class WalletController extends Controller
{
    public function store(Request $request, WalletBalanceService $balanceService): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'type' => ['required', 'in:cash,bank,ewallet'],
            'initial_balance' => ['nullable', 'integer', 'min:0'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $initial = (int) ($data['initial_balance'] ?? 0);
        $isDefault = (bool) ($data['is_default'] ?? false);

        [$icon, $color] = $this->appearanceForType($data['type']);

        DB::transaction(function () use ($user, $data, $initial, $isDefault, $icon, $color, $balanceService) {
            if ($isDefault) {
                $user->wallets()->update(['is_default' => false]);
            }

            $nextOrder = ((int) $user->wallets()->max('sort_order')) + 1;

            $wallet = Wallet::create([
                'user_id' => $user->id,
                'name' => trim($data['name']),
                'type' => $data['type'],
                'icon' => $icon,
                'color_token' => $color,
                'initial_balance' => $initial,
                'current_balance' => $initial,
                'is_default' => $isDefault || ! $user->wallets()->exists(),
                'sort_order' => $nextOrder,
            ]);

            $balanceService->recalculate($wallet);
        });

        return back()->with('toast', 'Dompet baru ditambahkan.');
    }

    public function update(
        Request $request,
        Wallet $wallet,
        WalletBalanceService $balanceService
    ): RedirectResponse {
        Gate::authorize('update', $wallet);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'type' => ['required', 'in:cash,bank,ewallet'],
            'initial_balance' => ['nullable', 'integer', 'min:0'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $initial = (int) ($data['initial_balance'] ?? 0);
        $isDefault = (bool) ($data['is_default'] ?? false);
        [$icon, $color] = $this->appearanceForType($data['type']);

        DB::transaction(function () use ($user, $wallet, $data, $initial, $isDefault, $icon, $color, $balanceService) {
            if ($isDefault) {
                $user->wallets()->where('id', '!=', $wallet->id)->update(['is_default' => false]);
            }

            $wallet->update([
                'name' => trim($data['name']),
                'type' => $data['type'],
                'icon' => $icon,
                'color_token' => $color,
                'initial_balance' => $initial,
                'is_default' => $isDefault ? true : $wallet->is_default,
            ]);

            $balanceService->recalculate($wallet);
        });

        return back()->with('toast', "Dompet {$wallet->name} diperbarui.");
    }

    public function destroy(Request $request, Wallet $wallet): RedirectResponse
    {
        Gate::authorize('delete', $wallet);

        $user = $request->user();

        if ($user->wallets()->count() <= 1) {
            return back()->withErrors(['wallet' => 'Minimal harus ada satu dompet aktif.']);
        }

        $hasTransactions = Transaction::where('wallet_id', $wallet->id)
            ->orWhere('destination_wallet_id', $wallet->id)
            ->exists();

        if ($hasTransactions) {
            return back()->withErrors(['wallet' => 'Dompet yang sudah memiliki riwayat transaksi tidak dapat dihapus.']);
        }

        $wasDefault = $wallet->is_default;
        $wallet->delete();

        if ($wasDefault) {
            $first = $user->wallets()->first();
            $first?->update(['is_default' => true]);
        }

        return back()->with('toast', 'Dompet dihapus.');
    }

    public function updateInitialBalance(
        Request $request,
        Wallet $wallet,
        WalletBalanceService $balanceService
    ): RedirectResponse {
        Gate::authorize('update', $wallet);

        $data = $request->validate([
            'initial_balance' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($wallet, $data, $balanceService) {
            $wallet->update(['initial_balance' => $data['initial_balance']]);
            $balanceService->recalculate($wallet);
        });

        return back()->with('toast', "Saldo awal {$wallet->name} diperbarui.");
    }

    public function transfer(Request $request, WalletBalanceService $balanceService): RedirectResponse
    {
        $data = $request->validate([
            'wallet_id' => ['required', 'integer'],
            'destination_wallet_id' => ['required', 'integer', 'different:wallet_id'],
            'amount' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
            'client_request_id' => ['nullable', 'string', 'max:64'],
        ]);

        $user = $request->user();

        if (! empty($data['client_request_id'])) {
            $existing = Transaction::where('user_id', $user->id)
                ->where('client_request_id', $data['client_request_id'])
                ->first();
            if ($existing) {
                return back()->with('toast', 'Transfer sudah tercatat.');
            }
        }

        $source = Wallet::where('id', $data['wallet_id'])->where('user_id', $user->id)->firstOrFail();
        $dest = Wallet::where('id', $data['destination_wallet_id'])->where('user_id', $user->id)->firstOrFail();

        DB::transaction(function () use ($user, $source, $dest, $data, $balanceService) {
            Transaction::create([
                'user_id' => $user->id,
                'wallet_id' => $source->id,
                'destination_wallet_id' => $dest->id,
                'type' => 'transfer',
                'amount' => $data['amount'],
                'note' => $data['note'] ?? "Transfer {$source->name} ke {$dest->name}",
                'input_source' => 'manual',
                'client_request_id' => $data['client_request_id'] ?? null,
                'transacted_at' => now('Asia/Jakarta'),
            ]);

            $balanceService->recalculate($source);
            $balanceService->recalculate($dest);
        });

        return back()->with('toast', 'Transfer antar dompet berhasil.');
    }

    private function appearanceForType(string $type): array
    {
        return match ($type) {
            'bank' => ['landmark', 'sky'],
            'ewallet' => ['smartphone', 'zinc'],
            default => ['banknote', 'emerald'],
        };
    }
}
