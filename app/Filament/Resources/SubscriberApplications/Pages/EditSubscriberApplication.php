<?php

namespace App\Filament\Resources\SubscriberApplications\Pages;

use App\Filament\Resources\SubscriberApplications\SubscriberApplicationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSubscriberApplication extends EditRecord
{
    protected static string $resource = SubscriberApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
