<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $categories = [
        'Business Card' => 'Printed business cards.',
        'Flyers' => 'Printed flyers and leaflets.',
        'Tarpaulins' => 'Printed tarpaulins.',
        'Stickers' => 'Printed stickers.',
        'Other Printing Products' => 'Other printed products.',
    ];

    public function up(): void
    {
        foreach ($this->categories as $name => $description) {
            if (! DB::table('categories')->where('name', $name)->exists()) {
                DB::table('categories')->insert([
                    'name' => $name,
                    'description' => $description,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->categories as $name => $description) {
            $categoryIds = DB::table('categories')
                ->where('name', $name)
                ->where('description', $description)
                ->pluck('id');

            DB::table('categories')
                ->whereIn('id', $categoryIds)
                ->whereNotIn('id', DB::table('products')->select('category_id')->whereNotNull('category_id'))
                ->delete();
        }
    }
};
