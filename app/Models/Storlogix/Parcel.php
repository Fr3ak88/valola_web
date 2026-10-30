<?php

namespace App\Models\Storlogix;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\TenantScoped;

class Parcel extends Model
{
    use TenantScoped;
    protected $table = 'storlogix_parcels';

    protected $fillable = [
        'storlogix_shipment_id', 'shipper', 'shipping_service',
        'sscc', 'tracking_number', 'tracking_url',
        'parcel_weight', 'package_type', 'package_sku',
        'package_length', 'package_width', 'package_height',
    ];

    protected $casts = [
        'parcel_weight' => 'decimal:3',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'storlogix_shipment_id');
    }
}
