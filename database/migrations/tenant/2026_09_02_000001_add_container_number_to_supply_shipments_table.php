<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('supply_shipments') && ! Schema::hasColumn('supply_shipments', 'container_number')) {
            Schema::table('supply_shipments', function (Blueprint $table) {
                $table->string('container_number')->nullable()->after('freight_number');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('supply_shipments') && Schema::hasColumn('supply_shipments', 'container_number')) {
            Schema::table('supply_shipments', function (Blueprint $table) {
                $table->dropColumn('container_number');
            });
        }
    }
};
