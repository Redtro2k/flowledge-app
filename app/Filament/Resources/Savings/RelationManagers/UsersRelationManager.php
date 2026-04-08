<?php

namespace App\Filament\Resources\Savings\RelationManagers;

use App\Models\User;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $recordTitleAttribute = 'name';

    private const ROLE_OWNER = 'owner';

    private const ROLE_CONTRIBUTOR = 'contributor';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable()
                    ->icon('heroicon-o-user'),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable()
                    ->icon('heroicon-o-envelope'),

                TextColumn::make('pivot.role')
                    ->label('Role')
                    ->badge()
                    ->colors([
                        'success' => self::ROLE_OWNER,
                        'primary' => self::ROLE_CONTRIBUTOR,
                    ])
                    ->formatStateUsing(fn (?string $state) => $this->formatRoleLabel($state))
                    ->icon(fn (?string $state) => $this->formatRoleIcon($state)),

                TextColumn::make('pivot_created_at')
                    ->label('Added')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Role')
                    ->options(self::roleOptions())
                    ->query(fn (Builder $query, array $data = []) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, string $value) => $query->wherePivot('role', $value)
                    )),
            ])
            ->headerActions([
                AttachAction::make()
                    ->recordSelect(
                        fn (Select $select) => $select->options($this->availableUserOptions())
                    )
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Select::make('role')
                            ->label('Role')
                            ->options(self::roleOptions())
                            ->default(self::ROLE_CONTRIBUTOR)
                            ->required(),
                    ])
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                DetachAction::make(),
            ])
            ->groupedBulkActions([
                DetachBulkAction::make(),
            ])
            ->defaultSort('pivot_created_at', 'desc');
    }

    private static function roleOptions(): array
    {
        return [
            self::ROLE_OWNER => 'Owner',
            self::ROLE_CONTRIBUTOR => 'Contributor',
        ];
    }

    private function availableUserOptions(): array
    {
        return User::whereDoesntHave('savings', function (Builder $query) {
            $query->where('savings.id', $this->getOwnerRecord()->id);
        })
            ->where('id', '!=', $this->getOwnerRecord()->owner_id)
            ->pluck('name', 'id')
            ->toArray();
    }

    private function formatRoleLabel(?string $state): string
    {
        return match ($state) {
            self::ROLE_OWNER => 'Owner',
            self::ROLE_CONTRIBUTOR => 'Contributor',
            default => $state ? ucfirst($state) : 'Unknown',
        };
    }

    private function formatRoleIcon(?string $state): ?string
    {
        return match ($state) {
            self::ROLE_OWNER => 'heroicon-s-star',
            self::ROLE_CONTRIBUTOR => 'heroicon-o-users',
            default => null,
        };
    }
}
