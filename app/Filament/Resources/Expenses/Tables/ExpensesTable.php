<?php

namespace App\Filament\Resources\Expenses\Tables;

use App\Models\Account\Holder;
use App\Models\Expense;
use App\Models\Transactions;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class ExpensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where('user_id', Auth::id()))
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('amount')
                    ->money('PHP')
                    ->sortable(),
                TextColumn::make('holder.name')
                    ->label('Holder')
                    ->placeholder('-'),
                TextColumn::make('category')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('expense_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'paid' => 'success',
                        'cancelled' => 'gray',
                        default => 'primary',
                    }),
                IconColumn::make('is_recurring')
                    ->label('Recurring')
                    ->boolean(),
                TextColumn::make('paid_at')
                    ->label('Paid At')
                    ->dateTime()
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->recordActions([
                Action::make('markAsPaid')
                    ->label('Pay')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (Expense $record): bool => $record->status === 'pending' && (! $record->paymentTransaction()->exists()))
                    ->schema([
                        Select::make('holder_id')
                            ->label('Payment Holder')
                            ->options(fn (): array => Holder::query()
                                ->where('user_id', Auth::id())
                                ->where('is_active', true)
                                ->get()
                                ->mapWithKeys(fn (Holder $holder): array => [
                                    $holder->getKey() => sprintf(
                                        '%s (%s %s)',
                                        $holder->name,
                                        $holder->currency,
                                        number_format((float) $holder->current_balance, 2)
                                    ),
                                ])
                                ->all())
                            ->default(fn (Expense $record) => $record->holder_id)
                            ->searchable()
                            ->preload()
                            ->required(),
                        DateTimePicker::make('paid_at')
                            ->default(now())
                            ->required(),
                    ])
                    ->action(function (Expense $record, array $data): void {
                        $record->payWithHolder(
                            holderId: (int) $data['holder_id'],
                            paidAt: $data['paid_at'],
                        );

                        Notification::make()
                            ->title('Expense paid')
                            ->body('The expense has been marked as paid and deducted from the selected holder.')
                            ->success()
                            ->send();
                    })
                    ->slideOver(),
                EditAction::make(),
            ])
            ->groupedBulkActions([
                DeleteBulkAction::make(),
            ]);
    }
}
