<?php

namespace App\Filament\Resources\Modems\Pages;

use App\Filament\Resources\Concerns\ArchiveHeaderAction;
use App\Filament\Resources\Modems\ModemInventoryWriter;
use App\Filament\Resources\Modems\ModemResource;
use App\Filament\Resources\Modems\Schemas\ModemForm;
use App\Filament\Widgets\ModemInventoryOverview;
use App\Services\NetworkCsvImporter;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

class ListModems extends ListRecords
{
    protected static string $resource = ModemResource::class;

    protected function getHeaderWidgets(): array
    {
        return [ModemInventoryOverview::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    protected function getHeaderActions(): array
    {
        return [
            ArchiveHeaderAction::make('modems'),
            Action::make('downloadModemTemplate')
                ->label('Excel template')
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (): bool => auth()->user()?->canPerform('modems', 'create') ?? false)
                ->url(fn (): string => route('modems.import-template')),
            Action::make('importModems')
                ->label('Import Excel / CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->visible(fn (): bool => auth()->user()?->canPerform('modems', 'create') ?? false)
                ->modalWidth('2xl')
                ->extraModalWindowAttributes(['class' => 'modem-inventory-import-modal'])
                ->modalDescription('Upload the modem template as .xlsx or .csv. Required: serial_number, model, and package_names. Separate compatible package names with |. Status defaults to Available; available modems need at least one active package.')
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
                    $file = $data['file'] ?? null;
                    if (! $file instanceof TemporaryUploadedFile) {
                        throw ValidationException::withMessages(['file' => 'Select an Excel or CSV file to import.']);
                    }

                    try {
                        $result = app(NetworkCsvImporter::class)->importModems($file);
                        $notification = Notification::make()->title("{$result['imported']} modem records imported");
                        if ($result['errors'] !== []) {
                            $notification->warning()->body('Some rows were skipped: '.implode(' ', $result['errors']));
                        } else {
                            $notification->success();
                        }
                        $notification->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->title('No modem records imported')->body($exception->errors()['file'][0] ?? 'Check the file and try again.')->danger()->send();
                    } catch (Throwable $exception) {
                        report($exception);
                        Notification::make()->title('Modem import failed')->body('The database could not save the uploaded rows. No rows were committed.')->danger()->send();
                    }
                })
                ->modalSubmitActionLabel('Import'),
            Action::make('addModem')
                ->label('Add Modem')
                ->icon('heroicon-o-plus')
                ->visible(fn (): bool => auth()->user()?->canPerform('modems', 'create') ?? false)
                ->modalHeading('Add modem to inventory')
                ->modalDescription('Enter the modem details and select its compatible packages.')
                ->modalWidth('4xl')
                ->extraModalWindowAttributes(['class' => 'structured-form-modal'])
                ->stickyModalHeader()
                ->stickyModalFooter()
                ->schema(fn (Schema $schema): Schema => ModemForm::configure($schema))
                ->action(function (array $data): void {
                    app(ModemInventoryWriter::class)->create($data);
                    Notification::make()->title('Modem added to inventory')->success()->send();
                }),
        ];
    }
}
