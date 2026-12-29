<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Concerns\RedirectEditRecordToTableModal;
use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Resources\Pages\EditRecord;

class EditInvoice extends EditRecord
{
    use RedirectEditRecordToTableModal;

    protected static string $resource = InvoiceResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['updated_by'] = auth()->id();

        return $data;
    }
}
