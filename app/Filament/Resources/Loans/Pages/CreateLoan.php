<?php

namespace App\Filament\Resources\Loans\Pages;

use App\Filament\Resources\Loans\LoanResource;
use App\Models\Loan;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateLoan extends CreateRecord
{
    protected static string $resource = LoanResource::class;

    protected ?array $disbursementData = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();
        $data['current_balance'] = 0;
        $data['status'] = Loan::STATUS_DRAFT;

        $this->disbursementData = [
            'disburse_immediately' => (bool) ($data['disburse_immediately'] ?? false),
            'holder_id' => $data['holder_id'] ?? null,
            'disbursement_date' => $data['disbursement_date'] ?? null,
        ];

        unset($data['disburse_immediately'], $data['holder_id'], $data['disbursement_date']);

        return $data;
    }

    protected function afterCreate(): void
    {
        if (! ($this->disbursementData['disburse_immediately'] ?? false)) {
            return;
        }

        $this->record->disburseToHolder(
            holderId: (int) $this->disbursementData['holder_id'],
            disbursedAt: $this->disbursementData['disbursement_date'],
        );

        Notification::make()
            ->title('Loan created and disbursed')
            ->body('The loan was saved and its initial cash movement was posted to the selected holder.')
            ->success()
            ->send();
    }
}
