<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otl_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('otl_secret_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('chunk_size');
            $table->unsignedInteger('chunk_count');
            $table->unsignedInteger('chunks_uploaded')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['otl_secret_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otl_files');
    }
};
