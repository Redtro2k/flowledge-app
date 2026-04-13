<?php

namespace App\Filament\Widgets;

use App\Models\Loan;
use Filament\Widgets\Widget;

class LoanAnalyticsWidget extends Widget
{
    protected string $view = 'filament.widgets.loan-analytics-widget';

    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'xl' => 6,
    ];

    protected function getViewData(): array
    {
        $loans = Loan::query()
            ->where('user_id', auth()->id())
            ->where('status', Loan::STATUS_ACTIVE)
            ->orderBy('due_date')
            ->get()
            ->map(fn (Loan $loan): array => $this->transformLoan($loan));

        return [
            'loans' => $loans->take(5),
            'atRiskCount' => $loans->where('is_at_risk', true)->count(),
        ];
    }

    protected function transformLoan(Loan $loan): array
    {
        $totalPayable = max(0.01, (float) $loan->total_payable_amount);
        $remainingBalance = max(0, (float) $loan->current_balance);
        $paidAmount = max(0, $totalPayable - $remainingBalance);
        $progressPercentage = round(min(100, ($paidAmount / $totalPayable) * 100), 1);
        $daysLeft = $loan->due_date ? (int) now()->diffInDays($loan->due_date, false) : null;
        $isAtRisk = $this->isAtRisk($loan, $progressPercentage, $daysLeft);

        return [
            'name' => $loan->name,
            'counterparty_name' => $loan->counterparty_name,
            'remaining_balance' => $remainingBalance,
            'total_payable_amount' => $totalPayable,
            'progress_percentage' => $progressPercentage,
            'days_left' => $daysLeft,
            'is_at_risk' => $isAtRisk,
        ];
    }

    protected function isAtRisk(Loan $loan, float $progressPercentage, ?int $daysLeft): bool
    {
        if (! $loan->due_date || $loan->status !== Loan::STATUS_ACTIVE) {
            return false;
        }

        if ($daysLeft !== null && $daysLeft < 0) {
            return true;
        }

        $startDate = $loan->start_date;
        $dueDate = $loan->due_date;

        if (! $startDate || ! $dueDate || $dueDate->lessThanOrEqualTo($startDate)) {
            return ($daysLeft !== null) && ($daysLeft <= 14) && ($progressPercentage < 70);
        }

        $totalDays = max(1, $startDate->diffInDays($dueDate));
        $elapsedDays = min($totalDays, max(0, $startDate->diffInDays(now())));
        $expectedProgress = ($elapsedDays / $totalDays) * 100;

        return $progressPercentage + 12 < $expectedProgress;
    }
}
