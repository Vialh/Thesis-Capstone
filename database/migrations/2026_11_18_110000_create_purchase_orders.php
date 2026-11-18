<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->nullable()->unique();
            $table->date('order_date');
            $table->string('supplier');
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('raw_material_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name');
            $table->text('description')->nullable();
            $table->string('unit', 30);
            $table->decimal('quantity_ordered', 12, 3);
            $table->decimal('quantity_received', 12, 3)->default(0);
            $table->decimal('unit_cost', 12, 2);
            $table->decimal('total_cost', 18, 2);
            $table->date('expected_delivery_date');
            $table->string('status', 24)->index();
            $table->timestamps();
        });

        Schema::create('purchase_order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recorded_by_name');
            $table->string('action', 24);
            $table->string('status', 24);
            $table->decimal('quantity', 12, 3)->nullable();
            $table->uuid('request_key')->nullable();
            $table->json('changes')->nullable();
            $table->timestamps();
            $table->unique(['purchase_order_id', 'request_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_events');
        Schema::dropIfExists('purchase_orders');
    }
};
