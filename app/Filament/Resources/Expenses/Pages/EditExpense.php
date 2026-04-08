<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ExpenseResource;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditExpense extends EditRecord
{
    protected static string $resource = ExpenseResource::class;

    protected ?array $paymentData = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->paymentData = [
            'pay_immediately' => (bool) ($data['pay_immediately'] ?? false),
            'holder_id' => $data['holder_id'] ?? null,
            'paid_at' => $data['paid_at'] ?? null,
        ];

        unset($data['pay_immediately'], $data['paid_at']);

        if (($data['status'] ?? null) === 'paid' && (! $this->record->paymentTransaction()->exists())) {
            $data['status'] = 'pending';
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if (
            ! ($this->paymentData['pay_immediately'] ?? false) ||
            $this->record->status === 'paid' ||
            $this->record->paymentTransaction()->exists()
        ) {
            return;
        }

        $this->record->payWithHolder(
            holderId: (int) $this->paymentData['holder_id'],
            paidAt: $this->paymentData['paid_at'],
        );

        Notification::make()
            ->title('Expense paid')
            ->body('The expense was updated and deducted from the selected holder.')
            ->success()
            ->send();
    }
}
