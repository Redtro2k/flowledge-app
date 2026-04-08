<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;

class ExpenseCategoryChartWidget extends ChartWidget
{
    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 1,
        'xl' => 4,
    ];

    protected ?string $heading = 'Expense Categories';

    protected ?string $description = 'How your paid expenses are distributed by category.';

    protected function getData(): array
    {
        $categoryData = Expense::query()
            ->where('user_id', auth()->id())
            ->where('status', 'paid')
            ->get()
            ->groupBy(fn (Expense $expense): string => $expense->category ?: 'Uncategorized')
            ->map(fn (Collection $items): float => (float) $items->sum('amount'))
            ->sortDesc();

        return [
            'datasets' => [
                [
                    'label' => 'Expenses',
                    'data' => $categoryData->values()->all(),
                    'backgroundColor' => [
                        '#ef4444',
                        '#f97316',
                        '#f59e0b',
                        '#14b8a6',
                        '#3b82f6',
                        '#8b5cf6',
                        '#ec4899',
                    ],
                ],
            ],
            'labels' => $categoryData->keys()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array | RawJs | null
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}
