<?php

namespace App\Filament\Resources\Expenses\Schemas;

use App\Models\Account\Holder;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Expense Details')
                    ->description('Track planned and completed expenses tied to your holders.')
                    ->icon('heroicon-o-receipt-percent')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Expense Name')
                            ->placeholder('e.g., Groceries, Electricity Bill')
                            ->required()
                            ->maxLength(255)
                            ->disabled(fn ($record) => $record?->status === 'paid'),

                        TextInput::make('amount')
                            ->label('Amount')
                            ->numeric()
                            ->step(0.01)
                            ->required()
                            ->prefix('PHP')
                            ->disabled(fn ($record) => $record?->status === 'paid'),

                        DatePicker::make('expense_date')
                            ->label('Expense Date')
                            ->required()
                            ->default(now())
                            ->disabled(fn ($record) => $record?->status === 'paid'),

                        Select::make('holder_id')
                            ->label('Payment Holder')
                            ->options(fn (): array => Holder::query()
                                ->where('user_id', Auth::id())
                                ->where('is_active', true)
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required(fn ($get): bool => (bool) $get('pay_immediately'))
                            ->helperText('Optional until the expense is marked as paid.')
                            ->disabled(fn ($record) => $record?->status === 'paid'),

                        TextInput::make('category')
                            ->label('Category')
                            ->placeholder('e.g., Food, Bills, Transport')
                            ->maxLength(255)
                            ->disabled(fn ($record) => $record?->status === 'paid'),

                        Select::make('status')
                            ->options([
                                'pending' => 'Pending',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('pending')
                            ->required()
                            ->disabled(fn ($record) => $record?->status === 'paid')
                            ->helperText('Use the Pay action in the table to deduct from a holder.'),

                        Toggle::make('pay_immediately')
                            ->label('Pay Immediately')
                            ->live()
                            ->dehydrated(false)
                            ->default(false)
                            ->visible(fn ($record): bool => $record?->status !== 'paid')
                            ->helperText('Deduct this expense from a holder as soon as you save it.'),

                        DateTimePicker::make('paid_at')
                            ->label('Paid At')
                            ->default(now())
                            ->dehydrated(false)
                            ->required(fn ($get): bool => (bool) $get('pay_immediately'))
                            ->visible(fn ($get, $record): bool => ($record?->status !== 'paid') && (bool) $get('pay_immediately')),

                        Toggle::make('is_recurring')
                            ->label('Recurring')
                            ->live()
                            ->default(false)
                            ->disabled(fn ($record) => $record?->status === 'paid'),

                        Select::make('recurring_interval')
                            ->options([
                                'daily' => 'Daily',
                                'weekly' => 'Weekly',
                                'monthly' => 'Monthly',
                                'yearly' => 'Yearly',
                            ])
                            ->visible(fn ($get) => (bool) $get('is_recurring'))
                            ->disabled(fn ($record) => $record?->status === 'paid'),

                        Textarea::make('description')
                            ->label('Description')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
