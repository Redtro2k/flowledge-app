<?php

namespace App\Filament\Resources\AccountHolders\Tables;

use App\Models\Account\Holder;
use App\Models\Transactions;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Daljo25\FilamentTablerIcons\Enums\TablerIcon;

class AccountHoldersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where('user_id', Auth::id()))
            ->columns([
                TextColumn::make('name')
                    ->label('Account Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Account Type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'cash' => 'success',
                        'bank' => 'primary',
                        'ewallet' => 'warning',
                    })
                    ->icon(fn (string $state) => match ($state) {
                        'cash' => TablerIcon::CashBanknote,
                        'bank' => TablerIcon::BuildingBank,
                        'ewallet' => TablerIcon::DeviceMobile,
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'cash' => 'Cash',
                        'bank' => 'Bank',
                        'ewallet' => 'E-wallet',
                    }),

                TextColumn::make('currency')
                    ->label('Currency')
                    ->badge()
                    ->color('info'),

                TextColumn::make('current_balance')
                    ->label('Current Balance')
                    ->money(fn ($record) => $record->currency),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->trueIcon(TablerIcon::Check)
                    ->falseIcon(TablerIcon::X)
                    ->trueColor('success')
                    ->falseColor('danger'),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Account Type')
                    ->options([
                        'cash' => 'Cash',
                        'bank' => 'Bank',
                        'ewallet' => 'E-wallet',
                    ]),

                SelectFilter::make('currency')
                    ->label('Currency')
                    ->options([
                        'PHP' => 'PHP',
                        'USD' => 'USD',
                        'EUR' => 'EUR',
                        'GBP' => 'GBP',
                    ]),

                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        1 => 'Active',
                        0 => 'Inactive',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make(),
                Action::make('addTransaction')
                    ->label('Add Transaction')
                    ->icon(TablerIcon::Plus)
                    ->color('success')
                    ->schema([
                        Select::make('type')
                            ->label('Transaction Type')
                            ->options([
                                'credit' => 'Deposit',
                                'debit' => 'Withdraw',
                            ])
                            ->required(),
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
                    ->action(function (Holder $record, array $data): void {
                        $currentBalance = (float) $record->current_balance;
                        $amount = (float) $data['amount'];

                        if (($data['type'] === 'debit') && ($amount > $currentBalance)) {
                            throw ValidationException::withMessages([
                                'amount' => 'Withdrawal amount cannot be greater than the current balance.',
                            ]);
                        }

                        Transactions::create([
                            'user_id' => Auth::id(),
                            'amount' => $amount,
                            'type' => $data['type'],
                            'transactionable_type' => Holder::class,
                            'transactionable_id' => $record->getKey(),
                            'category' => $data['category'] ?: null,
                            'description' => $data['description'] ?: null,
                            'holder_payment_id' => $record->getKey(),
                        ]);

                        Notification::make()
                            ->title('Transaction added')
                            ->body('The account balance has been updated.')
                            ->success()
                            ->send();
                    })
                    ->slideOver(),
                Action::make('transactionHistory')
                    ->label('History Transactions')
                    ->icon(TablerIcon::History)
                    ->color('info')
                    ->slideOver()
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalHeading(fn (Holder $record): string => "{$record->name} Transaction History")
                    ->modalWidth('5xl')
                    ->modalContent(fn (Holder $record) => view('filament.account-holders.transaction-history', [
                        'holder' => $record,
                        'transactions' => $record->transactions()->latest('created_at')->get(),
                    ])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
