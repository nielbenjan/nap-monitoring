<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Package;
use App\Models\Role;
use App\Models\SecuritySetting;
use App\Models\Subscriber;
use App\Models\SubscriberAccountDeactivationRequest;
use App\Models\SubscriberApplication;
use App\Models\SubscriberLoginHistory;
use App\Models\SubscriberPackageChangeRequest;
use App\Models\User;
use App\Services\LoginAttemptPolicy;
use App\Services\NumericCaptcha;
use App\Services\PasswordPolicy;
use App\Services\PaymentWriter;
use App\Services\TurnstileVerifier;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class SubscriberPortalController extends Controller
{
    public function login(Request $request, NumericCaptcha $captcha): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()?->role === 'SUBSCRIBER') {
            return Auth::user()->must_change_password
                ? redirect()->route('subscriber.password.change')
                : redirect()->route('subscriber.dashboard');
        }

        if ($request->query('intent') === 'apply') {
            $request->session()->put('subscriber.apply_after_login', true);
        }

        return view('subscriber.auth.login', ['captchaPrompt' => $captcha->issue($request)]);
    }

    public function startApplication(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user?->role !== 'SUBSCRIBER') {
                $request->session()->put('subscriber.apply_after_login', true);

                return redirect()->route('subscriber.login', ['intent' => 'apply']);
            }

            if ($user->must_change_password) {
                $request->session()->put('subscriber.apply_after_login', true);

                return redirect()->route('subscriber.password.change');
            }

            abort_unless($user->is_active && ! $user->is_locked && $user->subscriber_id && $user->roleDefinition?->is_active, 403);

            if ($user->subscriber()->where('status', 'SUSPENDED')->exists()) {
                return redirect()->route('subscriber.login')->withErrors([
                    'email' => 'Your subscriber account has been suspended. Contact your service administrator for assistance.',
                ]);
            }

            return $this->issueApplicationTicket($request);
        }

        $request->session()->put('subscriber.apply_after_login', true);

        return redirect()->route('subscriber.login', ['intent' => 'apply']);
    }

    public function register(PasswordPolicy $passwordPolicy): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->role === 'SUBSCRIBER'
                ? redirect()->route('subscriber.dashboard')
                : redirect()->route('landing');
        }

        if (request()->query('intent') === 'apply') {
            request()->session()->put('subscriber.apply_after_login', true);
        }

        return view('subscriber.auth.register', ['passwordPolicyDescription' => $passwordPolicy->description()]);
    }

    public function showPasswordChange(PasswordPolicy $passwordPolicy): View|RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->role === 'SUBSCRIBER', 403);

        if (! $user->must_change_password) {
            return redirect()->route('subscriber.dashboard');
        }

        return view('subscriber.auth.force-password-change');
    }

    public function showTemporaryPasswordPin(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('subscriber_temporary_password_pending_email')) {
            return redirect()->route('subscriber.password.change');
        }

        return view('subscriber.auth.verify-password-change-code', [
            'email' => $request->session()->get('subscriber_temporary_password_pending_email'),
        ]);
    }

    public function verifyTemporaryPasswordPin(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === 'SUBSCRIBER' && $user->must_change_password, 403);

        $data = $request->validate(['pin' => ['required', 'digits:6']]);
        $email = $request->session()->get('subscriber_temporary_password_pending_email');
        if (! is_string($email) || ! hash_equals(mb_strtolower(trim($user->email)), $email)) {
            return redirect()->route('subscriber.password.change');
        }

        $pinIsValid = DB::transaction(function () use ($email, $data): bool {
            $resetPin = DB::table('subscriber_password_reset_pins')->where('email', $email)->lockForUpdate()->first();

            if (! $resetPin || now()->greaterThan($resetPin->expires_at) || $resetPin->attempts >= 5 || ! Hash::check($data['pin'], $resetPin->pin_hash)) {
                if ($resetPin) {
                    if (now()->greaterThan($resetPin->expires_at) || $resetPin->attempts >= 4) {
                        DB::table('subscriber_password_reset_pins')->where('email', $email)->delete();
                    } else {
                        DB::table('subscriber_password_reset_pins')->where('email', $email)->increment('attempts');
                    }
                }

                return false;
            }

            DB::table('subscriber_password_reset_pins')->where('email', $email)->delete();

            return true;
        });

        if (! $pinIsValid) {
            return back()->withErrors(['pin' => 'The code is invalid or expired. Request a new code and try again.']);
        }

        $request->session()->put('subscriber_temporary_password_verified', [
            'email' => $email,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);
        $request->session()->forget('subscriber_temporary_password_pending_email');

        return redirect()->route('subscriber.password.change.set');
    }

    public function showTemporaryPasswordForm(Request $request, PasswordPolicy $passwordPolicy): View|RedirectResponse
    {
        $verified = $request->session()->get('subscriber_temporary_password_verified');
        if (! $this->hasVerifiedTemporaryPasswordPin($verified, $request->user())) {
            $request->session()->forget('subscriber_temporary_password_verified');

            return redirect()->route('subscriber.password.change');
        }

        return view('subscriber.auth.set-password', [
            'passwordPolicyDescription' => $passwordPolicy->description(),
        ]);
    }

    public function changeTemporaryPassword(Request $request, PasswordPolicy $passwordPolicy): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === 'SUBSCRIBER' && $user->must_change_password, 403);

        $verified = $request->session()->get('subscriber_temporary_password_verified');
        if (! $this->hasVerifiedTemporaryPasswordPin($verified, $user)) {
            $request->session()->forget('subscriber_temporary_password_verified');

            return redirect()->route('subscriber.password.change');
        }

        $data = $request->validate(['password' => ['required', 'string', $passwordPolicy->rules(), 'confirmed']]);

        if (Hash::check($data['password'], $user->getAuthPassword())) {
            return back()->withErrors([
                'password' => 'Choose a password different from your temporary password.',
            ]);
        }

        $user->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
        ])->save();

        $request->session()->forget(['subscriber_temporary_password_verified', 'subscriber_temporary_password_pending_email']);

        $continueApplication = $request->session()->pull('subscriber.apply_after_login', false);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($continueApplication) {
            $request->session()->put('subscriber.apply_after_login', true);
        }

        return redirect()->route('subscriber.login')->with('status', 'Your password has been changed. Sign in again with your new password to continue.');
    }

    public function sendTemporaryPasswordPin(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === 'SUBSCRIBER' && $user->must_change_password, 403);

        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        if (! hash_equals(mb_strtolower(trim($user->email)), mb_strtolower(trim($data['email'])))) {
            return back()->withErrors(['email' => 'Enter the email address registered to this subscriber account.'])->withInput();
        }

        $email = mb_strtolower(trim($user->email));
        $pin = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(10);

        DB::table('subscriber_password_reset_pins')->updateOrInsert(
            ['email' => $email],
            ['pin_hash' => Hash::make($pin), 'attempts' => 0, 'expires_at' => $expiresAt, 'created_at' => now(), 'updated_at' => now()],
        );

        try {
            Mail::raw(
                "Your NAP Monitoring verification code is {$pin}. It expires in 10 minutes. If you did not request this code, you can ignore this email.",
                fn (Message $message) => $message->to($user->email)->subject('Verify your subscriber password change'),
            );
        } catch (Throwable $exception) {
            DB::table('subscriber_password_reset_pins')->where('email', $email)->delete();
            report($exception);

            return back()->withErrors(['email' => 'We could not send a verification code right now. Please try again later.'])->withInput();
        }

        $request->session()->put('subscriber_temporary_password_pending_email', $email);

        return redirect()->route('subscriber.password.change.verify')->with('password_change_code_sent', 'A six-digit verification code was sent to your email. It expires in 10 minutes.');
    }

    private function hasVerifiedTemporaryPasswordPin(mixed $verified, mixed $user): bool
    {
        return $user instanceof User
            && is_array($verified)
            && is_string($verified['email'] ?? null)
            && hash_equals(mb_strtolower(trim($user->email)), $verified['email'])
            && is_int($verified['expires_at'] ?? null)
            && now()->timestamp <= $verified['expires_at'];
    }

    public function authenticate(Request $request, TurnstileVerifier $turnstile, NumericCaptcha $captcha, LoginAttemptPolicy $attemptPolicy): RedirectResponse
    {
        $email = $request->string('email')->toString();
        $user = User::query()->where('email', $email)->first();

        if ($user && ! $attemptPolicy->canAttempt($user)) {
            return back()->withErrors(['email' => $attemptPolicy->lockStatus($user)])->onlyInput('email');
        }

        if (! $captcha->verify($request, $request->input('captcha_answer'))) {
            return back()->withErrors(['captcha_answer' => 'Solve the numeric check before signing in.'])->onlyInput('email');
        }

        if (! $turnstile->verify($request->input('cf-turnstile-response'), 'subscriber_login', $request->ip())) {
            return back()->withErrors(['turnstile' => 'Please complete the security check.'])->onlyInput('email');
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $rateLimitKey = $this->loginRateLimitKey($request, $credentials['email']);

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $secondsUntilRetry = RateLimiter::availableIn($rateLimitKey);

            return back()
                ->withErrors(['email' => "Too many login attempts. Try again in {$secondsUntilRetry} seconds."])
                ->onlyInput('email');
        }

        if (! Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password']], $request->boolean('remember'))) {
            RateLimiter::hit($rateLimitKey, 60);

            if ($user) {
                $user->refresh();

                if (! $attemptPolicy->canAttempt($user)) {
                    return back()->withErrors(['email' => $attemptPolicy->lockStatus($user)])->onlyInput('email');
                }
            }

            if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
                return back()
                    ->withErrors(['email' => 'Too many login attempts. Try again in 60 seconds.'])
                    ->onlyInput('email');
            }

            return back()->withErrors(['email' => 'The email or password is incorrect.'])->onlyInput('email');
        }

        RateLimiter::clear($rateLimitKey);
        $request->session()->regenerate();
        $user = $request->user();

        if ($user->role === 'SUBSCRIBER' && $user->subscriber()->where('status', 'SUSPENDED')->exists()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('subscriber.login')->withErrors([
                'email' => 'Your subscriber account has been suspended. Contact your service administrator for assistance.',
            ]);
        }

        if (! $user->is_active || $user->role !== 'SUBSCRIBER' || ! $user->subscriber_id || ! $user->roleDefinition?->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'This account cannot access the subscriber portal.'])->onlyInput('email');
        }

        if ($user->hasTwoFactorEnabled()) {
            Auth::logout();
            $request->session()->put('two_factor.pending_user_id', $user->getKey());
            $request->session()->put('two_factor.remember', $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->route('two-factor.challenge');
        }

        if ($user->must_change_password) {
            return redirect()->route('subscriber.password.change');
        }

        if ($user->role === 'SUBSCRIBER' && $request->session()->pull('subscriber.apply_after_login')) {
            return redirect()->route('subscriber.application-ticket');
        }

        return redirect($user->dashboardRoute());
    }

    private function loginRateLimitKey(Request $request, string $email): string
    {
        return 'subscriber-login:'.hash('sha256', mb_strtolower(trim($email)).'|'.$request->ip());
    }

    public function store(Request $request, TurnstileVerifier $turnstile): RedirectResponse
    {
        if (! $turnstile->verify($request->input('cf-turnstile-response'), 'subscriber_register', $request->ip())) {
            return back()->withErrors(['turnstile' => 'Please complete the security check.'])->withInput($request->except(['password', 'password_confirmation', 'cf-turnstile-response']));
        }

        $region = $request->input('region');
        $provinces = filled($region) ? config('ph_locations.'.$region, []) : [];

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:32'],
            'middle_name' => ['nullable', 'string', 'max:32'],
            'last_name' => ['required', 'string', 'max:32'],
            'name_suffix' => ['nullable', 'string', 'max:10', Rule::in(array_keys(config('name_suffixes')))],
            'region' => ['required', 'string', Rule::in(array_keys(config('ph_locations')))],
            'province' => [Rule::requiredIf($region !== 'National Capital Region (NCR)'), 'nullable', 'string', Rule::in($provinces)],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'size:11', 'regex:/^[0-9]{11}$/'],
            'address' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', app(PasswordPolicy::class)->rules(), 'confirmed'],
        ]);

        $data['name'] = User::formatStructuredName($data);

        $user = DB::transaction(function () use ($data): User {
            $role = Role::query()->where('role_key', 'SUBSCRIBER')->where('is_active', true)->firstOrFail();
            $user = User::query()->create([
                'name' => $data['name'],
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
                'name_suffix' => $data['name_suffix'] ?? null,
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $role->role_key,
                'is_active' => true,
                'region' => $data['region'],
                'province' => $data['province'] ?? null,
            ]);
            $subscriber = Subscriber::query()->create([
                'subscriber_name' => $data['name'],
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
                'name_suffix' => $data['name_suffix'] ?? null,
                'subscriber_phone' => $data['phone'],
                'subscriber_email' => $data['email'],
                'subscriber_address' => $data['address'],
                'region' => $data['region'],
                'province' => $data['province'] ?? null,
                'status' => 'INACTIVE',
                'billing_frequency' => 'monthly',
                'payment_terms' => 'prepaid',
                'user_id' => $user->getKey(),
            ]);
            $user->subscriber()->associate($subscriber);
            $user->save();

            return $user;
        });

        $request->session()->put('subscriber.apply_after_login', true);

        return redirect()->route('subscriber.login', ['intent' => 'apply'])
            ->with('status', 'Your account is ready. Sign in to continue your service application.');
    }

    public function issueApplicationTicket(Request $request): RedirectResponse
    {
        $portalUrl = config('services.subscriber_application.portal_url');

        abort_unless(is_string($portalUrl) && filter_var($portalUrl, FILTER_VALIDATE_URL), 503, 'The application portal is not configured.');

        $ticket = bin2hex(random_bytes(32));
        cache()->put('subscriber-application-ticket:'.hash('sha256', $ticket), $request->user()->getAuthIdentifier(), now()->addHour());

        return redirect()->away(rtrim($portalUrl, '/').'/apply?ticket='.urlencode($ticket));
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $subscriber = $user->subscriber()->with(['package', 'nap.lcp.olt'])->firstOrFail();
        $application = SubscriberApplication::query()
            ->where('user_id', $user->getKey())
            ->latest()
            ->first();

        if (! $application) {
            $application = SubscriberApplication::query()
                ->where('email', $user->email)
                ->latest()
                ->first();
        }

        return view('subscriber.dashboard', compact('application', 'subscriber'));
    }

    public function billing(Request $request): View
    {
        $subscriber = $request->user()->subscriber()->firstOrFail();

        return view('subscriber.billing', [
            'invoices' => $subscriber->invoices()->with(['payments', 'items'])->latest('invoice_date')->get(),
            'statusHistories' => $subscriber->statusHistories()->latest('changed_at')->get(),
        ]);
    }

    public function reportPayment(Request $request, Invoice $invoice, PaymentWriter $payments): RedirectResponse
    {
        $subscriber = $request->user()->subscriber()->firstOrFail();
        abort_unless((string) $invoice->subscriber_id === (string) $subscriber->getKey(), 404);

        $data = $request->validate([
            'payment_channel' => ['required', Rule::in(['gcash', 'maya', 'shopeepay', 'coins_ph', 'bdo', 'bpi', 'metrobank', 'pnb', 'landbank', 'unionbank', 'qrph', 'over_the_counter', 'bank_transfer'])],
            'reference_number' => ['required', 'string', 'max:255'],
        ]);

        if ((float) $invoice->balance_due <= 0 || $invoice->status === 'cancelled') {
            throw ValidationException::withMessages(['payment' => 'This invoice has no payable balance.']);
        }

        $payments->create([
            'invoice_id' => $invoice->getKey(),
            'amount' => $invoice->balance_due,
            'payment_date' => today()->toDateString(),
            'payment_method' => 'online',
            'reference_number' => $data['reference_number'],
            'status' => 'pending',
            'notes' => 'Subscriber payment report via '.str_replace('_', ' ', $data['payment_channel']).'; submitted for staff verification.',
        ], $request->user()->getKey());

        return redirect()->route('subscriber.billing')->with('success', 'Payment details submitted. Your balance will update after staff verifies the payment.');
    }

    public function packages(Request $request): View
    {
        $subscriber = $request->user()->subscriber()->with(['package', 'packageAssignments'])->firstOrFail();
        $latestPackageRequest = $subscriber->packageChangeRequests()->latest()->first();
        $currentPackagePrice = (float) ($subscriber->package?->price ?? 0);

        $storedPaths = $subscriber->portal_requirement_paths ?? [];
        $initialApplication = SubscriberApplication::query()->where('user_id', $subscriber->user_id)->latest()->first();
        if ($storedPaths === [] && $initialApplication) {
            $storedPaths = $initialApplication->document_paths ?? [];
        }
        $identityFiles = $storedPaths['identity_files'] ?? [];
        $savedApplicationDetails = array_replace(
            $this->initialSubscriberApplicationDetails($subscriber, $initialApplication),
            $subscriber->portal_application_details ?? [],
            $latestPackageRequest?->applicant_details ?? [],
        );
        $savedRequirementPaths = array_replace([
            'id_front' => $identityFiles[0] ?? null,
            'id_back' => $identityFiles[1] ?? null,
            'proof_of_billing' => ($storedPaths['billing_files'] ?? [])[0] ?? null,
            'electricity_bill' => null,
            'water_bill' => null,
        ], $latestPackageRequest?->document_paths ?? []);
        $legacyBillType = $savedApplicationDetails['proof_of_billing_type'] ?? null;
        if ($legacyBillType === 'electricity' && empty($savedRequirementPaths['electricity_bill'])) {
            $savedRequirementPaths['electricity_bill'] = $savedRequirementPaths['proof_of_billing'];
        } elseif ($legacyBillType === 'water' && empty($savedRequirementPaths['water_bill'])) {
            $savedRequirementPaths['water_bill'] = $savedRequirementPaths['proof_of_billing'];
        }

        return view('subscriber.packages', [
            'subscriber' => $subscriber,
            'savedRequirementPaths' => $savedRequirementPaths,
            'savedApplicationDetails' => $savedApplicationDetails,
            'currentPackagePrice' => $currentPackagePrice,
            'pendingPackageRequest' => $subscriber->packageChangeRequests()->with('package')->where('status', 'pending')->latest()->first(),
            'latestPackageRequest' => $latestPackageRequest?->load('package'),
            'packages' => Package::query()
                ->where('status', true)
                ->when($subscriber->package_id, fn ($query) => $query->where('package_id', '!=', $subscriber->package_id))
                ->orderBy('price')
                ->orderBy('name')
                ->get(),
            'idTypes' => [
                'national_id' => 'Philippine National ID',
                'passport' => 'Passport',
                'drivers_license' => 'Driver’s license',
                'umid' => 'UMID',
                'sss' => 'SSS ID',
                'philhealth' => 'PhilHealth ID',
                'voters_id' => 'Voter’s ID',
                'other' => 'Other government-issued ID',
            ],
        ]);
    }

    public function updatePackage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'string', Rule::exists('packages', 'package_id')->where('status', true)],
            'first_name' => ['required', 'string', 'max:32'],
            'middle_name' => ['nullable', 'string', 'max:32'],
            'last_name' => ['required', 'string', 'max:32'],
            'phone' => ['required', 'regex:/^[0-9]{11}$/'],
            'email' => ['required', 'email', 'max:100'],
            'current_address' => ['required', 'string', 'max:255'],
            'permanent_address' => ['nullable', 'string', 'max:255'],
            'birthdate' => ['required', 'date', 'before:today'],
            'id_type' => ['required', Rule::in(['national_id', 'passport', 'drivers_license', 'umid', 'sss', 'philhealth', 'voters_id', 'other'])],
            'id_front' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'id_back' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'electricity_bill' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
            'water_bill' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
            // Accept older clients that still submit the single bill-type selector.
            'proof_of_billing_type' => ['nullable', Rule::in(['electricity', 'water'])],
            'proof_of_billing' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
        ]);

        $subscriber = $request->user()->subscriber()->firstOrFail();
        $targetPackage = Package::query()->whereKey($data['package_id'])->where('status', true)->firstOrFail();
        $currentPackage = $subscriber->package()->first();
        if ($currentPackage && (float) $targetPackage->price <= (float) $currentPackage->price) {
            throw ValidationException::withMessages([
                'package_id' => 'Choose a package with a higher monthly price to upgrade your current package.',
            ]);
        }

        $storedPaths = $subscriber->portal_requirement_paths ?? [];
        $initialApplication = SubscriberApplication::query()->where('user_id', $subscriber->user_id)->latest()->first();
        if ($storedPaths === [] && $initialApplication) {
            $storedPaths = $initialApplication->document_paths ?? [];
        }
        $identityFiles = $storedPaths['identity_files'] ?? [];
        $latestDocuments = $subscriber->packageChangeRequests()->latest()->first()?->document_paths ?? [];
        $savedPaths = array_replace([
            'id_front' => $identityFiles[0] ?? null,
            'id_back' => $identityFiles[1] ?? null,
            'proof_of_billing' => ($storedPaths['billing_files'] ?? [])[0] ?? null,
            'electricity_bill' => null,
            'water_bill' => null,
        ], $latestDocuments);

        $latestApplicantDetails = $subscriber->packageChangeRequests()->latest()->first()?->applicant_details ?? [];
        $legacyBillType = $data['proof_of_billing_type'] ?? data_get($latestApplicantDetails, 'proof_of_billing_type')
            ?? data_get($subscriber->portal_application_details, 'proof_of_billing_type');
        if ($legacyBillType === 'electricity' && empty($savedPaths['electricity_bill'])) {
            $savedPaths['electricity_bill'] = $savedPaths['proof_of_billing'];
        } elseif ($legacyBillType === 'water' && empty($savedPaths['water_bill'])) {
            $savedPaths['water_bill'] = $savedPaths['proof_of_billing'];
        }

        if ($request->hasFile('proof_of_billing')) {
            $legacyBillType = $data['proof_of_billing_type'] ?? 'electricity';
            $newField = $legacyBillType === 'water' ? 'water_bill' : 'electricity_bill';
            $data[$newField] = $request->file('proof_of_billing');
        }

        foreach (['id_front', 'id_back'] as $field) {
            if (! $request->hasFile($field) && (! is_string($savedPaths[$field] ?? null) || ! Storage::disk('local')->exists($savedPaths[$field]))) {
                throw ValidationException::withMessages([$field => 'Upload this requirement, or use a previously saved document.']);
            }
        }

        $hasSavedBillingDocument = collect(['electricity_bill', 'water_bill'])->contains(
            fn (string $field): bool => is_string($savedPaths[$field] ?? null) && Storage::disk('local')->exists($savedPaths[$field]),
        ) || (is_string($savedPaths['proof_of_billing'] ?? null) && Storage::disk('local')->exists($savedPaths['proof_of_billing']));
        $hasElectricityUpload = $request->hasFile('electricity_bill') || ($data['electricity_bill'] ?? null) instanceof UploadedFile;
        $hasWaterUpload = $request->hasFile('water_bill') || ($data['water_bill'] ?? null) instanceof UploadedFile;
        if (! $hasElectricityUpload && ! $hasWaterUpload && ! $hasSavedBillingDocument) {
            throw ValidationException::withMessages(['billing_documents' => 'Upload an electricity bill or a water bill, or use a previously saved bill.']);
        }

        $uploadedPaths = [];
        $newlyUploadedPaths = [];
        foreach (['id_front', 'id_back'] as $field) {
            if ($request->hasFile($field)) {
                $uploadedPaths[$field] = $request->file($field)->store('subscriber-package-applications/'.$subscriber->getKey(), 'local');
                $newlyUploadedPaths[] = $uploadedPaths[$field];
            } else {
                $uploadedPaths[$field] = $savedPaths[$field];
            }
        }

        foreach (['electricity_bill', 'water_bill'] as $field) {
            $file = $request->file($field) ?? (($data[$field] ?? null) instanceof UploadedFile ? $data[$field] : null);
            if ($file) {
                $uploadedPaths[$field] = $file->store('subscriber-package-applications/'.$subscriber->getKey(), 'local');
                $newlyUploadedPaths[] = $uploadedPaths[$field];
            } else {
                $uploadedPaths[$field] = $savedPaths[$field] ?? null;
            }
        }
        $uploadedPaths['proof_of_billing'] = $uploadedPaths['electricity_bill'] ?: $uploadedPaths['water_bill'] ?: ($savedPaths['proof_of_billing'] ?? null);
        $billingTypes = array_values(array_filter([
            $uploadedPaths['electricity_bill'] ? 'electricity' : null,
            $uploadedPaths['water_bill'] ? 'water' : null,
        ]));

        $packageRequest = DB::transaction(function () use ($subscriber, $data, $uploadedPaths, $billingTypes): ?SubscriberPackageChangeRequest {
            $lockedSubscriber = Subscriber::query()->lockForUpdate()->findOrFail($subscriber->getKey());

            if ($lockedSubscriber->packageChangeRequests()->where('status', 'pending')->exists()) {
                return null;
            }

            if ((string) $lockedSubscriber->package_id === (string) $data['package_id']) {
                return null;
            }

            return $lockedSubscriber->packageChangeRequests()->create([
                'package_id' => $data['package_id'],
                'status' => 'pending',
                'applicant_details' => [
                    'first_name' => $data['first_name'],
                    'middle_name' => $data['middle_name'] ?? null,
                    'last_name' => $data['last_name'],
                    'phone' => $data['phone'],
                    'email' => $data['email'],
                    'current_address' => $data['current_address'],
                    'permanent_address' => $data['permanent_address'] ?? null,
                    'birthdate' => $data['birthdate'],
                    'id_type' => $data['id_type'],
                    'proof_of_billing_type' => $billingTypes[0] ?? null,
                    'proof_of_billing_types' => $billingTypes,
                ],
                'document_paths' => $uploadedPaths,
            ]);
        });

        if (! $packageRequest) {
            foreach ($newlyUploadedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            return back()->with('info', 'You already have a pending package request, or this package is already assigned to your account.');
        }

        $subscriber->forceFill([
            'portal_application_details' => [
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'current_address' => $data['current_address'],
                'permanent_address' => $data['permanent_address'] ?? null,
                'birthdate' => $data['birthdate'],
                'id_type' => $data['id_type'],
                'proof_of_billing_type' => $billingTypes[0] ?? null,
                'proof_of_billing_types' => $billingTypes,
            ],
            'portal_requirement_paths' => array_replace($storedPaths, $uploadedPaths),
        ])->save();

        $packageRequest->load('package');
        $recipients = User::query()
            ->where('is_active', true)
            ->where('is_locked', false)
            ->whereHas('roleDefinition', function ($roleQuery): void {
                $roleQuery->where('is_active', true)->where(function ($permissionsQuery): void {
                    $permissionsQuery->where('role_key', 'ADMIN')->orWhereJsonContains('permissions', 'subscribers');
                });
            })
            ->get();

        foreach ($recipients as $recipient) {
            $panelId = $recipient->role === 'ADMIN' ? 'admin' : 'staff';

            Notification::make()
                ->title('Subscriber package approval requested')
                ->body("{$subscriber->display_name} requested the {$packageRequest->package->name} package.")
                ->icon('heroicon-o-cube')
                ->warning()
                ->actions([
                    Action::make('review')
                        ->label('Review request')
                        ->url(route("filament.{$panelId}.pages.subscriber-package-approvals"))
                        ->markAsRead(),
                ])
                ->sendToDatabase($recipient, isEventDispatched: true);
        }

        return back()->with('success', 'Your package request was sent. It will be assigned after an administrator or authorized staff member approves it.');
    }

    public function previewSavedRequirement(Request $request, string $field): BinaryFileResponse
    {
        abort_unless(in_array($field, ['id_front', 'id_back', 'proof_of_billing', 'electricity_bill', 'water_bill'], true), 404);

        $subscriber = $request->user()->subscriber()->firstOrFail();
        $storedPaths = $subscriber->portal_requirement_paths ?? [];
        if ($storedPaths === []) {
            $storedPaths = SubscriberApplication::query()
                ->where('user_id', $subscriber->user_id)
                ->latest()
                ->first()?->document_paths ?? [];
        }
        $identityFiles = $storedPaths['identity_files'] ?? [];
        $paths = [
            'id_front' => $identityFiles[0] ?? null,
            'id_back' => $identityFiles[1] ?? null,
            'proof_of_billing' => ($storedPaths['billing_files'] ?? [])[0] ?? null,
            'electricity_bill' => null,
            'water_bill' => null,
        ];
        $paths = array_replace($paths, $subscriber->packageChangeRequests()->latest()->first()?->document_paths ?? []);
        $legacyBillType = data_get($subscriber->portal_application_details, 'proof_of_billing_type');
        if ($legacyBillType === 'electricity' && empty($paths['electricity_bill'])) {
            $paths['electricity_bill'] = $paths['proof_of_billing'];
        } elseif ($legacyBillType === 'water' && empty($paths['water_bill'])) {
            $paths['water_bill'] = $paths['proof_of_billing'];
        }
        $path = $paths[$field] ?? null;

        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => Storage::disk('local')->mimeType($path) ?: 'application/octet-stream',
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function initialSubscriberApplicationDetails(Subscriber $subscriber, ?SubscriberApplication $application): array
    {
        return [
            'first_name' => $application?->first_name ?? $subscriber->first_name,
            'middle_name' => $application?->middle_name ?? $subscriber->middle_name,
            'last_name' => $application?->last_name ?? $subscriber->last_name,
            'phone' => $application?->phone ?? $subscriber->subscriber_phone,
            'email' => $application?->email ?? $subscriber->subscriber_email,
            'current_address' => $subscriber->subscriber_address,
            'permanent_address' => '',
            'birthdate' => $application?->birthdate?->toDateString(),
            'id_type' => '',
            'proof_of_billing_type' => '',
        ];
    }

    public function profile(Request $request): View
    {
        return view('subscriber.profile', [
            'subscriber' => $request->user()->subscriber()->firstOrFail(),
        ]);
    }

    public function settings(Request $request, PasswordPolicy $passwordPolicy): View
    {
        $user = $request->user();

        return view('subscriber.settings', [
            'passwordPolicyDescription' => $passwordPolicy->description(),
            'loginHistory' => SubscriberLoginHistory::query()->where('user_id', $user->getKey())->latest('logged_in_at')->paginate(10),
            'pendingDeactivationRequest' => SubscriberAccountDeactivationRequest::query()->where('user_id', $user->getKey())->where('status', 'pending')->latest()->first(),
            'twoFactorAvailable' => SecuritySetting::current()->two_factor_available,
            'subscriber' => $user->subscriber()->first(),
        ]);
    }

    public function security(): RedirectResponse
    {
        return redirect()->to(route('subscriber.settings').'#security-privacy');
    }

    public function requestDeactivation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);
        $user = $request->user();
        $pending = SubscriberAccountDeactivationRequest::query()
            ->where('user_id', $user->getKey())
            ->where('status', 'pending')
            ->exists();

        if ($pending) {
            return redirect()->to(route('subscriber.settings').'#security-privacy')->with('deactivation_status', 'You already have a deactivation request waiting for review.');
        }

        SubscriberAccountDeactivationRequest::query()->create([
            'user_id' => $user->getKey(),
            'reason' => $data['reason'] ?? null,
        ]);

        $adminUsers = User::query()->where('role', 'ADMIN')->where('is_active', true)->where('is_locked', false)->get();
        foreach ($adminUsers as $admin) {
            Notification::make()
                ->title('Subscriber account deactivation requested')
                ->body("{$user->display_name} ({$user->email}) requested account deactivation. Reason: ".(filled($data['reason'] ?? null) ? $data['reason'] : 'Not provided'))
                ->icon('heroicon-o-user-minus')
                ->warning()
                ->actions([
                    Action::make('review')
                        ->label('Review subscriber accounts')
                        ->url(route('filament.admin.pages.settings').'#account-control'),
                ])
                ->sendToDatabase($admin);
        }

        return redirect()->to(route('subscriber.settings').'#security-privacy')->with('deactivation_status', 'Your deactivation request was sent to the administrator for review. Your account remains active until it is reviewed.');
    }

    public function helpSupport(): RedirectResponse
    {
        return redirect()->to(route('subscriber.settings').'#help-support');
    }
}
