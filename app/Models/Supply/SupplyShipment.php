<?php

namespace App\Models\Supply;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplyShipment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'reference',
        'freight_number',
        'container_number',
        'expected_delivery_date',
    ];

    protected $casts = [
        'expected_delivery_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $shipment) {
            if (empty($shipment->reference)) {
                $shipment->reference = 'VER-' . now()->format('Y') . '-' . str_pad(
                    static::whereYear('created_at', now()->year)->count() + 1,
                    4,
                    '0',
                    STR_PAD_LEFT,
                );
            }
        });
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(SupplyPurchaseOrder::class);
    }
}
