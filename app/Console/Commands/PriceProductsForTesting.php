<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\PhotoPrintPriceList;
use App\Services\PhotocopyVariants;
use App\Services\TarpaulinPriceList;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PriceProductsForTesting extends Command
{
    protected $signature = 'shop:price-for-testing';
    protected $description = 'Set sample selling prices for active zero-priced products in the local catalog';

    public function handle(): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('Demo pricing is only available in a local or testing environment.');

            return self::FAILURE;
        }

        $count = DB::transaction(function () {
            $products = Product::whereNull('archived_at')->where('price', 0)->orderBy('id')->lockForUpdate()->get();
            foreach ($products as $product) {
                $product->update(['price' => $this->demoPrice($product->name)]);
            }

            return $products->count();
        }, 3);

        $this->info("Set demo prices for {$count} products.");

        return self::SUCCESS;
    }

    private function demoPrice(string $name): int|string
    {
        $photoSize = PhotoPrintPriceList::identify($name);
        if ($photoSize !== null) {
            $preset = PhotoPrintPriceList::SIZES[$photoSize];

            return $preset['each'] * $preset['copies'];
        }

        $photocopy = PhotocopyVariants::identify($name);
        if ($photocopy !== null) {
            $rates = ['bw' => 3, 'color' => 5, 'duplex_bw' => 5, 'duplex_color' => 9];
            $sizeAddOns = ['Short' => 0, 'A4' => 1, 'Long' => 2, 'Legal' => 3];

            return $rates[$photocopy['type']] + $sizeAddOns[$photocopy['size']];
        }

        $normalized = mb_strtolower(str_replace('×', 'x', trim($name)));
        foreach (TarpaulinPriceList::sizes() as $size) {
            if (in_array($normalized, ['tarpaulin '.$size['label'], 'tarpaulin - '.$size['label']], true)) {
                return $size['price'];
            }
        }

        return match (true) {
            str_contains($normalized, 'tarpaulin') => 200,
            str_contains($normalized, 'photocopy') => 5,
            str_contains($normalized, 'rush id') => 50,
            str_contains($normalized, 'mug') => 150,
            str_contains($normalized, 'sticker') => 10,
            preg_match('/\bt[ -]?shirts?\b/', $normalized) === 1 => 250,
            str_contains($normalized, 'souvenir'), str_contains($normalized, 'keychain') => 50,
            str_contains($normalized, 'photo print') => 30,
            str_contains($normalized, 'business card') => 8,
            default => 25,
        };
    }
}
