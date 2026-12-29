<?php

namespace App\Filament\Resources\Naps\Tables;

use App\Filament\Resources\Naps\Schemas\NapForm;
use App\Models\Nap;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NapsTable
{
    public static function configure(Table $table, ?string $lcpId = null): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_number')->label('#')->rowIndex()->width('5%')->alignStart(),
                TextColumn::make('nap_name')
                    ->label('NAP name')
                    ->width('18%')
                    ->alignStart()
                    ->wrap()
                    ->searchable(),
                TextColumn::make('address')
                    ->width('24%')
                    ->alignStart()
                    ->placeholder("\u{2014}")
                    ->wrap()
                    ->searchable(),
                TextColumn::make('max_subscribers')
                    ->label('Capacity')
                    ->width('11%')
                    ->alignCenter()
                    ->numeric()
                    ->sortable(),
                TextColumn::make('subscribers_count')
                    ->label('Port usage')
                    ->width('23%')
                    ->alignStart()
                    ->extraCellAttributes(['class' => 'nap-port-usage-cell'])
                    ->counts([
                        'subscribers' => fn (Builder $query) => $query
                            ->whereNotNull('nap_port')
                            ->whereNull('port_freed_at')
                            ->where('status', '!=', 'DETACHED'),
                    ])
                    ->formatStateUsing(fn (int|string $state, Nap $record): string => "{$state} / {$record->max_subscribers} used \u{00B7} ".max(0, $record->max_subscribers - (int) $state).' available')
                    ->badge()
                    ->color(fn (int|string $state, Nap $record): string => (int) $state >= $record->max_subscribers ? 'danger' : 'gray'),
                TextColumn::make('status')
                    ->width('10%')
                    ->alignCenter()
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
            ->query(fn (): Builder => Nap::query()
                ->with('lcp')
                ->when($lcpId !== null, fn (Builder $query): Builder => $query->where('lcp_id', $lcpId)))
            ->emptyStateHeading('No NAPs yet')
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'ACTIVE' => 'Active',
                        'INACTIVE' => 'Inactive',
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('viewPortLayout')
                        ->label('View PLC port layout')
                        ->icon('heroicon-o-table-cells')
                        ->tooltip('View PLC port layout')
                        ->modalHeading(fn (Nap $record): string => 'PLC port layout - '.$record->nap_name)
                        ->modalWidth('7xl')
                        ->modalContent(function (Nap $record) {
                            $record->loadMissing('lcp.olt.device');
                            $capacityCount = 16;
                            $ports = [];
                            $outsideCapacityCount = 0;

                            $subscribers = $record->subscribers()
                                ->where(function (Builder $query): void {
                                    $query->where(function (Builder $assigned): void {
                                        $assigned->whereNotNull('nap_port')
                                            ->whereNull('port_freed_at')
                                            ->where('status', '!=', 'DETACHED');
                                    })->orWhere(function (Builder $detached): void {
                                        $detached->where('status', 'DETACHED')
                                            ->whereNotNull('original_port');
                                    });
                                })
                                ->get(['subscriber_id', 'account_no', 'subscriber_name', 'first_name', 'middle_name', 'last_name', 'name_suffix', 'nap_port', 'original_port', 'status']);

                            foreach ($subscribers as $subscriber) {
                                $port = (int) ($subscriber->status === 'DETACHED' ? $subscriber->original_port : $subscriber->nap_port);

                                if ($port < 1 || $port > $capacityCount) {
                                    $outsideCapacityCount++;

                                    continue;
                                }

                                if ($subscriber->status !== 'DETACHED' || ! isset($ports[$port])) {
                                    $ports[$port] = [
                                        'label' => $subscriber->display_name,
                                        'detail' => ($subscriber->account_no ? 'Account '.$subscriber->account_no.' · ' : '').match ($subscriber->status) {
                                            'ACTIVE' => 'Active',
                                            'INACTIVE' => 'Inactive',
                                            'DETACHED' => 'Detached',
                                            'SUSPENDED' => 'Suspended',
                                            default => ucfirst(strtolower($subscriber->status)),
                                        },
                                        'status' => $subscriber->status,
                                    ];
                                }
                            }

                            $lcpLabel = $record->lcp?->lcp_name ?? 'LCP not assigned';
                            $connectionLabel = $lcpLabel.' - LCP port '.$record->lcp_port;
                            if ($record->lcp?->olt?->olt_name) {
                                $connectionLabel .= ' - '.$record->lcp->olt->olt_name;
                            }

                            return view('filament.resources.shared.capacity-port-layout', [
                                'entityType' => 'NAP',
                                'entityName' => 'NAP '.$record->nap_number.' - '.$record->nap_name,
                                'connectionLabel' => $connectionLabel,
                                'capacityLabel' => 'PLC port capacity',
                                'capacityCount' => $capacityCount,
                                'usedCount' => collect($ports)->where('status', '!=', 'DETACHED')->count(),
                                'ports' => $ports,
                                'outsideCapacityCount' => $outsideCapacityCount,
                                'layoutTitle' => 'PLC port map',
                                'portLabel' => 'PLC port',
                            ]);
                        })
                        ->modalSubmitAction(false)
                        ->modalCancelAction(false),
                    ViewAction::make()->icon('heroicon-o-eye'),
                    EditAction::make()
                        ->modal()
                        ->icon('heroicon-o-pencil-square')
                        ->schema(fn (Schema $schema): Schema => NapForm::configure($schema))
                        ->modalWidth('5xl')
                        ->extraModalWindowAttributes(['class' => 'structured-form-modal'])
                        ->stickyModalHeader()
                        ->stickyModalFooter()
                        ->visible(fn (): bool => auth()->user()?->canPerform('naps', 'edit') ?? false)
                        ->mutateDataUsing(fn (array $data): array => [...$data, 'updated_by' => auth()->id()]),
                    Action::make('archive')
                        ->label('Archive NAP')
                        ->icon('heroicon-o-archive-box')
                        ->color('gray')
                        ->visible(fn (): bool => auth()->user()?->canPerform('naps', 'archive') ?? false)
                        ->requiresConfirmation()
                        ->modalDescription('The NAP will be moved to the archive and can be restored later.')
                        ->action(fn (Nap $record) => $record->delete())
                        ->successNotificationTitle('NAP moved to archive.'),
                    Action::make('deactivate')
                        ->label('Deactivate')
                        ->icon('heroicon-o-no-symbol')
                        ->color('gray')
                        ->visible(fn (): bool => auth()->user()?->canPerform('naps', 'edit') ?? false)
                        ->requiresConfirmation()
                        ->action(fn (Nap $record) => $record->update(['status' => 'INACTIVE', 'updated_by' => auth()->id()]))
                        ->visible(fn (Nap $record): bool => $record->status === 'ACTIVE'),
                    Action::make('activate')
                        ->label('Activate')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (): bool => auth()->user()?->canPerform('naps', 'edit') ?? false)
                        ->action(fn (Nap $record) => $record->update(['status' => 'ACTIVE', 'updated_by' => auth()->id()]))
                        ->visible(fn (Nap $record): bool => $record->status === 'INACTIVE'),
                ])
                    ->label('Actions')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->iconButton(),
            ])

            ->recordActionsColumnLabel('Actions')
            ->toolbarActions([])
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(100)
            ->defaultSort('nap_name');
    }
}
