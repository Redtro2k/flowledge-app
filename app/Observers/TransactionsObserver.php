<?php

namespace App\Observers;

use App\Models\Entries\Saving;
use App\Models\Loan;
use App\Models\Transactions;

class TransactionsObserver
{
    public function creating(Transactions $transaction): void
    {
        if ((! $transaction->holder_payment_id) || ($transaction->balance_after !== null)) {
            return;
        }

        $holder = $transaction->holderPayment;

        if (! $holder) {
            return;
        }

        $currentBalance = (float) $holder->current_balance;
        $amount = (float) $transaction->amount;

        $transaction->balance_after = match ($transaction->type) {
            'credit' => $currentBalance + $amount,
            'debit' => $currentBalance - $amount,
            default => $currentBalance,
        };
    }

    public function created(Transactions $transaction): void
    {
        $transactionable = $transaction->transactionable;

        if ($transactionable instanceof Saving) {
            $currentAmount = (float) $transactionable->current_amount;
            $amount = (float) $transaction->amount;

            $updatedAmount = match ($transaction->type) {
                'debit' => $currentAmount + $amount,
                'credit' => max(0, $currentAmount - $amount),
                default => $currentAmount,
            };

            $transactionable->updateQuietly([
                'current_amount' => $updatedAmount,
            ]);

            return;
        }

        if (! $transactionable instanceof Loan) {
            return;
        }

        $currentBalance = (float) $transactionable->current_balance;
        $amount = (float) $transaction->amount;

        $updatedBalance = match ($transaction->category) {
            Loan::TRANSACTION_CATEGORY_DISBURSEMENT => (float) $transactionable->total_payable_amount,
            Loan::TRANSACTION_CATEGORY_REPAYMENT => max(0, $currentBalance - $amount),
            default => $currentBalance,
        };

        $status = $transactionable->status;
        $disbursedAt = $transactionable->disbursed_at;

        if ($transaction->category === Loan::TRANSACTION_CATEGORY_DISBURSEMENT) {
            $status = Loan::STATUS_ACTIVE;
            $disbursedAt ??= $transaction->created_at;
        }

        if ($updatedBalance <= 0 && $transactionable->hasBeenDisbursed()) {
            $status = Loan::STATUS_PAID;
        }

        $transactionable->updateQuietly([
            'current_balance' => $updatedBalance,
            'status' => $status,
            'disbursed_at' => $disbursedAt,
        ]);
    }
}
