<?php

namespace App\Models\Storlogix;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\TenantScoped;

class StockMovement extends Model
{
    use TenantScoped;
    protected $table = 'storlogix_stock_movements';

    protected $fillable = [
        'storlogix_product_id', 'sku', 'change_type',
        'quantity_change', 'reason',
        'location', 'warehouse', 'client',
        'lot', 'bbd', 'changed_at',
    ];

    protected $casts = [
        'quantity_change' => 'integer',
        'bbd'            => 'date',
        'changed_at'     => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'storlogix_product_id');
    }
}
