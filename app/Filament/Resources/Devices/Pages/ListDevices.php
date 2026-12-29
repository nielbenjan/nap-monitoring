<?php

namespace App\Filament\Resources\Devices\Pages;

use App\Filament\Resources\Concerns\ArchiveHeaderAction;
use App\Filament\Resources\Devices\DeviceResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDevices extends ListRecords
{
    protected static string $resource = DeviceResource::class;

    protected static ?string $breadcrumb = 'List';

    protected static ?string $title = 'Devices';

    protected function getHeaderActions(): array
    {
        return [
            ArchiveHeaderAction::make(),
            CreateAction::make()
                ->label('Add device')
                ->icon('heroicon-o-plus')
                ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-plus'))
                ->createAnother(false)
                ->modalSubmitActionLabel('Add device')
                ->modalWidth('2xl')
                ->extraModalWindowAttributes(['class' => 'structured-form-modal'])
                ->stickyModalHeader()
                ->stickyModalFooter(),
        ];
    }
}
