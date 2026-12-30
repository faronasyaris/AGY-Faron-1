<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class WalletBalanceService
{
    public function recalculate(Wallet $wallet): Wallet
    {
        return DB::transaction(function () use ($wallet) {
            $locked = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            $income = (int) Transaction::where('wallet_id', $locked->id)
                ->where('type', 'income')
                ->sum('amount');

            $expense = (int) Transaction::where('wallet_id', $locked->id)
                ->where('type', 'expense')
                ->sum('amount');

            $transferOut = (int) Transaction::where('wallet_id', $locked->id)
                ->where('type', 'transfer')
                ->sum('amount');

            $transferIn = (int) Transaction::where('destination_wallet_id', $locked->id)
                ->where('type', 'transfer')
                ->sum('amount');

            $locked->current_balance = $locked->initial_balance + $income + $transferIn - $expense - $transferOut;
            $locked->save();

            return $locked;
        });
    }
}
