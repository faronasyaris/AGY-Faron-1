<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsContribution extends Model
{
    protected $fillable = [
        'savings_goal_id',
        'wallet_id',
        'transaction_id',
        'type',
        'amount',
        'receipt_path',
        'contributed_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'contributed_at' => 'datetime',
        ];
    }

    public function savingsGoal(): BelongsTo
    {
        return $this->belongsTo(SavingsGoal::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
