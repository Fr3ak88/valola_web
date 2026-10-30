<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['steuernummer' => 'tax_number', 'kleinunternehmer' => 'is_small_business', 'buchungskonten' => 'accounting_accounts'] as $old => $new) {
            if (Schema::hasColumn('tenants', $old) && ! Schema::hasColumn('tenants', $new)) {
                Schema::table('tenants', fn (Blueprint $table) => $table->renameColumn($old, $new));
            }
        }
    }

    public function down(): void
    {
        // Production data is preserved by intentionally not rolling this migration back.
    }
};
