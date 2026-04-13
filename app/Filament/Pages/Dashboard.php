<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\CashFlowChartWidget;
use App\Filament\Widgets\BillingOverviewStats;
use App\Filament\Widgets\DashboardAccountWidget;
use App\Filament\Widgets\DashboardOverviewStats;
use App\Filament\Widgets\ExpenseCategoryChartWidget;
use App\Filament\Widgets\ExpenseOverviewStats;
use App\Filament\Widgets\HolderDistributionChartWidget;
use App\Filament\Widgets\LoanAnalyticsWidget;
use App\Filament\Widgets\LoanOverviewStats;
use App\Filament\Widgets\LoanTransactionsWidget;
use App\Filament\Widgets\RecentTransactionsWidget;
use App\Filament\Widgets\SavingsGoalsWidget;
use App\Filament\Widgets\UpcomingExpensesWidget;
use App\Filament\Widgets\BillingTransactionsWidget;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use UnitEnum;

class Dashboard extends BaseDashboard
{
    protected static string | UnitEnum | null $navigationGroup = 'Overview';

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Dashboard Sections')
                    ->contained(false)
                    ->persistTabInQueryString('dashboard-tab')
                    ->tabs([
                        Tab::make('Overview')
                            ->icon('heroicon-o-home')
                            ->schema([
                                Grid::make($this->getColumns())
                                    ->schema($this->getWidgetsSchemaComponents([
                                        DashboardAccountWidget::class,
                                    ])),
                                Grid::make($this->getColumns())
                                    ->schema([
                                        ...$this->getWidgetsSchemaComponents([
                                            DashboardOverviewStats::class,
                                        ]),
                                    ]),
                                Grid::make($this->getColumns())
                                    ->schema($this->getWidgetsSchemaComponents([
                                        CashFlowChartWidget::class,
                                        HolderDistributionChartWidget::class,
                                    ])),
                                Grid::make($this->getColumns())
                                    ->schema($this->getWidgetsSchemaComponents([
                                        RecentTransactionsWidget::class,
                                    ])),
                            ]),
                        Tab::make('Savings')
                            ->icon('heroicon-o-banknotes')
                            ->badge(fn (): int => $this->getSavingsTabBadge())
                            ->badgeColor('warning')
                            ->schema([
                                Grid::make($this->getColumns())
                                    ->schema($this->getWidgetsSchemaComponents($this->getSavingsWidgets())),
                            ]),
                        Tab::make('Expenses')
                            ->icon('heroicon-o-receipt-percent')
                            ->badge(fn (): int => $this->getExpensesTabBadge())
                            ->badgeColor('danger')
                            ->schema([
                                Grid::make($this->getColumns())
                                    ->schema($this->getWidgetsSchemaComponents($this->getExpenseWidgets())),
                            ]),
                        Tab::make('Loans')
                            ->icon('heroicon-o-credit-card')
                            ->badge(fn (): int => $this->getLoansTabBadge())
                            ->badgeColor('info')
                            ->schema([
                                Grid::make($this->getColumns())
                                    ->schema($this->getWidgetsSchemaComponents($this->getLoanWidgets())),
                            ]),
                        Tab::make('Billings')
                            ->icon('heroicon-o-bolt')
                            ->badge(fn (): int => $this->getBillingsTabBadge())
                            ->badgeColor('primary')
                            ->schema([
                                Grid::make($this->getColumns())
                                    ->schema($this->getWidgetsSchemaComponents($this->getBillingWidgets())),
                            ]),
                    ]),
            ]);
    }

    public function getColumns(): int | array
    {
        return [
            'default' => 1,
            'md' => 2,
            'xl' => 12,
        ];
    }

    protected function getSavingsWidgets(): array
    {
        return [
            DashboardOverviewStats::class,
            SavingsGoalsWidget::class,
            RecentTransactionsWidget::class,
        ];
    }

    protected function getExpenseWidgets(): array
    {
        return [
            ExpenseOverviewStats::class,
            ExpenseCategoryChartWidget::class,
            UpcomingExpensesWidget::class,
            RecentTransactionsWidget::class,
        ];
    }

    protected function getLoanWidgets(): array
    {
        return [
            LoanOverviewStats::class,
            LoanAnalyticsWidget::class,
            LoanTransactionsWidget::class,
        ];
    }

    protected function getBillingWidgets(): array
    {
        return [
            BillingOverviewStats::class,
            BillingTransactionsWidget::class,
        ];
    }

    protected function getSavingsTabBadge(): int
    {
        return \App\Models\Entries\Saving::query()
            ->where(function ($query) {
                $query->where('owner_id', auth()->id())
                    ->orWhereHas('users', fn ($subQuery) => $subQuery->where('users.id', auth()->id()));
            })
            ->where('status', 'active')
            ->count();
    }

    protected function getExpensesTabBadge(): int
    {
        return \App\Models\Expense::query()
            ->where('user_id', auth()->id())
            ->where('status', 'pending')
            ->count();
    }

    protected function getLoansTabBadge(): int
    {
        return \App\Models\Loan::query()
            ->where('user_id', auth()->id())
            ->where('status', \App\Models\Loan::STATUS_ACTIVE)
            ->count();
    }

    protected function getBillingsTabBadge(): int
    {
        return \App\Models\Billing::query()
            ->where('user_id', auth()->id())
            ->whereIn('status', ['pending', 'overdue'])
            ->count();
    }
}
