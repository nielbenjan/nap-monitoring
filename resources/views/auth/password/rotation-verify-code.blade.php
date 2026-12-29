<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#1236a6">
    <title>Enter verification code · {{ config('app.name', 'NAP Monitoring') }}</title>
    <style>
        *{box-sizing:border-box}body{min-height:100vh;margin:0;padding:24px;display:grid;place-items:center;background:linear-gradient(135deg,#edf3ff,#f8faff);color:#17264b;font-family:Arial,sans-serif}.card{width:min(100%,590px);padding:clamp(26px,5vw,46px);border:1px solid #dbe4f4;border-radius:24px;background:#fff;box-shadow:0 22px 65px #17346a16}.brand{margin:0 0 28px;color:#244ed2;font-size:14px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}.brand span{color:#94a3b8;padding:0 .35rem}h1{margin:0;color:#14254c;font-size:clamp(28px,5vw,38px);letter-spacing:-.04em}.intro{margin:14px 0 22px;color:#687694;font-size:16px;line-height:1.65}.email{color:#26385f;font-weight:700;overflow-wrap:anywhere}label{display:block;margin:18px 0 8px;color:#26385f;font-size:14px;font-weight:700}input{width:100%;min-height:54px;padding:0 14px;border:1px solid #cbd5e7;border-radius:12px;background:#fff;color:#17264b;font:inherit;font-size:16px;letter-spacing:.18em}input:focus{border-color:#3159d6;outline:3px solid #3159d625}.error,.notice{margin:8px 0 0;font-size:13px;line-height:1.5}.error{color:#b42336}.notice{color:#2358c9}.submit{width:100%;min-height:56px;margin-top:24px;border:0;border-radius:12px;background:#214bd1;color:#fff;font-size:16px;font-weight:800;cursor:pointer}.submit:hover{background:#173cae}.resend{margin:16px 0 0;text-align:center}.resend button{border:0;background:transparent;color:#214bd1;font:inherit;font-size:14px;text-decoration:underline;cursor:pointer}.signout{margin:16px 0 0;text-align:center}.signout button{border:0;background:transparent;color:#687694;font:inherit;text-decoration:underline;cursor:pointer}@media(max-width:520px){body{padding:16px}.card{padding:26px 22px;border-radius:18px}.brand{font-size:11px;margin-bottom:22px}.intro{font-size:14px}}
    </style>
</head>
<body>
    <main class="card">
        <p class="brand">Parasat HD <span>·</span> Staff Portal</p>
        <h1>Enter your code</h1>
        <p class="intro">We sent a six-digit verification code to <span class="email">{{ $email }}</span>. The code expires in 10 minutes.</p>
        @if (session('password_rotation_code_sent'))<p class="notice" role="status">{{ session('password_rotation_code_sent') }}</p>@endif
        <form method="POST" action="{{ route('password.rotation.verify-code') }}">
            @csrf
            <label for="pin">Email verification code</label>
            <input id="pin" name="pin" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
            @error('pin')<p class="error">{{ $message }}</p>@enderror
            <button class="submit" type="submit">Verify code</button>
        </form>
        <form class="resend" method="POST" action="{{ route('password.rotation.send-code') }}">
            @csrf<input type="hidden" name="email" value="{{ $email }}"><button type="submit">Send a new code</button>
        </form>
        <form class="signout" method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
    </main>
    @include('components.numeric-input-guard')
</body>
</html>
