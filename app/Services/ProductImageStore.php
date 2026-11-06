<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ProductImageStore
{
    public static function save(string $path, string $bytes): void
    {
        $mime = @getimagesizefromstring($bytes)['mime'] ?? null;
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            throw new \InvalidArgumentException('Invalid product image.');
        }

        DB::table('product_images')->updateOrInsert(['path' => $path], [
            'mime_type' => $mime,
            'contents' => base64_encode($bytes),
        ]);
    }
}
