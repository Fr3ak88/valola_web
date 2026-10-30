<?php

namespace App\Models\Fba;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\TenantScoped;

class FbaInboundSplit extends Model
{
    use TenantScoped;
    protected $fillable = [
        'fba_shipment_id',
        'amazon_shipment_id',
        'shipment_confirmation_id',
        'fulfillment_center_id',
        'destination_address',
        'status',
        'label_path',
        'label_filename',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(FbaShipment::class, 'fba_shipment_id');
    }
}
