<?php

namespace App\Models;

use Database\Factories\SearchQueryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SearchQuery extends Model
{
    /** @use HasFactory<SearchQueryFactory> */
    use HasFactory;

    protected $fillable = [
        'query',
        'filters',
        'result_count',
        'duration_ms',
        'top_score',
    ];

    protected $attributes = [
        'filters' => '{}',
        'result_count' => 0,
        'duration_ms' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'result_count' => 'integer',
            'duration_ms' => 'integer',
            'top_score' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SearchQuery $query): void {
            if (empty($query->public_id)) {
                $query->public_id = (string) Str::uuid();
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
     * @param  Builder<SearchQuery>  $query
     * @return Builder<SearchQuery>
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * @param  Builder<SearchQuery>  $query
     * @return Builder<SearchQuery>
     */
    public function scopeRecent(Builder $query, int $limit = 20): Builder
    {
        return $query->latest()->limit($limit);
    }

    public function normalizedQuery(): string
    {
        return self::normalize($this->query);
    }

    public static function normalize(string $query): string
    {
        return trim(preg_replace('/\s+/', ' ', mb_strtolower($query)) ?? $query);
    }
}
