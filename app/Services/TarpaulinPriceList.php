<?php

namespace App\Services;

class TarpaulinPriceList
{
    /** Sizes and prices transcribed from the supplied tarpaulin price list. */
    public static function sizes(): array
    {
        $dimensions = [
            [2, 3], [2, 4], [3, 4], [3, 5], [3, 6], [3, 7], [3, 8], [3, 9], [3, 10],
            [4, 4], [4, 6], [4, 7], [4, 8], [4, 9], [4, 10], [5, 2], [5, 4], [5, 6],
            [5, 7], [5, 8], [5, 9], [5, 10], [6, 2], [6, 3], [6, 4], [6, 5], [6, 6],
            [6, 7], [6, 8], [6, 9], [6, 10], [6, 11], [6, 12], [6, 13], [6, 14], [6, 15],
        ];

        return array_map(fn ($size) => [
            'width' => $size[0],
            'height' => $size[1],
            'label' => $size[0].' × '.$size[1].' ft',
            'price' => $size[0] * $size[1] * 18,
        ], $dimensions);
    }
}
