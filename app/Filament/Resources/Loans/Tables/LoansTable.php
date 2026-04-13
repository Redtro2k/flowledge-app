<?php

namespace App\Filament\Resources\Loans\Tables;

use App\Models\Account\Holder;
use App\Models\Loan;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class LoansTable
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
                TextColumn::make('counterparty_name')
                    ->label('Counterparty')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('direction')
                    ->badge()
                    ->color(fn (string $state): string => $state === Loan::DIRECTION_BORROWED ? 'warning' : 'info'),
                TextColumn::make('principal_amount')
                    ->label('Principal')
                    ->money('PHP')
                    ->sortable(),
                TextColumn::make('interest_rate')
                    ->label('Interest')
                    ->suffix('%')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('interest_amount')
                    ->label('Interest Amt')
                    ->money('PHP'),
                TextColumn::make('total_payable_amount')
                    ->label('Total Payable')
                    ->money('PHP'),
                TextColumn::make('current_balance')
                    ->label('Remaining')
                    ->money('PHP')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Loan::STATUS_DRAFT => 'gray',
                        Loan::STATUS_ACTIVE => 'primary',
                        Loan::STATUS_PAID => 'success',
                        Loan::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('repayment_interval_label')
                    ->label('Schedule')
                    ->placeholder('Flexible')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('start_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('due_date')
                    ->date()
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('disbursed_at')
                    ->label('Disbursed At')
                    ->dateTime()
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->recordActions([
                Action::make('disburse')
                    ->label('Disburse')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('success')
                    ->visible(fn (Loan $record): bool => ! $record->hasBeenDisbursed() && $record->status !== Loan::STATUS_CANCELLED)
                    ->schema([
                        Select::make('holder_id')
                            ->label('Holder')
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
                            ->searchable()
                            ->preload()
                            ->required(),
                        DateTimePicker::make('disbursed_at')
                            ->default(now())
                            ->required(),
                    ])
                    ->action(function (Loan $record, array $data): void {
                        $record->disburseToHolder(
                            holderId: (int) $data['holder_id'],
                            disbursedAt: $data['disbursed_at'],
                        );

                        Notification::make()
                            ->title('Loan disbursed')
                            ->body('The loan has been linked to the selected holder and added to your ledger.')
                            ->success()
                            ->send();
                    })
                    ->slideOver(),
                Action::make('repay')
                    ->label('Record Repayment')
                    ->icon('heroicon-o-banknotes')
                    ->color('info')
                    ->visible(fn (Loan $record): bool => $record->hasBeenDisbursed() && ((float) $record->current_balance > 0) && $record->status !== Loan::STATUS_CANCELLED)
                    ->schema([
                        Select::make('holder_id')
                            ->label('Holder')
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
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('amount')
                            ->label('Repayment Amount')
                            ->numeric()
                            ->minValue(0.01)
                            ->step(0.01)
                            ->required(),
                        DateTimePicker::make('paid_at')
                            ->default(now())
                            ->required(),
                        Textarea::make('description')
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->action(function (Loan $record, array $data): void {
                        $record->recordRepayment(
                            holderId: (int) $data['holder_id'],
                            amount: (float) $data['amount'],
                            paidAt: $data['paid_at'],
                            description: $data['description'] ?? null,
                        );

                        Notification::make()
                            ->title('Repayment recorded')
                            ->body('The repayment was posted and the loan balance was updated.')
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
