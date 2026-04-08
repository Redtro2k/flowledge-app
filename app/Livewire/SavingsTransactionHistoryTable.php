<?php

namespace App\Livewire;

use App\Models\Entries\Saving;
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

class SavingsTransactionHistoryTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public int $savingId;

    public function mount(int $savingId): void
    {
        $this->savingId = $savingId;
        $this->mountInteractsWithTable();
    }

    public function getSavingProperty(): Saving
    {
        return Saving::query()->findOrFail($this->savingId);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->queryStringIdentifier("saving-transaction-history-{$this->savingId}")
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
                        'debit' => 'Deposit',
                        'credit' => 'Withdrawal',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'debit' => 'success',
                        'credit' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('amount')
                    ->label('Amount')
                    ->money('PHP')
                    ->sortable(),
                TextColumn::make('holderPayment.name')
                    ->label('Payment Method')
                    ->placeholder('-'),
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
                        'debit' => 'Deposit',
                        'credit' => 'Withdrawal',
                    ]),
            ])
            ->emptyStateHeading('No transactions yet')
            ->emptyStateDescription('New savings deposits will appear here.');
    }

    protected function getTableQuery(): Builder
    {
        return Transactions::query()
            ->where('transactionable_type', Saving::class)
            ->where('transactionable_id', $this->savingId)
            ->latest('created_at')
            ->latest('id');
    }

    public function render(): View
    {
        return view('livewire.savings-transaction-history-table');
    }
}
