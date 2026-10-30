<?php

namespace App\Models\Supply;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplyPurchaseOrder extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'supply_shipment_id',
        'jtl_id',
        'order_number',
        'supplier_name',
        'status',
        'expected_delivery_date',
        'ordered_at',
        'jtl_data',
    ];

    protected $casts = [
        'expected_delivery_date' => 'date',
        'ordered_at' => 'datetime',
        'jtl_data' => 'array',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(SupplyShipment::class, 'supply_shipment_id');
    }
}
