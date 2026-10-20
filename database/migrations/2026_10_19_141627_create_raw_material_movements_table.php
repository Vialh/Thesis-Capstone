<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_material_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('raw_material_id')
                ->constrained('raw_materials')
                ->restrictOnDelete();

            $table->foreignId('printing_job_id')
                ->nullable()
                ->constrained('printing_jobs')
                ->restrictOnDelete();

            $table->enum('type', [
                'stock_in',
                'job_usage',
                'adjustment_in',
                'adjustment_out',
            ]);

            $table->decimal('quantity', 12, 3);
            $table->decimal('quantity_before', 12, 3);
            $table->decimal('quantity_after', 12, 3);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['raw_material_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_material_movements');
    }
};