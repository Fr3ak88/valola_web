<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->timestamp('avv_accepted_at')->nullable()->after('payment_status');
            $table->string('avv_version', 20)->nullable()->after('avv_accepted_at');
            $table->string('avv_accepted_ip', 45)->nullable()->after('avv_version');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['avv_accepted_at', 'avv_version', 'avv_accepted_ip']);
        });
    }
};
