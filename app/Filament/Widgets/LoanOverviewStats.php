<?php

namespace App\Filament\Widgets;

use App\Models\Loan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LoanOverviewStats extends StatsOverviewWidget
{
    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Loan Snapshot';

    protected function getStats(): array
    {
        $loans = Loan::query()
            ->where('user_id', auth()->id())
            ->get();

        $activeLoans = $loans->where('status', Loan::STATUS_ACTIVE);
        $paidLoans = $loans->where('status', Loan::STATUS_PAID);
        $dueSoonLoans = $activeLoans->filter(
            fn (Loan $loan): bool => $loan->due_date?->between(now()->startOfDay(), now()->addDays(30)->endOfDay()) ?? false
        );
        $borrowedExposure = (float) $activeLoans
            ->where('direction', Loan::DIRECTION_BORROWED)
            ->sum(fn (Loan $loan): float => (float) $loan->current_balance);

        return [
            Stat::make('Active Loans', (string) $activeLoans->count())
                ->description('PHP ' . number_format((float) $activeLoans->sum('current_balance'), 2) . ' remaining balance')
                ->descriptionIcon('heroicon-o-credit-card')
                ->color($activeLoans->isNotEmpty() ? 'info' : 'success'),
            Stat::make('Borrowed Exposure', 'PHP ' . number_format($borrowedExposure, 2))
                ->description('Outstanding borrowed loan balance')
                ->descriptionIcon('heroicon-o-arrow-trending-up')
                ->color('warning'),
            Stat::make('Due In 30 Days', (string) $dueSoonLoans->count())
                ->description('Loans nearing their due date')
                ->descriptionIcon('heroicon-o-calendar-days')
                ->color($dueSoonLoans->isNotEmpty() ? 'danger' : 'success'),
            Stat::make('Paid Loans', (string) $paidLoans->count())
                ->description('Completed loan records')
                ->descriptionIcon('heroicon-o-check-badge')
                ->color('success'),
        ];
    }
}
