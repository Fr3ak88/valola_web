<?php

namespace App\Models;

use App\Models\Catalog\Produkt;
use App\Models\FieldService\FieldServiceJob;
use App\Models\Maintenance\MaintenanceRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceJobMaterial extends Model
{
    protected $connection = 'tenant';

    protected $fillable = ['offline_sync_id', 'maintenance_request_id', 'field_service_job_id', 'product_id', 'description', 'quantity', 'unit', 'unit_price', 'tax_rate', 'discount'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'unit_price' => 'decimal:2', 'tax_rate' => 'decimal:2', 'discount' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $material) {
            $maintenance = $material->maintenance_request_id ? MaintenanceRequest::on('tenant')->find($material->maintenance_request_id) : null;
            $fieldService = $material->field_service_job_id ? FieldServiceJob::on('tenant')->find($material->field_service_job_id) : null;
            if ($maintenance?->isBillingLocked() || $fieldService?->isBillingLocked()) {
                throw new \LogicException('Materials for reserved jobs cannot be changed.');
            }
        });

        static::deleting(function (self $material) {
            if ($material->maintenanceRequest?->isBillingLocked() || $material->fieldServiceJob?->isBillingLocked()) {
                throw new \LogicException('Materials for reserved jobs cannot be deleted.');
            }
        });
    }

    public function maintenanceRequest(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRequest::class);
    }

    public function fieldServiceJob(): BelongsTo
    {
        return $this->belongsTo(FieldServiceJob::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Produkt::class);
    }
}
