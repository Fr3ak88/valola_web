<?php

namespace App\Models\Fba;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\TenantScoped;

class FbaShipmentTransportationOption extends Model
{
    use TenantScoped;
    protected $fillable = [
        'fba_shipment_id',
        'amazon_shipment_id',
        'transportation_option_id',
        'carrier_name',
        'carrier_id',
        'shipment_type',
        'shipping_mode',
        'shipping_solution',
        'confirmed_at',
        'purchased_at',
        'purchase_status',
        'purchase_operation_id',
        'purchase_started_at',
    ];

    protected $casts = [
        'confirmed_at' => 'datetime',
        'purchased_at' => 'datetime',
        'purchase_started_at' => 'datetime',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(FbaShipment::class, 'fba_shipment_id');
    }
}
