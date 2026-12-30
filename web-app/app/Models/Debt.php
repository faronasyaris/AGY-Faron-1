<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Debt extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'counterparty_name',
        'total_amount',
        'paid_amount',
        'installment_period',
        'total_installments',
        'paid_installments',
        'due_date',
        'next_due_date',
        'status',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'paid_amount' => 'integer',
            'total_installments' => 'integer',
            'paid_installments' => 'integer',
            'due_date' => 'date',
            'next_due_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DebtPayment::class)->orderByDesc('paid_at');
    }
}
