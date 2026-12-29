<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Models\Role;
use App\Support\RolePermissionCatalog;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Role details')
                    ->description('Name the role and explain its purpose for staff.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('role_key')
                                ->label('Role key')
                                ->required()
                                ->maxLength(50)
                                ->regex('/^[A-Z][A-Z0-9_]*$/')
                                ->unique(ignoreRecord: true)
                                ->dehydrateStateUsing(fn (?string $state): string => strtoupper((string) $state))
                                ->disabled(fn ($record): bool => $record !== null)
                                ->dehydrated(fn ($record): bool => $record === null)
                                ->helperText('Use uppercase letters, numbers, and underscores.'),
                            TextInput::make('name')
                                ->required()
                                ->maxLength(100)
                                ->unique(ignoreRecord: true),
                        ]),
                        Textarea::make('description')->maxLength(255)->columnSpanFull(),
                    ]),
                Section::make('Permissions')
                    ->columns(2)
                    ->schema(fn (?Role $record): array => self::permissionFields($record?->role_key ?? 'STAFF'))
                    ->description('Choose access independently for each page. View access is included automatically when Add, Edit, or Archive is selected.')
                    ->columnSpanFull(),
                Section::make('Availability')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Active and available for assignment')
                            ->default(true)
                            ->disabled(fn (?Role $record): bool => $record?->is_system ?? false)
                            ->required(),
                    ]),
            ]);
    }

    /** @return array<int, Select> */
    private static function permissionFields(string $roleKey): array
    {
        $fields = [];

        foreach (RolePermissionCatalog::pagesFor($roleKey) as $page => $label) {
            $fields[] = Select::make('permission_selection_'.$page)
                ->label($label)
                ->options(RolePermissionCatalog::actionsFor($page))
                ->multiple()
                ->searchable()
                ->preload()
                ->native(false)
                ->formatStateUsing(fn (?Role $record): array => self::selectedActions($record, $page))
                ->disabled(fn (?Role $record): bool => $record?->role_key === 'ADMIN');
        }

        return $fields;
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function normalizeFormData(array $data, string $roleKey): array
    {
        $permissions = [];
        foreach (RolePermissionCatalog::pagesFor($roleKey) as $page => $_label) {
            foreach (($data['permission_selection_'.$page] ?? []) as $action) {
                if (is_string($action)) {
                    $permissions[] = $page.':'.$action;
                }
            }
            unset($data['permission_selection_'.$page]);
        }

        $data['permissions'] = RolePermissionCatalog::normalize($roleKey, $permissions);

        return $data;
    }

    /** @return array<int, string> */
    private static function selectedActions(?Role $record, string $page): array
    {
        if (! $record) {
            return [];
        }

        return collect(RolePermissionCatalog::normalize($record->role_key, $record->permissions ?? []))
            ->filter(fn (string $permission): bool => str_starts_with($permission, $page.':'))
            ->map(fn (string $permission): string => substr($permission, strlen($page) + 1))
            ->values()
            ->all();
    }
}
