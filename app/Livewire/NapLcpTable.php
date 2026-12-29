<?php

namespace App\Livewire;

use App\Filament\Resources\Naps\Tables\NapsTable;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Livewire\Attributes\On;
use Livewire\Component;

class NapLcpTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public string $lcpId;

    public function mount(string $lcpId): void
    {
        $this->lcpId = $lcpId;
    }

    public function table(Table $table): Table
    {
        return NapsTable::configure($table, $this->lcpId);
    }

    #[On('nap-imported')]
    public function refreshAfterImport(): void {}

    public function render()
    {
        return view('livewire.nap-lcp-table');
    }
}
