<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raw_materials', function (Blueprint $table) {
            $table->decimal('roll_width_ft', 8, 3)->nullable();
        });
        Schema::table('product_raw_material', function (Blueprint $table) {
            $table->decimal('print_width_ft', 8, 3)->nullable();
            $table->decimal('print_height_ft', 8, 3)->nullable();
            $table->decimal('allowance_cm', 8, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('product_raw_material', fn (Blueprint $table) => $table->dropColumn(['print_width_ft', 'print_height_ft', 'allowance_cm']));
        Schema::table('raw_materials', fn (Blueprint $table) => $table->dropColumn('roll_width_ft'));
    }
};
