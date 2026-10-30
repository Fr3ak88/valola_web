<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('support_messages') || ! Schema::hasColumn('support_messages', 'user_id')) {
            return;
        }

        $hasUserForeignKey = collect(Schema::getForeignKeys('support_messages'))
            ->contains(fn (array $foreignKey) => $foreignKey['columns'] === ['user_id']);

        if ($hasUserForeignKey) {
            Schema::table('support_messages', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });
        }
    }

    public function down(): void
    {
        // Central users cannot be restored as a local foreign key.
    }
};
