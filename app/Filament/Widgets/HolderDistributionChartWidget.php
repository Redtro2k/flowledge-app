<?php

namespace App\Filament\Widgets;

use App\Models\Account\Holder;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class HolderDistributionChartWidget extends ChartWidget
{
    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 1,
        'xl' => 4,
    ];

    protected ?string $heading = 'Holder Distribution';

    protected ?string $description = 'See where your current balance is sitting right now.';

    protected function getData(): array
    {
        $holders = Holder::query()
            ->where('user_id', auth()->id())
            ->where('is_active', true)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Balance',
                    'data' => $holders->map(fn (Holder $holder): float => (float) $holder->current_balance)->all(),
                    'backgroundColor' => [
                        '#f59e0b',
                        '#14b8a6',
                        '#3b82f6',
                        '#ef4444',
                        '#8b5cf6',
                        '#22c55e',
                    ],
                ],
            ],
            'labels' => $holders->pluck('name')->all(),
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
