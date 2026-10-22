<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', fn (Blueprint $table) => $table->index(['sold_at', 'id'], 'sales_report_date_index'));
        Schema::table('stock_movements', fn (Blueprint $table) => $table->index(['created_at', 'id'], 'stock_history_date_index'));
        Schema::table('raw_material_movements', fn (Blueprint $table) => $table->index(['created_at', 'id'], 'material_history_date_index'));
    }

    public function down(): void
    {
        Schema::table('sales', fn (Blueprint $table) => $table->dropIndex('sales_report_date_index'));
        Schema::table('stock_movements', fn (Blueprint $table) => $table->dropIndex('stock_history_date_index'));
        Schema::table('raw_material_movements', fn (Blueprint $table) => $table->dropIndex('material_history_date_index'));
    }
};
