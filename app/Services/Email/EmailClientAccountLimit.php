<?php

namespace App\Services\Email;

use App\Models\Email\EmailClientAccount;
use App\Models\Tenant;

class EmailClientAccountLimit
{
    public function reached(): bool
    {
        $limit = $this->forCurrentTenant();

        return $limit !== null && EmailClientAccount::count() >= $limit;
    }

    public function forCurrentTenant(): ?int
    {
        $tenant = Tenant::with('billingUser')->find(auth()->user()?->tenant_id);

        $billingUser = $tenant?->billingUser;

        return $billingUser?->plan === 'free'
            ? null
            : max(1, $billingUser?->licensed_users ?? 1);
    }
}
