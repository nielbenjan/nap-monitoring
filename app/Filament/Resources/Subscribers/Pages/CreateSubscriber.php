<?php

namespace App\Filament\Resources\Subscribers\Pages;

use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Models\Subscriber;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Carbon;

class CreateSubscriber extends CreateRecord
{
    protected static string $resource = SubscriberResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['subscriber_name'] = Subscriber::formatStructuredName($data);

        if (blank($data['next_billing_date'] ?? null) && filled($data['subscription_start_date'] ?? null)) {
            $billingIntervalMonths = match ($data['billing_frequency'] ?? 'monthly') {
                'quarterly' => 3,
                'semi_annual' => 6,
                'annual' => 12,
                default => 1,
            };
            $data['next_billing_date'] = Carbon::parse($data['subscription_start_date'])
                ->addMonthsNoOverflow($billingIntervalMonths)
                ->toDateString();
        }

        return $data;
    }
}
