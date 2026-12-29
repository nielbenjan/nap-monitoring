<?php

namespace App\Filament\Resources\Packages\Pages;

use App\Filament\Resources\Concerns\ArchiveHeaderAction;
use App\Filament\Resources\Packages\PackageResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPackages extends ListRecords
{
    protected static string $resource = PackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ArchiveHeaderAction::make('packages'),
            CreateAction::make()
                ->label('Add package')
                ->icon('heroicon-o-plus')
                ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-plus'))
                ->createAnother(false)
                ->mutateDataUsing(fn (array $data): array => [...$data, 'user_id' => auth()->id()])
                ->modalSubmitActionLabel('Add package')
                ->modalWidth('2xl')
                ->extraModalWindowAttributes(['class' => 'structured-form-modal'])
                ->stickyModalHeader()
                ->stickyModalFooter(),
        ];
    }
}
