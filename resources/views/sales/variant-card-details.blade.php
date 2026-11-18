@php
    $cardProducts = collect($cardProducts);
    $base = $cardProducts->first(fn ($product) => strcasecmp(trim($product->name), $cardName) === 0);
    $options = collect($cardOptions);
    $lowestPrice = $options->min('price');
    $price = $base && ((float) $base->price > 0 || $lowestPrice === null) ? $base->price : $lowestPrice;
    $usesBasePrice = $base && $price === $base->price;
    $descriptionProduct = $base && filled($base->description) ? $base : ($cardProducts->first(fn ($product) => filled($product->description)) ?? $base ?? $cardProducts->first());
    $imageProduct = $base?->image ? $base : $cardProducts->first(fn ($product) => filled($product->image));
    $baseStock = $options->isEmpty() ? ($base?->availableQuantity() ?? 0) : null;
    $inStock = $options->filter(fn ($option) => $option['stock'] > 0)->count();
@endphp
<div class="product-details">
    <div class="product-name">{{ $cardName }}</div>
    @include('partials.floating-description', [
        'descriptionItem' => $descriptionProduct,
        'descriptionFallback' => $cardDescription,
        'recipeMaterials' => null,
        'descriptionContext' => 'sales-variant',
    ])
    <div class="price">
        @if($price !== null)
            {{ $usesBasePrice ? '' : 'From ' }}&#8369; {{ number_format((float) $price, 2) }}
        @else
            Price not configured
        @endif
    </div>
    <div class="stock">
        @if($baseStock !== null)
            @if(! $base?->isService())
                {{ $baseStock > 0 ? 'In stock: '.$baseStock : 'Out of stock' }}
            @endif
            <small>Size pricing not configured</small>
        @elseif($inStock)
            {{ $inStock }} {{ Str::plural('option', $inStock) }} available
        @else
            Out of stock
        @endif
    </div>
</div>
@if($imageProduct)
    <img loading="lazy" decoding="async" class="product-image" src="{{ route('products.image', $imageProduct, false) }}" alt="{{ $cardName }}" data-product-image="{{ asset('images/product-placeholder.svg') }}">
@else
    <div class="product-image placeholder" role="img" aria-label="No image for {{ $cardName }}">Image</div>
@endif
