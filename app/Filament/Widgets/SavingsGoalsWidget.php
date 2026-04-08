<?php

namespace App\Filament\Widgets;

use App\Models\Entries\Saving;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SavingsGoalsWidget extends Widget
{
    protected string $view = 'filament.widgets.savings-goals-widget';

    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'xl' => 6,
    ];

    protected function getViewData(): array
    {
        $userId = auth()->id();

        $activeGoals = Saving::query()
            ->where(function (Builder $query) use ($userId) {
                $query->where('owner_id', $userId)
                    ->orWhereHas('users', fn (Builder $subQuery) => $subQuery->where('users.id', $userId));
            })
            ->where('status', 'active')
            ->orderBy('end_date')
            ->get()
            ->map(fn (Saving $saving): array => [
                'name' => $saving->name,
                'current_amount' => (float) $saving->current_amount,
                'target_amount' => (float) $saving->target_amount,
                'progress_percentage' => (float) $saving->progress_percentage,
                'days_left' => (int) max(0, now()->diffInDays($saving->end_date, false)),
                'is_at_risk' => $this->isAtRisk($saving),
            ]);

        return [
            'goals' => $activeGoals->take(5),
            'atRiskCount' => $activeGoals->where('is_at_risk', true)->count(),
        ];
    }

    protected function isAtRisk(Saving $saving): bool
    {
        if (! $saving->start_date || ! $saving->end_date || $saving->end_date->lessThanOrEqualTo($saving->start_date)) {
            return false;
        }

        $totalDays = max(1, $saving->start_date->diffInDays($saving->end_date));
        $elapsedDays = min($totalDays, max(0, $saving->start_date->diffInDays(now())));
        $expectedProgress = ($elapsedDays / $totalDays) * 100;

        return $saving->progress_percentage + 10 < $expectedProgress;
    }
}
