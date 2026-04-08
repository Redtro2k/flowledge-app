<?php

namespace App\Filament\Resources\AccountHolders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transactions';

    protected static ?string $recordTitleAttribute = 'description';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->latest('created_at'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'credit' => 'Deposit',
                        'debit' => 'Withdraw',
                        default => ucfirst($state),
                    })
                    ->colors([
                        'success' => 'credit',
                        'danger' => 'debit',
                    ])
                    ->searchable(),
                TextColumn::make('amount')
                    ->money(fn ($record) => $this->getOwnerRecord()->currency)
                    ->sortable(),
                TextColumn::make('balance_after')
                    ->label('Balance After')
                    ->money(fn ($record) => $this->getOwnerRecord()->currency)
                    ->sortable(),
                TextColumn::make('category')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('description')
                    ->searchable()
                    ->wrap(),
            ])
            ->filters([
                //
            ])
            ->recordActions([]);
    }
}
