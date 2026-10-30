<?php

namespace App\Models\Maintenance;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceAsset extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'name', 'reference', 'category', 'location', 'next_maintenance_at'];

    protected function casts(): array
    {
        return ['next_maintenance_at' => 'date'];
    }

    public function requests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }
}
