@extends('layouts.admin')

@section('title', 'Backup activity')
@section('breadcrumb', 'Backup activity')

@section('content')
<div class="page-heading">
    <div><span class="page-eyebrow">OPERATIONAL HISTORY</span><h1>Backup activity</h1><p>Monitor every backup session, transfer result, file count, and failure summary.</p></div>
    <div class="page-count">{{ number_format($backups->total()) }} sessions</div>
</div>

<section class="admin-card">
    <form class="filter-bar" method="GET">
        <div class="filter-search"><x-icon name="search" size="18"/><input type="search" name="search" value="{{ $search }}" placeholder="Search session ID, user, or email"></div>
        <select name="status" aria-label="Backup status">
            <option value="">All statuses</option>
            @foreach (App\Enums\BackupSessionStatus::cases() as $option)
                <option value="{{ $option->value }}" @selected($status === $option->value)>{{ ucfirst($option->value) }}</option>
            @endforeach
        </select>
        <button class="button button-admin" type="submit">Apply filters</button>
        @if ($search || $status)<a class="clear-filter" href="{{ route('admin.backups.index') }}">Clear</a>@endif
    </form>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Session</th><th>User</th><th>Status</th><th>Progress</th><th>Uploaded</th><th>Started</th><th>Duration</th></tr></thead>
            <tbody>
            @forelse ($backups as $backup)
                <tr>
                    <td><div class="session-cell"><span class="backup-list-icon"><x-icon name="backup" size="17"/></span><span><strong>{{ Str::limit($backup->public_id, 15, '…') }}</strong><small title="{{ $backup->client_session_id }}">Device {{ Str::limit($backup->client_session_id, 12, '…') }}</small></span></div></td>
                    <td>@if ($backup->user)<a class="owner-link" href="{{ route('admin.users.show', $backup->user) }}">{{ $backup->user->email }}</a>@else Deleted user @endif</td>
                    <td><span class="status-badge status-{{ $backup->status->value }}">{{ ucfirst($backup->status->value) }}</span></td>
                    <td>
                        <div class="progress-cell"><div><span style="width: {{ $backup->completionPercentage() }}%"></span></div><small>{{ $backup->files_uploaded }}/{{ $backup->files_discovered }} files</small></div>
                    </td>
                    <td>{{ App\Support\AdminFormat::bytes($backup->bytes_uploaded) }}</td>
                    <td><span class="table-date">{{ $backup->started_at->format('M j, Y') }}<small>{{ $backup->started_at->format('H:i') }}</small></span></td>
                    <td>
                        @if ($backup->completed_at)
                            {{ $backup->started_at->diffForHumans($backup->completed_at, true) }}
                        @elseif ($backup->status->isTerminal())
                            —
                        @else
                            <span class="live-text">In progress</span>
                        @endif
                        @if ($backup->error_summary)<small class="error-summary" title="{{ $backup->error_summary }}">{{ Str::limit($backup->error_summary, 30) }}</small>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state">No backup sessions match the selected filters.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $backups->links() }}</div>
</section>
@endsection
