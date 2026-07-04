<?php

namespace App\Services\Insights;

use App\Enums\AiIndexingStatus;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Aggregate reporting derived entirely from stored records (no hard-coded UI
 * values, no generative-AI tokens). All figures cover the user's active
 * (non-trashed) files and their current versions.
 */
class InsightsService
{
    private const PENDING = ['queued', 'extracting', 'describing', 'embedding'];

    private const NOT_INDEXED = ['not_requested', 'skipped_type', 'skipped_size', 'not_consented'];

    /**
     * @return array<string, mixed>
     */
    public function dashboard(User $user): array
    {
        $byStatus = $this->currentVersions($user)
            ->groupBy('file_versions.ai_status')
            ->selectRaw('file_versions.ai_status as ai_status, count(*) as total')
            ->pluck('total', 'ai_status');

        $totals = $this->currentVersions($user)
            ->selectRaw('count(*) as files, coalesce(sum(file_versions.size_bytes), 0) as bytes')
            ->first();

        $protected = (int) ($byStatus[AiIndexingStatus::Indexed->value] ?? 0);
        $pending = $this->sumStatuses($byStatus, self::PENDING);
        $failed = (int) ($byStatus[AiIndexingStatus::Failed->value] ?? 0);
        $notIndexed = $this->sumStatuses($byStatus, self::NOT_INDEXED);
        $totalFiles = (int) $totals->files;

        return [
            'files' => [
                'total' => $totalFiles,
                'protected' => $protected,
                'pending' => $pending,
                'failed' => $failed,
                'not_indexed' => $notIndexed,
            ],
            'storage' => [
                'files' => $totalFiles,
                'bytes' => (int) $totals->bytes,
            ],
            'health_score' => $totalFiles > 0 ? (int) round($protected / $totalFiles * 100) : 100,
            'recent_activity' => $user->backupSessions()->latest()->limit(5)->get()
                ->map(fn ($session): array => [
                    'session_id' => $session->public_id,
                    'status' => $session->status->value,
                    'files_uploaded' => $session->files_uploaded,
                    'created_at' => $session->created_at?->toIso8601String(),
                ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function storage(User $user): array
    {
        $byCategory = $this->currentVersions($user)
            ->groupBy('files.category')
            ->selectRaw('files.category as category, count(*) as files, coalesce(sum(file_versions.size_bytes), 0) as bytes')
            ->get()
            ->map(fn ($row): array => [
                'category' => $row->category,
                'files' => (int) $row->files,
                'bytes' => (int) $row->bytes,
            ])->all();

        $totalFiles = array_sum(array_column($byCategory, 'files'));
        $totalBytes = array_sum(array_column($byCategory, 'bytes'));

        return [
            'total' => ['files' => $totalFiles, 'bytes' => $totalBytes],
            'by_category' => $byCategory,
            // The prototype backs everything up to the single "cloud" destination.
            'by_destination' => [
                ['destination' => 'cloud', 'files' => $totalFiles, 'bytes' => $totalBytes],
            ],
        ];
    }

    /**
     * Deterministic, rule-based recommendations. Only rules with a positive
     * count are returned.
     *
     * @return list<array<string, mixed>>
     */
    public function recommendations(User $user): array
    {
        $unindexedDocuments = $this->currentVersions($user)
            ->where('files.category', 'document')
            ->whereIn('file_versions.ai_status', self::NOT_INDEXED)
            ->count();

        $failedIndexing = $this->currentVersions($user)
            ->where('file_versions.ai_status', AiIndexingStatus::Failed->value)
            ->count();

        $duplicateGroups = $this->currentVersions($user)
            ->groupBy('file_versions.sha256')
            ->havingRaw('count(*) > 1')
            ->select('file_versions.sha256')
            ->get()
            ->count();

        $recommendations = [
            ['type' => 'unindexed_documents', 'count' => $unindexedDocuments, 'message' => 'Some documents are not searchable yet. Enable AI indexing to include them.'],
            ['type' => 'failed_indexing', 'count' => $failedIndexing, 'message' => 'Some files failed AI indexing. Retry indexing to make them searchable.'],
            ['type' => 'duplicate_files', 'count' => $duplicateGroups, 'message' => 'Some files share identical contents. Review duplicates to save storage.'],
        ];

        return array_values(array_filter($recommendations, fn (array $r): bool => $r['count'] > 0));
    }

    /**
     * Base query over a user's active files joined to their current version.
     */
    private function currentVersions(User $user): Builder
    {
        return DB::table('files')
            ->join('file_versions', 'file_versions.id', '=', 'files.latest_version_id')
            ->where('files.user_id', $user->id)
            ->whereNull('files.deleted_at');
    }

    /**
     * @param  Collection<string, int>  $byStatus
     * @param  list<string>  $statuses
     */
    private function sumStatuses($byStatus, array $statuses): int
    {
        return (int) collect($statuses)->sum(fn (string $status): int => (int) ($byStatus[$status] ?? 0));
    }
}
