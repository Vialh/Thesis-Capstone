@php($specificationRows = is_array($specificationRows) ? array_slice($specificationRows, 0, 20) : [])
<fieldset class="form-group full product-specification-editor" data-specification-editor>
    <legend>Product Specifications <small>(optional)</small></legend>
    <input type="hidden" name="specifications_present" value="1">
    <div data-specification-rows>
        @foreach($specificationRows as $row)
            @include('products.specification-row', ['index' => $loop->index, 'row' => is_array($row) ? $row : []])
        @endforeach
    </div>
    <button class="button secondary" type="button" data-add-specification>Add Specification</button>
    <template data-specification-template>
        @include('products.specification-row', ['index' => '__index__', 'row' => []])
    </template>
</fieldset>
@once
    <datalist id="product-specification-labels">
        <option value="Color">
        <option value="Size">
        <option value="Minimum Order Quantity">
        <option value="Product Family">
        <option value="Paper Size">
        <option value="Print Type">
        <option value="Paper Type">
        <option value="Material">
        <option value="Variant">
        <option value="Copies per Set">
    </datalist>
    <script src="{{ asset('js/product-specifications.js') }}?v={{ filemtime(public_path('js/product-specifications.js')) }}" defer></script>
@endonce
