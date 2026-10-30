<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('produkts')) {
            return;
        }

        DB::table('produkts')->where('einheit', 'Stk')->update(['einheit' => 'Stück']);
        DB::table('produkts')->where('einheit', 'Std')->update(['einheit' => 'Stunde']);

        Schema::table('produkts', function (Blueprint $table) {
            $table->string('einheit', 10)->default('Stück')->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('produkts')) {
            return;
        }

        DB::table('produkts')->where('einheit', 'Stück')->update(['einheit' => 'Stk']);
        DB::table('produkts')->where('einheit', 'Stunde')->update(['einheit' => 'Std']);

        Schema::table('produkts', function (Blueprint $table) {
            $table->string('einheit', 10)->default('Stk')->change();
        });
    }
};
