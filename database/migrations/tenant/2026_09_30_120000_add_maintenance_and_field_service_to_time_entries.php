<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->foreignId('maintenance_request_id')->nullable()->after('project_id')->constrained()->nullOnDelete();
            $table->foreignId('field_service_job_id')->nullable()->after('maintenance_request_id')->constrained()->nullOnDelete();
            $table->index(['maintenance_request_id', 'entry_date']);
            $table->index(['field_service_job_id', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropForeign(['maintenance_request_id']);
            $table->dropForeign(['field_service_job_id']);
            $table->dropIndex(['maintenance_request_id', 'entry_date']);
            $table->dropIndex(['field_service_job_id', 'entry_date']);
            $table->dropColumn(['maintenance_request_id', 'field_service_job_id']);
        });
    }
};
