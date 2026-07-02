<?php

namespace App\Models;

use App\Support\Vector;
use Database\Factories\FileContentIndexFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FileContentIndex extends Model
{
    /** @use HasFactory<FileContentIndexFactory> */
    use HasFactory;

    // Eloquent would otherwise pluralize this to "file_content_indices".
    protected $table = 'file_content_indexes';

    protected $fillable = [
        'file_version_id',
        'description',
        'keywords',
        'language',
        'embedding',
        'description_model',
        'embedding_model',
        'content_hash',
        'provider_request_id',
        'input_tokens',
        'indexed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'embedding' => 'array',
            'input_tokens' => 'integer',
            'indexed_at' => 'datetime',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(FileVersion::class, 'file_version_id');
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(FileContentChunk::class);
    }

    /**
     * @param  Builder<FileContentIndex>  $query
     * @return Builder<FileContentIndex>
     */
    public function scopeForEmbeddingModel(Builder $query, string $model): Builder
    {
        return $query->where('embedding_model', $model);
    }

    public function usesModel(string $model, int $dimensions): bool
    {
        return $this->embedding_model === $model && count($this->embedding ?? []) === $dimensions;
    }

    /**
     * @param  list<float>  $vector
     */
    public function cosineSimilarityTo(array $vector): float
    {
        return Vector::cosineSimilarity($this->embedding ?? [], $vector);
    }

    /**
     * Replace the chunk rows for this index.
     *
     * @param  list<array{sequence:int, snippet:string, embedding:list<float>, embedding_model:string}>  $chunks
     */
    public function replaceChunks(array $chunks): void
    {
        $this->chunks()->delete();

        if ($chunks !== []) {
            $this->chunks()->createMany($chunks);
        }
    }
}
