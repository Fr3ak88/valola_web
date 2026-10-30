<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('produkts')) {
            Schema::create('produkts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->string('artikelnummer');
                $table->string('name');
                $table->text('beschreibung')->nullable();
                $table->string('ean')->nullable();
                $table->decimal('einzelpreis', 12, 2);
                $table->decimal('steuersatz', 5, 2)->default(19.00);
                $table->string('einheit', 10)->default('Stk');
                $table->decimal('gewicht', 8, 2)->nullable();
                $table->decimal('laenge', 8, 2)->nullable();
                $table->decimal('breite', 8, 2)->nullable();
                $table->decimal('hoehe', 8, 2)->nullable();
                $table->string('status')->default('active');
                $table->timestamps();
                $table->unique(['tenant_id', 'artikelnummer']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('produkts');
    }
};
