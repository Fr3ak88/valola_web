<?php

namespace App\Traits;

trait TenantScoped
{
    public static function bootTenantScoped(): void
    {
        // Kept as a no-op while legacy models are converted to BelongsToTenant.
    }
}
