<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Resources\Concerns\ArchiveHeaderAction;
use App\Filament\Resources\Payments\PaymentResource;
use App\Services\PaymentWriter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ArchiveHeaderAction::make('payments'),
            CreateAction::make()
                ->label('Add payment')
                ->modal()
                ->modalSubmitActionLabel('Add payment')
                ->icon('heroicon-o-plus')
                ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-plus'))
                ->createAnother(false)
                ->using(fn (array $data) => app(PaymentWriter::class)->create($data, auth()->id()))
                ->modalHeading('Add payment')
                ->modalWidth('5xl')
                ->extraModalWindowAttributes(['class' => 'structured-form-modal'])
                ->stickyModalHeader()
                ->stickyModalFooter(),
        ];
    }
}
