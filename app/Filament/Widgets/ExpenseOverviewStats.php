<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ExpenseOverviewStats extends StatsOverviewWidget
{
    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Expense Snapshot';

    protected function getStats(): array
    {
        $expenses = Expense::query()
            ->where('user_id', auth()->id())
            ->get();

        $pendingExpenses = $expenses->where('status', 'pending');
        $paidExpenses = $expenses->where('status', 'paid');
        $thisMonthExpenses = $paidExpenses->filter(
            fn (Expense $expense): bool => $expense->paid_at?->isSameMonth(now()) ?? false
        );

        return [
            Stat::make('Pending Expenses', (string) $pendingExpenses->count())
                ->description('PHP ' . number_format((float) $pendingExpenses->sum('amount'), 2) . ' awaiting payment')
                ->descriptionIcon('heroicon-o-clock')
                ->color($pendingExpenses->isNotEmpty() ? 'warning' : 'success'),
            Stat::make('Paid This Month', 'PHP ' . number_format((float) $thisMonthExpenses->sum('amount'), 2))
                ->description($thisMonthExpenses->count() . ' expenses settled')
                ->descriptionIcon('heroicon-o-banknotes')
                ->color('danger'),
            Stat::make('Recurring Expenses', (string) $expenses->where('is_recurring', true)->count())
                ->description('Active repeating obligations')
                ->descriptionIcon('heroicon-o-arrow-path')
                ->color('primary'),
            Stat::make('Avg Expense Size', 'PHP ' . number_format((float) $paidExpenses->avg('amount'), 2))
                ->description('Based on paid expenses')
                ->descriptionIcon('heroicon-o-chart-pie')
                ->color('gray'),
        ];
    }
}
