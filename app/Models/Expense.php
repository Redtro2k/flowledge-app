<?php

namespace App\Models;

use App\Models\Account\Holder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'user_id',
    'holder_id',
    'name',
    'amount',
    'expense_date',
    'category',
    'description',
    'status',
    'is_recurring',
    'recurring_interval',
    'paid_at',
])]
class Expense extends Model
{
    use HasFactory;

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
        'is_recurring' => 'boolean',
        'paid_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function holder(): BelongsTo
    {
        return $this->belongsTo(Holder::class);
    }

    public function paymentTransaction(): MorphOne
    {
        return $this->morphOne(Transactions::class, 'transactionable');
    }

    public function payWithHolder(int $holderId, string | Carbon | null $paidAt = null): void
    {
        if ($this->paymentTransaction()->exists()) {
            throw ValidationException::withMessages([
                'holder_id' => 'This expense has already been paid.',
            ]);
        }

        $holder = Holder::query()
            ->where('user_id', $this->user_id)
            ->find($holderId);

        if (! $holder) {
            throw (new ModelNotFoundException())->setModel(Holder::class, [$holderId]);
        }

        if ((float) $this->amount > (float) $holder->current_balance) {
            throw ValidationException::withMessages([
                'holder_id' => 'The selected holder does not have enough balance for this expense.',
            ]);
        }

        DB::transaction(function () use ($holder, $paidAt): void {
            $paidTimestamp = $paidAt ? Carbon::parse($paidAt) : now();

            $this->forceFill([
                'holder_id' => $holder->getKey(),
                'status' => 'paid',
                'paid_at' => $paidTimestamp,
            ])->save();

            Transactions::create([
                'user_id' => $this->user_id,
                'amount' => (float) $this->amount,
                'type' => 'debit',
                'transactionable_type' => self::class,
                'transactionable_id' => $this->getKey(),
                'category' => $this->category ?: 'expense',
                'description' => $this->description ?: "Expense payment for {$this->name}",
                'holder_payment_id' => $holder->getKey(),
            ]);
        });
    }
}
