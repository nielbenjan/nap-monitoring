@if (session('password_status'))<div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">{{ session('password_status') }}</div>@endif
@if (session('deactivation_status'))<div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">{{ session('deactivation_status') }}</div>@endif
@if ($errors->passwordChange->any())<div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $errors->passwordChange->first() }}</div>@endif

<div class="grid min-w-0 gap-5">
    <x-filament::section class="profile-settings-card" heading="Change password" description="You can update your password whenever you need to.">
        <form method="POST" action="{{ route('subscriber.profile.password.update') }}" class="grid gap-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="grid content-start gap-2 sm:col-span-2"><label for="security-current-password" class="text-sm font-medium text-gray-700 dark:text-gray-200">Current password</label><input id="security-current-password" name="current_password" type="password" autocomplete="current-password" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-950 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white">@error('current_password', 'passwordChange')<p class="m-0 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                <div class="grid content-start gap-2"><label for="security-new-password" class="text-sm font-medium text-gray-700 dark:text-gray-200">New password</label><input id="security-new-password" name="password" type="password" autocomplete="new-password" minlength="8" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-950 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white"><span class="text-xs text-gray-500 dark:text-gray-400">{{ $passwordPolicyDescription }}</span>@error('password', 'passwordChange')<p class="m-0 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                <div class="grid content-start gap-2"><label for="security-password-confirmation" class="text-sm font-medium text-gray-700 dark:text-gray-200">Confirm new password</label><input id="security-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-950 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></div>
            </div>
            <div class="flex justify-end border-t border-gray-200 pt-4 dark:border-gray-700"><button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-500">Update password</button></div>
        </form>
    </x-filament::section>

    <x-filament::section class="profile-settings-card" heading="Two-factor authentication" description="Add a one-time code from an authenticator app to protect sign-ins.">
        <div class="flex flex-wrap items-center justify-between gap-4"><p class="m-0 text-sm text-gray-600 dark:text-gray-300">{{ $user->hasTwoFactorEnabled() ? 'Two-factor authentication is enabled.' : ($twoFactorAvailable ? 'Two-factor authentication is currently disabled.' : 'Enrollment is currently disabled by your administrator.') }}</p>@if ($twoFactorAvailable || $user->hasTwoFactorEnabled())<a href="{{ route('two-factor.show') }}" class="inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">{{ $user->hasTwoFactorEnabled() ? 'Manage two-factor authentication' : 'Enable two-factor authentication' }}</a>@endif</div>
    </x-filament::section>

    <x-filament::section class="profile-settings-card" heading="Login history" description="Recent successful sign-ins to your subscriber account.">
        @if ($loginHistory->isEmpty())<p class="m-0 text-sm text-gray-500 dark:text-gray-400">No sign-in history is available yet. New successful sign-ins will appear here.</p>@else
            <div class="grid gap-3">@foreach ($loginHistory as $login)<article class="grid gap-1 rounded-xl border border-gray-200 p-4 dark:border-gray-700 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center"><div><p class="m-0 text-sm font-semibold text-gray-900 dark:text-white">{{ $login->logged_in_at->copy()->timezone('Asia/Manila')->format('M j, Y · g:i A T') }}</p><p class="m-0 mt-1 break-all text-xs text-gray-500 dark:text-gray-400">{{ $login->user_agent ?: 'Device information unavailable' }}</p></div><span class="text-xs text-gray-500 dark:text-gray-400">{{ $login->ip_address ?: 'IP unavailable' }}</span></article>@endforeach</div>
            <div class="mt-4">{{ $loginHistory->links() }}</div>
        @endif
    </x-filament::section>

    <x-filament::section class="profile-settings-card" heading="Request account deactivation" description="This sends a request to the administrator. Your access stays active until it is reviewed.">
        @if ($pendingDeactivationRequest)<p class="m-0 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">Your request is pending administrator review.</p>@else
            <form method="POST" action="{{ route('subscriber.security.deactivation-request') }}" class="grid gap-4" onsubmit="return confirm('Send an account deactivation request to the administrator? Your account will remain active until the request is reviewed.')">
                @csrf
                <div class="grid gap-2"><label for="deactivation-reason" class="text-sm font-medium text-gray-700 dark:text-gray-200">Reason <span class="font-normal text-gray-500">(optional)</span></label><textarea id="deactivation-reason" name="reason" rows="3" maxlength="1000" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-950 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('reason') }}</textarea>@error('reason')<p class="m-0 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                <div class="flex justify-end border-t border-gray-200 pt-4 dark:border-gray-700"><button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-red-300 bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-500">Request deactivation</button></div>
            </form>
        @endif
    </x-filament::section>
</div>
