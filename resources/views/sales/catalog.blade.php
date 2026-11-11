                <div class="catalog">
                    @forelse ($products as $product)
                        <article class="item" data-product-id="{{ $product->id }}" data-product-name="{{ $product->name }}" data-price="{{ $product->price }}" data-editable-price="{{ $product->hasEditableSalePrice() ? 'true' : 'false' }}" data-stock="{{ $product->availableQuantity() }}">
                            <div class="product-details">
                                <div class="product-name">{{ $product->name }}</div>
                                @include('partials.floating-description', ['descriptionItem' => $product, 'recipeMaterials' => $product->rawMaterials, 'descriptionContext' => 'sales'])
                                <div class="price">₱ {{ number_format((float) $product->price, 2) }}</div>
                                <div class="stock">{{ $product->availableQuantity() > 0 ? 'In stock: ' . $product->availableQuantity() : 'Out of stock' }}</div>
                            </div>
                            @if ($product->image)
                                <img loading="lazy" decoding="async" class="product-image" src="{{ route('products.image', $product, false) }}" alt="{{ $product->name }}" data-product-image="{{ asset('images/product-placeholder.svg') }}">
                            @else
                                <div class="product-image placeholder" role="img" aria-label="No image for {{ $product->name }}">Image</div>
                            @endif
                            <button type="button" class="add-to-cart" @disabled($product->availableQuantity() <= 0)>
                                {{ $product->availableQuantity() > 0 ? 'Add to Order' : 'Out of Stock' }}
                            </button>
                        </article>
                    @empty
                        <div class="empty-catalog">No products have been added yet.</div>
                    @endforelse
                </div>
    @include('partials.pagination', ['paginator' => $products, 'label' => 'Sales catalog pages'])
