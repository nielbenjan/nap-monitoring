<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRolePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        $permissions = explode('|', $permission);
        $hasPermission = $user?->is_active && ! $user->is_locked && collect($permissions)->contains(
            function (string $requiredPermission) use ($user): bool {
                if (str_contains($requiredPermission, ':')) {
                    [$page, $action] = explode(':', $requiredPermission, 2);

                    return $user->canPerform($page, $action);
                }

                return $user->hasPermission($requiredPermission);
            },
        );

        abort_unless($hasPermission, Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
