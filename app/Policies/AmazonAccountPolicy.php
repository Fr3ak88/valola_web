<?php

namespace App\Policies;

use App\Models\Fba\AmazonAccount;
use App\Models\User;

class AmazonAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AmazonAccount $account): bool
    {
        return $user->tenant_id === $account->tenant_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, AmazonAccount $account): bool
    {
        return $user->tenant_id === $account->tenant_id;
    }

    public function delete(User $user, AmazonAccount $account): bool
    {
        return $user->tenant_id === $account->tenant_id;
    }
}
