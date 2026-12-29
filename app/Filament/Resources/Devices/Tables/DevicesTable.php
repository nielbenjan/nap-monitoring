<?php

namespace App\Filament\Resources\Devices\Tables;

use App\Filament\Resources\Devices\Schemas\DeviceForm;
use App\Models\Device;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DevicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('device_code')
                    ->label('Device code')
                    ->width('13%')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('manufacturer')
                    ->width('12%')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('device_model')
                    ->label('Model')
                    ->width('18%')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('default_total_frames')
                    ->label('Frames')
                    ->width('8%')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('default_slots_per_frame')
                    ->label('Slots / Frame')
                    ->width('10%')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('default_ports_per_slot')
                    ->label('Ports / Slot')
                    ->width('10%')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('slot_numbering')
                    ->label('Slot Numbering')
                    ->width('12%')
                    ->wrap(),
                TextColumn::make('status')
                    ->width('9%')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ACTIVE' => 'success',
                        'INACTIVE' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->emptyStateHeading('No Devices yet')
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'ACTIVE' => 'Active',
                        'INACTIVE' => 'Inactive',
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()->icon('heroicon-o-eye'),
                    EditAction::make()
                        ->modal()
                        ->icon('heroicon-o-pencil-square')
                        ->schema(fn (Schema $schema): Schema => DeviceForm::configure($schema))
                        ->modalWidth('2xl')
                        ->extraModalWindowAttributes(['class' => 'structured-form-modal'])
                        ->stickyModalHeader()
                        ->stickyModalFooter(),
                    Action::make('deactivate')
                        ->label('Deactivate')
                        ->icon('heroicon-o-no-symbol')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->action(fn (Device $record) => $record->update(['status' => 'INACTIVE']))
                        ->visible(fn (Device $record): bool => $record->status === 'ACTIVE'),
                    Action::make('activate')
                        ->label('Activate')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn (Device $record) => $record->update(['status' => 'ACTIVE']))
                        ->visible(fn (Device $record): bool => $record->status === 'INACTIVE'),
                ])
                    ->label('Actions')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->iconButton(),
            ])
            ->recordActionsColumnLabel('Actions')
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(100)
            ->defaultSort('device_code')
            ->stackedOnMobile();
    }
}
