<?php

namespace App\Policies;

use App\Models\Fba\FbaShipment;
use App\Models\User;

class FbaShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FbaShipment $shipment): bool
    {
        return (int) $user->tenant_id === (int) $shipment->tenant_id;
    }

    public function update(User $user, FbaShipment $shipment): bool
    {
        return (int) $user->tenant_id === (int) $shipment->tenant_id;
    }

    public function delete(User $user, FbaShipment $shipment): bool
    {
        return (int) $user->tenant_id === (int) $shipment->tenant_id;
    }
}
