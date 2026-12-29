<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Pages\AccountSettings;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRoles extends ListRecords
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Back')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => AccountSettings::getUrl(panel: 'admin').'#settings-top'),
            CreateAction::make()
                ->label('Add role')
                ->icon('heroicon-o-plus')
                ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-plus'))
                ->createAnother(false)
                ->modalSubmitActionLabel('Add role')
                ->mutateDataUsing(fn (array $data): array => RoleForm::normalizeFormData($data, (string) ($data['role_key'] ?? 'STAFF')))
                ->modalWidth('5xl')
                ->extraModalWindowAttributes(['class' => 'structured-form-modal'])
                ->stickyModalHeader()
                ->stickyModalFooter(),
        ];
    }
}
