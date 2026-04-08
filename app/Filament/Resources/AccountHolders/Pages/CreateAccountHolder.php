<?php

namespace App\Filament\Resources\AccountHolders\Pages;

use App\Filament\Resources\AccountHolders\AccountHolderResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateAccountHolder extends CreateRecord
{
    protected static string $resource = AccountHolderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = Auth::id();

        return $data;
    }
}
