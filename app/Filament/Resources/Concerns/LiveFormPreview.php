<?php

namespace App\Filament\Resources\Concerns;

use App\Models\Device;
use App\Models\Invoice;
use App\Models\Lcp;
use App\Models\Olt;
use App\Models\Subscriber;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;

class LiveFormPreview
{
    /** @param array<string, string> $fields */
    public static function make(array $fields): Placeholder
    {
        return Placeholder::make('record_preview')
            ->label('Preview')
            ->content(function (Get $get) use ($fields): HtmlString {
                $items = [];
                foreach ($fields as $field => $label) {
                    $value = $get($field);
                    if (filled($value) && is_string($value) && str_ends_with($field, '_id')) {
                        $value = match ($field) {
                            'olt_id' => Olt::query()->whereKey($value)->value('olt_name') ?? $value,
                            'lcp_id' => Lcp::query()->whereKey($value)->value('lcp_name') ?? $value,
                            'device_id' => Device::query()->whereKey($value)->get(['manufacturer', 'device_model'])
                                ->map(fn (Device $device): string => trim($device->manufacturer.' '.$device->device_model))->first() ?? $value,
                            'subscriber_id' => Subscriber::query()->whereKey($value)->value('subscriber_name') ?? $value,
                            'invoice_id' => Invoice::query()->whereKey($value)->value('invoice_number') ?? $value,
                            default => $value,
                        };
                    }
                    if (is_array($value)) {
                        $value = implode(', ', array_filter($value, 'is_scalar'));
                    }
                    if ($value === null || $value === '' || $value === []) {
                        continue;
                    }
                    $items[] = '<div class="live-record-preview-item"><span>'.e($label).'</span><strong>'.e((string) $value).'</strong></div>';
                }

                if ($items === []) {
                    return new HtmlString('<div class="package-preview-empty"><span class="package-preview-empty-icon" aria-hidden="true">◉</span><p>Fill in the fields above to see a preview.</p></div>');
                }

                return new HtmlString('<div class="package-preview-card"><div class="package-preview-card-heading"><div><span class="package-preview-eyebrow">PREVIEW</span></div></div><div class="live-record-preview-grid">'.implode('', $items).'</div></div>');
            })
            ->extraAttributes(['class' => 'package-preview']);
    }
}
