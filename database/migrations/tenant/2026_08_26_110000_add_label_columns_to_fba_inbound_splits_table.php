<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fba_inbound_splits', function (Blueprint $table) {
            $table->string('label_path')->nullable()->after('status');
            $table->string('label_filename')->nullable()->after('label_path');
        });
    }

    public function down(): void
    {
        Schema::table('fba_inbound_splits', function (Blueprint $table) {
            $table->dropColumn(['label_path', 'label_filename']);
        });
    }
};
