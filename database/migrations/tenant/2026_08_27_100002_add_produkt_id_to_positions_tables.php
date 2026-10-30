<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rechnung_positions', function (Blueprint $table) {
            if (!Schema::hasColumn('rechnung_positions', 'produkt_id')) {
                $table->foreignId('produkt_id')->nullable()->after('rechnung_id')->constrained('produkts')->nullOnDelete();
            }
        });

        Schema::table('rechnung_auftrag_positions', function (Blueprint $table) {
            if (!Schema::hasColumn('rechnung_auftrag_positions', 'produkt_id')) {
                $table->foreignId('produkt_id')->nullable()->after('rechnung_auftrag_id')->constrained('produkts')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('rechnung_positions', function (Blueprint $table) {
            $table->dropForeign(['produkt_id']);
            $table->dropColumn('produkt_id');
        });

        Schema::table('rechnung_auftrag_positions', function (Blueprint $table) {
            $table->dropForeign(['produkt_id']);
            $table->dropColumn('produkt_id');
        });
    }
};
