<?php

namespace App\Livewire;

use App\Services\NetworkCsvImporter;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class NapImportModal extends Component
{
    use WithFileUploads;

    public $file = null;

    public function import(): void
    {
        $this->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv', 'max:5120'],
        ]);

        try {
            $result = app(NetworkCsvImporter::class)->importNaps($this->file, (string) auth()->id());
            $notification = Notification::make()->title("{$result['imported']} NAP records imported");

            if ($result['errors'] !== []) {
                $notification->warning()->persistent()->body('Some rows were skipped: '.implode(' ', $result['errors']));
            } else {
                $notification->success()->persistent()->body('Expand the matching LCP group below to view the imported NAPs.');
            }

            $notification->send();
            $this->reset('file');
            $this->dispatch('close-modal', id: 'nap-import-modal');
            $this->dispatch('nap-imported');
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->take(5)->implode(' ');
            Notification::make()->title('No NAP records imported')->body($message ?: 'Check the file and try again.')->persistent()->danger()->send();
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->title('NAP import failed')->body('The upload could not be processed. Check that the file follows the NAP template and try again.')->persistent()->danger()->send();
        }
    }

    public function render()
    {
        return view('livewire.nap-import-modal');
    }
}
