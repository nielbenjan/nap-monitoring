<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#1236a6">
    <title>Set your password · {{ config('app.name', 'NAP Monitoring') }}</title>
    <style>
        *{box-sizing:border-box}body{min-height:100vh;margin:0;padding:24px;display:grid;place-items:center;background:linear-gradient(135deg,#edf3ff,#f8faff);color:#17264b;font-family:Arial,sans-serif}.card{width:min(100%,590px);padding:clamp(26px,5vw,46px);border:1px solid #dbe4f4;border-radius:24px;background:#fff;box-shadow:0 22px 65px #17346a16}.brand{margin:0 0 28px;color:#244ed2;font-size:14px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}.brand span{color:#94a3b8;padding:0 .35rem}h1{margin:0;color:#14254c;font-size:clamp(28px,5vw,38px);letter-spacing:-.04em}.intro{margin:14px 0 22px;color:#687694;font-size:16px;line-height:1.65}.deadline{margin:-8px 0 20px;padding:12px 14px;border:1px solid #f4d58b;border-radius:10px;background:#fff8e6;color:#765813;font-size:13px;line-height:1.5}.field{margin-top:18px}label{display:block;margin:0 0 8px;color:#26385f;font-size:14px;font-weight:700}.password-field{position:relative}.password-field input{width:100%;min-height:54px;padding:0 54px 0 14px;border:1px solid #cbd5e7;border-radius:12px;background:#fff;color:#17264b;font:inherit;font-size:16px}.password-field input:focus{border-color:#3159d6;outline:3px solid #3159d625}.toggle{position:absolute;top:50%;right:7px;width:40px;height:40px;display:grid;place-items:center;transform:translateY(-50%);border:0;border-radius:9px;background:transparent;color:#687694;cursor:pointer}.toggle:hover{background:#f1f5ff;color:#244ed2}.toggle svg{width:21px;height:21px;fill:none;stroke:currentColor;stroke-width:1.7}.toggle .off,.toggle[aria-pressed="true"] .on{display:none}.toggle[aria-pressed="true"] .off{display:block}.error{margin:7px 0 0;color:#b42336;font-size:13px}.requirements{margin:17px 0 0;color:#6c7892;font-size:13px;line-height:1.55}.submit{width:100%;min-height:56px;margin-top:24px;border:0;border-radius:12px;background:#214bd1;color:#fff;font-size:16px;font-weight:800;cursor:pointer}.submit:hover{background:#173cae}.signout{margin:16px 0 0;text-align:center}.signout button{border:0;background:transparent;color:#687694;font:inherit;font-size:14px;text-decoration:underline;cursor:pointer}@media(max-width:520px){body{padding:16px}.card{padding:26px 22px;border-radius:18px}.brand{font-size:11px;margin-bottom:22px}.intro{font-size:14px}}
    </style>
</head>
<body>
    <main class="card">
        <p class="brand">Parasat HD <span>·</span> Staff Portal</p>
        <h1>Set your password</h1>
        <p class="intro">Your email is verified. Choose a new password to continue using the system.</p>
        @if ($expiredAt)<p class="deadline">Your current password reached its change deadline on {{ $expiredAt->format('F j, Y') }}.</p>@endif
        <form method="POST" action="{{ route('password.rotation.update') }}">
            @csrf @method('PUT')
            @foreach (['password' => 'New password', 'password_confirmation' => 'Confirm new password'] as $field => $label)
                <div class="field">
                    <label for="{{ $field }}">{{ $label }}</label>
                    <div class="password-field">
                        <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="new-password" required @if ($loop->first) autofocus @endif>
                        <button class="toggle" type="button" aria-label="Show {{ strtolower($label) }}" aria-pressed="false" aria-controls="{{ $field }}"><svg class="on" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 3.3-.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button>
                    </div>
                    @error($field, 'passwordRotation')<p class="error">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <p class="requirements">Password requirements: {{ $passwordPolicyDescription }}</p>
            <button class="submit" type="submit">Save password and sign in</button>
        </form>
        <form class="signout" method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
    </main>
    <script>
        document.querySelectorAll('.toggle').forEach((button) => button.addEventListener('click', () => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            const visible = input.type === 'text';
            const label = input.id === 'password_confirmation' ? 'password confirmation' : 'new password';
            input.type = visible ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(!visible));
            button.setAttribute('aria-label', `${visible ? 'Show' : 'Hide'} ${label}`);
        }));
    </script>
</body>
</html>
