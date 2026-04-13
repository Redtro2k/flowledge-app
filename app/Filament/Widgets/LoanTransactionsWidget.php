<?php

namespace App\Filament\Widgets;

use App\Models\Loan;
use App\Models\Transactions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LoanTransactionsWidget extends TableWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Loan Activity Log';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Transactions::query()
                    ->where('user_id', auth()->id())
                    ->where('transactionable_type', Loan::class)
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
                    ->label('Loan')
                    ->placeholder('-'),
                TextColumn::make('holderPayment.name')
                    ->label('Holder')
                    ->placeholder('-'),
                TextColumn::make('category')
                    ->label('Activity')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        Loan::TRANSACTION_CATEGORY_DISBURSEMENT => 'Disbursement',
                        Loan::TRANSACTION_CATEGORY_REPAYMENT => 'Repayment',
                        default => ucfirst((string) $state),
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        Loan::TRANSACTION_CATEGORY_DISBURSEMENT => 'info',
                        Loan::TRANSACTION_CATEGORY_REPAYMENT => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('amount')
                    ->money(fn (Transactions $record): string => $record->holderPayment?->currency ?? 'PHP')
                    ->sortable(),
                TextColumn::make('description')
                    ->placeholder('-')
                    ->limit(50),
            ]);
    }
}
