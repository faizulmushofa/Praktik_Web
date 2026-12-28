<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')
                ->constrained('batches')
                ->cascadeOnDelete();
            $table->string('unique_code', 60)->unique();
            $table->foreignId('claimed_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('claimed_at')->nullable();
            $table->unsignedInteger('scan_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_codes');
    }
};
