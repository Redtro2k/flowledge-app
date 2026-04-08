<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingExpensesWidget extends TableWidget
{
    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'xl' => 8,
    ];

    protected static ?string $heading = 'Upcoming Expenses';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Expense::query()
                    ->where('user_id', auth()->id())
                    ->where('status', 'pending')
                    ->orderBy('expense_date')
            )
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10])
            ->columns([
                TextColumn::make('expense_date')
                    ->label('Due Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('holder.name')
                    ->label('Preferred Holder')
                    ->placeholder('-'),
                TextColumn::make('category')
                    ->placeholder('-'),
                TextColumn::make('amount')
                    ->money('PHP')
                    ->sortable(),
                TextColumn::make('is_recurring')
                    ->label('Recurring')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Recurring' : 'One-time')
                    ->color(fn (bool $state): string => $state ? 'primary' : 'gray'),
            ])
            ->emptyStateHeading('No pending expenses')
            ->emptyStateDescription('Your upcoming bills and planned spending will appear here.');
    }
}
