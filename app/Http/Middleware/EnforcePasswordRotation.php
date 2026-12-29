<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforcePasswordRotation
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $passwordSetAt = $user->password_changed_at ?? $user->first_login_at ?? $user->created_at;
        $expiresAt = $passwordSetAt?->copy()->addDays(60);
        $expired = $expiresAt !== null && now()->greaterThanOrEqualTo($expiresAt);

        $isSubscriberChangeFlow = $user->role === 'SUBSCRIBER'
            && $request->routeIs('subscriber.password.change*');
        $isRotationRoute = $request->routeIs('password.rotation.*');

        if ($isSubscriberChangeFlow || $isRotationRoute || $request->routeIs('logout')) {
            return $next($request);
        }

        if ($user->role !== 'ADMIN' && ($expired || $user->must_change_password)) {
            return redirect()->route('password.rotation.show');
        }

        return $next($request);
    }
}
