<?php

namespace App\Filament\Widgets;

use App\Models\Transactions;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;
use Carbon\CarbonInterface;

class CashFlowChartWidget extends ChartWidget
{
    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'xl' => 8,
    ];

    protected ?string $heading = '30-Day Cash Flow';

    protected ?string $description = 'Money moving in and out of your holders, including savings, loans, and billing payments.';

    protected function getData(): array
    {
        $startDate = now()->subDays(29)->startOfDay();
        $transactions = Transactions::query()
            ->where('user_id', auth()->id())
            ->whereNotNull('holder_payment_id')
            ->whereBetween('created_at', [$startDate, now()->endOfDay()])
            ->get(['amount', 'type', 'created_at']);

        $labels = collect(range(0, 29))
            ->map(fn (int $offset): string => $startDate->copy()->addDays($offset)->format('M d'))
            ->all();

        $inflowByDay = $this->buildDailySeries($transactions, $startDate, 'credit');
        $outflowByDay = $this->buildDailySeries($transactions, $startDate, 'debit');

        return [
            'datasets' => [
                [
                    'label' => 'Inflow',
                    'data' => $inflowByDay,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                    'tension' => 0.35,
                    'fill' => true,
                ],
                [
                    'label' => 'Outflow',
                    'data' => $outflowByDay,
                    'borderColor' => '#f97316',
                    'backgroundColor' => 'rgba(249, 115, 22, 0.12)',
                    'tension' => 0.35,
                    'fill' => true,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array | RawJs | null
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                ],
            ],
        ];
    }

    protected function buildDailySeries(Collection $transactions, CarbonInterface $startDate, string $type): array
    {
        $grouped = $transactions
            ->where('type', $type)
            ->groupBy(fn (Transactions $transaction): string => $transaction->created_at->toDateString())
            ->map(fn (Collection $items): float => (float) $items->sum('amount'));

        return collect(range(0, 29))
            ->map(fn (int $offset): float => (float) ($grouped[$startDate->copy()->addDays($offset)->toDateString()] ?? 0))
            ->all();
    }
}
