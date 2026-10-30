<?php

namespace App\Models\Support;

use App\Models\Crm\Customer;
use App\Models\User;
use App\Traits\TenantScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SupportMessage extends Model
{
    use TenantScoped;

    protected $fillable = [
        'support_ticket_id',
        'customer_id',
        'user_id',
        'message',
        'is_internal',
        'attachments',
        'email_message_id',
    ];

    protected $casts = [
        'is_internal' => 'boolean',
        'attachments' => 'array',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getSenderNameAttribute(): string
    {
        if ($this->customer_id) {
            return $this->customer?->name ?? $this->customer?->email ?? 'Unbekannt';
        }
        if ($this->user_id) {
            return $this->user?->name ?? $this->user?->email ?? 'Unbekannt';
        }

        return 'Unbekannt';
    }

    public function getIsFromCustomerAttribute(): bool
    {
        return $this->customer_id !== null;
    }

    public function getSenderTypeAttribute(): string
    {
        return $this->customer_id ? 'customer' : 'agent';
    }

    public function getAttachmentsArrayAttribute(): array
    {
        return $this->attachments ?? [];
    }

    public function getAttachmentUrlsAttribute(): array
    {
        $files = $this->attachments_array;
        $urls = [];
        foreach ($files as $file) {
            $urls[] = [
                'name' => $file['name'] ?? basename($file['path'] ?? ''),
                'path' => $file['path'] ?? '',
                'url' => $file['path'] ? Storage::url($file['path']) : '',
                'size' => $file['size'] ?? 0,
                'mime' => $file['mime'] ?? '',
            ];
        }

        return $urls;
    }
}
