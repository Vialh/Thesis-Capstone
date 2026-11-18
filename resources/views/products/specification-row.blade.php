<div class="product-specification-fields" data-specification-row>
    <label>
        <span>Specification</span>
        <input type="text" name="specifications[{{ $index }}][label]" maxlength="80" list="product-specification-labels" placeholder="e.g. Paper Size" data-specification-label value="{{ is_string($row['label'] ?? null) ? $row['label'] : '' }}">
    </label>
    <label>
        <span>Value</span>
        <input type="text" name="specifications[{{ $index }}][value]" maxlength="255" placeholder="e.g. Long" data-specification-value value="{{ is_string($row['value'] ?? null) ? $row['value'] : '' }}">
    </label>
    <button class="button secondary" type="button" data-remove-specification aria-label="Remove specification">Remove</button>
</div>
