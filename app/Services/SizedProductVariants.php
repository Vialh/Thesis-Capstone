<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

class SizedProductVariants
{
    public static function identify(Product $product): ?array
    {
        if (PhotocopyVariants::identify($product->name) !== null) {
            return null;
        }
        $rushIdSet = RushIdPriceList::identify($product->name);
        if ($rushIdSet !== null || strcasecmp(trim($product->name), 'Rush ID') === 0) {
            return ['family' => 'Rush ID', 'size' => $rushIdSet ?? 'Standard'];
        }
        $photoSize = PhotoPrintPriceList::identify($product->name);
        if ($photoSize !== null || strcasecmp(trim($product->name), 'Photo Printing') === 0) {
            return ['family' => 'Photo Printing', 'size' => $photoSize ?? 'Standard'];
        }

        $specifications = collect($product->specifications ?? [])->keyBy(fn ($specification) => mb_strtolower($specification['label']));
        $size = $specifications->get('size')['value'] ?? $specifications->get('paper size')['value'] ?? null;
        $family = $specifications->get('product family')['value'] ?? null;
        if (preg_match('/^Tarpaulin(?:\s*-?\s+(\d+(?:\.\d+)?\s*[x×]\s*\d+(?:\.\d+)?)\s*ft)?$/iu', trim($product->name), $tarpaulin)) {
            $size ??= isset($tarpaulin[1]) ? preg_replace('/\s*[x×]\s*/iu', ' x ', $tarpaulin[1]).' ft' : 'Standard';

            return ['family' => 'Tarpaulin', 'size' => $size];
        }
        $base = $product->name;
        $parts = preg_split('/\s+-\s+/', $product->name);
        if (count($parts) > 1) {
            $suffix = end($parts);
            $knownSize = preg_match('/^(?:short|long|legal|letter|tabloid|id|wallet|a[0-9]|b[0-9]|\d{1,2}r|xs|s|m|l|x{1,3}l|small|medium|large|extra large|\d+(?:\.\d+)?\s*[x×]\s*\d+(?:\.\d+)?(?:\s*(?:in|cm|mm|ft|inch(?:es)?))?)(?:\s+\(.+\))?$/iu', $suffix);
            if ($knownSize || ($size !== null && strcasecmp($size, $suffix) === 0)) {
                $size ??= $suffix;
                $base = implode(' - ', array_slice($parts, 0, -1));
            }
        }

        return $size === null ? null : ['family' => $family ?? $base, 'size' => $size];
    }

    public function products(): Collection
    {
        return Product::whereNull('archived_at')->where(fn ($query) => $query->whereNotNull('specifications')
            ->orWhere('name', 'like', '% - %')->orWhere('name', 'like', 'Tarpaulin%')->orWhereIn('name', ['Photo Printing', 'Rush ID']))
            ->orderBy('name')->orderBy('id')->get()
            ->filter(fn (Product $product) => self::identify($product) !== null)
            ->load('rawMaterials');
    }
}
