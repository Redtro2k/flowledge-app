<?php

namespace App\Filament\Resources\Billings\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BillingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Billing Information')
                    ->description('Set up your billing details and track payments')
                    ->icon('heroicon-o-document-text')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Billing Name')
                            ->placeholder('e.g., Internet Bill, Rent')
                            ->helperText('Give your billing a meaningful name')
                            ->required()
                            ->maxLength(255)
                            ->suffixIcon('heroicon-o-folder'),

                        TextInput::make('amount')
                            ->label('Amount')
                            ->numeric()
                            ->minValue(0.01)
                            ->step(0.01)
                            ->prefix('PHP')
                            ->required()
                            ->helperText('Default amount to use when paying this billing.'),

                        Toggle::make('is_recurring')
                            ->label('Is Recurring')
                            ->helperText('Check if this billing repeats over time')
                            ->live()
                            ->default(false)
                            ->columnSpanFull(),

                        Select::make('billing_cycle')
                            ->label('Billing Cycle')
                            ->helperText('How often this billing occurs')
                            ->options([
                                'daily' => 'Daily',
                                'weekly' => 'Weekly',
                                'monthly' => 'Monthly',
                                'yearly' => 'Yearly',
                            ])
                            ->visible(fn ($get) => $get('is_recurring'))
                            ->suffixIcon('heroicon-o-arrow-path'),

                        Select::make('status')
                            ->label('Status')
                            ->helperText('Current status of this billing')
                            ->options([
                                'pending' => 'Pending',
                                'paid' => 'Paid',
                                'overdue' => 'Overdue',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('pending')
                            ->required()
                            ->suffixIcon('heroicon-o-check-circle'),

                        DatePicker::make('next_due_date')
                            ->label('Next Due Date')
                            ->helperText('When is the next payment due?')
                            ->required()
                            ->suffixIcon('heroicon-o-calendar-days'),

                        DateTimePicker::make('last_paid_at')
                            ->label('Last Paid At')
                            ->helperText('When was this billing last paid?')
                            ->suffixIcon('heroicon-o-clock'),

                        Textarea::make('description')
                            ->label('Description')
                            ->placeholder('Add notes about your billing...')
                            ->helperText('Describe any details about this billing')
                            ->maxLength(1000)
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
