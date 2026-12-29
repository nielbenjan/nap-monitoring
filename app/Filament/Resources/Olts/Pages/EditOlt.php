<?php

namespace App\Filament\Resources\Olts\Pages;

use App\Filament\Resources\Concerns\RedirectEditRecordToTableModal;
use App\Filament\Resources\Olts\OltResource;
use Filament\Resources\Pages\EditRecord;

class EditOlt extends EditRecord
{
    use RedirectEditRecordToTableModal;

    protected static string $resource = OltResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return [...$data, 'updated_by' => auth()->id()];
    }
}
