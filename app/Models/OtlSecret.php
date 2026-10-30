<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OtlKind;
use App\Enums\OtlStatus;
use App\Services\Otl\OtlFileStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class OtlSecret extends Model
{
    public const REASON_OPENED = 'opened';

    public const REASON_EXPIRED = 'expired';

    public const REASON_DELETED = 'deleted';

    public const REASON_LOCKED = 'failed_attempts';

    protected $fillable = [
        'kind', 'token', 'user_id', 'label', 'guest_message', 'payload', 'bytes', 'auth_hash', 'public_key',
        'has_password', 'notify', 'failed_attempts', 'expires_at', 'valid_minutes', 'upload_completed_at',
        'upload_started_at', 'upload_token_hash', 'download_token_hash', 'download_until', 'submitted_at',
        'opened_at', 'destroyed_at', 'destroyed_reason',
    ];

    protected $hidden = ['payload', 'auth_hash', 'upload_token_hash', 'download_token_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => OtlKind::class,
            'has_password' => 'boolean',
            'notify' => 'boolean',
            'failed_attempts' => 'integer',
            'bytes' => 'integer',
            'expires_at' => 'datetime',
            'valid_minutes' => 'integer',
            'upload_completed_at' => 'datetime',
            'upload_started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'opened_at' => 'datetime',
            'download_until' => 'datetime',
            'destroyed_at' => 'datetime',
        ];
    }

    public static function newToken(): string
    {
        return Str::random(40);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OtlFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(OtlFile::class)->orderBy('position');
    }

    public function status(): OtlStatus
    {
        return match (true) {
            $this->destroyed_reason === self::REASON_OPENED => OtlStatus::Opened,
            $this->destroyed_reason === self::REASON_DELETED => OtlStatus::Deleted,
            $this->destroyed_reason === self::REASON_LOCKED => OtlStatus::Locked,
            $this->destroyed_reason === self::REASON_EXPIRED => OtlStatus::Expired,
            $this->download_until !== null => $this->download_until->isFuture() ? OtlStatus::Downloading : OtlStatus::Opened,
            $this->expires_at->isPast() => OtlStatus::Expired,
            $this->kind === OtlKind::Link && $this->upload_completed_at === null => OtlStatus::Uploading,
            $this->kind === OtlKind::Link => OtlStatus::Open,
            $this->submitted_at !== null => OtlStatus::Answered,
            default => OtlStatus::Waiting,
        };
    }

    public function destroyContent(string $reason): void
    {
        app(OtlFileStore::class)->deleteFiles($this);

        $this->forceFill([
            'payload' => null,
            'upload_token_hash' => null,
            'download_token_hash' => null,
            'destroyed_at' => now(),
            'destroyed_reason' => $reason,
            'opened_at' => $reason === self::REASON_OPENED ? ($this->opened_at ?? now()) : $this->opened_at,
        ])->save();
    }

    public static function tokenMatches(?string $hash, ?string $token): bool
    {
        return $hash !== null && $token !== null && $token !== '' && hash_equals($hash, hash('sha256', $token));
    }

    public function publicUrl(): string
    {
        return tenant()->url(route(
            $this->kind === OtlKind::Link ? 'otl.public.link' : 'otl.public.request',
            $this->token,
            absolute: false,
        ));
    }

    /** @param Builder<self> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->canManageUsers()) {
            $query->where('user_id', $user->getKey());
        }
    }
}
