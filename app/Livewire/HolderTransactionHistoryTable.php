<?php

namespace App\Livewire;

use App\Models\Account\Holder;
use App\Models\Transactions;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class HolderTransactionHistoryTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public int $holderId;

    public function mount(int $holderId): void
    {
        $this->holderId = $holderId;
        $this->mountInteractsWithTable();
    }

    public function getHolderProperty(): Holder
    {
        return Holder::query()->findOrFail($this->holderId);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->queryStringIdentifier("holder-transaction-history-{$this->holderId}")
            ->paginated([5, 10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('M d, Y h:i A')
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'credit' => 'Deposit',
                        'debit' => 'Withdraw',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'credit' => 'success',
                        'debit' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('amount')
                    ->label('Amount')
                    ->money(fn () => $this->holder->currency)
                    ->sortable(),
                TextColumn::make('balance_after')
                    ->label('Balance')
                    ->money(fn () => $this->holder->currency)
                    ->sortable(),
                TextColumn::make('category')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('description')
                    ->placeholder('-')
                    ->searchable()
                    ->wrap(),
            ])
            ->searchPlaceholder('Search transactions')
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'credit' => 'Deposit',
                        'debit' => 'Withdraw',
                    ]),
            ])
            ->emptyStateHeading('No transactions yet')
            ->emptyStateDescription('New deposits and withdrawals for this holder will appear here.');
    }

    protected function getTableQuery(): Builder
    {
        return Transactions::query()
            ->where('holder_payment_id', $this->holderId)
            ->latest('created_at')
            ->latest('id');
    }

    public function render(): View
    {
        return view('livewire.holder-transaction-history-table');
    }
}
