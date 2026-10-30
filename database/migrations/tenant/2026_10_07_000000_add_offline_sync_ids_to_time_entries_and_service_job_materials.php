<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->uuid('offline_sync_id')->nullable()->unique()->after('id');
        });

        Schema::table('service_job_materials', function (Blueprint $table) {
            $table->uuid('offline_sync_id')->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropUnique(['offline_sync_id']);
            $table->dropColumn('offline_sync_id');
        });

        Schema::table('service_job_materials', function (Blueprint $table) {
            $table->dropUnique(['offline_sync_id']);
            $table->dropColumn('offline_sync_id');
        });
    }
};
