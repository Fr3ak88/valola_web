<?php

namespace App\Models\Storlogix;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\TenantScoped;

class OrderItem extends Model
{
    use TenantScoped;
    protected $table = 'storlogix_order_items';
    protected $fillable = [
        'storlogix_order_id', 'storlogix_product_id', 'sku', 'name', 'quantity', 'unit_price',
    ];

    protected $casts = [
        'quantity'   => 'integer',
        'unit_price' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'storlogix_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'storlogix_product_id');
    }
}
