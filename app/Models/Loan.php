<?php

namespace App\Models;

use App\Models\Account\Holder;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'user_id',
    'name',
    'counterparty_name',
    'direction',
    'principal_amount',
    'interest_rate',
    'current_balance',
    'start_date',
    'due_date',
    'repayment_interval_months',
    'disbursed_at',
    'status',
    'description',
])]
class Loan extends Model
{
    use HasFactory;

    public const DIRECTION_BORROWED = 'borrowed';

    public const DIRECTION_LENT = 'lent';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    public const TRANSACTION_CATEGORY_DISBURSEMENT = 'loan-disbursement';

    public const TRANSACTION_CATEGORY_REPAYMENT = 'loan-repayment';

    public const REPAYMENT_INTERVAL_OPTIONS = [
        1 => 'Monthly',
        2 => 'Every 2 months',
        3 => 'Every 3 months',
        6 => 'Every 6 months',
        12 => 'Yearly',
    ];

    protected $casts = [
        'principal_amount' => 'decimal:2',
        'interest_rate' => 'decimal:4',
        'current_balance' => 'decimal:2',
        'start_date' => 'date',
        'due_date' => 'date',
        'repayment_interval_months' => 'integer',
        'disbursed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): MorphMany
    {
        return $this->morphMany(Transactions::class, 'transactionable');
    }

    public function disburseToHolder(int $holderId, string|Carbon|null $disbursedAt = null): void
    {
        if ($this->hasBeenDisbursed()) {
            throw ValidationException::withMessages([
                'holder_id' => 'This loan has already been disbursed.',
            ]);
        }

        $holder = $this->resolveHolder($holderId);
        $amount = (float) $this->principal_amount;

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'principal_amount' => 'Loan principal must be greater than zero.',
            ]);
        }

        if ($this->direction === self::DIRECTION_LENT && $amount > (float) $holder->current_balance) {
            throw ValidationException::withMessages([
                'holder_id' => 'The selected holder does not have enough balance to fund this loan.',
            ]);
        }

        DB::transaction(function () use ($holder, $amount, $disbursedAt): void {
            $timestamp = $disbursedAt ? Carbon::parse($disbursedAt) : now();

            Transactions::create([
                'user_id' => $this->user_id,
                'amount' => $amount,
                'type' => $this->direction === self::DIRECTION_BORROWED ? 'credit' : 'debit',
                'transactionable_type' => self::class,
                'transactionable_id' => $this->getKey(),
                'category' => self::TRANSACTION_CATEGORY_DISBURSEMENT,
                'description' => $this->description ?: $this->defaultDisbursementDescription(),
                'holder_payment_id' => $holder->getKey(),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        });
    }

    public function recordRepayment(
        int $holderId,
        float $amount,
        string|Carbon|null $paidAt = null,
        ?string $description = null,
    ): void {
        if (! $this->hasBeenDisbursed()) {
            throw ValidationException::withMessages([
                'holder_id' => 'Disburse the loan before recording repayments.',
            ]);
        }

        if ($this->status === self::STATUS_PAID || (float) $this->current_balance <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'This loan is already fully paid.',
            ]);
        }

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Repayment amount must be greater than zero.',
            ]);
        }

        if ($amount > (float) $this->current_balance) {
            throw ValidationException::withMessages([
                'amount' => 'Repayment amount cannot be greater than the remaining loan balance.',
            ]);
        }

        $holder = $this->resolveHolder($holderId);

        if ($this->direction === self::DIRECTION_BORROWED && $amount > (float) $holder->current_balance) {
            throw ValidationException::withMessages([
                'holder_id' => 'The selected holder does not have enough balance to make this repayment.',
            ]);
        }

        DB::transaction(function () use ($holder, $amount, $paidAt, $description): void {
            $timestamp = $paidAt ? Carbon::parse($paidAt) : now();

            Transactions::create([
                'user_id' => $this->user_id,
                'amount' => $amount,
                'type' => $this->direction === self::DIRECTION_BORROWED ? 'debit' : 'credit',
                'transactionable_type' => self::class,
                'transactionable_id' => $this->getKey(),
                'category' => self::TRANSACTION_CATEGORY_REPAYMENT,
                'description' => $description ?: $this->defaultRepaymentDescription(),
                'holder_payment_id' => $holder->getKey(),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        });
    }

    public function hasBeenDisbursed(): bool
    {
        return $this->transactions()
            ->where('category', self::TRANSACTION_CATEGORY_DISBURSEMENT)
            ->exists();
    }

    public function getRepaymentIntervalLabelAttribute(): ?string
    {
        return self::REPAYMENT_INTERVAL_OPTIONS[$this->repayment_interval_months] ?? null;
    }

    public function getLoanDurationMonthsAttribute(): int
    {
        $startDate = $this->start_date;
        $dueDate = $this->due_date;

        if (! $startDate instanceof CarbonInterface || ! $dueDate instanceof CarbonInterface) {
            return 1;
        }

        if ($dueDate->lessThanOrEqualTo($startDate)) {
            return 1;
        }

        return max(1, $startDate->diffInMonths($dueDate));
    }

    public function getInterestAmountAttribute(): float
    {
        $principal = (float) $this->principal_amount;
        $rate = (float) ($this->interest_rate ?? 0);
        $months = $this->loan_duration_months;

        return round($principal * ($rate / 100) * $months, 2);
    }

    public function getTotalPayableAmountAttribute(): float
    {
        return round((float) $this->principal_amount + $this->interest_amount, 2);
    }

    private function resolveHolder(int $holderId): Holder
    {
        $holder = Holder::query()
            ->where('user_id', $this->user_id)
            ->find($holderId);

        if (! $holder) {
            throw (new ModelNotFoundException)->setModel(Holder::class, [$holderId]);
        }

        return $holder;
    }

    private function defaultDisbursementDescription(): string
    {
        return $this->direction === self::DIRECTION_BORROWED
            ? "Loan borrowed from {$this->counterparty_name}"
            : "Loan lent to {$this->counterparty_name}";
    }

    private function defaultRepaymentDescription(): string
    {
        return $this->direction === self::DIRECTION_BORROWED
            ? "Loan repayment to {$this->counterparty_name}"
            : "Loan repayment from {$this->counterparty_name}";
    }
}
