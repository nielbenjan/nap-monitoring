<?php

namespace App\Filament\Resources\Lcps\Pages;

use App\Filament\Resources\Concerns\ArchiveHeaderAction;
use App\Filament\Resources\Lcps\LcpResource;
use App\Livewire\LcpCreateModal;
use App\Models\Olt;
use App\Services\NetworkCsvImporter;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ListLcps extends ListRecords
{
    protected static string $resource = LcpResource::class;

    public function content(Schema $schema): Schema
    {
        $components = [$this->getTabsContentComponent()];

        if (LcpResource::canCreate()) {
            $components[] = Livewire::make(LcpCreateModal::class);
        }

        $components[] = View::make('filament.resources.lcps.pages.grouped-list')
            ->viewData(['olts' => Olt::query()->orderBy('olt_name')->get(['olt_id', 'olt_name', 'location'])]);

        return $schema->components($components);
    }

    protected function getHeaderActions(): array
    {
        return [
            ArchiveHeaderAction::make('lcps'),
            Action::make('downloadCsvTemplate')
                ->label('Excel template')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('lcps.import-template')),
            Action::make('importCsv')
                ->label('Import Excel / CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->modalDescription('Upload an Excel (.xlsx) or CSV file. Required columns: olt_id, frame, slot, port, lcp_name, max_naps. Optional: address, latitude, longitude, status.')
                ->schema([
                    FileUpload::make('file')
                        ->label('Excel or CSV file')
                        ->required()
                        ->multiple(false)
                        ->storeFiles(false)
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'text/csv', 'text/x-csv', 'application/csv', 'application/x-csv', 'text/comma-separated-values', 'text/x-comma-separated-values', 'text/plain', 'application/vnd.ms-excel'])
                        ->rule('extensions:xlsx,csv')
                        ->maxSize(5120),
                ])
                ->action(function (array $data): void {
                    $file = $data['file'];
                    if (! $file instanceof TemporaryUploadedFile) {
                        throw ValidationException::withMessages(['file' => 'Select a CSV file to import.']);
                    }

                    try {
                        $result = app(NetworkCsvImporter::class)->importLcps($file, (string) auth()->id());
                        $notification = Notification::make()->title("{$result['imported']} LCP records imported");
                        if ($result['errors'] !== []) {
                            $notification->warning()->body('Some rows were skipped: '.implode(' ', $result['errors']));
                        } else {
                            $notification->success();
                        }
                        $notification->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->title('No LCP records imported')->body($exception->errors()['file'][0] ?? 'Check the file and try again.')->danger()->send();
                    } catch (\Throwable $exception) {
                        report($exception);
                        Notification::make()->title('LCP import failed')->body('The database could not save the uploaded rows. No rows were committed.')->danger()->send();
                    }
                })
                ->modalSubmitActionLabel('Import'),
            Action::make('addLcp')
                ->label('Add LCP')
                ->visible(fn (): bool => LcpResource::canCreate())
                ->icon('heroicon-o-plus')
                ->dispatch('open-modal', ['id' => 'lcp-create-modal']),
        ];
    }
}
