<?php

namespace App\Filament\Resources\Lcps\Tables;

use App\Filament\Resources\Lcps\Schemas\LcpForm;
use App\Models\Lcp;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LcpsTable
{
    public static function configure(Table $table, ?string $oltId = null): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_number')->label('#')->rowIndex()->width('5%')->alignStart(),
                TextColumn::make('lcp_name')
                    ->label('LCP name')
                    ->width('20%')
                    ->alignStart()
                    ->wrap()
                    ->searchable(),
                TextColumn::make('frame')
                    ->label('Frame')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('slot')
                    ->label('Slot')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('port')
                    ->label('OLT port (0-based)')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('address')
                    ->width('37%')
                    ->alignStart()
                    ->placeholder("\u{2014}")
                    ->wrap()
                    ->searchable(),
                TextColumn::make('max_naps')
                    ->label('Maximum NAPs')
                    ->width('16%')
                    ->alignCenter()
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->width('13%')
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
            ->query(fn (): Builder => Lcp::query()
                ->with('olt')
                ->when($oltId !== null, fn (Builder $query): Builder => $query->where('olt_id', $oltId)))
            ->emptyStateHeading('No LCPs yet')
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
                        ->label('View NAP port layout')
                        ->icon('heroicon-o-table-cells')
                        ->tooltip('View NAP port layout')
                        ->modalHeading(fn (Lcp $record): string => 'NAP port layout - '.$record->lcp_name)
                        ->modalWidth('7xl')
                        ->modalContent(function (Lcp $record) {
                            $record->loadMissing('olt.device');
                            $capacityCount = max(0, min(8, (int) $record->max_naps));
                            $ports = [];
                            $outsideCapacityCount = 0;

                            $naps = $record->naps()
                                ->withCount(['subscribers as active_subscribers_count' => fn ($query) => $query
                                    ->whereNotNull('nap_port')
                                    ->whereNull('port_freed_at')
                                    ->where('status', '!=', 'DETACHED')])
                                ->get(['nap_id', 'lcp_id', 'nap_number', 'nap_name', 'lcp_port', 'max_subscribers']);

                            foreach ($naps as $nap) {
                                $port = (int) $nap->lcp_port;

                                if ($port < 0 || $port >= $capacityCount) {
                                    $outsideCapacityCount++;

                                    continue;
                                }

                                $ports[$port] = [
                                    'label' => 'NAP '.$nap->nap_number.' - '.$nap->nap_name,
                                    'detail' => $nap->active_subscribers_count.' of '.$nap->max_subscribers.' subscriber ports used',
                                ];
                            }

                            return view('filament.resources.shared.capacity-port-layout', [
                                'entityType' => 'LCP',
                                'entityName' => $record->lcp_name,
                                'connectionLabel' => ($record->olt?->olt_name ?? 'OLT not assigned').' - Frame '.$record->frame.', Slot '.$record->slot.', Port '.$record->port,
                                'capacityLabel' => 'NAP port capacity',
                                'capacityCount' => $capacityCount,
                                'usedCount' => count($ports),
                                'ports' => $ports,
                                'outsideCapacityCount' => $outsideCapacityCount,
                                'layoutTitle' => 'NAP port map',
                                'portLabel' => 'Port',
                            ]);
                        })
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close'),
                    ViewAction::make()->icon('heroicon-o-eye'),
                    EditAction::make()
                        ->modal()
                        ->icon('heroicon-o-pencil-square')
                        ->schema(fn (Schema $schema): Schema => LcpForm::configure($schema))
                        ->modalWidth('5xl')
                        ->extraModalWindowAttributes(['class' => 'structured-form-modal'])
                        ->stickyModalHeader()
                        ->stickyModalFooter()
                        ->visible(fn (): bool => auth()->user()?->canPerform('lcps', 'edit') ?? false)
                        ->mutateDataUsing(fn (array $data): array => [...$data, 'updated_by' => auth()->id()]),
                    Action::make('archive')
                        ->label('Archive LCP')
                        ->icon('heroicon-o-archive-box')
                        ->color('gray')
                        ->visible(fn (): bool => auth()->user()?->canPerform('lcps', 'archive') ?? false)
                        ->requiresConfirmation()
                        ->modalDescription('The LCP will be moved to the archive and can be restored later.')
                        ->action(fn (Lcp $record) => $record->delete())
                        ->successNotificationTitle('LCP moved to archive.'),
                    Action::make('deactivate')
                        ->label('Deactivate')
                        ->icon('heroicon-o-no-symbol')
                        ->color('gray')
                        ->visible(fn (): bool => auth()->user()?->canPerform('lcps', 'edit') ?? false)
                        ->requiresConfirmation()
                        ->action(fn (Lcp $record) => $record->update(['status' => 'INACTIVE', 'updated_by' => auth()->id()]))
                        ->visible(fn (Lcp $record): bool => $record->status === 'ACTIVE'),
                    Action::make('activate')
                        ->label('Activate')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (): bool => auth()->user()?->canPerform('lcps', 'edit') ?? false)
                        ->action(fn (Lcp $record) => $record->update(['status' => 'ACTIVE', 'updated_by' => auth()->id()]))
                        ->visible(fn (Lcp $record): bool => $record->status === 'INACTIVE'),
                ])
                    ->label('Actions')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->iconButton(),
            ])
            ->recordActionsColumnLabel('Actions')
            ->toolbarActions([])
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(100)
            ->defaultSort('lcp_name');
    }

    private static function groupDescription(Lcp $record): HtmlString
    {
        $location = e(filled($record->olt?->location) ? $record->olt->location : '—');

        return new HtmlString(
            '<span class="lcp-olt-group-summary">'.$location.'</span>',
        );
    }
}
