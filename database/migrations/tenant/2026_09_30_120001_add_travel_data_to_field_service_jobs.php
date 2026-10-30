<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('field_service_jobs', function (Blueprint $table) {
            $table->unsignedSmallInteger('travel_minutes')->nullable()->after('scheduled_for');
            $table->decimal('kilometers', 8, 1)->nullable()->after('travel_minutes');
            $table->string('vehicle')->nullable()->after('kilometers');
        });
    }

    public function down(): void
    {
        Schema::table('field_service_jobs', function (Blueprint $table) {
            $table->dropColumn(['travel_minutes', 'kilometers', 'vehicle']);
        });
    }
};
