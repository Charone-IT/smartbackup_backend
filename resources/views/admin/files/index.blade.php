@extends('layouts.admin')

@section('title', 'Files')
@section('breadcrumb', 'Files')

@section('content')
<div class="page-heading">
    <div><span class="page-eyebrow">STORAGE MANAGEMENT</span><h1>Files</h1><p>Inspect protected file metadata, version size, indexing state, and trash status.</p></div>
    <div class="page-count">{{ number_format($files->total()) }} files</div>
</div>

<section class="admin-card">
    <form class="filter-bar" method="GET">
        <div class="filter-search"><x-icon name="search" size="18"/><input type="search" name="search" value="{{ $search }}" placeholder="Search files, paths, or owner email"></div>
        <select name="category" aria-label="File category">
            <option value="">All categories</option>
            @foreach (App\Enums\FileCategory::cases() as $option)
                <option value="{{ $option->value }}" @selected($category === $option->value)>{{ ucfirst($option->value) }}</option>
            @endforeach
        </select>
        <select name="state" aria-label="Trash state">
            <option value="active" @selected($state === 'active')>Active files</option>
            <option value="trashed" @selected($state === 'trashed')>Trash only</option>
            <option value="all" @selected($state === 'all')>All files</option>
        </select>
        <button class="button button-admin" type="submit">Apply</button>
        @if ($search || $category || $state !== 'active')<a class="clear-filter" href="{{ route('admin.files.index') }}">Clear</a>@endif
    </form>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>File</th><th>Owner</th><th>Category</th><th>Size</th><th>Versions</th><th>AI status</th><th>Added</th><th></th></tr></thead>
            <tbody>
            @forelse ($files as $file)
                <tr class="{{ $file->trashed() ? 'muted-row' : '' }}">
                    <td>
                        <div class="file-cell">
                            <span class="file-type">{{ strtoupper($file->extension ?: substr($file->category->value, 0, 3)) }}</span>
                            <span><strong>{{ $file->name }}</strong><small title="{{ $file->relative_path }}">{{ Str::limit($file->relative_path, 42) }}</small></span>
                        </div>
                    </td>
                    <td><a class="owner-link" href="{{ $file->user ? route('admin.users.show', $file->user) : '#' }}">{{ $file->user?->email ?? 'Deleted user' }}</a></td>
                    <td>{{ ucfirst($file->category->value) }}</td>
                    <td>{{ App\Support\AdminFormat::bytes((int) ($file->latestVersion?->size_bytes ?? 0)) }}</td>
                    <td>{{ $file->version_count }}</td>
                    <td>
                        @if ($file->latestVersion)
                            <span class="status-badge status-{{ $file->latestVersion->ai_status->value === 'indexed' ? 'completed' : 'open' }}">{{ str_replace('_', ' ', ucfirst($file->latestVersion->ai_status->value)) }}</span>
                        @else
                            <span class="status-badge status-cancelled">No version</span>
                        @endif
                    </td>
                    <td><span class="table-date">{{ $file->created_at->format('M j, Y') }}</span></td>
                    <td>
                        <form method="POST" action="{{ route('admin.files.trash', $file->public_id) }}" data-confirm="{{ $file->trashed() ? 'Restore this file from trash?' : 'Move this file to trash?' }}">
                            @csrf
                            <button class="row-action {{ $file->trashed() ? 'restore-action' : '' }}" type="submit" title="{{ $file->trashed() ? 'Restore' : 'Move to trash' }}"><x-icon name="{{ $file->trashed() ? 'restore' : 'trash' }}" size="17"/></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state">No files match the selected filters.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $files->links() }}</div>
</section>
@endsection
