<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produkts', function (Blueprint $table) {
            $table->string('produktart')->default('gueter')->after('status');
            $table->string('ertragskonto')->default('8400')->after('produktart');
            $table->string('aufwandskonto')->default('category')->after('ertragskonto');
        });
    }

    public function down(): void
    {
        Schema::table('produkts', function (Blueprint $table) {
            $table->dropColumn(['produktart', 'ertragskonto', 'aufwandskonto']);
        });
    }
};
