<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['customers', 'produkts', 'rechnung_auftraege'] as $table) {
            if (! Schema::hasColumn($table, 'external_id')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->string('external_id')->nullable();
                    $table->unique(['tenant_id', 'external_id']);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['customers', 'produkts', 'rechnung_auftraege'] as $table) {
            if (Schema::hasColumn($table, 'external_id')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropColumn('external_id');
                });
            }
        }
    }
};
