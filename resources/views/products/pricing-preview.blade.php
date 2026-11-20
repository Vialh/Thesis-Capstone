<div class="form-group full product-pricing-preview" data-pricing-preview data-admin="{{ auth()->user()->isAdmin() ? 'true' : 'false' }}" hidden>
    <label for="{{ $pricingPrefix }}_markup_percentage">Mark-up (%)</label>
    <input id="{{ $pricingPrefix }}_markup_percentage" name="markup_percentage" type="number" min="0" max="99999.99" step="0.01" value="{{ $markupValue }}" disabled>
    @error('markup_percentage')<p class="field-error" id="{{ $pricingPrefix }}_markup_percentage_error" role="alert">{{ $message }}</p>@enderror
    <dl>
        <div><dt>Cost</dt><dd data-pricing-cost>Unavailable</dd></div>
        <div><dt>Suggested Selling Price</dt><dd data-pricing-suggestion>Unavailable</dd></div>
    </dl>
        <label class="product-pricing-choice">
            <input type="checkbox" name="use_suggested_price" value="1" @checked($useSuggestion) disabled>
            Use suggested selling price
        </label>
</div>
@once
    <script src="{{ asset('js/product-pricing.js') }}?v={{ filemtime(public_path('js/product-pricing.js')) }}" defer></script>
@endonce
