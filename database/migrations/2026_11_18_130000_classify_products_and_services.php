<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->string('product_type', 12)->default('product')->index());
        Schema::table('sales', fn (Blueprint $table) => $table->string('product_type', 12)->default('product')->index());

        DB::table('products')->select('id', 'name')->chunkById(500, function ($products) {
            $ids = $products->filter(fn ($product) => Product::inferLegacyType($product->name) === 'service')->pluck('id');
            DB::table('products')->whereIn('id', $ids)->update(['product_type' => 'service']);
            DB::table('sales')->whereNull('product_name')->whereIn('product_id', $ids)->update(['product_type' => 'service']);
        });
        DB::table('sales')->whereNotNull('product_name')->select('id', 'product_name')->chunkById(500, function ($sales) {
            $ids = $sales->filter(fn ($sale) => Product::inferLegacyType($sale->product_name) === 'service')->pluck('id');
            DB::table('sales')->whereIn('id', $ids)->update(['product_type' => 'service']);
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex(['product_type']);
            $table->dropColumn('product_type');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['product_type']);
            $table->dropColumn('product_type');
        });
    }
};
