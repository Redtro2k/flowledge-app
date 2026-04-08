<?php

namespace App\Filament\Resources\Savings\Tables;

use App\Models\Account\Holder;
use App\Models\Entries\Saving;
use App\Models\Transactions;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SavingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $userId = auth()->id();

                $query->where(function ($query) use ($userId) {
                    $query->where('owner_id', $userId)
                        ->orWhereHas('users', function ($subQuery) use ($userId) {
                            $subQuery->where('users.id', $userId);
                        });
                });
            })
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('target_amount')
                    ->label('Target Amount')
                    ->money('PHP')
                    ->sortable(),

                TextColumn::make('current_amount')
                    ->label('Current Amount')
                    ->money('PHP')
                    ->sortable(),

                TextColumn::make('progress_percentage')
                    ->label('Progress')
                    ->suffix('%'),

                TextColumn::make('start_date')
                    ->label('Start Date')
                    ->date()
                    ->sortable(),

                TextColumn::make('end_date')
                    ->label('End Date')
                    ->date()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'primary' => 'active',
                        'success' => 'completed',
                        'warning' => 'on_hold',
                        'danger' => 'cancelled',
                    ]),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('addTransaction')
                    ->label('Add Transaction')
                    ->color('success')
                    ->schema([
                        Select::make('holder_payment_id')
                            ->label('Payment Method')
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
                            ->required()
                            ->helperText('Select which holder balance should fund this savings deposit.'),
                        TextInput::make('amount')
                            ->label('Amount')
                            ->numeric()
                            ->minValue(0.01)
                            ->step(0.01)
                            ->required(),
                        TextInput::make('category')
                            ->label('Category')
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label('Description')
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->action(function (Saving $record, array $data): void {
                        $holder = Holder::query()
                            ->where('user_id', Auth::id())
                            ->findOrFail($data['holder_payment_id']);

                        $amount = (float) $data['amount'];
                        $currentBalance = (float) $holder->current_balance;

                        if ($amount > $currentBalance) {
                            throw ValidationException::withMessages([
                                'amount' => 'Deposit amount cannot be greater than the selected holder balance.',
                            ]);
                        }

                        Transactions::create([
                            'user_id' => Auth::id(),
                            'amount' => $amount,
                            'type' => 'debit',
                            'transactionable_type' => Saving::class,
                            'transactionable_id' => $record->getKey(),
                            'category' => $data['category'] ?: 'savings-deposit',
                            'description' => $data['description'] ?: "Savings deposit to {$record->name}",
                            'holder_payment_id' => $holder->getKey(),
                        ]);

                        Notification::make()
                            ->title('Savings transaction added')
                            ->body('The savings amount increased and the selected holder balance was deducted.')
                            ->success()
                            ->send();
                    })
                    ->slideOver(),
                Action::make('transactionHistory')
                    ->label('History Transactions')
                    ->color('info')
                    ->slideOver()
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalHeading(fn (Saving $record): string => "{$record->name} Transaction History")
                    ->modalWidth('5xl')
                    ->modalContent(fn (Saving $record) => view('filament.savings.transaction-history', [
                        'saving' => $record,
                    ])),
                EditAction::make()
                    ->disabled(fn ($record): bool => $record->owner_id !== auth()->id()),
            ])
            ->groupedBulkActions([
                DeleteBulkAction::make(),
            ]);
    }
}
