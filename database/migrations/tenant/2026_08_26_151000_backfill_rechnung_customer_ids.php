<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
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
    }
};
