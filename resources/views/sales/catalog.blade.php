                <div class="catalog">
                    @if($products->onFirstPage() && $showPhotocopy)
                        <article class="item photocopy-item" data-photocopy-options="{{ json_encode($photocopyOptions) }}">
                            @include('sales.variant-card-details', [
                                'cardName' => 'Photocopy', 'cardProducts' => $photocopyCardProducts,
                                'cardOptions' => collect($photocopyOptions)->flatMap(fn ($options) => array_values($options)),
                                'cardDescription' => 'Choose a paper size and print type when adding a photocopy to the order.',
                            ])
                            <button type="button" class="add-to-cart" aria-haspopup="dialog">Add to Order</button>
                        </article>
                    @endif
                    @if($products->onFirstPage())
                        @foreach($sizedGroups as $groupKey => $group)
                            <article class="item sized-product-item" data-sized-product-options="{{ json_encode($group['options']) }}" data-product-family="{{ $groupKey }}">
                                @include('sales.variant-card-details', [
                                    'cardName' => $group['name'], 'cardProducts' => $group['products'],
                                    'cardOptions' => $group['options'], 'cardDescription' => 'Choose a size when adding this item to the order.',
                                ])
                                <button type="button" class="add-to-cart" aria-haspopup="dialog">Add to Order</button>
                            </article>
                        @endforeach
                    @endif
                    @forelse ($products as $product)
                        <article class="item" data-product-id="{{ $product->id }}" data-materials="{{ json_encode($product->orderMaterialRequirements()) }}" data-product-name="{{ $product->name }}" data-product-type="{{ $product->product_type }}" data-price="{{ $product->price }}" data-editable-price="{{ $product->hasEditableSalePrice() ? 'true' : 'false' }}" data-stock="{{ $product->availableQuantity() }}" data-minimum="{{ $product->minimumOrderQuantity() }}">
                            <div class="product-details">
                                <div class="product-name">{{ $product->name }}</div>
                                @include('partials.floating-description', ['descriptionItem' => $product, 'recipeMaterials' => $product->rawMaterials, 'descriptionContext' => 'sales'])
                                <div class="price">₱ {{ number_format((float) $product->price, 2) }}</div>
                                <div class="stock">{{ $product->isService() ? ($product->availableQuantity() > 0 ? 'Service available' : 'Materials unavailable') : ($product->availableQuantity() > 0 ? 'In stock: ' . $product->availableQuantity() : 'Out of stock') }}</div>
                                @if($product->minimumOrderQuantity() > 1)
                                    <small>Minimum order: {{ $product->minimumOrderQuantity() }}</small>
                                @endif
                            </div>
                            @if ($product->image)
                                <img loading="lazy" decoding="async" class="product-image" src="{{ route('products.image', $product, false) }}" alt="{{ $product->name }}" data-product-image="{{ asset('images/product-placeholder.svg') }}">
                            @else
                                <div class="product-image placeholder" role="img" aria-label="No image for {{ $product->name }}">Image</div>
                            @endif
                            <button type="button" class="add-to-cart" aria-haspopup="dialog" @disabled($product->availableQuantity() <= 0)>
                                {{ $product->availableQuantity() > 0 ? 'Add to Order' : 'Out of Stock' }}
                            </button>
                        </article>
                    @empty
                        @unless($products->onFirstPage() && ($showPhotocopy || $sizedGroups))
                            <div class="empty-catalog">{{ match ($productType) {
                                'product' => 'No products match this filter.',
                                'service' => 'No services match this filter.',
                                default => 'No products have been added yet.',
                            } }}</div>
                        @endunless
                    @endforelse
                </div>
    @include('partials.pagination', ['paginator' => $products, 'label' => 'Sales catalog pages'])
