<?php

namespace App\Filament\Widgets;

use App\Models\Account\Holder;
use App\Models\Billing;
use App\Models\Entries\Saving;
use App\Models\Loan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class DashboardOverviewStats extends StatsOverviewWidget
{
    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Financial Overview';

    protected function getStats(): array
    {
        $userId = auth()->id();

        $holders = Holder::query()
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->get();

        $savings = Saving::query()
            ->where(function (Builder $query) use ($userId) {
                $query->where('owner_id', $userId)
                    ->orWhereHas('users', fn (Builder $subQuery) => $subQuery->where('users.id', $userId));
            })
            ->get();
        $loans = Loan::query()
            ->where('user_id', $userId)
            ->get();
        $billings = Billing::query()
            ->where('user_id', $userId)
            ->get();

        $totalHolderBalance = $holders->sum(fn (Holder $holder): float => (float) $holder->current_balance);
        $totalSaved = (float) $savings->sum('current_amount');
        $activeGoals = $savings->where('status', 'active');
        $atRiskGoals = $activeGoals->filter(fn (Saving $saving): bool => $this->isGoalAtRisk($saving))->count();
        $averageProgress = round((float) $activeGoals->avg('progress_percentage'), 1);
        $activeLoanBalance = (float) $loans
            ->where('status', Loan::STATUS_ACTIVE)
            ->sum(fn (Loan $loan): float => (float) $loan->current_balance);
        $pendingBillings = $billings->whereIn('status', ['pending', 'overdue']);

        return [
            Stat::make('Active Holder Balance', 'PHP ' . number_format($totalHolderBalance, 2))
                ->description($holders->count() . ' active holders')
                ->descriptionIcon('heroicon-o-wallet')
                ->color('primary'),
            Stat::make('Total Saved', 'PHP ' . number_format($totalSaved, 2))
                ->description($savings->count() . ' savings goals')
                ->descriptionIcon('heroicon-o-rectangle-stack')
                ->color('success'),
            Stat::make('Average Savings Progress', number_format($averageProgress, 1) . '%')
                ->description($activeGoals->count() . ' active goals')
                ->descriptionIcon('heroicon-o-chart-bar-square')
                ->color('warning'),
            Stat::make('At-Risk Goals', (string) $atRiskGoals)
                ->description('Need extra funding attention')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color($atRiskGoals > 0 ? 'danger' : 'success'),
            Stat::make('Active Loan Balance', 'PHP ' . number_format($activeLoanBalance, 2))
                ->description($loans->where('status', Loan::STATUS_ACTIVE)->count() . ' active loans')
                ->descriptionIcon('heroicon-o-credit-card')
                ->color('info'),
            Stat::make('Pending Billings', 'PHP ' . number_format((float) $pendingBillings->sum('amount'), 2))
                ->description($pendingBillings->count() . ' awaiting payment')
                ->descriptionIcon('heroicon-o-bolt')
                ->color($pendingBillings->isNotEmpty() ? 'warning' : 'success'),
        ];
    }

    protected function isGoalAtRisk(Saving $saving): bool
    {
        if ($saving->status !== 'active') {
            return false;
        }

        $startDate = $saving->start_date;
        $endDate = $saving->end_date;

        if ((! $startDate) || (! $endDate) || $endDate->lessThanOrEqualTo($startDate)) {
            return false;
        }

        $totalDays = max(1, $startDate->diffInDays($endDate));
        $elapsedDays = min($totalDays, max(0, $startDate->diffInDays(now())));
        $expectedProgress = ($elapsedDays / $totalDays) * 100;

        return $saving->progress_percentage + 10 < $expectedProgress;
    }
}
