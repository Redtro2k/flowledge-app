<?php

namespace App\Filament\Widgets;

use App\Models\Transactions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentTransactionsWidget extends TableWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Recent Transactions';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Transactions::query()
                    ->where('user_id', auth()->id())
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
                    ->label('Destination')
                    ->placeholder('-'),
                TextColumn::make('holderPayment.name')
                    ->label('Holder')
                    ->placeholder('-'),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state, Transactions $record): string => $this->formatTypeLabel($state, $record))
                    ->color(fn (string $state): string => match ($state) {
                        'credit' => 'success',
                        'debit' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('amount')
                    ->money(fn (Transactions $record): string => $record->holderPayment?->currency ?? 'PHP')
                    ->sortable(),
                TextColumn::make('description')
                    ->placeholder('-')
                    ->limit(40),
            ]);
    }

    protected function formatTypeLabel(string $state, Transactions $record): string
    {
        $transactionableClass = $record->transactionable_type;

        if ($transactionableClass === \App\Models\Entries\Saving::class) {
            return match ($state) {
                'debit' => 'Savings Deposit',
                'credit' => 'Savings Withdrawal',
                default => ucfirst($state),
            };
        }

        if ($transactionableClass === \App\Models\Expense::class) {
            return match ($state) {
                'debit' => 'Expense Payment',
                default => ucfirst($state),
            };
        }

        if ($transactionableClass === \App\Models\Billing::class) {
            return match ($state) {
                'debit' => 'Billing Payment',
                default => ucfirst($state),
            };
        }

        if ($transactionableClass === \App\Models\Loan::class) {
            return match ($record->category) {
                \App\Models\Loan::TRANSACTION_CATEGORY_DISBURSEMENT => 'Loan Disbursement',
                \App\Models\Loan::TRANSACTION_CATEGORY_REPAYMENT => 'Loan Repayment',
                default => ucfirst($state),
            };
        }

        return match ($state) {
            'credit' => 'Holder Deposit',
            'debit' => 'Holder Withdrawal',
            default => ucfirst($state),
        };
    }
}
