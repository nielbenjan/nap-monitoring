<?php

namespace App\Filament\Resources\Subscribers\Schemas;

use App\Models\Modem;
use App\Models\Nap;
use App\Models\Package;
use App\Models\Subscriber;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

class SubscriberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Service assignment')
                    ->description('Assign the subscriber to an active NAP and configure their connection details.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('account_no')
                                ->label('Account Number')
                                ->helperText('Optional. If entered, this 6-digit account number must be unique.')
                                ->minLength(6)
                                ->maxLength(6)
                                ->rule('regex:/^[0-9]+$/')
                                ->rules([fn (?Subscriber $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                    if (filled($value) && Subscriber::withTrashed()->where('account_no', $value)
                                        ->when($record?->exists, fn ($query) => $query->where('subscriber_id', '!=', $record->getKey()))
                                        ->exists()) {
                                        $fail('This account number is already assigned to another subscriber.');
                                    }
                                }])
                                ->prefixIcon(Heroicon::OutlinedIdentification)
                                ->extraInputAttributes([
                                    'inputmode' => 'numeric',
                                    'pattern' => '[0-9]*',
                                    'onbeforeinput' => 'if (event.data && /[^0-9]/.test(event.data)) event.preventDefault()',
                                    'onkeydown' => 'if (event.key.length === 1 && !/[0-9]/.test(event.key) && !event.ctrlKey && !event.metaKey) event.preventDefault()',
                                    'oninput' => 'this.value = this.value.replace(/[^0-9]/g, "").slice(0, 6)',
                                ])
                                ->default(null),
                            TextInput::make('green_tag')
                                ->label('Green Tag')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->prefixIcon(Heroicon::OutlinedTag)
                                ->helperText('Optional. Enter a numeric tag for tracking purposes.')
                                ->default(null),
                            TextInput::make('serial_no')
                                ->label('Serial Number')
                                ->maxLength(50)
                                ->prefixIcon(Heroicon::OutlinedCpuChip)
                                ->helperText('ONT/ONU serial number')
                                ->default(null),
                            DatePicker::make('activation_date')
                                ->label('Activation Date')
                                ->prefixIcon(Heroicon::OutlinedCalendarDays)
                                ->default(now()),
                            Select::make('nap_id')
                                ->label('NAP Location')
                                ->relationship('nap', 'nap_name', fn ($query) => $query->where('status', 'ACTIVE'))
                                ->getOptionLabelFromRecordUsing(fn (Nap $record): string => "{$record->nap_name} (NAP {$record->nap_number})")
                                ->searchable(['nap_name'])
                                ->preload()
                                ->required()
                                ->prefixIcon(Heroicon::OutlinedMapPin)
                                ->live()
                                ->afterStateUpdated(fn (Set $set): mixed => $set('nap_port', null))
                                ->columnSpanFull(),
                            TextInput::make('nap_port')
                                ->label('PLC Port')
                                ->live(debounce: 400)
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(16)
                                ->helperText(function (Get $get, ?Subscriber $record): string {
                                    $base = 'PLC ports are numbered 1 through 16. Leave blank to assign the next available port.';
                                    $value = $get('nap_port');
                                    $nap = filled($get('nap_id')) ? Nap::query()->find($get('nap_id')) : null;
                                    if (blank($value) || ! $nap) {
                                        return $base;
                                    }

                                    $occupied = $nap->subscribers()
                                        ->where('nap_port', $value)
                                        ->whereNull('port_freed_at')
                                        ->where('status', '!=', 'DETACHED')
                                        ->when($record?->exists, fn ($query) => $query->where('subscriber_id', '!=', $record->getKey()))
                                        ->exists();

                                    return $occupied
                                        ? 'Warning: this port is already assigned to another subscriber. '.$base
                                        : $base;
                                })
                                ->prefixIcon(Heroicon::OutlinedWifi)
                                ->rules([
                                    fn (Get $get, ?Subscriber $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                                        if (blank($value)) {
                                            return;
                                        }

                                        $nap = Nap::query()->find($get('nap_id'));
                                        if (! $nap) {
                                            $fail('Select a NAP before assigning a port.');

                                            return;
                                        }

                                        if ((int) $value < 1 || (int) $value > 16) {
                                            $fail('PLC ports are numbered 1 through 16.');

                                            return;
                                        }

                                        $occupied = $nap->subscribers()
                                            ->where('nap_port', $value)
                                            ->whereNull('port_freed_at')
                                            ->where('status', '!=', 'DETACHED')
                                            ->when($record?->exists, fn ($query) => $query->where('subscriber_id', '!=', $record->getKey()))
                                            ->exists();

                                        if ($occupied) {
                                            $fail('That port is already assigned to another subscriber.');
                                        }
                                    },
                                ])
                                ->default(null),
                        ]),
                    ]),
                Section::make('Personal details')
                    ->description('Enter the subscriber’s name and contact information.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('first_name')
                                ->label('First name')
                                ->required()
                                ->maxLength(32),
                            TextInput::make('middle_name')
                                ->label('Middle name')
                                ->maxLength(32),
                            TextInput::make('last_name')
                                ->label('Last name')
                                ->required()
                                ->maxLength(32),
                            Select::make('name_suffix')
                                ->label('Name suffix')
                                ->options(config('name_suffixes'))
                                ->placeholder('None')
                                ->native(false),
                            TextInput::make('subscriber_phone')
                                ->label('Phone Number')
                                ->tel()
                                ->maxLength(11)
                                ->rule('regex:/^[0-9]{1,11}$/')
                                ->prefixIcon(Heroicon::OutlinedPhone)
                                ->helperText('Philippine mobile number (e.g., 09171234567)')
                                ->extraInputAttributes([
                                    'inputmode' => 'numeric',
                                    'pattern' => '[0-9]*',
                                    'onbeforeinput' => 'if (event.data && /[^0-9]/.test(event.data)) event.preventDefault()',
                                    'onkeydown' => 'if (event.key.length === 1 && !/[0-9]/.test(event.key) && !event.ctrlKey && !event.metaKey) event.preventDefault()',
                                    'oninput' => 'this.value = this.value.replace(/[^0-9]/g, "").slice(0, 11)',
                                ])
                                ->default(null),
                            TextInput::make('subscriber_email')
                                ->label('Email Address')
                                ->email()
                                ->maxLength(100)
                                ->prefixIcon(Heroicon::OutlinedEnvelope)
                                ->default(null),
                        ]),
                    ]),
                Section::make('Internet service')
                    ->description('Assign modems and compatible internet packages to this subscriber.')
                    ->schema([
                        Repeater::make('services')
                            ->label('Internet Package')
                            ->schema([
                                Select::make('modem_id')
                                    ->label('Modem ID / serial / MAC address')
                                    ->options(function (): array {
                                        $modems = Modem::query()
                                            ->where('status', 'Available')
                                            ->whereDoesntHave('assignments', fn ($query) => $query
                                                ->whereNull('released_at')
                                                ->whereHas('subscriber'))
                                            ->orderBy('serial_number')
                                            ->get();

                                        return $modems->mapWithKeys(fn (Modem $modem): array => [
                                            $modem->getKey() => "{$modem->getKey()} · {$modem->serial_number} · {$modem->mac_address} · {$modem->model} · {$modem->status}",
                                        ])->all();
                                    })
                                    ->getOptionLabelUsing(function (mixed $value): ?string {
                                        if (blank($value)) {
                                            return null;
                                        }

                                        $modem = Modem::query()->find($value);

                                        return $modem
                                            ? "{$modem->getKey()} · {$modem->serial_number} · {$modem->mac_address} · {$modem->model} · Currently assigned"
                                            : null;
                                    })
                                    ->searchable()
                                    ->live()
                                    ->hint(fn (Get $get): ?string => self::hasDuplicateModem($get)
                                        ? 'This modem is already selected for another package. Choose a different modem.'
                                        : null)
                                    ->hintColor(fn (Get $get): string => self::hasDuplicateModem($get) ? 'danger' : 'gray')
                                    ->rules([
                                        fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                            if (filled($value) && self::hasDuplicateModem($get)) {
                                                $fail('This modem is already selected for another package. Choose a different modem.');
                                            }
                                        },
                                    ])
                                    ->afterStateUpdated(fn (Set $set): mixed => $set('package_id', null))
                                    ->default(null),
                                Select::make('package_id')
                                    ->label('Compatible package')
                                    ->options(function (Get $get): array {
                                        $modemId = $get('modem_id');
                                        if (blank($modemId)) {
                                            return [];
                                        }

                                        $modem = Modem::query()->with('packages')->find($modemId);
                                        if (! $modem) {
                                            return [];
                                        }

                                        return $modem->packages
                                            ->where('status', true)
                                            ->sortBy('name')
                                            ->mapWithKeys(fn (Package $package): array => [
                                                $package->getKey() => "{$package->name} · {$package->speed}",
                                            ])
                                            ->all();
                                    })
                                    ->getOptionLabelUsing(function (mixed $value): ?string {
                                        if (blank($value)) {
                                            return null;
                                        }

                                        $package = Package::query()->find($value);

                                        return $package ? "{$package->name} · {$package->speed}" : null;
                                    })
                                    ->searchable()
                                    ->disabled(fn (Get $get): bool => blank($get('modem_id')) || ! Modem::query()
                                        ->where('status', 'Available')
                                        ->whereDoesntHave('assignments', fn ($query) => $query
                                            ->whereNull('released_at')
                                            ->whereHas('subscriber'))
                                        ->exists())
                                    ->dehydrated()
                                    ->required(fn (Get $get): bool => filled($get('modem_id')))
                                    ->helperText('Select an available modem. Packages are limited to those configured for the selected modem.'),
                            ])
                            ->columns(1)
                            ->defaultItems(1)
                            ->minItems(0)
                            ->maxItems(25)
                            ->addActionLabel('Add another modem and package')
                            ->addAction(fn (Action $action): Action => $action->icon('heroicon-o-plus'))
                            ->columnSpanFull()
                            ->afterStateHydrated(function (Repeater $component, ?Subscriber $record): void {
                                if (! $record?->exists) {
                                    return;
                                }

                                $services = $record->packageAssignments()
                                    ->with('package')
                                    ->get()
                                    ->map(fn ($assignment): array => [
                                        'modem_id' => $assignment->modem_id,
                                        'package_id' => $assignment->package_id,
                                    ])
                                    ->all();

                                if ($services === [] && ($record->package_id || $record->modem_id)) {
                                    $services[] = [
                                        'modem_id' => $record->modem_id,
                                        'package_id' => $record->package_id,
                                    ];
                                }

                                $assignedModemIds = collect($services)->pluck('modem_id')->filter()->all();
                                foreach ($record->modemAssignments()->whereNull('released_at')->pluck('modem_id') as $modemId) {
                                    if (! in_array($modemId, $assignedModemIds, true)) {
                                        $services[] = ['modem_id' => $modemId, 'package_id' => null];
                                    }
                                }

                                $component->state($services);
                            }),
                    ]),
                Section::make('Address and location')
                    ->description('Enter the service address and pinpoint it on the map.')
                    ->schema([
                        Grid::make(2)->schema([
                            Textarea::make('subscriber_address')
                                ->label('Address')
                                ->required()
                                ->maxLength(255)
                                ->placeholder('House/Unit No., Street, Barangay, City/Municipality, Province')
                                ->columnSpanFull(),
                            ViewField::make('location_picker')
                                ->label('Map location')
                                ->view('filament.forms.components.location-picker')
                                ->viewData(fn (Get $get): array => [
                                    'locationPickerAddress' => $get('subscriber_address'),
                                    'locationPickerAddressField' => 'subscriber_address',
                                    'locationPickerLatitude' => $get('latitude'),
                                    'locationPickerLongitude' => $get('longitude'),
                                ])
                                ->dehydrated(false)
                                ->columnSpanFull(),
                            Select::make('region')
                                ->label('Region')
                                ->placeholder('Select a region')
                                ->options(array_combine(array_keys(config('ph_locations')), array_keys(config('ph_locations'))))
                                ->required()
                                ->live()
                                ->afterStateUpdated(fn (Set $set): mixed => $set('province', null)),
                            Select::make('province')
                                ->label('Province')
                                ->options(fn (Get $get): array => collect(config('ph_locations.'.$get('region'), []))
                                    ->mapWithKeys(fn (string $province): array => [$province => $province])
                                    ->all())
                                ->required(fn (Get $get): bool => filled($get('region')) && $get('region') !== 'National Capital Region (NCR)')
                                ->disabled(fn (Get $get): bool => blank($get('region')) || config('ph_locations.'.$get('region'), []) === [])
                                ->placeholder(fn (Get $get): string => $get('region') === 'National Capital Region (NCR)' ? 'No province for this region' : 'Select a province'),
                            Hidden::make('latitude')->rules(['nullable', 'numeric', 'between:-90,90'])->default(null),
                            Hidden::make('longitude')->rules(['nullable', 'numeric', 'between:-180,180'])->default(null),
                        ]),
                    ]),
                Section::make('Connection and billing')
                    ->description('Set the connection status and automatic billing schedule.')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('status')
                                ->label('Connection status')
                                ->options([
                                    'ACTIVE' => 'Active',
                                    'INACTIVE' => 'Inactive',
                                    'SUSPENDED' => 'Suspended',
                                    'DETACHED' => 'Detached',
                                ])
                                ->helperText('Set an unpaid subscriber to Inactive. Reactivate the service after payment is confirmed.')
                                ->default('ACTIVE')
                                ->required(),
                            DatePicker::make('subscription_start_date')
                                ->label('Subscription start date')
                                ->default(now())
                                ->live()
                                ->afterStateUpdated(fn (Get $get, Set $set): mixed => self::updateNextBillingDate($get, $set))
                                ->helperText('Used to calculate the first automatic invoice cycle.'),
                            Select::make('billing_frequency')
                                ->label('Billing frequency')
                                ->options([
                                    'monthly' => 'Monthly',
                                    'quarterly' => 'Quarterly',
                                    'semi_annual' => 'Semi-annual',
                                    'annual' => 'Annual',
                                ])
                                ->default('monthly')
                                ->live()
                                ->afterStateUpdated(fn (Get $get, Set $set): mixed => self::updateNextBillingDate($get, $set))
                                ->required(),
                            DatePicker::make('next_billing_date')
                                ->label('Next billing date')
                                ->helperText('The scheduled date used by automatic invoice generation.'),
                            Toggle::make('auto_invoice')
                                ->label('Generate invoices automatically')
                                ->default(true)
                                ->helperText('Invoices are generated on the next billing date and are due 7 days after generation.'),
                        ]),
                    ]),
            ]);
    }

    private static function hasDuplicateModem(Get $get): bool
    {
        $modemId = $get('modem_id');
        if (blank($modemId)) {
            return false;
        }

        $services = collect($get('../') ?? []);

        return $services
            ->filter(fn (array $service): bool => (string) ($service['modem_id'] ?? '') === (string) $modemId)
            ->count() > 1;
    }

    private static function updateNextBillingDate(Get $get, Set $set): void
    {
        $startDate = $get('subscription_start_date');

        if (blank($startDate)) {
            $set('next_billing_date', null);

            return;
        }

        $intervalMonths = match ($get('billing_frequency')) {
            'quarterly' => 3,
            'semi_annual' => 6,
            'annual' => 12,
            default => 1,
        };

        $set('next_billing_date', Carbon::parse($startDate)->addMonthsNoOverflow($intervalMonths)->toDateString());
    }
}
