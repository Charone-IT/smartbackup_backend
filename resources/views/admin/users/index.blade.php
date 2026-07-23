@extends('layouts.admin')

@section('title', 'Users')
@section('breadcrumb', 'Users')

@section('content')
<div class="page-heading">
    <div><span class="page-eyebrow">ACCOUNT MANAGEMENT</span><h1>Users</h1><p>Review customer accounts, verification, files, and backup activity.</p></div>
    <div class="page-count">{{ number_format($users->total()) }} accounts</div>
</div>

<section class="admin-card">
    <form class="filter-bar" method="GET">
        <div class="filter-search"><x-icon name="search" size="18"/><input type="search" name="search" value="{{ $search }}" placeholder="Search name, email, or ID"></div>
        <select name="verification" aria-label="Verification status">
            <option value="">All verification states</option>
            <option value="verified" @selected($verification === 'verified')>Verified</option>
            <option value="unverified" @selected($verification === 'unverified')>Unverified</option>
        </select>
        <button class="button button-admin" type="submit">Apply filters</button>
        @if ($search || $verification)<a class="clear-filter" href="{{ route('admin.users.index') }}">Clear</a>@endif
    </form>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>User</th><th>Account</th><th>Verification</th><th>Files</th><th>Backups</th><th>AI consent</th><th>Joined</th><th></th></tr></thead>
            <tbody>
            @forelse ($users as $user)
                <tr>
                    <td><a class="table-user" href="{{ route('admin.users.show', $user) }}"><span class="list-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span><span><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></span></a></td>
                    <td><span class="status-badge {{ $user->is_active ? 'status-completed' : 'status-failed' }}">{{ $user->is_active ? 'Active' : 'Suspended' }}</span></td>
                    <td><span class="status-badge {{ $user->email_verified_at ? 'status-completed' : 'status-open' }}">{{ $user->email_verified_at ? 'Verified' : 'Pending' }}</span></td>
                    <td>{{ number_format($user->files_count) }}</td>
                    <td>{{ number_format($user->backup_sessions_count) }}</td>
                    <td>{{ $user->ai_indexing_consent ? 'Enabled' : 'Disabled' }}</td>
                    <td><span class="table-date">{{ $user->created_at->format('M j, Y') }}</span></td>
                    <td><a class="row-action" href="{{ route('admin.users.show', $user) }}" aria-label="View {{ $user->name }}"><x-icon name="arrow" size="17"/></a></td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state">No users match the selected filters.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $users->links() }}</div>
</section>
@endsection
