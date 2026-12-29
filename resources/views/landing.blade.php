<div class="nap-login">
    <header class="nap-login__header">
        <a class="nap-login__brand" href="{{ route('landing') }}" aria-label="NAP Monitoring System">
            <img src="{{ asset('images/parasat-logo-white.png') }}" alt="Parasat HD">
            <span aria-hidden="true"></span>
            <strong>NAP Monitoring System</strong>
        </a>
    </header>

    <main class="nap-login__main">
        <section class="nap-login__intro">
            <div class="nap-login__eyebrow"><span></span> Network Operations · Zamboanga</div>
            <h1>Keep every<br>network<br><span>connection in<br>view.</span></h1>
            <p>Sign in to manage network equipment, access points, subscriber services, and operational records.</p>
            <div class="nap-login__capabilities" aria-label="Workspace capabilities">
                <span><i>01</i> Network Inventory</span>
                <span><i>02</i> Coverage Map</span>
                <span><i>03</i> Subscriber Operations</span>
            </div>
        </section>

        <section class="nap-login__panel" aria-label="Sign in">
            <div class="nap-login__panel-kicker">Secure Workspace</div>
            <h2>Sign in</h2>
            <p class="nap-login__panel-intro">Enter your account details to continue.</p>

            @if (session('status') || request()->query('session') === 'expired')
                <p class="nap-login__status" role="status">{{ session('status', 'Your session timed out. Please sign in again to continue.') }}</p>
            @endif

            @if ($errors->any())
                <p class="nap-login__error" role="alert">{{ $errors->first() }}</p>
            @endif

            <form class="nap-login__form" method="POST" action="{{ route('login.store') }}">
                @csrf
                <label for="email">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>

                <label for="password">Password</label>
                <div class="nap-login__password">
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    <button type="button" aria-label="Show password" aria-pressed="false" aria-controls="password">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>

                <label class="nap-login__remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Remember me</label>

                @if ($captchaPrompt)
                    <div class="nap-login__captcha">
                        <label for="captcha_answer">Numeric check: {{ $captchaPrompt }}</label>
                        <input id="captcha_answer" name="captcha_answer" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="2" onbeforeinput="if (event.data && /[^0-9]/.test(event.data)) event.preventDefault()" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 2)" autocomplete="off" required>
                    </div>
                @endif

                <x-turnstile action="portal_login" />

                <button class="nap-login__submit" type="submit">Sign in</button>
                <a class="nap-login__forgot" href="{{ route('password.request', ['portal' => 'unified']) }}">Forgot password?</a>
            </form>
        </section>
    </main>

    <footer class="nap-login__footer">
        <span>Parasat Cable TV, Inc.</span>
        <span>NAP Monitoring System · Zamboanga City, Philippines</span>
    </footer>
</div>

<script>
    document.querySelectorAll('.nap-login__password button').forEach((button) => {
        button.addEventListener('click', () => {
            const password = document.getElementById(button.getAttribute('aria-controls'));
            const isVisible = password.type === 'text';
            password.type = isVisible ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(!isVisible));
            button.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
        });
    });
</script>
@include('components.numeric-input-guard')
