<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->json('specifications')->nullable());
        Schema::table('sales', function (Blueprint $table) {
            $table->text('product_description')->nullable();
            $table->json('product_specifications')->nullable();
        });
        Schema::table('purchase_orders', fn (Blueprint $table) => $table->json('product_specifications')->nullable());
    }

    public function down(): void
    {
        Schema::table('purchase_orders', fn (Blueprint $table) => $table->dropColumn('product_specifications'));
        Schema::table('sales', fn (Blueprint $table) => $table->dropColumn(['product_description', 'product_specifications']));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('specifications'));
    }
};
