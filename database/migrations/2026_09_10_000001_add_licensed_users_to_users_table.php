<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('licensed_users')->default(1)->after('plan');
        });

        DB::table('users')->where('licensed_users', '<', 1)->update(['licensed_users' => 1]);
        DB::table('users')->where('plan', '!=', 'free')->update(['plan' => 'standard']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('licensed_users');
        });
    }
};
