@extends('subscriber.layout')
@section('title', 'Settings')
@section('content')
@php($user = auth()->user())

<main class="profile-settings-page grid min-w-0 gap-5">
    <style>
        .subscriber-settings-link[aria-current="page"]{background:#2563eb;color:#fff}
        .subscriber-settings-link[aria-current="page"]:hover{background:#1d4ed8;color:#fff}
        .subscriber-settings-panel[hidden]{display:none}
    </style>
    <header class="heading"><div><span class="eyebrow">Subscriber account</span><h1>Settings</h1><p>Manage appearance, account preferences, security, and support.</p></div></header>

    @if (session('success'))<div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">{{ session('success') }}</div>@endif
    @if ($errors->profile->any())<div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $errors->profile->first() }}</div>@endif

    <div class="grid min-w-0 grid-cols-1 items-start gap-5 lg:grid-cols-[15rem_minmax(0,1fr)]" data-subscriber-settings data-initial-section="{{ $errors->passwordChange->any() || session('password_status') || session('deactivation_status') ? 'security-privacy' : ($errors->profile->any() || session('success') ? 'account-preferences' : ($errors->any() || session('support_status') ? 'help-support' : 'appearance-settings')) }}">
        <aside class="h-fit rounded-xl border border-gray-200 bg-white p-3 text-gray-900 shadow-sm dark:border-gray-800 dark:bg-gray-950 dark:text-gray-100">
            <p class="mb-3 px-3 pt-2 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Settings menu</p>
            <nav aria-label="Settings sections" class="grid gap-1">
                <a href="#appearance-settings" data-settings-tab="appearance-settings" class="subscriber-settings-link flex min-h-10 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-950 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white"><x-filament::icon icon="heroicon-o-swatch" class="size-4 shrink-0" />Appearance</a>
                <a href="#account-preferences" data-settings-tab="account-preferences" class="subscriber-settings-link flex min-h-10 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-950 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white"><x-filament::icon icon="heroicon-o-adjustments-horizontal" class="size-4 shrink-0" />Account preferences</a>
                <a href="#security-privacy" data-settings-tab="security-privacy" class="subscriber-settings-link flex min-h-10 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-950 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white"><x-filament::icon icon="heroicon-o-shield-check" class="size-4 shrink-0" />Security &amp; privacy</a>
                <a href="#help-support" data-settings-tab="help-support" class="subscriber-settings-link flex min-h-10 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-950 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white"><x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="size-4 shrink-0" />Help &amp; support</a>
            </nav>
        </aside>

        <div class="grid min-w-0 gap-5">
            <section id="appearance-settings" data-settings-panel="appearance-settings" class="subscriber-settings-panel">
                <x-filament::section class="profile-settings-card" heading="Appearance" description="Choose a theme and text size for this device.">
                    <div class="grid gap-6">
                        <div class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_16rem] sm:items-center">
                            <div><h2 class="m-0 text-sm font-semibold text-gray-900 dark:text-white">Color theme</h2><p class="m-0 mt-1 text-xs text-gray-500 dark:text-gray-400">System default follows your device appearance.</p></div>
                            <select data-subscriber-theme-mode aria-label="Color theme" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-950 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                <option value="system">System default</option><option value="light">Light</option><option value="dark">Dark</option>
                            </select>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_16rem] sm:items-center">
                            <div><h2 class="m-0 text-sm font-semibold text-gray-900 dark:text-white">Text size</h2><p class="m-0 mt-1 text-xs text-gray-500 dark:text-gray-400">Adjust text throughout the subscriber portal.</p></div>
                            <div class="portal-text-size-row justify-self-start sm:justify-self-stretch" role="group" aria-label="Text size">
                                <button type="button" data-subscriber-text-size="small" aria-label="Small text">AA−</button>
                                <button type="button" data-subscriber-text-size="normal" aria-label="System default text size">Default</button>
                                <button type="button" data-subscriber-text-size="large" aria-label="Large text">A+</button>
                            </div>
                        </div>
                    </div>
                </x-filament::section>
            </section>

            <section id="account-preferences" data-settings-panel="account-preferences" class="subscriber-settings-panel" hidden>
                <x-filament::section class="profile-settings-card" heading="Account preferences" description="Keep your email address and contact number up to date.">
                    <form method="POST" action="{{ route('subscriber.profile.update') }}" class="grid gap-4">
                        @csrf
                        @method('PATCH')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid content-start gap-2"><label for="subscriber-preference-email" class="text-sm font-medium text-gray-700 dark:text-gray-200">Email address</label><input id="subscriber-preference-email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-950 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white">@error('email', 'profile')<p class="m-0 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                            <div class="grid content-start gap-2"><label for="subscriber-preference-phone" class="text-sm font-medium text-gray-700 dark:text-gray-200">Contact number</label><input id="subscriber-preference-phone" name="phone" type="tel" inputmode="numeric" maxlength="11" value="{{ old('phone', $user->phone ?? $user->subscriber?->subscriber_phone) }}" autocomplete="tel" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-950 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white">@error('phone', 'profile')<p class="m-0 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 pt-4 dark:border-gray-700">
                            <a href="{{ route('subscriber.profile') }}" class="text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400">Update full profile</a>
                            <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-500">Save preferences</button>
                        </div>
                    </form>
                </x-filament::section>
            </section>

            <section id="security-privacy" data-settings-panel="security-privacy" class="subscriber-settings-panel" hidden>
                @include('subscriber.settings.security')
            </section>

            <section id="help-support" data-settings-panel="help-support" class="subscriber-settings-panel" hidden>
                @include('subscriber.settings.help-support')
            </section>
        </div>
    </div>
</main>
<script>
    (() => {
        const settings = document.querySelector('[data-subscriber-settings]');
        if (!settings) return;
        const tabs = [...settings.querySelectorAll('[data-settings-tab]')];
        const panels = [...settings.querySelectorAll('[data-settings-panel]')];
        const validSections = panels.map(panel => panel.dataset.settingsPanel);
        const activate = section => {
            const activeSection = validSections.includes(section) ? section : settings.dataset.initialSection;
            tabs.forEach(tab => tab.setAttribute('aria-current', tab.dataset.settingsTab === activeSection ? 'page' : 'false'));
            panels.forEach(panel => { panel.hidden = panel.dataset.settingsPanel !== activeSection; });
        };
        tabs.forEach(tab => tab.addEventListener('click', event => {
            event.preventDefault();
            activate(tab.dataset.settingsTab);
            window.history.replaceState(null, '', `#${tab.dataset.settingsTab}`);
        }));
        window.addEventListener('hashchange', () => activate(window.location.hash.slice(1)));
        activate(window.location.hash.slice(1) || settings.dataset.initialSection);
    })();
</script>
@endsection
