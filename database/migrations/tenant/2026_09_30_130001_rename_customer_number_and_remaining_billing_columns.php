<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'customers' => ['kundennummer' => 'customer_number'],
            'invoices' => ['last_mahnung_at' => 'last_reminder_at', 'steuernummer' => 'tax_number'],
            'invoice_positions' => ['produkt_id' => 'product_id'],
            'order_positions' => ['produkt_id' => 'product_id'],
        ];

        foreach ($columns as $tableName => $renames) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            foreach ($renames as $old => $new) {
                if (Schema::hasColumn($tableName, $old) && ! Schema::hasColumn($tableName, $new)) {
                    Schema::table($tableName, fn (Blueprint $table) => $table->renameColumn($old, $new));
                }
            }
        }
    }

    public function down(): void
    {
        // Production data is preserved by intentionally not rolling this migration back.
    }
};
