<?php

namespace App\Models;

use App\Enums\BackupFrequency;
use App\Enums\BackupNetwork;
use App\Enums\FileCategory;
use App\Enums\StorageDestination;
use Database\Factories\BackupPolicyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class BackupPolicy extends Model
{
    /** @use HasFactory<BackupPolicyFactory> */
    use HasFactory;

    protected $fillable = [
        'frequency',
        'network',
        'minimum_battery_percent',
        'destination',
        'maximum_file_bytes',
        'included_types',
        'excluded_paths',
        'ai_indexing_enabled',
    ];

    /**
     * Full defaults so a freshly created policy carries every value in memory
     * (Eloquent does not hydrate database-side defaults after an insert).
     */
    protected $attributes = [
        'frequency' => 'realtime',
        'network' => 'wifi',
        'minimum_battery_percent' => 30,
        'destination' => 'cloud',
        'maximum_file_bytes' => 524_288_000,
        'included_types' => '[]',
        'excluded_paths' => '[]',
        'ai_indexing_enabled' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'frequency' => BackupFrequency::class,
            'network' => BackupNetwork::class,
            'destination' => StorageDestination::class,
            'minimum_battery_percent' => 'integer',
            'maximum_file_bytes' => 'integer',
            'included_types' => 'array',
            'excluded_paths' => 'array',
            'ai_indexing_enabled' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (BackupPolicy $policy): void {
            if (empty($policy->public_id)) {
                $policy->public_id = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Replace the client-controlled settings, then persist.
     *
     * @param  array<string, mixed>  $input
     */
    public function replaceSettings(array $input): self
    {
        $this->fill(Arr::only($input, $this->getFillable()));
        $this->save();

        return $this;
    }

    public function includesCategory(FileCategory $category): bool
    {
        $included = $this->included_types ?? [];

        // An empty inclusion list means "all categories".
        return $included === [] || in_array($category->value, $included, true);
    }

    public function excludesPath(string $relativePath): bool
    {
        $path = '/'.ltrim($relativePath, '/');

        foreach ($this->excluded_paths ?? [] as $excluded) {
            $prefix = '/'.ltrim((string) $excluded, '/');

            if ($prefix !== '/' && str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public function permitsFile(int $sizeBytes, FileCategory $category): bool
    {
        return $sizeBytes <= $this->maximum_file_bytes
            && $this->includesCategory($category);
    }

    public function shouldRequestAiIndexing(): bool
    {
        return (bool) $this->ai_indexing_enabled;
    }
}
