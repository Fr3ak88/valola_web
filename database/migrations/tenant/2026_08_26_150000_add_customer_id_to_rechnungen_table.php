<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rechnungen', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('tenant_id')
                ->constrained('customers')->nullOnDelete();
        });

        DB::statement('
            UPDATE rechnungen
            INNER JOIN customers
                ON customers.tenant_id = rechnungen.tenant_id
                AND LOWER(customers.email) = LOWER(rechnungen.kunde_email)
            SET rechnungen.customer_id = customers.id
            WHERE rechnungen.customer_id IS NULL
                AND rechnungen.kunde_email IS NOT NULL
        ');
    }

    public function down(): void
    {
        Schema::table('rechnungen', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });
    }
};
