<div class="form-group full product-pricing-preview" data-pricing-preview data-markup-limit-message="{{ \App\Services\ProductPricing::MARKUP_LIMIT_MESSAGE }}" data-admin="{{ auth()->user()->isAdmin() ? 'true' : 'false' }}" hidden>
    <label for="{{ $pricingPrefix }}_markup_amount">Mark-up (₱)</label>
    <input id="{{ $pricingPrefix }}_markup_amount" name="markup_amount" type="number" min="0" max="{{ \App\Services\ProductPricing::MAX_PRICE }}" step="0.01" value="{{ $markupValue }}" disabled>
    @error('markup_amount')<p class="field-error" id="{{ $pricingPrefix }}_markup_amount_error" role="alert">{{ $message }}</p>@enderror
    <p class="field-error" data-markup-limit-error role="alert" hidden></p>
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
