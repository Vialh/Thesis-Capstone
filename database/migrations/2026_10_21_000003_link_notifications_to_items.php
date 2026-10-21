<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_activities', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('raw_material_id')->nullable()->constrained()->nullOnDelete();
        });

        // Link older notifications only when their recorded name identifies one product.
        DB::table('product_activities')->orderBy('id')->chunkById(100, function ($activities) {
            foreach ($activities as $activity) {
                $ids = DB::table('products')->where('name', $activity->product_name)->limit(2)->pluck('id');
                if ($ids->count() === 1) {
                    DB::table('product_activities')->where('id', $activity->id)->update(['product_id' => $ids->first()]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_activities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
            $table->dropConstrainedForeignId('raw_material_id');
        });
    }
};
