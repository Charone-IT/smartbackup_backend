<?php

namespace App\Models;

use App\Enums\FileCategory;
use Database\Factories\FileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class File extends Model
{
    /** @use HasFactory<FileFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'client_file_id',
        'name',
        'relative_path',
        'extension',
        'mime_type',
        'category',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => FileCategory::class,
            'version_count' => 'integer',
            'latest_version_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (File $file): void {
            if (empty($file->public_id)) {
                $file->public_id = (string) Str::uuid();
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

    public function versions(): HasMany
    {
        return $this->hasMany(FileVersion::class);
    }

    public function latestVersion(): BelongsTo
    {
        return $this->belongsTo(FileVersion::class, 'latest_version_id');
    }

    /**
     * @param  Builder<File>  $query
     * @return Builder<File>
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * @param  Builder<File>  $query
     * @return Builder<File>
     */
    public function scopeInCategory(Builder $query, FileCategory $category): Builder
    {
        return $query->where('category', $category->value);
    }

    public function rename(string $name): void
    {
        $this->name = $name;
        $this->save();
    }

    public function moveTo(string $relativePath): void
    {
        $this->relative_path = $relativePath;
        $this->save();
    }

    public function moveToTrash(): void
    {
        $this->delete();
    }

    public function restoreFromTrash(): void
    {
        $this->restore();
    }

    public function nextVersionNumber(): int
    {
        return (int) $this->versions()->max('version_number') + 1;
    }

    public function setLatestVersion(FileVersion $version): void
    {
        $this->latest_version_id = $version->id;
        $this->save();
    }

    public function recomputeVersionStats(): void
    {
        $this->version_count = $this->versions()->count();
        $this->save();
    }

    public function isTrashed(): bool
    {
        return $this->trashed();
    }
}
