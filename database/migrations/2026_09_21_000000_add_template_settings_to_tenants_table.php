<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('uses_custom_templates')->default(false)->after('buchungskonten');
            $table->json('template_settings')->nullable()->after('uses_custom_templates');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['uses_custom_templates', 'template_settings']);
        });
    }
};
