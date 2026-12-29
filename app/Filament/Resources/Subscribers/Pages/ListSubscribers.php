<?php

namespace App\Filament\Resources\Subscribers\Pages;

use App\Filament\Resources\Concerns\ArchiveHeaderAction;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Http\Controllers\SubscriberController;
use App\Models\Subscriber;
use App\Services\NetworkCsvImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ListSubscribers extends ListRecords
{
    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ArchiveHeaderAction::make('subscribers'),
            Action::make('downloadSubscriberTemplate')
                ->label('Excel template')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('subscribers.import-template')),
            Action::make('importSubscribers')
                ->label('Import Excel / CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->modalDescription('Required columns: first_name, last_name, subscriber_phone, and nap_name. Enter the exact active NAP name from NAP Management. Add lcp_name if NAP names are repeated. package_name is optional. Existing files using nap_id or package_id are still supported.')
                ->schema([FileUpload::make('file')->label('Excel or CSV file')->required()->multiple(false)->storeFiles(false)->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'text/csv', 'text/plain', 'application/vnd.ms-excel'])->rule('extensions:xlsx,csv')->maxSize(5120)])
                ->action(function (array $data): void {
                    if (! ($data['file'] ?? null) instanceof TemporaryUploadedFile) {
                        throw ValidationException::withMessages(['file' => 'Select an Excel or CSV file to import.']);
                    }
                    try {
                        $result = app(NetworkCsvImporter::class)->importSubscribers($data['file'], (string) auth()->id());
                        $notification = Notification::make()->title("{$result['imported']} subscribers imported");
                        $result['errors'] === [] ? $notification->success() : $notification->warning()->body(implode(' ', $result['errors']));
                        $notification->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->title('No subscribers imported')->body($exception->errors()['file'][0] ?? 'Check the file and try again.')->danger()->send();
                    }
                })
                ->modalSubmitActionLabel('Import'),
            CreateAction::make()
                ->label('Add subscriber')
                ->icon('heroicon-o-plus')
                ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-plus'))
                ->modalHeading('Register New Subscriber')
                ->modalSubmitActionLabel('Add subscriber')
                ->createAnother(false)
                ->using(function (array $data): Subscriber {
                    $data['subscriber_name'] = Subscriber::formatStructuredName($data);

                    return DB::transaction(function () use ($data): Subscriber {
                        $subscriber = new Subscriber;
                        $data['user_id'] = auth()->id();
                        $subscriber->fill(Arr::except($data, ['services']))->save();
                        app(SubscriberController::class)->synchronizeAssignments($data, $subscriber);
                        $subscriber->update($data);

                        return $subscriber;
                    });
                })
                ->modalWidth('5xl')
                ->extraModalWindowAttributes(['class' => 'structured-form-modal subscriber-register-modal'])
                ->stickyModalHeader()
                ->stickyModalFooter(),
        ];
    }
}
