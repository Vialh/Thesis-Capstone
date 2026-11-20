<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('markup_percentage', 7, 2)->nullable();
        });

        $previousDefault = DB::table('shop_settings')->where('key', 'product_markup')->value('value');
        if ($previousDefault !== null) {
            DB::table('products')->where('product_type', 'product')->update(['markup_percentage' => $previousDefault]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('markup_percentage');
        });
    }
};
