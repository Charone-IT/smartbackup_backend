<?php

namespace App\Models;

use App\Support\Vector;
use Database\Factories\FileContentChunkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileContentChunk extends Model
{
    /** @use HasFactory<FileContentChunkFactory> */
    use HasFactory;

    protected $fillable = [
        'sequence',
        'snippet',
        'embedding',
        'embedding_model',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'embedding' => 'array',
        ];
    }

    public function contentIndex(): BelongsTo
    {
        return $this->belongsTo(FileContentIndex::class, 'file_content_index_id');
    }

    /**
     * @param  list<float>  $vector
     */
    public function cosineSimilarityTo(array $vector): float
    {
        return Vector::cosineSimilarity($this->embedding ?? [], $vector);
    }
}
