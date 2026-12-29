<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<body>
    <p>Hello {{ $user->display_name }},</p>
    <p>We received a request to reset the password for your {{ config('app.name') }} account.</p>
    <p><a href="{{ $resetUrl }}">Reset your password</a></p>
    <p>This link expires in {{ $expirationMinutes }} minutes. If you did not request a reset, you can ignore this email.</p>
</body>
</html>
