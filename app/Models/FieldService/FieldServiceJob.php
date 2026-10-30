<?php

namespace App\Models\FieldService;

use App\Models\Crm\Customer;
use App\Models\Billing\Rechnung;
use App\Models\Billing\RechnungAuftragPosition;
use App\Models\ServiceJobMaterial;
use App\Traits\BelongsToTenant;
use App\Traits\InteractsWithDocuments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FieldServiceJob extends Model
{
    use BelongsToTenant, InteractsWithDocuments;

    public const STATUSES = ['planned' => 'Geplant', 'on_site' => 'Vor Ort', 'done' => 'Erledigt', 'cancelled' => 'Abgebrochen'];
    public const PRIORITIES = ['low' => 'Niedrig', 'medium' => 'Normal', 'high' => 'Hoch'];

    protected $fillable = ['tenant_id', 'order_id', 'invoice_id', 'source_order_position_id', 'source_product_id', 'customer_id', 'billing_invoice_id', 'billed_at', 'billing_cycle_key', 'billable_quantity', 'hourly_rate', 'kilometer_rate', 'billing_tax_rate', 'billing_discount', 'title', 'description', 'assigned_to', 'priority', 'status', 'scheduled_for', 'travel_minutes', 'kilometers', 'vehicle', 'completed_at'];

    protected function casts(): array
    {
        return ['scheduled_for' => 'datetime', 'travel_minutes' => 'integer', 'kilometers' => 'decimal:1', 'completed_at' => 'datetime', 'billed_at' => 'datetime', 'billable_quantity' => 'decimal:2', 'hourly_rate' => 'decimal:2', 'kilometer_rate' => 'decimal:2', 'billing_tax_rate' => 'decimal:2', 'billing_discount' => 'decimal:2'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sourceOrderPosition(): BelongsTo { return $this->belongsTo(RechnungAuftragPosition::class, 'source_order_position_id'); }
    public function billingInvoice(): BelongsTo { return $this->belongsTo(Rechnung::class, 'billing_invoice_id'); }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(\App\Models\TimeTracking\TimeEntry::class);
    }

    public function materials(): HasMany { return $this->hasMany(ServiceJobMaterial::class); }

    public function isBillingLocked(): bool { return $this->billing_invoice_id !== null; }
}
