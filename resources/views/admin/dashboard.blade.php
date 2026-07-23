@extends('layouts.admin')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="page-heading">
    <div>
        <span class="page-eyebrow">OVERVIEW</span>
        <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ explode(' ', auth()->user()->name)[0] }}.</h1>
        <p>Here is what is happening across Smart Backup right now.</p>
    </div>
    <div class="updated-at"><x-icon name="clock" size="16"/>Updated {{ $generatedAt->diffForHumans() }}</div>
</div>

<div class="metric-grid">
    <article class="metric-card">
        <div class="metric-icon blue"><x-icon name="users"/></div>
        <div class="metric-meta"><span>Total users</span><strong>{{ number_format($stats['users']) }}</strong></div>
        <div class="metric-foot"><span class="positive">{{ $stats['verified_users'] }}</span> verified accounts</div>
    </article>
    <article class="metric-card">
        <div class="metric-icon cyan"><x-icon name="files"/></div>
        <div class="metric-meta"><span>Protected files</span><strong>{{ number_format($stats['files']) }}</strong></div>
        <div class="metric-foot"><span>{{ $stats['trashed_files'] }}</span> currently in trash</div>
    </article>
    <article class="metric-card">
        <div class="metric-icon violet"><x-icon name="database"/></div>
        <div class="metric-meta"><span>Stored versions</span><strong>{{ App\Support\AdminFormat::bytes($stats['storage_bytes']) }}</strong></div>
        <div class="metric-foot"><span>{{ number_format($stats['backups']) }}</span> backup sessions</div>
    </article>
    <article class="metric-card">
        <div class="metric-icon green"><x-icon name="search"/></div>
        <div class="metric-meta"><span>AI searches</span><strong>{{ number_format($stats['searches']) }}</strong></div>
        <div class="metric-foot"><span>{{ number_format($stats['average_search_ms']) }} ms</span> average response</div>
    </article>
</div>

<div class="dashboard-grid">
    <section class="admin-card chart-card">
        <div class="card-heading">
            <div><span>USER GROWTH</span><h2>New accounts</h2></div>
            <small>Last 7 days</small>
        </div>
        <div class="bar-chart" aria-label="New user accounts over the last seven days">
            @foreach ($signupChart as $point)
                <div class="bar-column">
                    <span class="bar-value">{{ $point['value'] }}</span>
                    <div class="bar-track"><i style="height: {{ max(8, round(($point['value'] / $maxSignup) * 100)) }}%"></i></div>
                    <small>{{ $point['label'] }}</small>
                </div>
            @endforeach
        </div>
    </section>
    <section class="admin-card health-card">
        <div class="card-heading"><div><span>SYSTEM HEALTH</span><h2>Service overview</h2></div><i class="live-dot"></i></div>
        <div class="health-score">
            @php $successRate = $stats['backups'] > 0 ? round(($stats['completed_backups'] / $stats['backups']) * 100) : 100; @endphp
            <div class="health-ring" style="--score: {{ $successRate }}"><strong>{{ $successRate }}%</strong><small>success</small></div>
            <div><strong>All core systems operational</strong><p>Backup and search services are reporting normally.</p></div>
        </div>
        <div class="health-rows">
            <div><span><i class="status-green"></i>Completed backups</span><strong>{{ $stats['completed_backups'] }}</strong></div>
            <div><span><i class="status-amber"></i>Failed or partial</span><strong>{{ $stats['failed_backups'] }}</strong></div>
            <div><span><i class="status-blue"></i>Queued jobs</span><strong>{{ $queueDepth }}</strong></div>
        </div>
    </section>
</div>

<div class="dashboard-grid lower-grid">
    <section class="admin-card table-card">
        <div class="card-heading">
            <div><span>NEWEST ACCOUNTS</span><h2>Recent users</h2></div>
            <a href="{{ route('admin.users.index') }}">View all <x-icon name="arrow" size="14"/></a>
        </div>
        <div class="compact-list">
            @forelse ($recentUsers as $user)
                <a href="{{ route('admin.users.show', $user) }}">
                    <span class="list-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    <span class="list-main"><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></span>
                    <span class="list-date">{{ $user->created_at->diffForHumans() }}</span>
                    <x-icon name="arrow" size="16"/>
                </a>
            @empty
                <div class="empty-state">No customer accounts have been created yet.</div>
            @endforelse
        </div>
    </section>
    <section class="admin-card table-card">
        <div class="card-heading">
            <div><span>LATEST ACTIVITY</span><h2>Recent backups</h2></div>
            <a href="{{ route('admin.backups.index') }}">View all <x-icon name="arrow" size="14"/></a>
        </div>
        <div class="compact-list">
            @forelse ($recentBackups as $backup)
                <a href="{{ route('admin.backups.index', ['search' => $backup->public_id]) }}">
                    <span class="backup-list-icon"><x-icon name="backup" size="17"/></span>
                    <span class="list-main"><strong>{{ $backup->user?->name ?? 'Deleted user' }}</strong><small>{{ $backup->files_uploaded }} of {{ $backup->files_discovered }} files · {{ App\Support\AdminFormat::bytes($backup->bytes_uploaded) }}</small></span>
                    <span class="status-badge status-{{ $backup->status->value }}">{{ ucfirst($backup->status->value) }}</span>
                </a>
            @empty
                <div class="empty-state">No backup sessions have been recorded yet.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
