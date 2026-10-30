<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtlFile extends Model
{
    public const TAG_BYTES = 16;

    protected $fillable = ['otl_secret_id', 'position', 'size', 'chunk_size', 'chunk_count', 'chunks_uploaded', 'completed_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'size' => 'integer',
            'chunk_size' => 'integer',
            'chunk_count' => 'integer',
            'chunks_uploaded' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<OtlSecret, $this> */
    public function secret(): BelongsTo
    {
        return $this->belongsTo(OtlSecret::class, 'otl_secret_id');
    }

    public static function chunksFor(int $size, int $chunkSize): int
    {
        return max(1, (int) ceil($size / $chunkSize));
    }

    public function encryptedChunkSize(int $chunk): int
    {
        $plain = $chunk < $this->chunk_count - 1
            ? $this->chunk_size
            : $this->size - ($this->chunk_count - 1) * $this->chunk_size;

        return $plain + self::TAG_BYTES;
    }

    public function isComplete(): bool
    {
        return $this->chunks_uploaded >= $this->chunk_count;
    }
}
