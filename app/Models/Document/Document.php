<?php

namespace App\Models\Document;

use App\Models\Crm\Customer;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Document extends Model
{
    use BelongsToTenant;

    public const CATEGORIES = [
        'general' => 'Allgemein',
        'purchase_invoice' => 'Eingangsbeleg',
        'offer' => 'Angebot',
        'ticket_attachment' => 'Ticket-Anhang',
        'service_report' => 'Servicebericht',
        'network_plan' => 'Netzwerkplan',
        'contract' => 'Vertrag',
    ];

    protected $fillable = [
        'tenant_id',
        'user_id',
        'customer_id',
        'documentable_type',
        'documentable_id',
        'original_name',
        'file_path',
        'file_size',
        'mime_type',
        'category',
        'net_amount',
    ];

    protected function casts(): array
    {
        return ['file_size' => 'integer', 'net_amount' => 'decimal:2'];
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function shareLinks(): HasMany
    {
        return $this->hasMany(DocumentShareLink::class);
    }
}
