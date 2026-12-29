<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1236a6">
    <title>Enter verification code · {{ config('app.name', 'NAP Monitoring') }}</title>
    <style>
        *{box-sizing:border-box}body{min-height:100vh;margin:0;padding:24px;display:grid;place-items:center;background:linear-gradient(135deg,#edf3ff,#f8faff);color:#17264b;font-family:Arial,sans-serif}.card{width:min(100%,430px);padding:32px;border:1px solid #dbe4f4;border-radius:20px;background:#fff;box-shadow:0 22px 65px #17346a16}.brand{margin:0 0 24px;color:#244ed2;font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}h1{margin:0;color:#14254c;font-size:28px;letter-spacing:-.03em}.intro{margin:12px 0 24px;color:#687694;font-size:14px;line-height:1.6}.email{color:#26385f;font-weight:700;overflow-wrap:anywhere}label{display:block;margin:18px 0 7px;color:#26385f;font-size:13px;font-weight:700}input{width:100%;min-height:50px;padding:0 13px;border:1px solid #cbd5e7;border-radius:9px;background:#fff;color:#17264b;font:inherit;letter-spacing:.18em}input:focus{border-color:#3159d6;outline:3px solid #3159d625}.error{margin:7px 0 0;color:#b42336;font-size:12px}.notice{margin:15px 0 0;color:#2358c9;font-size:13px;line-height:1.5}button{width:100%;min-height:48px;margin-top:22px;border:0;border-radius:9px;background:#214bd1;color:#fff;font-size:14px;font-weight:800;cursor:pointer}button:hover{background:#173cae}.resend{margin-top:15px;text-align:center}.resend button{min-height:auto;margin:0;padding:5px;background:transparent;color:#214bd1;font-size:13px}.resend button:hover{background:transparent;text-decoration:underline}@media(max-width:520px){body{padding:16px}.card{padding:26px 22px}}
    </style>
</head>
<body>
    <main class="card">
        <p class="brand">Parasat HD · Subscriber Portal</p>
        <h1>Enter your code</h1>
        <p class="intro">We sent a six-digit verification code to <span class="email">{{ $email }}</span>. The code expires in 10 minutes.</p>
        @if (session('password_change_code_sent'))<p class="notice" role="status">{{ session('password_change_code_sent') }}</p>@endif
        <form method="POST" action="{{ route('subscriber.password.change.verify.submit') }}">
            @csrf
            <label for="pin">Verification code</label>
            <input id="pin" name="pin" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
            @error('pin')<p class="error">{{ $message }}</p>@enderror
            <button type="submit">Verify code</button>
        </form>
        <form class="resend" method="POST" action="{{ route('subscriber.password.change.send-code') }}">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">
            <button type="submit">Send a new code</button>
        </form>
    </main>
@include('components.numeric-input-guard')
</body>
</html>
