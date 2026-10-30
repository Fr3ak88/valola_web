<?php

namespace App\Models\Maintenance;

use App\Models\Billing\Rechnung;
use App\Models\Billing\RechnungAuftragPosition;
use App\Models\Crm\Customer;
use App\Models\ServiceJobMaterial;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceRequest extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['planned' => 'Geplant', 'in_progress' => 'In Bearbeitung', 'done' => 'Erledigt', 'cancelled' => 'Abgebrochen'];
    public const TYPES = ['preventive' => 'Präventiv', 'corrective' => 'Reparatur'];
    public const PRIORITIES = ['low' => 'Niedrig', 'medium' => 'Normal', 'high' => 'Hoch'];

    protected $fillable = ['tenant_id', 'customer_id', 'order_id', 'invoice_id', 'source_order_position_id', 'source_product_id', 'maintenance_asset_id', 'billing_invoice_id', 'billed_at', 'billing_cycle_key', 'billable_quantity', 'hourly_rate', 'kilometer_rate', 'billing_tax_rate', 'billing_discount', 'title', 'description', 'type', 'priority', 'status', 'scheduled_for', 'completed_at'];

    protected function casts(): array
    {
        return ['scheduled_for' => 'date', 'completed_at' => 'datetime', 'billed_at' => 'datetime', 'billable_quantity' => 'decimal:2', 'hourly_rate' => 'decimal:2', 'kilometer_rate' => 'decimal:2', 'billing_tax_rate' => 'decimal:2', 'billing_discount' => 'decimal:2'];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(MaintenanceAsset::class, 'maintenance_asset_id');
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function sourceOrderPosition(): BelongsTo { return $this->belongsTo(RechnungAuftragPosition::class, 'source_order_position_id'); }
    public function billingInvoice(): BelongsTo { return $this->belongsTo(Rechnung::class, 'billing_invoice_id'); }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(\App\Models\TimeTracking\TimeEntry::class);
    }

    public function materials(): HasMany { return $this->hasMany(ServiceJobMaterial::class); }

    public function isBillingLocked(): bool { return $this->billing_invoice_id !== null; }
}
