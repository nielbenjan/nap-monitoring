<?php

namespace App\Filament\Auth\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;

class RoleAwareLogoutResponse implements LogoutResponseContract
{
    public function toResponse($request): RedirectResponse
    {
        $panelId = Filament::getCurrentPanel()?->getId();

        if ($panelId === null) {
            $panelId = $request->routeIs('filament.admin.auth.logout') ? 'admin' : 'staff';
        }

        $loginRoute = $panelId === 'admin'
            ? 'filament.admin.auth.login'
            : 'filament.staff.auth.login';

        return redirect()->route($loginRoute);
    }
}
