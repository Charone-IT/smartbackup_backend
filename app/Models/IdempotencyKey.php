<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Storage for generic `Idempotency-Key` request replay. The schema is in place
 * now; a replay middleware is wired up in the hardening phase. Upload
 * idempotency in Phase 4 is enforced by the unique client_upload_id instead.
 */
class IdempotencyKey extends Model
{
    protected $fillable = [
        'user_id',
        'actor_scope',
        'route_fingerprint',
        'key_hash',
        'request_hash',
        'response_status',
        'response_body',
        'resource_type',
        'resource_public_id',
        'locked_at',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'response_body' => 'array',
            'locked_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
