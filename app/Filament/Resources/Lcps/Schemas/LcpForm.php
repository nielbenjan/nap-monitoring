<?php

namespace App\Filament\Resources\Lcps\Schemas;

use App\Filament\Resources\Concerns\LiveFormPreview;
use App\Models\Lcp;
use App\Models\Olt;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class LcpForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('OLT and port assignment')
                    ->description('Select the parent OLT and assign this LCP to an available frame, slot, and port.')
                    ->schema([
                        Select::make('olt_id')
                            ->label('OLT')
                            ->options(fn (): array => Olt::query()
                                ->where('status', 'ACTIVE')
                                ->orderBy('olt_name')
                                ->get(['olt_id', 'olt_name', 'olt_ip'])
                                ->mapWithKeys(fn (Olt $record): array => [
                                    $record->olt_id => $record->olt_ip
                                        ? "{$record->olt_name} ({$record->olt_ip})"
                                        : $record->olt_name,
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live(),
                        TextInput::make('frame')
                            ->label('Frame')
                            ->live(debounce: 400)
                            ->helperText(fn (Get $get): string => 'Frame numbers start at 0 and follow the selected OLT capacity. '.self::suggestion($get, 'frame', 0, max(0, min(9, (Olt::query()->find($get('olt_id'))?->total_frames ?? 1) - 1))))
                            ->default(0)
                            ->required()
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(fn (Get $get): int => max(0, min(9, (Olt::query()->find($get('olt_id'))?->total_frames ?? 1) - 1))),
                        TextInput::make('slot')
                            ->label('Slot')
                            ->live(debounce: 400)
                            ->hint(fn (Get $get): ?string => self::isUsed($get, 'slot') ? 'This slot is already used.' : null)
                            ->hintColor('danger')
                            ->helperText(fn (Get $get): string => self::availabilityMessage($get, 'slot', 'Slot numbers start at 1 and follow the selected OLT capacity. '.self::suggestion($get, 'slot', 1, max(1, min(20, (int) (Olt::query()->find($get('olt_id'))?->slots_per_frame ?? 20))), $get('frame'))))
                            ->required()
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(fn (Get $get): int => max(1, min(20, (int) (Olt::query()->find($get('olt_id'))?->slots_per_frame ?? 20)))),
                        TextInput::make('port')
                            ->label('Port')
                            ->live(debounce: 400)
                            ->hint(fn (Get $get): ?string => self::isUsed($get, 'port') ? 'This port is already used.' : null)
                            ->hintColor('danger')
                            ->helperText(fn (Get $get): string => self::availabilityMessage($get, 'port', 'Port numbers start at 0 and follow the selected OLT capacity. '.self::suggestion($get, 'port', 0, max(0, min(15, (Olt::query()->find($get('olt_id'))?->ports_per_slot ?? 1) - 1)), $get('frame'), $get('slot'))))
                            ->required()
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(fn (Get $get): int => max(0, min(15, (Olt::query()->find($get('olt_id'))?->ports_per_slot ?? 1) - 1)))
                            ->rules([
                                fn (Get $get, ?Lcp $record) => Rule::unique('lcps', 'port')
                                    ->where('olt_id', $get('olt_id'))
                                    ->where('frame', $get('frame'))
                                    ->where('slot', $get('slot'))
                                    ->ignore($record?->getKey(), 'lcp_id'),
                            ]),
                        TextInput::make('lcp_name')
                            ->label('LCP name')
                            ->live(debounce: 300)
                            ->required()
                            ->maxLength(100),
                        Select::make('max_naps')
                            ->label('Maximum NAPs')
                            ->required()
                            ->options([4 => '4 NAP ports', 8 => '8 NAP ports'])
                            ->default(8),
                        Select::make('status')
                            ->options(['ACTIVE' => 'Active', 'INACTIVE' => 'Inactive'])
                            ->default('ACTIVE')
                            ->required(),
                    ])->columns(2),
                Section::make('Map location')
                    ->description('Choose the LCP position on the map.')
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
                LiveFormPreview::make(['olt_id' => 'OLT', 'lcp_name' => 'LCP name', 'frame' => 'Frame', 'slot' => 'Slot', 'port' => 'Port', 'max_naps' => 'Maximum NAPs', 'address' => 'Address', 'status' => 'Status']),
            ]);
    }

    private static function suggestion(Get $get, string $column, int $start, int $end, mixed $frame = null, mixed $slot = null): string
    {
        $oltId = $get('olt_id');
        if (blank($oltId)) {
            return 'Select an OLT to see available values.';
        }

        $query = Lcp::query()->where('olt_id', $oltId);
        if ($column === 'port') {
            $query->where('frame', $frame)->where('slot', $slot);
        } elseif ($column === 'slot') {
            $query->where('frame', $frame);
        }
        $used = $query->pluck($column)->map(fn ($value): int => (int) $value)->all();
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
        if (blank($value) || blank($get('olt_id'))) {
            return $default;
        }

        $query = Lcp::query()->where('olt_id', $get('olt_id'))->where($column, $value);
        if ($column === 'slot') {
            $query->where('frame', $get('frame'));
        } else {
            $query->where('frame', $get('frame'))->where('slot', $get('slot'));
        }

        return $default;
    }

    private static function isUsed(Get $get, string $column): bool
    {
        if (blank($get('olt_id')) || blank($get($column))) {
            return false;
        }

        $query = Lcp::query()->where('olt_id', $get('olt_id'))->where($column, $get($column));
        if ($column === 'slot') {
            $query->where('frame', $get('frame'));
        } else {
            $query->where('frame', $get('frame'))->where('slot', $get('slot'));
        }

        return $query->exists();
    }
}
