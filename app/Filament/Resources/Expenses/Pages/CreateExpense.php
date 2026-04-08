<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ExpenseResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateExpense extends CreateRecord
{
    protected static string $resource = ExpenseResource::class;

    protected ?array $paymentData = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        $this->paymentData = [
            'pay_immediately' => (bool) ($data['pay_immediately'] ?? false),
            'holder_id' => $data['holder_id'] ?? null,
            'paid_at' => $data['paid_at'] ?? null,
        ];

        unset($data['pay_immediately'], $data['paid_at']);

        if (($data['status'] ?? null) === 'paid') {
            $data['status'] = 'pending';
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        if (! ($this->paymentData['pay_immediately'] ?? false)) {
            return;
        }

        $this->record->payWithHolder(
            holderId: (int) $this->paymentData['holder_id'],
            paidAt: $this->paymentData['paid_at'],
        );

        Notification::make()
            ->title('Expense created and paid')
            ->body('The expense was saved and deducted from the selected holder.')
            ->success()
            ->send();
    }
}
