<?php

namespace App\Services;

class RushIdPriceList
{
    public const SETS = [
        'Set 1' => ['price' => 30, 'contents' => '4 × 2×2 and 8 × 1×1 photos'],
        'Set 2' => ['price' => 40, 'contents' => '6 × 2×2 and 8 × 1×1 photos'],
        'Set 3' => ['price' => 40, 'contents' => '6 passport-size and 9 × 1×1 photos'],
        'Set 4' => ['price' => 50, 'contents' => '8 × 2×2 and 8 × 1×1 photos'],
        'Set 5' => ['price' => 60, 'contents' => '8 passport-size, 4 × 2×2, and 8 × 1×1 photos'],
        'Set 6' => ['price' => 60, 'contents' => '12 × 2×2 and 16 × 1×1 photos'],
        'Set 7' => ['price' => 60, 'contents' => '4 whole-body 3R photos'],
        'Set 8' => ['price' => 70, 'contents' => '2 whole-body 3R, 4 × 2×2, and 8 × 1×1 photos'],
    ];

    public static function identify(string $name): ?string
    {
        return preg_match('/^Rush ID\s*-\s*(?:Package|Set)\s+([1-8])$/i', trim($name), $matches) ? 'Set '.$matches[1] : null;
    }
}
