<?php

namespace Tests\Feature;

use App\Models\Account\Holder;
use App\Models\Loan;
use App\Models\Transactions;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_borrowed_loan_disbursement_and_repayment_update_holder_and_loan_balances(): void
    {
        $user = User::factory()->create();
        $holder = Holder::create([
            'user_id' => $user->id,
            'name' => 'Main Wallet',
            'type' => 'cash',
            'currency' => 'PHP',
            'is_active' => true,
        ]);

        $loan = Loan::create([
            'user_id' => $user->id,
            'name' => 'Emergency Loan',
            'counterparty_name' => 'Family',
            'direction' => Loan::DIRECTION_BORROWED,
            'principal_amount' => 1000,
            'interest_rate' => 12.5,
            'current_balance' => 0,
            'start_date' => now()->toDateString(),
            'repayment_interval_months' => 1,
            'status' => Loan::STATUS_DRAFT,
        ]);

        $loan->disburseToHolder($holder->id);

        $loan->refresh();
        $holder->refresh();

        $this->assertSame('1000.00', $loan->current_balance);
        $this->assertSame(Loan::STATUS_ACTIVE, $loan->status);
        $this->assertSame('Monthly', $loan->repayment_interval_label);
        $this->assertSame(125.0, $loan->interest_amount);
        $this->assertSame(1125.0, $loan->total_payable_amount);
        $this->assertSame('1000.00', $holder->current_balance);

        $loan->recordRepayment($holder->id, 300);

        $loan->refresh();
        $holder->refresh();

        $this->assertSame('700.00', $loan->current_balance);
        $this->assertSame('700.00', $holder->current_balance);
    }

    public function test_lent_loan_disbursement_and_repayment_update_holder_and_loan_balances(): void
    {
        $user = User::factory()->create();
        $holder = Holder::create([
            'user_id' => $user->id,
            'name' => 'Bank Account',
            'type' => 'bank',
            'currency' => 'PHP',
            'is_active' => true,
        ]);

        Transactions::create([
            'user_id' => $user->id,
            'amount' => 2000,
            'type' => 'credit',
            'transactionable_type' => User::class,
            'transactionable_id' => $user->id,
            'category' => 'initial-funding',
            'description' => 'Seed balance for lending',
            'holder_payment_id' => $holder->id,
        ]);

        $loan = Loan::create([
            'user_id' => $user->id,
            'name' => 'Friend Loan',
            'counterparty_name' => 'Alex',
            'direction' => Loan::DIRECTION_LENT,
            'principal_amount' => 1200,
            'interest_rate' => 10,
            'current_balance' => 0,
            'start_date' => now()->toDateString(),
            'repayment_interval_months' => 6,
            'status' => Loan::STATUS_DRAFT,
        ]);

        $loan->disburseToHolder($holder->id);

        $loan->refresh();
        $holder->refresh();

        $this->assertSame('1200.00', $loan->current_balance);
        $this->assertSame('800.00', $holder->current_balance);

        $loan->recordRepayment($holder->id, 1200);

        $loan->refresh();
        $holder->refresh();

        $this->assertSame('0.00', $loan->current_balance);
        $this->assertSame(Loan::STATUS_PAID, $loan->status);
        $this->assertSame('2000.00', $holder->current_balance);
    }
}
