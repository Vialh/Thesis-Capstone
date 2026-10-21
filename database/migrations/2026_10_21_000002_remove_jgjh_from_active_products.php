<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Keep historical sale records while removing the unwanted item from the catalog.
        DB::table('products')->whereRaw('LOWER(TRIM(name)) = ?', ['jgjh'])
            ->whereNull('archived_at')->update(['archived_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Restore manually through Archived Products if needed.
    }
};
