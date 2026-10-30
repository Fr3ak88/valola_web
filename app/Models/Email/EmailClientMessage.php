<?php

namespace App\Models\Email;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class EmailClientMessage extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'account_id', 'provider', 'provider_message_id', 'thread_id', 'folder_id', 'folder_name',
        'from_address', 'from_name', 'to_addresses', 'subject', 'received_at', 'size_bytes', 'mime_path',
    ];

    protected function casts(): array
    {
        return ['received_at' => 'datetime'];
    }

    public function account()
    {
        return $this->belongsTo(EmailClientAccount::class, 'account_id');
    }

    public function getDecodedSubjectAttribute(): string
    {
        $subject = $this->originalSubject() ?: $this->subject;

        if (blank($subject)) {
            return '(Ohne Betreff)';
        }

        return iconv_mime_decode($subject, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') ?: $subject;
    }

    public function getFromNameAttribute(?string $value): ?string
    {
        if (blank($value)) {
            return $value;
        }

        return iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') ?: $value;
    }

    private function originalSubject(): ?string
    {
        if (! $this->mime_path || ! Storage::disk('local')->exists($this->mime_path)) {
            return null;
        }

        $headers = preg_split("/\r?\n\r?\n/", Storage::disk('local')->get($this->mime_path), 2)[0];

        if (! preg_match('/^Subject:\s*(.+(?:\r?\n[ \t].+)*)/mi', $headers, $match)) {
            return null;
        }

        return preg_replace('/\r?\n[ \t]+/', ' ', $match[1]);
    }
}
