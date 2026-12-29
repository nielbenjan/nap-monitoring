<?php

namespace App\Filament\Resources\Packages\Pages;

use App\Filament\Resources\Concerns\RedirectEditRecordToTableModal;
use App\Filament\Resources\Packages\PackageResource;
use Filament\Resources\Pages\EditRecord;

class EditPackage extends EditRecord
{
    use RedirectEditRecordToTableModal;

    protected static string $resource = PackageResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return [...$data, 'updated_by' => auth()->id()];
    }
}
