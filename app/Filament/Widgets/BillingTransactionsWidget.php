<?php

namespace App\Filament\Widgets;

use App\Models\Billing;
use App\Models\Transactions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class BillingTransactionsWidget extends TableWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Billing Payment Log';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Transactions::query()
                    ->where('user_id', auth()->id())
                    ->where('transactionable_type', Billing::class)
                    ->with(['holderPayment', 'transactionable'])
                    ->latest('created_at')
                    ->latest('id')
            )
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10])
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('M d, Y h:i A')
                    ->sortable(),
                TextColumn::make('transactionable.name')
                    ->label('Billing')
                    ->placeholder('-'),
                TextColumn::make('holderPayment.name')
                    ->label('Holder')
                    ->placeholder('-'),
                TextColumn::make('amount')
                    ->money(fn (Transactions $record): string => $record->holderPayment?->currency ?? 'PHP')
                    ->sortable(),
                TextColumn::make('description')
                    ->placeholder('-')
                    ->limit(50),
            ]);
    }
}
