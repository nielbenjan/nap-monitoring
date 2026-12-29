<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class PasswordRotationController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role !== 'SUBSCRIBER', 403);

        if (! $this->requiresRotation($user)) {
            return redirect()->to($user->dashboardRoute());
        }

        $verified = $request->session()->get('staff_password_rotation_verified');
        if ($this->hasVerifiedCode($verified, $user)) {
            return redirect()->route('password.rotation.set');
        }

        return view('auth.password.rotation-verify', ['email' => $user->email]);
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role !== 'SUBSCRIBER' && $this->requiresRotation($user), 403);

        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        if (! hash_equals(mb_strtolower(trim($user->email)), mb_strtolower(trim($data['email'])))) {
            return back()->withErrors(['email' => 'Enter the email address registered to this staff account.'])->withInput();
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
                fn (Message $message) => $message->to($user->email)->subject('Verify your staff password change'),
            );
        } catch (Throwable $exception) {
            DB::table('subscriber_password_reset_pins')->where('email', $email)->delete();
            report($exception);

            return back()->withErrors(['email' => 'We could not send a verification code right now. Please try again later.'])->withInput();
        }

        $request->session()->put('staff_password_rotation_pending_email', $email);

        return redirect()->route('password.rotation.verify')->with('password_rotation_code_sent', 'A six-digit verification code was sent to your email. It expires in 10 minutes.');
    }

    public function verify(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('staff_password_rotation_pending_email');
        if (! is_string($email)) {
            return redirect()->route('password.rotation.show');
        }

        return view('auth.password.rotation-verify-code', ['email' => $email]);
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role !== 'SUBSCRIBER' && $this->requiresRotation($user), 403);

        $data = $request->validate(['pin' => ['required', 'digits:6']]);
        $email = $request->session()->get('staff_password_rotation_pending_email');
        if (! is_string($email) || ! hash_equals(mb_strtolower(trim($user->email)), $email)) {
            return redirect()->route('password.rotation.show');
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

        $request->session()->put('staff_password_rotation_verified', [
            'user_id' => (string) $user->getKey(),
            'email' => $email,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);
        $request->session()->forget('staff_password_rotation_pending_email');

        return redirect()->route('password.rotation.set');
    }

    public function setPassword(Request $request, PasswordPolicy $passwordPolicy): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role !== 'SUBSCRIBER', 403);
        if (! $this->requiresRotation($user)) {
            return redirect()->to($user->dashboardRoute());
        }

        if (! $this->hasVerifiedCode($request->session()->get('staff_password_rotation_verified'), $user)) {
            $request->session()->forget('staff_password_rotation_verified');

            return redirect()->route('password.rotation.show');
        }

        $passwordSetAt = $user->password_changed_at ?? $user->first_login_at ?? $user->created_at;

        return view('auth.password.rotation', [
            'passwordPolicyDescription' => $passwordPolicy->description(),
            'expiredAt' => $passwordSetAt?->copy()->addDays(60),
        ]);
    }

    public function update(Request $request, PasswordPolicy $passwordPolicy): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role !== 'SUBSCRIBER' && $this->requiresRotation($user), 403);
        if (! $this->hasVerifiedCode($request->session()->get('staff_password_rotation_verified'), $user)) {
            $request->session()->forget('staff_password_rotation_verified');

            return redirect()->route('password.rotation.show');
        }

        $data = $request->validateWithBag('passwordRotation', [
            'password' => ['required', 'string', $passwordPolicy->rules(), 'confirmed'],
        ]);

        if (Hash::check($data['password'], $user->getAuthPassword())) {
            return back()->withErrors(['password' => 'Choose a password different from your current password.'], 'passwordRotation');
        }

        $user->password = $data['password'];
        $user->must_change_password = false;
        $user->save();
        $request->session()->forget(['staff_password_rotation_verified', 'staff_password_rotation_pending_email']);

        $loginRoute = $user->role === 'ADMIN' ? 'filament.admin.auth.login' : 'filament.staff.auth.login';
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($loginRoute)->with('status', 'Your password has been changed. Sign in again with your new password to continue.');
    }

    private function requiresRotation(User $user): bool
    {
        if ($user->role === 'ADMIN') {
            return false;
        }

        $passwordSetAt = $user->password_changed_at ?? $user->first_login_at ?? $user->created_at;

        return $user->must_change_password
            || ($passwordSetAt !== null && now()->greaterThanOrEqualTo($passwordSetAt->copy()->addDays(60)));
    }

    private function hasVerifiedCode(mixed $verified, User $user): bool
    {
        return is_array($verified)
            && is_string($verified['email'] ?? null)
            && hash_equals(mb_strtolower(trim($user->email)), $verified['email'])
            && ($verified['user_id'] ?? null) === (string) $user->getKey()
            && is_int($verified['expires_at'] ?? null)
            && now()->timestamp <= $verified['expires_at'];
    }
}
