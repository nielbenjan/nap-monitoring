<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Pages\AccountSettings;
use App\Filament\Resources\Concerns\ArchiveHeaderAction;
use App\Filament\Resources\Users\UserResource;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\PasswordPolicy;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Back')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => AccountSettings::getUrl(panel: 'admin').'#account-control'),
            ArchiveHeaderAction::make('users'),
            CreateAction::make('addUser')
                ->label('Add user')
                ->icon('heroicon-o-plus')
                ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-plus'))
                ->modalSubmitActionLabel('Add user')
                ->createAnother(false)
                ->modalHeading('Create user account')
                ->modalDescription('Choose an active staff role. Its role permissions control the pages the new account can access.')
                ->modalWidth('4xl')
                ->extraModalWindowAttributes(['class' => 'structured-form-modal user-create-modal'])
                ->stickyModalHeader()
                ->stickyModalFooter()
                ->schema([
                    Section::make('Personal details')
                        ->schema([
                            Grid::make(2)->schema([
                                TextInput::make('first_name')->label('First name')->required()->maxLength(80),
                                TextInput::make('middle_name')->label('Middle name')->maxLength(80),
                                TextInput::make('last_name')->label('Last name')->required()->maxLength(80),
                                Select::make('name_suffix')->label('Name suffix')->options(config('name_suffixes'))->placeholder('None')->native(false),
                            ]),
                        ]),
                    Section::make('Account access')
                        ->schema([
                            Grid::make(2)->schema([
                                TextInput::make('email')
                                    ->label('Email address')
                                    ->email()
                                    ->required()
                                    ->maxLength(255)
                                    ->live(debounce: 500)
                                    ->helperText(fn (?string $state): ?string => filled($state)
                                        && User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($state))])->exists()
                                            ? 'This email address is already used by another user.'
                                            : null),
                                Select::make('role')
                                    ->label('Assigned role')
                                    ->options(fn (): array => Role::query()
                                        ->where('is_active', true)
                                        ->whereNotIn('role_key', ['ADMIN', 'SUBSCRIBER'])
                                        ->orderBy('name')
                                        ->get()
                                        ->mapWithKeys(fn (Role $role): array => [
                                            $role->role_key => $role->name.' ('.(collect($role->permissions ?? [])
                                                ->map(fn (string $permission): string => Str::headline($permission))
                                                ->join(', ') ?: 'No network pages').')',
                                        ])
                                        ->all())
                                    ->searchable()
                                    ->required()
                                    ->helperText('Includes active built-in and custom roles.'),
                                Select::make('department_id')
                                    ->label('Department')
                                    ->options(fn (): array => Department::query()->where('status', 'ACTIVE')->orderBy('name')->pluck('name', 'department_id')->all())
                                    ->searchable()
                                    ->nullable(),
                            ]),
                        ]),
                    Section::make('Temporary password')
                        ->description('The new staff member will be asked to change this password after signing in.')
                        ->schema([
                            Grid::make(2)->schema([
                                TextInput::make('password')->label('Temporary password')->password()->revealable()->required()
                                    ->rules([app(PasswordPolicy::class)->rules()]),
                                TextInput::make('password_confirmation')->label('Confirm temporary password')->password()->revealable()->required()->same('password'),
                            ]),
                        ]),
                ])
                ->action(function (array $data): void {
                    $validated = Validator::make($data, [
                        'first_name' => ['required', 'string', 'max:80'],
                        'middle_name' => ['nullable', 'string', 'max:80'],
                        'last_name' => ['required', 'string', 'max:80'],
                        'name_suffix' => ['nullable', 'string', 'max:10', Rule::in(array_keys(config('name_suffixes')))],
                        'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
                        'role' => ['required', 'string', Rule::exists('roles', 'role_key')->where('is_active', true)->whereNotIn('role_key', ['ADMIN', 'SUBSCRIBER'])],
                        'department_id' => ['nullable', 'string', Rule::exists('departments', 'department_id')->where('status', 'ACTIVE')],
                        'password' => ['required', 'string', app(PasswordPolicy::class)->rules()],
                        'password_confirmation' => ['required', 'same:password'],
                    ], [
                        'email.unique' => 'This email address is already used by another user.',
                    ])->validate();

                    DB::transaction(function () use ($validated): void {
                        User::query()->create([
                            'name' => User::formatStructuredName($validated),
                            'first_name' => $validated['first_name'],
                            'middle_name' => $validated['middle_name'] ?? null,
                            'last_name' => $validated['last_name'],
                            'name_suffix' => $validated['name_suffix'] ?? null,
                            'email' => $validated['email'],
                            'password' => $validated['password'],
                            'role' => $validated['role'],
                            'department_id' => $validated['department_id'] ?? null,
                            'is_active' => true,
                            'must_change_password' => true,
                        ]);
                    });

                    Notification::make()->title('User account created')->success()->send();
                }),
        ];
    }
}
