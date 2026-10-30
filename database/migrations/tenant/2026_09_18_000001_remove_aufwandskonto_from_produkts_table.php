<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('produkts', 'aufwandskonto')) {
            Schema::table('produkts', function (Blueprint $table) {
                $table->dropColumn('aufwandskonto');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('produkts', 'aufwandskonto')) {
            Schema::table('produkts', function (Blueprint $table) {
                $table->string('aufwandskonto')->nullable()->after('ertragskonto');
            });
        }
    }
};
