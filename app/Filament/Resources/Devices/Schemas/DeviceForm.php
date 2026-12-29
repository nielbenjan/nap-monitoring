<?php

namespace App\Filament\Resources\Devices\Schemas;

use App\Filament\Resources\Concerns\LiveFormPreview;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeviceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Device details')
                    ->description('Identify the equipment model and its current availability.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('device_code')
                                ->label('Device Code')
                                ->live(debounce: 300)
                                ->required()
                                ->maxLength(50),
                            TextInput::make('manufacturer')
                                ->label('Manufacturer')
                                ->live(debounce: 300)
                                ->required()
                                ->default('Huawei')
                                ->maxLength(100),
                            TextInput::make('device_model')
                                ->label('Device Model')
                                ->live(debounce: 300)
                                ->required()
                                ->maxLength(100),
                            Textarea::make('description')
                                ->label('Description')
                                ->default(null)
                                ->columnSpanFull(),
                        ]),
                    ]),
                Section::make('Default capacity')
                    ->description('Set the default frame and port capacity for devices of this model.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('default_total_frames')
                                ->label('Default Frames')
                                ->required()
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(10)
                                ->default(1),
                            TextInput::make('default_slots_per_frame')
                                ->label('Default Slots / Frame')
                                ->required()
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(20),
                            TextInput::make('default_ports_per_slot')
                                ->label('Default Ports / Slot')
                                ->required()
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(32)
                                ->default(16),
                            Select::make('slot_numbering')
                                ->label('Slot Numbering')
                                ->options(['one-based' => 'Starts at 1'])
                                ->required()
                                ->default('one-based'),
                            Select::make('status')
                                ->options([
                                    'ACTIVE' => 'Active',
                                    'INACTIVE' => 'Inactive',
                                ])
                                ->default('ACTIVE')
                                ->required(),
                        ]),
                    ]),
                LiveFormPreview::make(['device_code' => 'Device code', 'manufacturer' => 'Manufacturer', 'device_model' => 'Model', 'default_total_frames' => 'Frames', 'default_slots_per_frame' => 'Slots per frame', 'default_ports_per_slot' => 'Ports per slot', 'status' => 'Status']),
            ]);
    }
}
