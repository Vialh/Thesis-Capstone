<div class="form-group full tarpaulin-preset" hidden>
    <label for="{{ $prefix }}_tarpaulin_size">Tarpaulin size from price list</label>
    <select id="{{ $prefix }}_tarpaulin_size" data-tarpaulin-preset disabled>
        <option value="">Choose a size to fill the product details</option>
        @foreach(\App\Services\TarpaulinPriceList::sizes() as $size)
            <option value="{{ $size['width'] }}x{{ $size['height'] }}" data-width="{{ $size['width'] }}" data-height="{{ $size['height'] }}" data-price="{{ $size['price'] }}">{{ $size['label'] }} — ₱{{ number_format($size['price']) }}</option>
        @endforeach
    </select>
    <p class="material-help">Choose a size, then link a tarpaulin roll and any ink below. The listed sizes use ₱18 per square foot.</p>
</div>
@once
<script src="{{ asset('js/tarpaulin-presets.js') }}?v={{ filemtime(public_path('js/tarpaulin-presets.js')) }}" defer></script>
@endonce
