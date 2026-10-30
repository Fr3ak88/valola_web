<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('central')->create('cron_job_settings', function (Blueprint $table) {
            $table->id();
            $table->string('job')->unique();
            $table->boolean('enabled')->default(true);
            $table->string('frequency');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('cron_job_settings');
    }
};
