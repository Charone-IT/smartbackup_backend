<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Smart Backup is an autonomous vault for your files — encrypted backup, AI content search, and instant version recovery on every device.">
    <meta name="theme-color" content="#05070f">
    <meta property="og:title" content="Smart Backup — The autonomous vault for everything you can't lose">
    <meta property="og:description" content="Encrypted, always-on backup with AI content search and one-tap recovery.">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ asset('images/smart-backup-logo.png') }}">
    <title>@yield('title', 'Smart Backup — The autonomous vault for your files')</title>
    <link rel="icon" href="{{ asset('images/smart-backup-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body class="site-body">
    <header class="site-header" data-site-header>
        <div class="site-container nav-wrap">
            <a class="brand" href="{{ route('home') }}" aria-label="Smart Backup home">
                <img src="{{ asset('images/smart-backup-icon.png') }}" alt="" width="38" height="38">
                <span>Smart<strong>Backup</strong></span>
            </a>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-navigation" data-nav-toggle>
                <span></span><span></span><span></span>
                <span class="sr-only">Toggle navigation</span>
            </button>
            <nav id="site-navigation" class="site-nav" data-site-nav>
                <a href="#features">Features</a>
                <a href="#how">How it works</a>
                <a href="#pricing">Pricing</a>
                <a href="#faq">FAQ</a>
                <a class="nav-admin" href="{{ route('admin.login') }}">Admin</a>
                <a class="btn btn-primary btn-sm" href="#get-started">Open your vault</a>
            </nav>
        </div>
    </header>

    <main>@yield('content')</main>

    <footer class="site-footer">
        <div class="site-container footer-grid">
            <div>
                <a class="brand brand-light" href="{{ route('home') }}">
                    <img src="{{ asset('images/smart-backup-icon.png') }}" alt="" width="34" height="34">
                    <span>Smart<strong>Backup</strong></span>
                </a>
                <p>An autonomous vault for the files, photos, and memories you can't afford to lose.</p>
            </div>
            <div>
                <h3>Product</h3>
                <a href="#features">Features</a>
                <a href="#how">How it works</a>
                <a href="#pricing">Pricing</a>
                <a href="https://smartbackup.fobs.dev/api/v1/health" rel="noopener">API status</a>
            </div>
            <div>
                <h3>Company</h3>
                <a href="mailto:hello@smartbackup.com">Contact</a>
                <a href="{{ route('admin.login') }}">Admin portal</a>
                <a href="#faq">Support</a>
            </div>
            <div>
                <h3>Get the app</h3>
                <a href="#get-started">iPhone &amp; iPad</a>
                <a href="#get-started">Android</a>
                <a href="#get-started">Desktop &amp; Web</a>
            </div>
        </div>
        <div class="site-container footer-bottom">
            <span>© {{ now()->year }} Smart Backup. Built for privacy.</span>
            <span>Encrypted · Versioned · Recoverable</span>
        </div>
    </footer>

    <script src="{{ asset('js/landing.js') }}" defer></script>
</body>
</html>
