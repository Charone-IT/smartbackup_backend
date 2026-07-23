@extends('layouts.admin')

@section('title', 'AI searches')
@section('breadcrumb', 'AI searches')

@section('content')
<div class="page-heading">
    <div><span class="page-eyebrow">AI OBSERVABILITY</span><h1>AI searches</h1><p>Review search adoption, latency, result quality indicators, and customer queries.</p></div>
    <div class="page-count">{{ number_format($queries->total()) }} searches</div>
</div>

<section class="admin-card">
    <form class="filter-bar" method="GET">
        <div class="filter-search"><x-icon name="search" size="18"/><input type="search" name="search" value="{{ $search }}" placeholder="Search query text or user email"></div>
        <button class="button button-admin" type="submit">Search logs</button>
        @if ($search)<a class="clear-filter" href="{{ route('admin.searches.index') }}">Clear</a>@endif
    </form>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Query</th><th>User</th><th>Results</th><th>Top score</th><th>Duration</th><th>Filters</th><th>Created</th></tr></thead>
            <tbody>
            @forelse ($queries as $query)
                <tr>
                    <td><div class="query-cell"><span>✦</span><strong>{{ Str::limit($query->query, 64) }}</strong></div></td>
                    <td>@if ($query->user)<a class="owner-link" href="{{ route('admin.users.show', $query->user) }}">{{ $query->user->email }}</a>@else Deleted user @endif</td>
                    <td>{{ number_format($query->result_count) }}</td>
                    <td>{{ $query->top_score !== null ? number_format($query->top_score * 100, 1).'%' : '—' }}</td>
                    <td><span class="{{ $query->duration_ms > 1500 ? 'text-warning' : 'text-success' }}">{{ number_format($query->duration_ms) }} ms</span></td>
                    <td>
                        @if (count($query->filters ?? []))
                            <span class="filter-count">{{ count($query->filters) }} active</span>
                        @else
                            <span class="table-muted">None</span>
                        @endif
                    </td>
                    <td><span class="table-date">{{ $query->created_at->format('M j, Y') }}<small>{{ $query->created_at->format('H:i') }}</small></span></td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state">No AI search records match your query.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $queries->links() }}</div>
</section>
@endsection
