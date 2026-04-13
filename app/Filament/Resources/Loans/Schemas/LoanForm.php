<?php

namespace App\Filament\Resources\Loans\Schemas;

use App\Models\Account\Holder;
use App\Models\Loan;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class LoanForm
{
    protected static function calculateMonthlyInterest(
        float $principal,
        float $rate,
        ?string $startDate,
        ?string $dueDate,
    ): array {
        $months = 1;

        if ($startDate && $dueDate) {
            $start = \Carbon\Carbon::parse($startDate)->startOfDay();
            $due = \Carbon\Carbon::parse($dueDate)->startOfDay();

            if ($due->greaterThan($start)) {
                $months = max(1, $start->diffInMonths($due));
            }
        }

        $interest = round($principal * ($rate / 100) * $months, 2);

        return [
            'months' => $months,
            'interest' => $interest,
            'total' => round($principal + $interest, 2),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Loan Details')
                    ->description('Track money you borrowed or lent and connect each movement to a holder.')
                    ->icon('heroicon-o-credit-card')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Loan Name')
                            ->placeholder('e.g., Motorcycle Loan, Emergency Borrowing')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('counterparty_name')
                            ->label('Counterparty')
                            ->placeholder('Who you borrowed from or lent to')
                            ->required()
                            ->maxLength(255),

                        Select::make('direction')
                            ->label('Direction')
                            ->options([
                                Loan::DIRECTION_BORROWED => 'Borrowed',
                                Loan::DIRECTION_LENT => 'Lent',
                            ])
                            ->required()
                            ->default(Loan::DIRECTION_BORROWED)
                            ->disabled(fn ($record): bool => $record?->hasBeenDisbursed() ?? false),

                        TextInput::make('principal_amount')
                            ->label('Principal Amount')
                            ->numeric()
                            ->step(0.01)
                            ->required()
                            ->prefix('PHP')
                            ->live(onBlur: true)
                            ->disabled(fn ($record): bool => $record?->hasBeenDisbursed() ?? false),

                        TextInput::make('interest_rate')
                            ->label('Monthly Interest Rate')
                            ->numeric()
                            ->step(0.0001)
                            ->minValue(0)
                            ->suffix('%')
                            ->live()
                            ->helperText('Applied per month to the principal amount.'),

                        DatePicker::make('start_date')
                            ->label('Start Date')
                            ->required()
                            ->default(now())
                            ->live(),

                        DatePicker::make('due_date')
                            ->label('Due Date')
                            ->minDate(fn ($get) => $get('start_date'))
                            ->live(),

                        Select::make('repayment_interval_months')
                            ->label('Repayment Schedule')
                            ->options(Loan::REPAYMENT_INTERVAL_OPTIONS)
                            ->placeholder('No fixed schedule')
                            ->helperText('Examples: monthly, every 3 months, every 6 months.')
                            ->native(false),

                        Select::make('status')
                            ->label('Status')
                            ->options([
                                Loan::STATUS_DRAFT => 'Draft',
                                Loan::STATUS_ACTIVE => 'Active',
                                Loan::STATUS_PAID => 'Paid',
                                Loan::STATUS_CANCELLED => 'Cancelled',
                            ])
                            ->default(Loan::STATUS_DRAFT)
                            ->required()
                            ->disabled(fn ($record): bool => $record?->hasBeenDisbursed() ?? false)
                            ->helperText('Status becomes active after disbursement and paid once the balance reaches zero.'),

                        TextInput::make('current_balance')
                            ->label('Current Balance')
                            ->numeric()
                            ->prefix('PHP')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(fn ($record) => $record?->current_balance ?? 0),

                        Placeholder::make('estimated_interest_amount')
                            ->label('Estimated Interest')
                            ->content(function ($get, $record): string {
                                $principal = (float) ($get('principal_amount') ?: $record?->principal_amount ?: 0);
                                $rate = (float) ($get('interest_rate') ?: $record?->interest_rate ?: 0);
                                $startDate = $get('start_date') ?: optional($record?->start_date)?->toDateString();
                                $dueDate = $get('due_date') ?: optional($record?->due_date)?->toDateString();
                                $calculation = self::calculateMonthlyInterest($principal, $rate, $startDate, $dueDate);

                                return 'PHP '.number_format($calculation['interest'], 2);
                            }),

                        Placeholder::make('interest_duration')
                            ->label('Interest Duration')
                            ->content(function ($get, $record): string {
                                $principal = (float) ($get('principal_amount') ?: $record?->principal_amount ?: 0);
                                $rate = (float) ($get('interest_rate') ?: $record?->interest_rate ?: 0);
                                $startDate = $get('start_date') ?: optional($record?->start_date)?->toDateString();
                                $dueDate = $get('due_date') ?: optional($record?->due_date)?->toDateString();
                                $calculation = self::calculateMonthlyInterest($principal, $rate, $startDate, $dueDate);

                                return $calculation['months'].' month(s)';
                            }),

                        Placeholder::make('total_payable_amount')
                            ->label('Total Payable')
                            ->content(function ($get, $record): string {
                                $principal = (float) ($get('principal_amount') ?: $record?->principal_amount ?: 0);
                                $rate = (float) ($get('interest_rate') ?: $record?->interest_rate ?: 0);
                                $startDate = $get('start_date') ?: optional($record?->start_date)?->toDateString();
                                $dueDate = $get('due_date') ?: optional($record?->due_date)?->toDateString();
                                $calculation = self::calculateMonthlyInterest($principal, $rate, $startDate, $dueDate);

                                return 'PHP '.number_format($calculation['total'], 2);
                            }),

                        Toggle::make('disburse_immediately')
                            ->label('Disburse Immediately')
                            ->live()
                            ->dehydrated(false)
                            ->default(true)
                            ->visible(fn ($record): bool => ! ($record?->hasBeenDisbursed() ?? false)),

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
                            ->required(fn ($get): bool => (bool) $get('disburse_immediately'))
                            ->visible(fn ($record, $get): bool => ! ($record?->hasBeenDisbursed() ?? false) && (bool) $get('disburse_immediately'))
                            ->helperText('Borrowed loans credit this holder. Lent loans debit this holder.'),

                        DateTimePicker::make('disbursement_date')
                            ->label('Disbursement Date')
                            ->default(now())
                            ->dehydrated(false)
                            ->required(fn ($get): bool => (bool) $get('disburse_immediately'))
                            ->visible(fn ($record, $get): bool => ! ($record?->hasBeenDisbursed() ?? false) && (bool) $get('disburse_immediately')),

                        Textarea::make('description')
                            ->label('Description')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
