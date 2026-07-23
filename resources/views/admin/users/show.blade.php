@extends('layouts.admin')

@section('title', $user->name)
@section('breadcrumb', 'Users / '.$user->name)

@section('content')
<div class="page-heading detail-heading">
    <div class="detail-identity">
        <a class="back-button" href="{{ route('admin.users.index') }}">←</a>
        <span class="profile-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
        <div><span class="page-eyebrow">USER PROFILE</span><h1>{{ $user->name }}</h1><p>{{ $user->email }} · Joined {{ $user->created_at->format('F j, Y') }}</p></div>
    </div>
    <div class="detail-actions">
        <form method="POST" action="{{ route('admin.users.active', $user) }}" data-confirm="{{ $user->is_active ? 'Suspend this account and revoke all active devices?' : 'Reactivate this account?' }}">@csrf<button class="button {{ $user->is_active ? 'button-outline-admin' : 'button-admin' }}" type="submit">{{ $user->is_active ? 'Suspend account' : 'Reactivate account' }}</button></form>
        @unless ($user->email_verified_at)
            <form method="POST" action="{{ route('admin.users.verify', $user) }}">@csrf<button class="button button-admin" type="submit">Verify email</button></form>
        @endunless
        <form method="POST" action="{{ route('admin.users.tokens.destroy', $user) }}" data-confirm="Revoke access for every signed-in device?">@csrf @method('DELETE')<button class="button button-outline-admin" type="submit"><x-icon name="key" size="16"/>Revoke devices</button></form>
    </div>
</div>

<div class="profile-stat-grid">
    <div><span>Protected files</span><strong>{{ number_format($user->files_count) }}</strong></div>
    <div><span>Backup sessions</span><strong>{{ number_format($user->backup_sessions_count) }}</strong></div>
    <div><span>AI searches</span><strong>{{ number_format($user->search_queries_count) }}</strong></div>
    <div><span>Account status</span><strong class="{{ $user->is_active ? 'text-success' : 'text-warning' }}">{{ $user->is_active ? 'Active' : 'Suspended' }}</strong></div>
</div>

<div class="profile-grid">
    <section class="admin-card profile-info-card">
        <div class="card-heading"><div><span>ACCOUNT</span><h2>Account details</h2></div></div>
        <dl class="detail-list">
            <div><dt>Public identifier</dt><dd><code>{{ $user->public_id }}</code></dd></div>
            <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
            <div><dt>Account state</dt><dd><span class="status-badge {{ $user->is_active ? 'status-completed' : 'status-failed' }}">{{ $user->is_active ? 'Active' : 'Suspended' }}</span></dd></div>
            <div><dt>AI indexing consent</dt><dd><span class="status-badge {{ $user->ai_indexing_consent ? 'status-completed' : 'status-cancelled' }}">{{ $user->ai_indexing_consent ? 'Granted' : 'Not granted' }}</span></dd></div>
            <div><dt>Consent updated</dt><dd>{{ $user->ai_consent_at?->format('M j, Y · H:i') ?? 'Not available' }}</dd></div>
            <div><dt>Last profile update</dt><dd>{{ $user->updated_at->diffForHumans() }}</dd></div>
        </dl>
    </section>
    <section class="admin-card danger-card">
        <div class="card-heading"><div><span>SECURITY</span><h2>Administrative actions</h2></div></div>
        <div class="danger-action">
            <div><strong>{{ $user->is_active ? 'Suspend customer access' : 'Reactivate customer access' }}</strong><p>{{ $user->is_active ? 'Blocks new logins and revokes every active device without deleting data.' : 'Allows the customer to sign in and use the service again.' }}</p></div>
            <form method="POST" action="{{ route('admin.users.active', $user) }}" data-confirm="{{ $user->is_active ? 'Suspend this account?' : 'Reactivate this account?' }}">@csrf<button class="button button-outline-admin" type="submit">{{ $user->is_active ? 'Suspend' : 'Reactivate' }}</button></form>
        </div>
        <div class="danger-action">
            <div><strong>Revoke all device sessions</strong><p>Immediately signs this user out from every mobile or web device.</p></div>
            <form method="POST" action="{{ route('admin.users.tokens.destroy', $user) }}" data-confirm="Revoke all active device tokens?">@csrf @method('DELETE')<button class="button button-outline-admin" type="submit">Revoke</button></form>
        </div>
        <div class="danger-action">
            <div><strong>Delete customer account</strong><p>Securely removes stored objects, tokens, and associated database records.</p></div>
            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Permanently delete {{ $user->name }} and all associated records? This cannot be undone.">@csrf @method('DELETE')<button class="button button-danger" type="submit">Delete user</button></form>
        </div>
    </section>
</div>

<div class="dashboard-grid lower-grid">
    <section class="admin-card table-card">
        <div class="card-heading"><div><span>FILES</span><h2>Recent files</h2></div><a href="{{ route('admin.files.index', ['search' => $user->email]) }}">View all <x-icon name="arrow" size="14"/></a></div>
        <div class="compact-list">
            @forelse ($user->files as $file)
                <a href="{{ route('admin.files.index', ['search' => $file->name]) }}"><span class="backup-list-icon"><x-icon name="files" size="17"/></span><span class="list-main"><strong>{{ $file->name }}</strong><small>{{ ucfirst($file->category->value) }} · {{ $file->version_count }} version(s)</small></span><span class="list-date">{{ $file->created_at->diffForHumans() }}</span></a>
            @empty <div class="empty-state">This user has no protected files.</div> @endforelse
        </div>
    </section>
    <section class="admin-card table-card">
        <div class="card-heading"><div><span>ACTIVITY</span><h2>Recent backups</h2></div><a href="{{ route('admin.backups.index', ['search' => $user->email]) }}">View all <x-icon name="arrow" size="14"/></a></div>
        <div class="compact-list">
            @forelse ($user->backupSessions as $backup)
                <a href="{{ route('admin.backups.index', ['search' => $backup->public_id]) }}"><span class="backup-list-icon"><x-icon name="backup" size="17"/></span><span class="list-main"><strong>{{ $backup->files_uploaded }} files uploaded</strong><small>{{ App\Support\AdminFormat::bytes($backup->bytes_uploaded) }} · {{ $backup->started_at->format('M j, H:i') }}</small></span><span class="status-badge status-{{ $backup->status->value }}">{{ ucfirst($backup->status->value) }}</span></a>
            @empty <div class="empty-state">This user has no backup sessions.</div> @endforelse
        </div>
    </section>
</div>
@endsection
