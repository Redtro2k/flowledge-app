<?php

namespace App\Filament\Resources\Subscriptions\Schemas;

use App\Models\Billing;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SubscriptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Subscription Details')
                    ->description('Manage the service period and status')
                    ->icon('heroicon-o-arrow-path')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->relationship('user', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label('User'),

                        Select::make('billing_id')
                            ->relationship('billing', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label('Billing Setup'),

                        Select::make('status')
                            ->options([
                                'trial' => 'Trial',
                                'active' => 'Active',
                                'paused' => 'Paused',
                                'cancelled' => 'Cancelled',
                                'expired' => 'Expired',
                            ])
                            ->default('active')
                            ->required()
                            ->native(false),

                        TextInput::make('reference_code')
                            ->placeholder('e.g., SUB-12345')
                            ->maxLength(255),

                        DateTimePicker::make('starts_at')
                            ->required()
                            ->default(now()),

                        DateTimePicker::make('ends_at')
                            ->helperText('Leave empty for ongoing subscriptions'),

                        DateTimePicker::make('trial_ends_at'),

                        DateTimePicker::make('next_billing_at'),

                        DateTimePicker::make('cancelled_at')
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn ($get) => filled($get('cancelled_at'))),
                    ]),
            ]);
    }
}
