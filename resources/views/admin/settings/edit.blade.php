@extends('layouts.admin')

@section('title', 'Admin settings')
@section('breadcrumb', 'Admin settings')

@section('content')
<div class="page-heading">
    <div><span class="page-eyebrow">ADMINISTRATOR ACCOUNT</span><h1>Settings</h1><p>Manage your administrator identity and secure sign-in password.</p></div>
</div>

<div class="settings-grid">
    <section class="admin-card settings-card">
        <div class="card-heading"><div><span>PROFILE</span><h2>Administrator details</h2></div></div>
        <p class="settings-intro">These details identify your account within the administration console.</p>
        <form class="settings-form" method="POST" action="{{ route('admin.settings.profile') }}">
            @csrf
            @method('PATCH')
            <label for="name">Display name</label>
            <input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="255">
            @error('name')<small class="field-error">{{ $message }}</small>@enderror
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255">
            @error('email')<small class="field-error">{{ $message }}</small>@enderror
            <button class="button button-admin" type="submit">Save profile</button>
        </form>
    </section>

    <section class="admin-card settings-card">
        <div class="card-heading"><div><span>SECURITY</span><h2>Change password</h2></div><x-icon name="key" size="19"/></div>
        <p class="settings-intro">Use at least eight characters with both letters and numbers.</p>
        <form class="settings-form" method="POST" action="{{ route('admin.settings.password') }}">
            @csrf
            @method('PUT')
            <label for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
            @error('current_password')<small class="field-error">{{ $message }}</small>@enderror
            <label for="new_password">New password</label>
            <input id="new_password" name="password" type="password" autocomplete="new-password" required>
            @error('password')<small class="field-error">{{ $message }}</small>@enderror
            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            <button class="button button-admin" type="submit">Update password</button>
        </form>
    </section>
</div>

<section class="admin-card settings-note">
    <x-icon name="shield" size="22"/>
    <div><strong>Security recommendation</strong><p>The seeded password provides initial access. Change it here before exposing the administration portal publicly, and store the replacement in a password manager.</p></div>
</section>
@endsection
