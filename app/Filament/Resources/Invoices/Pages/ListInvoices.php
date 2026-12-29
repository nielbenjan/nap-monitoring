<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Invoices\Schemas\InvoiceForm;
use App\Services\InvoiceWriter;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newInvoice')
                ->label('Add invoice')
                ->icon('heroicon-o-plus')
                ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-plus'))
                ->schema(InvoiceForm::components())
                ->action(fn (array $data) => app(InvoiceWriter::class)->create($data, auth()->id()))
                ->modalHeading('Create Invoice')
                ->modalSubmitActionLabel('Add invoice')
                ->modalWidth('5xl')
                ->extraModalWindowAttributes(['class' => 'structured-form-modal'])
                ->stickyModalHeader()
                ->stickyModalFooter()
                ->successNotificationTitle('Invoice created.'),
        ];
    }
}
