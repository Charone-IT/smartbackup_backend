<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#07152f">
    <title>Administrator sign in · Smart Backup</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="login-body">
    <div class="login-shell">
        <section class="login-showcase">
            <a class="brand brand-light" href="{{ route('home') }}">
                <img src="{{ asset('images/smart-backup-icon.png') }}" alt="" width="46" height="46">
                <span>Smart <strong>Backup</strong></span>
            </a>
            <div class="login-showcase-copy">
                <span class="login-eyebrow">SECURE OPERATIONS</span>
                <h1>One clear view of your entire backup service.</h1>
                <p>Monitor users, storage, backup health, and intelligent search performance from a protected control center.</p>
                <div class="login-feature"><span>✓</span><div><strong>Live operational insight</strong><small>Understand service activity at a glance.</small></div></div>
                <div class="login-feature"><span>✓</span><div><strong>Responsible account control</strong><small>Verify users and revoke device access safely.</small></div></div>
                <div class="login-feature"><span>✓</span><div><strong>Complete audit visibility</strong><small>Inspect backup and AI search activity.</small></div></div>
            </div>
            <small class="login-legal">Authorized Smart Backup personnel only.</small>
        </section>
        <main class="login-panel">
            <div class="login-card">
                <div class="login-mobile-brand">
                    <img src="{{ asset('images/smart-backup-icon.png') }}" alt="" width="54" height="54">
                </div>
                <span class="login-kicker">ADMINISTRATION PORTAL</span>
                <h2>Welcome back</h2>
                <p>Sign in with your administrator credentials to continue.</p>

                @if ($errors->any())
                    <div class="login-error">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" class="login-form">
                    @csrf
                    <label for="email">Email address</label>
                    <div class="input-wrap">
                        <span>@</span>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="admin@smartbackup.com" required autofocus>
                    </div>
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <span>⌁</span>
                        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required data-password-input>
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password">Show</button>
                    </div>
                    <label class="check-label">
                        <input type="checkbox" name="remember" value="1">
                        <span>Keep me signed in on this device</span>
                    </label>
                    <button class="button button-primary login-submit" type="submit">Sign in securely <span>→</span></button>
                </form>
                <div class="login-help"><x-icon name="shield" size="18"/><span>This area is protected by secure session authentication and rate limiting.</span></div>
                <a class="back-home" href="{{ route('home') }}">← Return to showcase website</a>
            </div>
        </main>
    </div>
</body>
</html>
