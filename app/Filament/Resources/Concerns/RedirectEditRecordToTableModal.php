<?php

namespace App\Filament\Resources\Concerns;

trait RedirectEditRecordToTableModal
{
    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        static::getResource()::authorizeEdit($this->record);

        $this->redirect(static::getResource()::getUrl('index', [
            'tableAction' => 'edit',
            'tableActionRecord' => $this->record->getKey(),
        ]));
    }
}
