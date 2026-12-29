<?php

namespace App\Livewire;

use App\Filament\Resources\Lcps\LcpResource;
use App\Models\Lcp;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class LcpCreateModal extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return LcpResource::form($schema)
            ->statePath('data')
            ->model(Lcp::class);
    }

    public function save(): void
    {
        abort_unless(LcpResource::canCreate(), 403);
        $data = $this->form->getState();

        try {
            $data['user_id'] = auth()->id();
            DB::transaction(fn () => Lcp::query()->create($data));

            Notification::make()->title('LCP added')->success()->send();
            $this->reset('data');
            $this->dispatch('close-modal', id: 'lcp-create-modal');
            $this->dispatch('lcp-created');
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()
                ->title('LCP could not be added')
                ->body('Check the required fields and port assignment, then try again.')
                ->danger()
                ->persistent()
                ->send();
        }
    }

    public function render()
    {
        return view('livewire.lcp-create-modal');
    }
}
