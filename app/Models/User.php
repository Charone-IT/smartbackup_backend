<?php

namespace App\Models;

use Database\Factories\UserFactory;
use DateTimeInterface;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $attributes = [
        'is_admin' => false,
        'is_active' => true,
        'ai_indexing_consent' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'ai_indexing_consent' => 'boolean',
            'ai_consent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (empty($user->public_id)) {
                $user->public_id = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function backupPolicy(): HasOne
    {
        return $this->hasOne(BackupPolicy::class);
    }

    public function backupSessions(): HasMany
    {
        return $this->hasMany(BackupSession::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    public function searchQueries(): HasMany
    {
        return $this->hasMany(SearchQuery::class);
    }

    public function grantAiConsent(?DateTimeInterface $at = null): void
    {
        $this->forceFill([
            'ai_indexing_consent' => true,
            'ai_consent_at' => $at ?? now(),
        ])->save();
    }

    public function revokeAiConsent(): void
    {
        $this->forceFill([
            'ai_indexing_consent' => false,
            'ai_consent_at' => null,
        ])->save();
    }

    public function hasAiConsent(): bool
    {
        return (bool) $this->ai_indexing_consent;
    }

    /**
     * Revoke every personal access token for this user.
     */
    public function revokeAllTokens(): int
    {
        return $this->tokens()->delete();
    }
}
