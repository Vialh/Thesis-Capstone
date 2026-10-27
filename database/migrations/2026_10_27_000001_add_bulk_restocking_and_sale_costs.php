<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('restock_batches', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_key')->unique();
            $table->string('payload_hash', 64);
            $table->string('supplier');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('total_cost', 18, 2);
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recorded_by_name');
            $table->timestamps();
            $table->index('created_at');
        });
        Schema::table('raw_material_movements', function (Blueprint $table) {
            $table->foreignId('restock_batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('material_name')->nullable();
            $table->string('stock_unit', 30)->nullable();
            $table->decimal('purchase_total', 18, 2)->nullable();
        });
        Schema::table('sales', function (Blueprint $table) {
            // Null means historical or uncosted; never infer zero cost for old sales.
            $table->decimal('material_cost', 18, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sales', fn (Blueprint $table) => $table->dropColumn('material_cost'));
        Schema::table('raw_material_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('restock_batch_id');
            $table->dropColumn(['material_name', 'stock_unit', 'purchase_total']);
        });
        Schema::dropIfExists('restock_batches');
    }
};
