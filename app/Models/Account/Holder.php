<?php

namespace App\Models\Account;

use App\Models\Transactions;
use App\Models\Expense;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'name', 'type', 'currency', 'is_active'])]
class Holder extends Model
{
    protected $casts = [
        'current_balance' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transactions::class, 'holder_payment_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function getCurrentBalanceAttribute(): string
    {
        $latestTransaction = $this->transactions()
            ->latest('created_at')
            ->latest('id')
            ->first();

        if ($latestTransaction?->balance_after !== null) {
            return number_format((float) $latestTransaction->balance_after, 2, '.', '');
        }

        $runningBalance = $this->transactions()
            ->get(['amount', 'type'])
            ->reduce(function (float $carry, Transactions $transaction): float {
                return $carry + match ($transaction->type) {
                    'credit' => (float) $transaction->amount,
                    'debit' => -1 * (float) $transaction->amount,
                    default => 0.0,
                };
            }, 0.0);

        return number_format($runningBalance, 2, '.', '');
    }
}
