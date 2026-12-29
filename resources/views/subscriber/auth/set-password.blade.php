<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1236a6">
    <title>Set your password · {{ config('app.name', 'NAP Monitoring') }}</title>
    <style>
        *{box-sizing:border-box}body{min-height:100vh;margin:0;padding:24px;display:grid;place-items:center;background:linear-gradient(135deg,#edf3ff,#f8faff);color:#17264b;font-family:Arial,sans-serif}.card{width:min(100%,430px);padding:32px;border:1px solid #dbe4f4;border-radius:20px;background:#fff;box-shadow:0 22px 65px #17346a16}.brand{margin:0 0 24px;color:#244ed2;font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}h1{margin:0;color:#14254c;font-size:28px;letter-spacing:-.03em}.intro{margin:12px 0 24px;color:#687694;font-size:14px;line-height:1.6}label{display:block;margin:18px 0 7px;color:#26385f;font-size:13px;font-weight:700}input{width:100%;min-height:48px;padding:0 13px;border:1px solid #cbd5e7;border-radius:9px;background:#fff;color:#17264b;font:inherit}input:focus{border-color:#3159d6;outline:3px solid #3159d625}.password-field{position:relative}.password-field input{padding-right:50px}.toggle{position:absolute;top:50%;right:6px;width:38px;height:38px;min-height:38px;margin:0;transform:translateY(-50%);border:0;border-radius:8px;background:transparent;color:#687694;cursor:pointer}.toggle svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.7}.toggle .off,.toggle[aria-pressed="true"] .on{display:none}.toggle[aria-pressed="true"] .off{display:inline}.error{margin:7px 0 0;color:#b42336;font-size:12px}.requirements{margin:15px 0 0;color:#6c7892;font-size:12px;line-height:1.55}.submit{width:100%;min-height:49px;margin-top:24px;border:0;border-radius:9px;background:#214bd1;color:#fff;font-size:14px;font-weight:800;cursor:pointer}.submit:hover{background:#173cae}@media(max-width:520px){body{padding:16px}.card{padding:26px 22px}}
    </style>
</head>
<body>
    <main class="card">
        <p class="brand">Parasat HD · Subscriber Portal</p>
        <h1>Set your password</h1>
        <p class="intro">Your email is verified. Choose a new password to finish setting up your account.</p>
        <form method="POST" action="{{ route('subscriber.password.change.update') }}">
            @csrf
            @method('PUT')
            <label for="password">New password</label>
            <div class="password-field">
                <input id="password" name="password" type="password" autocomplete="new-password" required autofocus>
                <button class="toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="password"><svg class="on" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 3.3-.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button>
            </div>
            @error('password')<p class="error">{{ $message }}</p>@enderror

            <label for="password_confirmation">Confirm new password</label>
            <div class="password-field">
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                <button class="toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="password_confirmation"><svg class="on" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 3.3-.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button>
            </div>
            @error('password_confirmation')<p class="error">{{ $message }}</p>@enderror

            <p class="requirements">Password requirements: {{ $passwordPolicyDescription }}</p>
            <button class="submit" type="submit">Save password and sign in</button>
        </form>
    </main>
    <script>
        document.querySelectorAll('.toggle').forEach((button) => button.addEventListener('click', () => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(!visible));
            button.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
        }));
    </script>
</body>
</html>
