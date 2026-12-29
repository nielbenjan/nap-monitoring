<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PasswordPolicy;
use App\Services\PasswordResetAccountResolver;
use App\Services\TurnstileVerifier;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function request(Request $request, PasswordPolicy $passwordPolicy): View
    {
        $portal = in_array($request->query('portal'), ['staff', 'subscriber', 'unified'], true)
            ? $request->query('portal')
            : 'subscriber';

        return view('auth.password.request', [
            'portal' => $portal,
            'signInUrl' => $portal === 'unified'
                ? route('landing')
                : ($portal === 'subscriber' ? route('subscriber.login') : route('filament.staff.auth.login')),
            'signUpUrl' => $portal === 'subscriber' ? route('subscriber.register') : null,
            'passwordPolicyDescription' => $passwordPolicy->description(),
        ]);
    }

    public function email(Request $request, TurnstileVerifier $turnstile, PasswordResetAccountResolver $accountResolver): RedirectResponse
    {
        if (! $turnstile->verify($request->input('cf-turnstile-response'), 'password_reset_request', $request->ip())) {
            return back()->withErrors(['turnstile' => 'Please complete the security check.'])->onlyInput('email');
        }

        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'portal' => ['nullable', 'in:subscriber,staff,unified'],
        ]);

        $user = $accountResolver->findUser($credentials['email']);
        $email = $user?->email ?? mb_strtolower($credentials['email']);
        $portal = $credentials['portal'] ?? 'subscriber';

        if ($portal === 'unified') {
            if ($user?->role === 'SUBSCRIBER') {
                return $this->startSubscriberPinFlow($request, $user, $user->email);
            } elseif ($user && ($user->role === 'ADMIN' || $user->isStaff())) {
                Password::sendResetLink(['email' => $user->email]);
            }

            return redirect()
                ->route('password.request', ['portal' => 'unified'])
                ->with('status', 'If the email belongs to an account, password reset instructions will be sent shortly.');
        }

        if ($portal === 'subscriber') {
            return $this->startSubscriberPinFlow(
                $request,
                $user?->role === 'SUBSCRIBER' ? $user : null,
                $user?->role === 'SUBSCRIBER' ? $user->email : $credentials['email'],
            );
        }

        if ($user && ($user->role === 'ADMIN' || $user->isStaff())) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return redirect()
            ->route('password.request', ['portal' => $portal])
            ->with('status', 'If the email belongs to an account, password reset instructions will be sent shortly.');
    }

    public function pin(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('subscriber_password_reset_pending_email');

        if (! is_string($email) || $email === '') {
            return redirect()->route('password.request', ['portal' => 'subscriber']);
        }

        return view('auth.password.pin', compact('email'));
    }

    public function verifyPin(Request $request, PasswordResetAccountResolver $accountResolver): RedirectResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'digits:6'],
        ]);

        $email = $request->session()->get('subscriber_password_reset_pending_email');

        if (! is_string($email) || $email === '') {
            return redirect()->route('password.request', ['portal' => 'subscriber']);
        }

        $email = mb_strtolower(trim($email));
        $user = DB::transaction(function () use ($email, $data, $accountResolver): ?User {
            $resetPin = DB::table('subscriber_password_reset_pins')->where('email', $email)->lockForUpdate()->first();

            if (! $resetPin || now()->greaterThan($resetPin->expires_at) || $resetPin->attempts >= 5 || ! Hash::check($data['pin'], $resetPin->pin_hash)) {
                if ($resetPin) {
                    if (now()->greaterThan($resetPin->expires_at) || $resetPin->attempts >= 4) {
                        DB::table('subscriber_password_reset_pins')->where('email', $email)->delete();
                    } else {
                        DB::table('subscriber_password_reset_pins')->where('email', $email)->increment('attempts');
                    }
                }

                return null;
            }

            $user = $accountResolver->findUser($email);

            if (! $user || $user->role !== 'SUBSCRIBER') {
                DB::table('subscriber_password_reset_pins')->where('email', $email)->delete();

                return null;
            }

            DB::table('subscriber_password_reset_pins')->where('email', $email)->delete();

            return $user;
        });

        if (! $user) {
            return back()->withErrors(['pin' => 'The PIN is invalid or expired. Request a new PIN and try again.']);
        }

        $request->session()->forget('subscriber_password_reset_pending_email');
        $request->session()->put('subscriber_password_reset_verified', [
            'email' => $user->email,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);
        $request->session()->regenerate();

        return redirect()->route('password.new');
    }

    public function newPassword(Request $request, PasswordPolicy $passwordPolicy): View|RedirectResponse
    {
        if (! $this->hasVerifiedSubscriberPin($request)) {
            $request->session()->forget('subscriber_password_reset_verified');

            return redirect()->route('password.request', ['portal' => 'subscriber']);
        }

        return view('auth.password.set', [
            'passwordPolicyDescription' => $passwordPolicy->description(),
        ]);
    }

    public function updateWithPin(Request $request, PasswordPolicy $passwordPolicy, PasswordResetAccountResolver $accountResolver): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', $passwordPolicy->rules(), 'confirmed'],
        ]);

        if (! $this->hasVerifiedSubscriberPin($request)) {
            $request->session()->forget('subscriber_password_reset_verified');

            return redirect()->route('password.request', ['portal' => 'subscriber']);
        }

        $verified = $request->session()->get('subscriber_password_reset_verified');
        $user = $accountResolver->findUser($verified['email']);

        if (! $user || $user->role !== 'SUBSCRIBER') {
            $request->session()->forget('subscriber_password_reset_verified');

            return redirect()->route('password.request', ['portal' => 'subscriber']);
        }

        $user->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();
        $request->session()->forget('subscriber_password_reset_verified');
        event(new PasswordReset($user));

        return redirect()->route('subscriber.login')->with('status', 'Your password has been reset. Sign in with your new password.');
    }

    private function hasVerifiedSubscriberPin(Request $request): bool
    {
        $verified = $request->session()->get('subscriber_password_reset_verified');

        return is_array($verified)
            && is_string($verified['email'] ?? null)
            && is_int($verified['expires_at'] ?? null)
            && now()->timestamp <= $verified['expires_at'];
    }

    private function startSubscriberPinFlow(Request $request, ?User $user, string $email): RedirectResponse
    {
        $email = mb_strtolower(trim($user?->email ?? $email));
        $request->session()->forget('subscriber_password_reset_verified');
        $request->session()->put('subscriber_password_reset_pending_email', $email);

        if ($user && ! $this->sendSubscriberPin($user)) {
            $request->session()->forget('subscriber_password_reset_pending_email');

            return back()
                ->withErrors(['email' => 'We could not send a reset PIN right now. Please try again later or contact support.'])
                ->withInput(['email' => $email]);
        }

        return redirect()
            ->route('password.pin')
            ->with('status', 'If the email belongs to a subscriber account, a six-digit reset PIN will be sent to that address.');
    }

    private function sendSubscriberPin(User $user): bool
    {
        $email = mb_strtolower(trim($user->email));
        $pin = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(10);

        DB::table('subscriber_password_reset_pins')->updateOrInsert(
            ['email' => $email],
            [
                'pin_hash' => Hash::make($pin),
                'attempts' => 0,
                'expires_at' => $expiresAt,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

        try {
            Mail::raw(
                "Your NAP Monitoring password reset PIN is {$pin}. It expires in 10 minutes. If you did not request a password reset, ignore this email.",
                fn (Message $message) => $message->to($user->email)->subject('Your subscriber password reset PIN'),
            );

            return true;
        } catch (Throwable $exception) {
            DB::table('subscriber_password_reset_pins')->where('email', $email)->delete();
            report($exception);

            return false;
        }
    }

    public function reset(Request $request, string $token, PasswordPolicy $passwordPolicy): View
    {
        return view('auth.password.reset', [
            'email' => $request->query('email'),
            'token' => $token,
            'passwordPolicyDescription' => $passwordPolicy->description(),
        ]);
    }

    public function update(Request $request, PasswordPolicy $passwordPolicy): RedirectResponse
    {
        $credentials = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', $passwordPolicy->rules(), 'confirmed'],
        ]);
        $status = Password::reset($credentials, function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'must_change_password' => false,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('landing')->with('status', 'Your password has been reset. You can now sign in.');
        }

        return back()
            ->withErrors(['email' => __($status)])
            ->withInput($request->only('email'));
    }
}
