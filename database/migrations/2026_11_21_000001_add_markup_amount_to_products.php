<?php

use App\Services\ProductPricing;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('markup_amount', 10, 2)->nullable();
        });

        app(ProductPricing::class)->convertLegacyMarkups();
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('markup_amount');
        });
    }
};
