<div class="toolbar">
    <a class="button secondary" href="{{ route('products.index', ($typeFilter ?? 'product') === 'service' ? ['type' => 'service'] : []) }}">View Active Catalog</a>
</div>
