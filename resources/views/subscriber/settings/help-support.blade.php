@if (session('support_status'))<div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">{{ session('support_status') }}</div>@endif
@if ($errors->any())<div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $errors->first() }}</div>@endif

<x-filament::section class="profile-settings-card" heading="Contact subscriber support" description="Send a question or report a problem with your account or service.">
    <form method="POST" action="{{ route('subscriber.support.store') }}" class="grid gap-4">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2"><label for="support-name" class="text-sm font-medium text-gray-700 dark:text-gray-200">Name</label><input id="support-name" name="name" type="text" value="{{ old('name', $user->display_name) }}" maxlength="255" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"></div>
            <div class="grid gap-2"><label for="support-email" class="text-sm font-medium text-gray-700 dark:text-gray-200">Email address</label><input id="support-email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"></div>
            <div class="grid gap-2 sm:col-span-2"><label for="support-account-number" class="text-sm font-medium text-gray-700 dark:text-gray-200">Account number <span class="font-normal text-gray-500">(if available)</span></label><input id="support-account-number" name="account_no" type="text" value="{{ old('account_no', $subscriber?->account_no) }}" maxlength="32" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"></div>
            <div class="grid gap-2 sm:col-span-2"><label for="support-message" class="text-sm font-medium text-gray-700 dark:text-gray-200">How can we help?</label><textarea id="support-message" name="message" rows="6" minlength="10" maxlength="2000" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('message') }}</textarea></div>
        </div>
        <x-turnstile action="subscriber_support" />
        <div class="flex justify-end border-t border-gray-200 pt-4 dark:border-gray-700"><button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-500">Send message</button></div>
    </form>
</x-filament::section>
