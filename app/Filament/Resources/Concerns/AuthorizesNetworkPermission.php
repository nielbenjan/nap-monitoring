<?php

namespace App\Filament\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AuthorizesNetworkPermission
{
    public static function canViewAny(): bool
    {
        return static::userCanPerform('view');
    }

    public static function canCreate(): bool
    {
        return static::userCanPerform('create');
    }

    public static function canEdit(Model $record): bool
    {
        return static::userCanPerform('edit');
    }

    public static function canDelete(Model $record): bool
    {
        return static::userCanPerform('archive');
    }

    public static function canDeleteAny(): bool
    {
        return static::userCanPerform('archive');
    }

    public static function canRestore(Model $record): bool
    {
        return static::userCanPerform('archive');
    }

    public static function canRestoreAny(): bool
    {
        return static::userCanPerform('archive');
    }

    protected static function userCanPerform(string $action): bool
    {
        $user = auth()->user();

        if (! $user?->is_active || ! $user->roleDefinition?->is_active) {
            return false;
        }

        if ($user->role === 'ADMIN') {
            return true;
        }

        if (static::$requiredPermission === 'ADMIN') {
            return false;
        }

        return collect(explode('|', static::$requiredPermission))
            ->contains(fn (string $permission): bool => $user->canPerform($permission, $action));
    }
}
