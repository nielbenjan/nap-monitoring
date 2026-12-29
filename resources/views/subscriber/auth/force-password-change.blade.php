<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1236a6">
    <title>Verify your email · {{ config('app.name', 'NAP Monitoring') }}</title>
    <style>
        *{box-sizing:border-box}body{min-height:100vh;margin:0;padding:24px;display:grid;place-items:center;background:linear-gradient(135deg,#edf3ff,#f8faff);color:#17264b;font-family:Arial,sans-serif}.card{width:min(100%,430px);padding:32px;border:1px solid #dbe4f4;border-radius:20px;background:#fff;box-shadow:0 22px 65px #17346a16}.brand{margin:0 0 24px;color:#244ed2;font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}h1{margin:0;color:#14254c;font-size:28px;letter-spacing:-.03em}.intro{margin:12px 0 24px;color:#687694;font-size:14px;line-height:1.6}label{display:block;margin:18px 0 7px;color:#26385f;font-size:13px;font-weight:700}input{width:100%;min-height:48px;padding:0 13px;border:1px solid #cbd5e7;border-radius:9px;background:#fff;color:#17264b;font:inherit}input:focus{border-color:#3159d6;outline:3px solid #3159d625}.error{margin:7px 0 0;color:#b42336;font-size:12px}button{width:100%;min-height:48px;margin-top:22px;border:0;border-radius:9px;background:#214bd1;color:#fff;font-size:14px;font-weight:800;cursor:pointer}button:hover{background:#173cae}@media(max-width:520px){body{padding:16px}.card{padding:26px 22px}}
    </style>
</head>
<body>
    <main class="card">
        <p class="brand">Parasat HD · Subscriber Portal</p>
        <h1>Verify your email</h1>
        <p class="intro">Enter the email address registered to your subscriber account. We’ll send a one-time code before you can set your password.</p>
        <form method="POST" action="{{ route('subscriber.password.change.send-code') }}">
            @csrf
            <label for="email">Account email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required autofocus>
            @error('email')<p class="error">{{ $message }}</p>@enderror
            <button type="submit">Send verification code</button>
        </form>
    </main>
</body>
</html>
