<!DOCTYPE html>
<html lang="en">
<body>
    <p>Hello {{ $displayName }},</p>
    <p>Your subscriber application (reference {{ $referenceNo }}) has been approved.</p>
    <p>Your account is now ready to access your subscriber portal.</p>
    <p>Email: {{ $email }}</p>
    @if ($temporaryPassword)
        <p>Temporary password: {{ $temporaryPassword }}</p>
        <p>You will be asked to choose a new password before accessing your subscriber dashboard.</p>
    @else
        <p>Sign in using the password you created when you registered.</p>
    @endif
    <p><a href="{{ $loginUrl }}">Sign in to your account</a></p>
</body>
</html>
