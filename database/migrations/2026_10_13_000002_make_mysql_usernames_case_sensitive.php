<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement('ALTER TABLE users MODIFY username VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL');
    }

    public function down(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $hasCaseInsensitiveDuplicates = DB::table('users')
            ->selectRaw('LOWER(username)')
            ->whereNotNull('username')
            ->groupByRaw('LOWER(username)')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasCaseInsensitiveDuplicates) {
            throw new RuntimeException('Cannot revert username collation while case-insensitive duplicate usernames exist.');
        }

        DB::statement('ALTER TABLE users MODIFY username VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL');
    }
};
