<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Drop the old FK that incorrectly references `produkte`
        $tables = ['rechnung_positions', 'rechnung_auftrag_positions'];

        foreach ($tables as $table) {
            $columns = DB::select("SHOW COLUMNS FROM `{$table}` WHERE Field = 'produkt_id'");
            if (empty($columns)) {
                continue;
            }

            // Get current FK constraints
            $fks = DB::select("
                SELECT CONSTRAINT_NAME
                FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = '{$table}'
                  AND COLUMN_NAME = 'produkt_id'
                  AND REFERENCED_TABLE_NAME IS NOT NULL
            ");

            foreach ($fks as $fk) {
                DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
            }

            // Re-add FK pointing to the correct `produkts` table
            Schema::table($table, function (Blueprint $tableBlueprint) use ($table) {
                $tableBlueprint->foreign('produkt_id')
                    ->references('id')
                    ->on('produkts')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        //
    }
};
