<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tenants')->orderBy('id')->each(function (object $tenant): void {
            $modules = array_values(array_filter(
                json_decode($tenant->modules ?: '[]', true, flags: JSON_THROW_ON_ERROR),
                fn (string $module): bool => ! in_array($module, ['fba', 'storlogix', 'supply'], true),
            ));

            DB::table('tenants')->where('id', $tenant->id)->update(['modules' => json_encode($modules, JSON_THROW_ON_ERROR)]);
        });

        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['storlogix_api_url', 'storlogix_api_key', 'storlogix_api_secret']);
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->text('storlogix_api_url')->nullable();
            $table->text('storlogix_api_key')->nullable();
            $table->text('storlogix_api_secret')->nullable();
        });
    }
};
