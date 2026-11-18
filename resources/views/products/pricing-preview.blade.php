<div class="form-group full product-pricing-preview" data-pricing-preview data-markup="{{ $markup }}" data-admin="{{ auth()->user()->isAdmin() ? 'true' : 'false' }}">
    <dl>
        <div><dt>Product Cost</dt><dd data-pricing-cost>Unavailable</dd></div>
        <div><dt>Default Mark-up</dt><dd>{{ $markup === null ? 'Not configured' : $markup.'%' }}</dd></div>
        <div><dt>Suggested Selling Price</dt><dd data-pricing-suggestion>Unavailable</dd></div>
    </dl>
    @if($markup !== null)
        <label class="product-pricing-choice">
            <input type="checkbox" name="use_suggested_price" value="1" @checked($useSuggestion)>
            Use suggested selling price
        </label>
    @endif
</div>
@once
    <script src="{{ asset('js/product-pricing.js') }}?v={{ filemtime(public_path('js/product-pricing.js')) }}" defer></script>
@endonce
