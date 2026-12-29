<?php

namespace App\Livewire;

use App\Filament\Resources\Lcps\Tables\LcpsTable;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Livewire\Attributes\On;
use Livewire\Component;

class LcpOltTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public string $oltId;

    public function mount(string $oltId): void
    {
        $this->oltId = $oltId;
    }

    public function table(Table $table): Table
    {
        return LcpsTable::configure($table, $this->oltId);
    }

    #[On('lcp-created')]
    public function refreshAfterCreate(): void {}

    public function render()
    {
        return view('livewire.lcp-olt-table');
    }
}
