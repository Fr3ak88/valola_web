<?php

namespace App\Models\Document;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentShareLink extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'document_id', 'user_id', 'token_hash', 'expires_at', 'used_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'used_at' => 'datetime'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function isAvailable(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
