<?php

namespace App\Filament\Resources\AccountHolders;

use App\Filament\Resources\AccountHolders\Pages\CreateAccountHolder;
use App\Filament\Resources\AccountHolders\Pages\EditAccountHolder;
use App\Filament\Resources\AccountHolders\Pages\ListAccountHolders;
use App\Filament\Resources\AccountHolders\Schemas\AccountHolderForm;
use App\Filament\Resources\AccountHolders\Tables\AccountHoldersTable;
use App\Models\Account\Holder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AccountHolderResource extends Resource
{
    protected static ?string $model = Holder::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wallet';

    protected static ?string $navigationLabel = 'My Account Holders';

    protected static ?string $modelLabel = 'Account Holder';

    protected static ?string $pluralModelLabel = 'Account Holders';

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return AccountHolderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AccountHoldersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccountHolders::route('/'),
            'create' => CreateAccountHolder::route('/create'),
            'edit' => EditAccountHolder::route('/{record}/edit'),
        ];
    }
}
