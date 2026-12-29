<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Resources\Payments\PaymentResource;
use App\Services\PaymentWriter;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePayment extends CreateRecord
{
    protected static string $resource = PaymentResource::class;

    protected static bool $canCreateAnother = false;

    public function mount(): void
    {
        $this->redirect(PaymentResource::getUrl('index', ['action' => 'create']));
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Save Payment');
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(PaymentWriter::class)->create($data, auth()->id());
    }
}
