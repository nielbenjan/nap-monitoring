<?php

namespace App\Livewire;

use App\Filament\Resources\Naps\NapResource;
use App\Models\Nap;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class NapCreateModal extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return NapResource::form($schema)
            ->statePath('data')
            ->model(Nap::class);
    }

    public function save(): void
    {
        abort_unless(NapResource::canCreate(), 403);
        $data = $this->form->getState();

        try {
            $data['user_id'] = auth()->id();

            DB::transaction(fn () => Nap::query()->create($data));

            Notification::make()->title('NAP added')->success()->send();
            $this->reset('data');
            $this->dispatch('close-modal', id: 'nap-create-modal');
            $this->dispatch('nap-imported');
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()
                ->title('NAP could not be added')
                ->body('Check the required fields and port assignment, then try again.')
                ->danger()
                ->persistent()
                ->send();
        }
    }

    public function render()
    {
        return view('livewire.nap-create-modal');
    }
}
