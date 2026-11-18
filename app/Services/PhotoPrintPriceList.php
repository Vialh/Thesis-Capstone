<?php

namespace App\Services;

class PhotoPrintPriceList
{
    // Paper usage follows the existing photo catalog's A4 sheet recipes.
    public const SIZES = [
        '8R' => ['each' => 80, 'copies' => 1, 'sheets' => 1],
        'A4' => ['each' => 80, 'copies' => 1, 'sheets' => 1],
        '5R' => ['each' => 30, 'copies' => 1, 'sheets' => 1],
        '4R' => ['each' => 10, 'copies' => 3, 'sheets' => 2],
        '3R' => ['each' => 8, 'copies' => 4, 'sheets' => 1],
        'Wallet' => ['each' => 5, 'copies' => 9, 'sheets' => 1],
    ];

    public static function productName(string $size): string
    {
        $copies = self::SIZES[$size]['copies'];

        return 'Photo Print - '.$size.($copies > 1 ? " ({$copies}-print pack)" : '');
    }

    public static function identify(string $name): ?string
    {
        foreach (array_keys(self::SIZES) as $size) {
            if (strcasecmp(trim($name), self::productName($size)) === 0) return $size;
        }

        return null;
    }
}
