<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Resources\Concerns\RedirectEditRecordToTableModal;
use App\Filament\Resources\Payments\PaymentResource;
use App\Services\PaymentWriter;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPayment extends EditRecord
{
    use RedirectEditRecordToTableModal;

    protected static string $resource = PaymentResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(PaymentWriter::class)->update($record, $data, auth()->id());
    }
}
