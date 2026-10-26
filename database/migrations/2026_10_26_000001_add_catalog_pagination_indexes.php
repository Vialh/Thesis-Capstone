<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->index(['archived_at', 'created_at', 'id'], 'products_catalog_page_index'));
        Schema::table('raw_materials', fn (Blueprint $table) => $table->index(['archived_at', 'name', 'id'], 'materials_catalog_page_index'));
        Schema::table('users', fn (Blueprint $table) => $table->index(['role', 'status', 'archived_at', 'created_at', 'id'], 'users_account_page_index'));
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropIndex('products_catalog_page_index'));
        Schema::table('raw_materials', fn (Blueprint $table) => $table->dropIndex('materials_catalog_page_index'));
        Schema::table('users', fn (Blueprint $table) => $table->dropIndex('users_account_page_index'));
    }
};
