<?php

namespace App\Filament\Resources\Naps\Schemas;

use App\Filament\Resources\Concerns\LiveFormPreview;
use App\Models\Lcp;
use App\Models\Nap;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class NapForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('LCP and port assignment')
                    ->description('Select the parent LCP and assign this NAP to an available port.')
                    ->schema([
                        Select::make('lcp_id')
                            ->label('LCP')
                            ->relationship('lcp', 'lcp_name', fn ($query) => $query->where('status', 'ACTIVE'))
                            ->getOptionLabelFromRecordUsing(function (Lcp $record): string {
                                $oltName = $record->olt?->olt_name;

                                return $oltName
                                    ? "{$record->lcp_name} — {$oltName}"
                                    : $record->lcp_name;
                            })
                            ->searchable(['lcp_name'])
                            ->preload()
                            ->required()
                            ->live(),
                        Hidden::make('max_subscribers')
                            ->default(16)
                            ->dehydrateStateUsing(fn (): int => 16),
                        TextInput::make('nap_number')
                            ->label('NAP number')
                            ->live(debounce: 400)
                            ->hint(fn (Get $get): ?string => self::isUsed($get, 'nap_number') ? 'This NAP number is already used.' : null)
                            ->hintColor('danger')
                            ->helperText(fn (Get $get): string => self::availabilityMessage($get, 'nap_number', 'Enter a NAP number from 1 to 8. '.self::suggestion($get, 'nap_number', 1, 8)))
                            ->required()
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(8)
                            ->rules([
                                fn (Get $get, ?Nap $record) => Rule::unique('naps', 'nap_number')
                                    ->where('lcp_id', $get('lcp_id'))
                                    ->ignore($record?->getKey(), 'nap_id'),
                            ]),
                        TextInput::make('nap_name')
                            ->label('NAP name')
                            ->live(debounce: 300)
                            ->required()
                            ->maxLength(100),
                        TextInput::make('lcp_port')
                            ->label('LCP port')
                            ->live(debounce: 400)
                            ->hint(fn (Get $get): ?string => self::isUsed($get, 'lcp_port') ? 'This LCP port is already used.' : null)
                            ->hintColor('danger')
                            ->helperText(fn (Get $get): string => self::availabilityMessage($get, 'lcp_port', 'LCP port numbers start at 0. '.self::suggestion($get, 'lcp_port', 0, max(0, (Lcp::query()->find($get('lcp_id'))?->max_naps ?? 1) - 1))))
                            ->required()
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(fn (Get $get): int => max(0, (Lcp::query()->find($get('lcp_id'))?->max_naps ?? 1) - 1))
                            ->rules([
                                fn (Get $get, ?Nap $record) => Rule::unique('naps', 'lcp_port')
                                    ->where('lcp_id', $get('lcp_id'))
                                    ->ignore($record?->getKey(), 'nap_id'),
                            ]),
                        Select::make('status')
                            ->options(['ACTIVE' => 'Active', 'INACTIVE' => 'Inactive'])
                            ->default('ACTIVE')
                            ->required(),
                    ])->columns(2),
                Section::make('Map location')
                    ->description('Choose the NAP position on the map.')
                    ->schema([
                        Hidden::make('address')->default(null),
                        ViewField::make('location_picker')
                            ->label('Map location')
                            ->view('filament.forms.components.location-picker')
                            ->viewData(fn (Get $get): array => [
                                'locationPickerAddress' => $get('address'),
                                'locationPickerAddressField' => 'address',
                                'locationPickerLatitude' => $get('latitude'),
                                'locationPickerLongitude' => $get('longitude'),
                            ])
                            ->dehydrated(false)
                            ->columnSpanFull(),
                        Hidden::make('latitude')->rules(['nullable', 'numeric', 'between:-90,90'])->default(null),
                        Hidden::make('longitude')->rules(['nullable', 'numeric', 'between:-180,180'])->default(null),
                    ]),
                LiveFormPreview::make(['lcp_id' => 'LCP', 'nap_name' => 'NAP name', 'nap_number' => 'NAP number', 'lcp_port' => 'LCP port', 'address' => 'Address', 'max_subscribers' => 'Capacity', 'status' => 'Status']),
            ]);
    }

    private static function suggestion(Get $get, string $column, int $start, int $end): string
    {
        $lcpId = $get('lcp_id');
        if (blank($lcpId)) {
            return 'Select an LCP to see available values.';
        }

        $used = Nap::query()->where('lcp_id', $lcpId)->pluck($column)->map(fn ($value): int => (int) $value)->all();
        for ($value = $start; $value <= $end; $value++) {
            if (! in_array($value, $used, true)) {
                return "Suggested available value: {$value}.";
            }
        }

        return 'No values are currently available.';
    }

    private static function availabilityMessage(Get $get, string $column, string $default): string
    {
        $value = $get($column);
        if (blank($value) || blank($get('lcp_id'))) {
            return $default;
        }

        $used = Nap::query()->where('lcp_id', $get('lcp_id'))->where($column, $value)->exists();

        return $default;
    }

    private static function isUsed(Get $get, string $column): bool
    {
        return filled($get($column)) && filled($get('lcp_id'))
            && Nap::query()->where('lcp_id', $get('lcp_id'))->where($column, $get($column))->exists();
    }
}
