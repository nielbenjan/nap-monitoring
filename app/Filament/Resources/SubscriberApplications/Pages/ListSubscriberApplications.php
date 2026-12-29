<?php

namespace App\Filament\Resources\SubscriberApplications\Pages;

use App\Filament\Resources\SubscriberApplications\Schemas\SubscriberApplicationForm;
use App\Filament\Resources\SubscriberApplications\SubscriberApplicationResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSubscriberApplications extends ListRecords
{
    protected static string $resource = SubscriberApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add application')
                ->icon('heroicon-o-plus')
                ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-plus'))
                ->modalHeading('Create subscriber application')
                ->modalWidth('5xl')
                ->extraModalWindowAttributes(['class' => 'structured-form-modal subscriber-application-modal'])
                ->stickyModalHeader()
                ->stickyModalFooter()
                ->modalSubmitActionLabel('Add application')
                ->createAnother(false)
                ->modalCancelActionLabel('Cancel')
                ->successNotificationTitle('Subscriber application created')
                ->mutateDataUsing(fn (array $data): array => SubscriberApplicationForm::createData($data)),
        ];
    }
}
