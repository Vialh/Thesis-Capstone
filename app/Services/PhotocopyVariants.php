<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

class PhotocopyVariants
{
    public const SIZES = ['Short', 'Long', 'A4', 'Legal'];
    public const TYPES = [
        'bw' => 'Black and White',
        'color' => 'Colored',
        'duplex_bw' => 'Back-to-back Black and White',
        'duplex_color' => 'Back-to-back Colored',
    ];

    public static function identify(string $name): ?array
    {
        if (! preg_match('/^Photocopy\s*-\s*(.+?)\s*-\s*(Short|Long|A4|Legal)$/i', trim($name), $parts)) {
            return null;
        }

        $type = match (strtolower(trim(preg_replace('/[\s-]+/', ' ', $parts[1])))) {
            'black and white', 'black & white', 'b&w', 'bw' => 'bw',
            'colored', 'color', 'colour' => 'color',
            'back to back', 'back to back black and white', 'back to back black & white', 'back to back b&w' => 'duplex_bw',
            'back to back colored', 'back to back color', 'back to back colour' => 'duplex_color',
            default => null,
        };

        return $type === null ? null : ['size' => strcasecmp($parts[2], 'A4') === 0 ? 'A4' : ucfirst(strtolower($parts[2])), 'type' => $type];
    }

    public function products(): Collection
    {
        return Product::with('rawMaterials')->whereNull('archived_at')->where('name', 'like', 'Photocopy%')->orderBy('id')->get()
            ->filter(fn (Product $product) => self::identify($product->name) !== null);
    }
}
