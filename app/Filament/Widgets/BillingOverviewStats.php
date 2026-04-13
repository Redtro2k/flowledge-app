<?php

namespace App\Filament\Widgets;

use App\Models\Billing;
use App\Models\Transactions;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BillingOverviewStats extends StatsOverviewWidget
{
    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Billing Snapshot';

    protected function getStats(): array
    {
        $billings = Billing::query()
            ->where('user_id', auth()->id())
            ->get();

        $pendingBillings = $billings->whereIn('status', ['pending', 'overdue']);
        $upcomingBillings = $pendingBillings->filter(
            fn (Billing $billing): bool => $billing->next_due_date?->between(now()->startOfDay(), now()->addDays(7)->endOfDay()) ?? false
        );
        $paidThisMonth = (float) Transactions::query()
            ->where('user_id', auth()->id())
            ->where('transactionable_type', Billing::class)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('amount');

        return [
            Stat::make('Pending Billings', (string) $pendingBillings->count())
                ->description('PHP ' . number_format((float) $pendingBillings->sum('amount'), 2) . ' still to pay')
                ->descriptionIcon('heroicon-o-clock')
                ->color($pendingBillings->isNotEmpty() ? 'warning' : 'success'),
            Stat::make('Paid This Month', 'PHP ' . number_format($paidThisMonth, 2))
                ->description('Billing payments recorded this month')
                ->descriptionIcon('heroicon-o-banknotes')
                ->color('success'),
            Stat::make('Recurring Billings', (string) $billings->where('is_recurring', true)->count())
                ->description('Repeating utilities and services')
                ->descriptionIcon('heroicon-o-arrow-path')
                ->color('primary'),
            Stat::make('Due In 7 Days', (string) $upcomingBillings->count())
                ->description('Bills coming up soon')
                ->descriptionIcon('heroicon-o-bolt')
                ->color($upcomingBillings->isNotEmpty() ? 'danger' : 'success'),
        ];
    }
}
