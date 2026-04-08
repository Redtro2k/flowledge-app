<?php

namespace App\Filament\Resources\Savings\Schemas;

use Daljo25\FilamentTablerIcons\Enums\TablerIcon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SavingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Savings Goal Information')
                    ->description('Set up your savings goal details and track progress')
                    ->icon(TablerIcon::PigMoney)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Goal Name')
                            ->placeholder('e.g., Emergency Fund, Vacation')
                            ->helperText('Give your savings goal a meaningful name')
                            ->required()
                            ->maxLength(255)
                            ->suffixIcon(TablerIcon::Folder),

                        TextInput::make('target_amount')
                            ->label('Target Amount')
                            ->placeholder('10000.00')
                            ->helperText('The total amount you want to save')
                            ->numeric()
                            ->required()
                            ->prefix('PHP')
                            ->step(0.01)
                            ->suffixIcon(TablerIcon::CurrencyDollar),

                        DatePicker::make('start_date')
                            ->label('Start Date')
                            ->helperText('When do you want to start saving?')
                            ->required()
                            ->suffixIcon(TablerIcon::Calendar),

                        DatePicker::make('end_date')
                            ->label('Target Date')
                            ->helperText('When do you want to achieve this goal?')
                            ->required()
                            ->minDate(fn ($get) => $get('start_date'))
                            ->suffixIcon(TablerIcon::CalendarCheck),

                        Select::make('status')
                            ->label('Status')
                            ->helperText('Current status of this savings goal')
                            ->options([
                                'active' => 'Active',
                                'completed' => 'Completed',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('active')
                            ->required()
                            ->suffixIcon(TablerIcon::Check),

                        Textarea::make('description')
                            ->label('Description')
                            ->placeholder('Add notes about your savings goal...')
                            ->helperText('Describe why this is important to you')
                            ->maxLength(1000)
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),

                Section::make('Media')
                    ->description('Add images to visualize your savings goal')
                    ->icon(TablerIcon::Photo)
                    ->schema([
                        FileUpload::make('images')
                            ->label('Images')
                            ->multiple()
                            ->directory('savings')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/gif', 'image/webp'])
                            ->maxSize(5120)
                            ->helperText('Upload images (JPEG, PNG, GIF, WebP) up to 5MB each'),
                    ]),
            ]);
    }
}
