<?php

namespace App\Models\OneTimeLink;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class OneTimeLink extends Model
{
    use BelongsToTenant;

    public const CATEGORIES = [
        'password' => 'Passwort',
        'access_data' => 'Zugangsdaten',
        'secret' => 'Geheimer Wert',
        'note' => 'Vertrauliche Notiz',
    ];

    protected $fillable = ['tenant_id', 'user_id', 'title', 'category', 'guest_name', 'guest_email', 'payload', 'token_hash', 'expires_at', 'sent_at', 'used_at', 'revoked_at'];

    protected function casts(): array
    {
        return [
            'payload' => 'encrypted:array',
            'expires_at' => 'datetime',
            'sent_at' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isAvailable(): bool
    {
        return $this->used_at === null && $this->revoked_at === null && $this->expires_at->isFuture();
    }
}
