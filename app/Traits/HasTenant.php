<?php

namespace App\Traits;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;

trait HasTenant
{
    protected static function bootHasTenant(): void
    {
        // Automatisch tenant_id beim Erstellen setzen
        static::creating(function ($model) {
            if (empty($model->tenant_id) && tenancy()->initialized) {
                $model->tenant_id = tenancy()->tenant->id;
            }
        });

        // Alle Queries auf aktuellen Tenant einschränken
        static::addGlobalScope('tenant', function (Builder $builder) {
            if (tenancy()->initialized) {
                $builder->where(
                    $builder->getModel()->getTable() . '.tenant_id',
                    tenancy()->tenant->id
                );
            }
        });
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
