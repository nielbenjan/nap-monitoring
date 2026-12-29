<?php

namespace App\Filament\Resources\Devices\Pages;

use App\Filament\Resources\Concerns\RedirectEditRecordToTableModal;
use App\Filament\Resources\Devices\DeviceResource;
use Filament\Resources\Pages\EditRecord;

class EditDevice extends EditRecord
{
    use RedirectEditRecordToTableModal;

    protected static string $resource = DeviceResource::class;
}
