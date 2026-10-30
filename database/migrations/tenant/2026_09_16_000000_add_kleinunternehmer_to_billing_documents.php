<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rechnungen', function (Blueprint $table) {
            $table->boolean('ist_kleinunternehmer')->default(false)->after('ist_storno');
        });

        Schema::table('rechnung_auftraege', function (Blueprint $table) {
            $table->boolean('ist_kleinunternehmer')->default(false)->after('aktiv');
        });
    }

    public function down(): void
    {
        Schema::table('rechnungen', function (Blueprint $table) {
            $table->dropColumn('ist_kleinunternehmer');
        });

        Schema::table('rechnung_auftraege', function (Blueprint $table) {
            $table->dropColumn('ist_kleinunternehmer');
        });
    }
};
