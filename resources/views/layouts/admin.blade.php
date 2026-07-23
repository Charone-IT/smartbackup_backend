<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07152f">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Administration') · Smart Backup</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar" data-admin-sidebar>
            <div class="admin-brand">
                <img src="{{ asset('images/smart-backup-icon.png') }}" alt="" width="42" height="42">
                <div><span>Smart Backup</span><small>Administration</small></div>
            </div>
            <nav class="admin-nav" aria-label="Administration">
                <span class="admin-nav-label">OVERVIEW</span>
                <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><x-icon name="dashboard"/>Dashboard</a>
                <span class="admin-nav-label">MANAGEMENT</span>
                <a class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><x-icon name="users"/>Users</a>
                <a class="{{ request()->routeIs('admin.files.*') ? 'active' : '' }}" href="{{ route('admin.files.index') }}"><x-icon name="files"/>Files</a>
                <a class="{{ request()->routeIs('admin.backups.*') ? 'active' : '' }}" href="{{ route('admin.backups.index') }}"><x-icon name="backup"/>Backup activity</a>
                <a class="{{ request()->routeIs('admin.searches.*') ? 'active' : '' }}" href="{{ route('admin.searches.index') }}"><x-icon name="search"/>AI searches</a>
                <span class="admin-nav-label">SYSTEM</span>
                <a href="https://api.fobs.dev/api/v1/health" target="_blank" rel="noopener"><x-icon name="shield"/>API health<x-icon class="nav-end" name="external" size="14"/></a>
                <a class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}"><x-icon name="settings"/>Admin settings</a>
                <a href="{{ route('home') }}" target="_blank"><x-icon name="external"/>View website</a>
            </nav>
            <div class="admin-user">
                <div class="admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" title="Sign out"><x-icon name="logout" size="18"/></button>
                </form>
            </div>
        </aside>
        <div class="admin-overlay" data-admin-overlay></div>

        <div class="admin-main">
            <header class="admin-topbar">
                <button class="admin-menu-button" type="button" data-admin-menu aria-label="Open navigation"><x-icon name="menu"/></button>
                <div class="admin-breadcrumb">
                    <span>Smart Backup</span><b>/</b><strong>@yield('breadcrumb', 'Dashboard')</strong>
                </div>
                <div class="admin-top-actions">
                    <a class="status-pill" href="https://api.fobs.dev/api/v1/health" target="_blank" rel="noopener"><i></i>API operational</a>
                    <a class="icon-button" href="{{ route('admin.settings.edit') }}" title="Administrator settings"><x-icon name="settings"/></a>
                </div>
            </header>
            <main class="admin-content">
                @if (session('success'))
                    <div class="flash flash-success" role="status"><x-icon name="check"/><span>{{ session('success') }}</span><button type="button" data-dismiss>×</button></div>
                @endif
                @if ($errors->any())
                    <div class="flash flash-error" role="alert"><span>{{ $errors->first() }}</span><button type="button" data-dismiss>×</button></div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
