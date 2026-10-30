<?php

namespace App\Models\Support;

use App\Models\Crm\Customer;
use App\Models\Tenant;
use App\Traits\HasTenant;
use App\Traits\InteractsWithDocuments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    use HasTenant, InteractsWithDocuments;

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'subject',
        'message',
        'customer_email',
        'category',
        'status',
        'priority',
        'email_message_id',
    ];

    protected $casts = [
        'status' => 'string',
        'priority' => 'string',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class, 'support_ticket_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'open' => __('support.open'),
            'in_progress' => __('support.in_progress'),
            'closed' => __('support.closed'),
            default => $this->status,
        };
    }

    public function getPriorityLabelAttribute(): string
    {
        return match ($this->priority) {
            'low' => __('support.low'),
            'medium' => __('support.medium'),
            'high' => __('support.high'),
            default => $this->priority,
        };
    }
}
