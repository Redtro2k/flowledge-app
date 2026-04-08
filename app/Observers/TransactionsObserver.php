<?php

namespace App\Observers;

use App\Models\Entries\Saving;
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

        if (! $transactionable instanceof Saving) {
            return;
        }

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
    }
}
