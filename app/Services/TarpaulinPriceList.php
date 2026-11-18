<?php

namespace App\Services;

class TarpaulinPriceList
{
    /** Catalog dimensions priced in ascending area, then width and height. */
    public static function sizes(string $startingPrice = '200.00'): array
    {
        $dimensions = [
            [2, 3], [2, 4], [3, 4], [3, 5], [3, 6], [3, 7], [3, 8], [3, 9], [3, 10],
            [4, 4], [4, 6], [4, 7], [4, 8], [4, 9], [4, 10], [5, 2], [5, 4], [5, 6],
            [5, 7], [5, 8], [5, 9], [5, 10], [6, 2], [6, 3], [6, 4], [6, 5], [6, 6],
            [6, 7], [6, 8], [6, 9], [6, 10], [6, 11], [6, 12], [6, 13], [6, 14], [6, 15],
        ];

        usort($dimensions, fn ($a, $b) => [$a[0] * $a[1], ...$a] <=> [$b[0] * $b[1], ...$b]);

        return array_map(fn ($size, $index) => [
            'width' => $size[0],
            'height' => $size[1],
            'label' => $size[0].' x '.$size[1].' ft',
            'price' => (string) \Brick\Math\BigDecimal::of($startingPrice)->plus(20 * $index)->toScale(2),
        ], $dimensions, array_keys($dimensions));
    }
}
