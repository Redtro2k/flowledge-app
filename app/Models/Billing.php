<?php

namespace App\Models;

use App\Models\Account\Holder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable(['user_id', 'name', 'amount', 'description', 'is_recurring', 'billing_cycle', 'status', 'next_due_date', 'last_paid_at'])]
class Billing extends Model
{
    use HasFactory, SoftDeletes;

    protected $casts = [
        'amount' => 'decimal:2',
        'is_recurring' => 'boolean',
        'next_due_date' => 'date',
        'last_paid_at' => 'datetime',
    ];

    /**
     * Get the user that owns the billing record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the subscriptions associated with the billing record.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function transactions(): MorphMany
    {
        return $this->morphMany(Transactions::class, 'transactionable');
    }

    public function payWithHolder(
        int $holderId,
        float $amount,
        string|Carbon|null $paidAt = null,
        ?string $description = null,
    ): void {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be greater than zero.',
            ]);
        }

        $holder = Holder::query()
            ->where('user_id', $this->user_id)
            ->find($holderId);

        if (! $holder) {
            throw (new ModelNotFoundException())->setModel(Holder::class, [$holderId]);
        }

        if ($amount > (float) $holder->current_balance) {
            throw ValidationException::withMessages([
                'holder_id' => 'The selected holder does not have enough balance for this billing.',
            ]);
        }

        DB::transaction(function () use ($holder, $amount, $paidAt, $description): void {
            $paidTimestamp = $paidAt ? Carbon::parse($paidAt) : now();

            $this->forceFill([
                'amount' => $amount,
                'status' => 'paid',
                'last_paid_at' => $paidTimestamp,
                'next_due_date' => $this->calculateNextDueDate($paidTimestamp),
            ])->save();

            Transactions::create([
                'user_id' => $this->user_id,
                'amount' => $amount,
                'type' => 'debit',
                'transactionable_type' => self::class,
                'transactionable_id' => $this->getKey(),
                'category' => 'billing',
                'description' => $description ?: "Billing payment for {$this->name}",
                'holder_payment_id' => $holder->getKey(),
                'created_at' => $paidTimestamp,
                'updated_at' => $paidTimestamp,
            ]);
        });
    }

    private function calculateNextDueDate(Carbon $paidTimestamp): ?Carbon
    {
        if (! $this->is_recurring) {
            return $this->next_due_date ? Carbon::parse($this->next_due_date) : null;
        }

        $baseDate = $this->next_due_date
            ? Carbon::parse($this->next_due_date)
            : $paidTimestamp->copy();

        if ($baseDate->lessThan($paidTimestamp)) {
            $baseDate = $paidTimestamp->copy();
        }

        return match ($this->billing_cycle) {
            'daily' => $baseDate->addDay(),
            'weekly' => $baseDate->addWeek(),
            'yearly' => $baseDate->addYear(),
            default => $baseDate->addMonth(),
        };
    }
}
