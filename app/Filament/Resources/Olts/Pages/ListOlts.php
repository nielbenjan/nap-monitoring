<?php

namespace App\Filament\Resources\Olts\Pages;

use App\Filament\Resources\Concerns\ArchiveHeaderAction;
use App\Filament\Resources\Olts\OltResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOlts extends ListRecords
{
    protected static string $resource = OltResource::class;

    protected static ?string $breadcrumb = 'Inventory';

    protected static ?string $title = 'OLT Inventory';

    protected function getHeaderActions(): array
    {
        return [
            ArchiveHeaderAction::make('olts'),
            CreateAction::make()
                ->label('Add OLT')
                ->icon('heroicon-o-plus')
                ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-plus'))
                ->modalSubmitActionLabel('Add OLT')
                ->createAnother(false)
                ->mutateDataUsing(fn (array $data): array => [...$data, 'user_id' => auth()->id()])
                ->modalWidth('5xl')
                ->extraModalWindowAttributes(['class' => 'structured-form-modal'])
                ->stickyModalHeader()
                ->stickyModalFooter(),
        ];
    }
}
