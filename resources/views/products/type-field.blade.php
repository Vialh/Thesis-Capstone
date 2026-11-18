<div class="form-group">
    <label for="{{ $typePrefix }}_product_type">Product Type</label>
    <select id="{{ $typePrefix }}_product_type" name="product_type" data-product-type required>
        @foreach(\App\Models\Product::TYPES as $value => $label)
            <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @error('product_type')<p class="field-error" role="alert">{{ $message }}</p>@enderror
</div>
@once
    <script src="{{ asset('js/product-classification.js') }}?v={{ filemtime(public_path('js/product-classification.js')) }}" defer></script>
@endonce
