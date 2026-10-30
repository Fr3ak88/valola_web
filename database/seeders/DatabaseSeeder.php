<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Firma',
            'slug' => 'test-firma',
            'company' => 'Test GmbH',
            'street' => 'Musterstr. 1',
            'zip' => '59065',
            'city' => 'Hamm',
            'country' => 'DE',
            'phone' => '+49 2381 12345',
            'modules' => [],
        ]);

        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.de',
            'password' => 'password',
            'tenant_id' => $tenant->id,
            'role' => 'superadmin',
            'plan' => 'standard',
            'licensed_users' => 1,
            'payment_status' => 'pending',
        ]);

        $tenant->update(['billing_user_id' => $user->id]);
    }
}
