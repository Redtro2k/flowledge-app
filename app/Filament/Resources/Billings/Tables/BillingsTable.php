<?php

namespace App\Filament\Resources\Billings\Tables;

use App\Models\Account\Holder;
use App\Models\Billing;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class BillingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where('user_id', Auth::id()))
            ->columns([
                TextColumn::make('name')
                    ->label('Billing Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('amount')
                    ->label('Amount')
                    ->money('PHP')
                    ->sortable(),

                IconColumn::make('is_recurring')
                    ->label('Recurring')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('billing_cycle')
                    ->label('Cycle')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->searchable()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'paid' => 'success',
                        'overdue' => 'danger',
                        'cancelled' => 'gray',
                        default => 'primary',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                TextColumn::make('next_due_date')
                    ->label('Next Due')
                    ->date()
                    ->sortable(),

                TextColumn::make('last_paid_at')
                    ->label('Last Paid')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('pay')
                    ->label('Pay')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (Billing $record): bool => $record->status !== 'cancelled')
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
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('amount')
                            ->label('Payment Amount')
                            ->numeric()
                            ->minValue(0.01)
                            ->step(0.01)
                            ->prefix('PHP')
                            ->default(fn (Billing $record): float => (float) $record->amount)
                            ->required(),
                        DateTimePicker::make('paid_at')
                            ->label('Paid At')
                            ->default(now())
                            ->required(),
                        Textarea::make('description')
                            ->label('Description')
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->action(function (Billing $record, array $data): void {
                        $record->payWithHolder(
                            holderId: (int) $data['holder_id'],
                            amount: (float) $data['amount'],
                            paidAt: $data['paid_at'],
                            description: $data['description'] ?? null,
                        );

                        Notification::make()
                            ->title('Billing paid')
                            ->body('The billing payment was recorded and added to your ledger.')
                            ->success()
                            ->send();
                    })
                    ->slideOver(),
                EditAction::make(),
            ])
            ->groupedBulkActions([
                DeleteBulkAction::make(),
                ForceDeleteBulkAction::make(),
                RestoreBulkAction::make(),
            ]);
    }
}
