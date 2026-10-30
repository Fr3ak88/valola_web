<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'company')) {
                $table->string('company')->nullable()->after('phone');
            }
            if (! Schema::hasColumn('customers', 'street')) {
                $table->string('street')->nullable()->after('company');
            }
            if (! Schema::hasColumn('customers', 'zip')) {
                $table->string('zip')->nullable()->after('street');
            }
            if (! Schema::hasColumn('customers', 'city')) {
                $table->string('city')->nullable()->after('zip');
            }
            if (! Schema::hasColumn('customers', 'country')) {
                $table->string('country', 2)->nullable()->after('city');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['company', 'street', 'zip', 'city', 'country']);
        });
    }
};