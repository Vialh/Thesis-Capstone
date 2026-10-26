                <div class="catalog">
                    @forelse ($products as $product)
                        <article class="item" data-product-id="{{ $product->id }}" data-product-name="{{ $product->name }}" data-price="{{ $product->price }}" data-stock="{{ $product->availableQuantity() }}">
                            <div class="product-details">
                                <div class="product-name">{{ $product->name }}</div>
                                @if(str_starts_with($product->name, 'Rush ID - ') || str_starts_with($product->name, 'Photo Print - '))
                                    @if(filled($product->description))
                                        <details class="sales-description">
                                            <summary><span class="description-show">Show description</span><span class="description-hide">Hide description</span></summary>
                                            <p class="muted">{{ \Illuminate\Support\Str::before($product->description, ' Uses ') }}</p>
                                        </details>
                                    @endif
                                @endif
                                <div class="price">₱ {{ number_format((float) $product->price, 2) }}</div>
                                <div class="stock">{{ $product->availableQuantity() > 0 ? 'In stock: ' . $product->availableQuantity() : 'Out of stock' }}</div>
                            </div>
                            @if ($product->image)
                                <img loading="lazy" decoding="async" class="product-image" src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}">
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
