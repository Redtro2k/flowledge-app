<?php

namespace App\Filament\Resources\AccountHolders\Schemas;

use Daljo25\FilamentTablerIcons\Enums\TablerIcon;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AccountHolderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account Holder Details')
                    ->description('Configure the basic information for your account holder.')
                    ->icon(TablerIcon::Wallet)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Holder Name')
                            ->placeholder('Enter the account holder name')
                            ->helperText('This will be displayed as the account holder\'s name.')
                            ->required()
                            ->maxLength(255)
                            ->suffixIcon(TablerIcon::User),

                        Select::make('type')
                            ->label('Account Type')
                            ->placeholder('Select account type')
                            ->helperText('Choose the type of account holder.')
                            ->options([
                                'cash' => 'Cash',
                                'bank' => 'Bank',
                                'ewallet' => 'E-wallet',
                            ])
                            ->required()
                            ->suffixIcon(TablerIcon::CreditCard),

                        TextInput::make('currency')
                            ->label('Currency Code')
                            ->placeholder('e.g., PHP, USD, EUR')
                            ->helperText('Enter the 3-letter currency code.')
                            ->required()
                            ->maxLength(3)
                            ->minLength(3)
                            ->suffixIcon(TablerIcon::CurrencyDollar),

                        Toggle::make('is_active')
                            ->label('Active Status')
                            ->helperText('Enable or disable this account holder.')
                            ->default(false)
                            ->onIcon(TablerIcon::Check)
                            ->offIcon(TablerIcon::X),
                    ]),
            ]);
    }
}
