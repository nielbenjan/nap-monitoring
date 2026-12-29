<?php

namespace App\Filament\Resources\Naps\Pages;

use App\Filament\Resources\Concerns\ArchiveHeaderAction;
use App\Filament\Resources\Naps\NapResource;
use App\Livewire\NapCreateModal;
use App\Livewire\NapImportModal;
use App\Models\Lcp;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ListNaps extends ListRecords
{
    protected static string $resource = NapResource::class;

    public function content(Schema $schema): Schema
    {
        $components = [$this->getTabsContentComponent()];

        if (NapResource::canCreate()) {
            $components[] = Livewire::make(NapImportModal::class);
            $components[] = Livewire::make(NapCreateModal::class);
        }

        $components[] = View::make('filament.resources.naps.pages.grouped-list')
            ->viewData(['lcps' => Lcp::query()->with('olt')->orderBy('lcp_name')->get(['lcp_id', 'olt_id', 'lcp_name', 'address'])]);

        return $schema->components($components);
    }

    protected function getHeaderActions(): array
    {
        return [
            ArchiveHeaderAction::make('naps'),
            Action::make('downloadCsvTemplate')
                ->label('Excel template')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('naps.import-template')),
            Action::make('importNaps')
                ->label('Import Excel / CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->visible(fn (): bool => NapResource::canCreate())
                ->dispatch('open-modal', ['id' => 'nap-import-modal']),
            Action::make('addNap')
                ->label('Add NAP')
                ->visible(fn (): bool => NapResource::canCreate())
                ->icon('heroicon-o-plus')
                ->dispatch('open-modal', ['id' => 'nap-create-modal']),
        ];
    }
}
