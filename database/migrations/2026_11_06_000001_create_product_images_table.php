<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->string('path')->primary();
            $table->string('mime_type', 50);
            $table->longText('contents');
        });

        $disk = Storage::disk('public');
        foreach (DB::table('products')->whereNotNull('image')->distinct()->pluck('image') as $path) {
            if (str_starts_with($path, 'products/') && ! str_contains($path, '..') && $disk->exists($path)) {
                $bytes = $disk->get($path);
                $mime = @getimagesizefromstring($bytes)['mime'] ?? null;
                if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                    DB::table('product_images')->insert([
                        'path' => $path, 'mime_type' => $mime, 'contents' => base64_encode($bytes),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
