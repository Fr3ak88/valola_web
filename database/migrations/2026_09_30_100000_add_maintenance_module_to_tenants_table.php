<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tenants')->orderBy('id')->each(function ($tenant) {
            $modules = json_decode($tenant->modules, true) ?? [];
            if (! in_array('maintenance', $modules, true)) {
                $modules[] = 'maintenance';
                DB::table('tenants')->where('id', $tenant->id)->update(['modules' => json_encode($modules)]);
            }
        });
    }

    public function down(): void
    {
        DB::table('tenants')->orderBy('id')->each(function ($tenant) {
            $modules = array_values(array_filter(json_decode($tenant->modules, true) ?? [], fn ($module) => $module !== 'maintenance'));
            DB::table('tenants')->where('id', $tenant->id)->update(['modules' => json_encode($modules)]);
        });
    }
};
