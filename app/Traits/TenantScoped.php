<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait TenantScoped
{
    public static function bootTenantScoped(): void
    {
        static::addGlobalScope('tenant_connection', function (Builder $builder) {
            if (! tenancy()->initialized) {
                abort(500, 'Model ' . class_basename($builder->getModel()) . ' darf nur im Tenant-Kontext abgefragt werden.');
            }
        });
    }

    public function scopeWithoutTenantConnectionScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('tenant_connection');
    }
}
