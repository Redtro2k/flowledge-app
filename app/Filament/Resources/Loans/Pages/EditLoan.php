<?php

namespace App\Filament\Resources\Loans\Pages;

use App\Filament\Resources\Loans\LoanResource;
use App\Models\Loan;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditLoan extends EditRecord
{
    protected static string $resource = LoanResource::class;

    protected ?array $disbursementData = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->disbursementData = [
            'disburse_immediately' => (bool) ($data['disburse_immediately'] ?? false),
            'holder_id' => $data['holder_id'] ?? null,
            'disbursement_date' => $data['disbursement_date'] ?? null,
        ];

        unset($data['disburse_immediately'], $data['holder_id'], $data['disbursement_date']);

        if ($this->record->hasBeenDisbursed()) {
            unset($data['status']);
        } else {
            $data['status'] = Loan::STATUS_DRAFT;
            $data['current_balance'] = 0;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if (
            ! ($this->disbursementData['disburse_immediately'] ?? false) ||
            $this->record->hasBeenDisbursed()
        ) {
            return;
        }

        $this->record->disburseToHolder(
            holderId: (int) $this->disbursementData['holder_id'],
            disbursedAt: $this->disbursementData['disbursement_date'],
        );

        Notification::make()
            ->title('Loan disbursed')
            ->body('The updated loan was disbursed and posted to the selected holder.')
            ->success()
            ->send();
    }
}
