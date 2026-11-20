@extends('layouts.app')
@section('title', 'Edit Product')
@section('heading', 'Edit Product')
@section('content')
<section class="panel">
    <form action="{{ route('products.update', $product) }}" method="POST" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="form-grid">
            @include('products.type-field', ['typePrefix' => 'edit_page', 'selectedType' => old('product_type', $product->product_type)])
            @foreach(['name' => 'Product Name', 'price' => 'Selling Price (₱)'] as $field => $label)
            <div class="form-group">
                <label for="{{ $field }}" @if($field === 'price') data-product-price-label @endif>{{ $label }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'name' ? 'text' : 'number' }}" value="{{ old($field, $product->$field) }}" @if($field !== 'name') min="0" step="{{ $field === 'price' ? '0.01' : '1' }}" @endif required>
                @error($field)<p class="field-error" id="{{ $field }}_error" role="alert">{{ $message }}</p>@enderror
            </div>
            @endforeach
            @if($product->rawMaterials->isEmpty())
                <div class="form-group" data-catalog-cost>
                    <label for="purchase_cost">Unit Purchase Cost (&#8369;)</label>
                    <input id="purchase_cost" name="purchase_cost" type="number" min="0" max="9999999999.99" step="0.01" value="{{ old('purchase_cost', $product->purchase_cost) }}">
                    @error('purchase_cost')<p class="field-error" id="purchase_cost_error" role="alert">{{ $message }}</p>@enderror
                </div>
                @unless($product->isService())
                    <p>{{ $product->stock }} in stock · <a href="{{ route('stock.in') }}">Stock In</a> · <a href="{{ route('stock.out') }}">Stock Out</a></p>
                @endunless
            @endif
            <div class="form-group full">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id"><option value="">Select Category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select>
                @error('category_id')<p class="field-error" id="category_id_error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="form-group full"><label for="description">Description</label><textarea id="description" name="description">{{ old('description', $product->description) }}</textarea>@error('description')<p class="field-error" id="description_error" role="alert">{{ $message }}</p>@enderror</div>
            @include('products.specification-fields', ['specificationRows' => old('specifications_present') ? old('specifications', []) : ($product->specifications ?? [])])
            @include('products.material-fields', ['prefix' => 'edit_page', 'formContext' => 'edit', 'hasExistingRecipe' => $product->rawMaterials->isNotEmpty(), 'standaloneProduct' => $product->rawMaterials->isEmpty(), 'selectedMaterials' => old('materials', $product->rawMaterials->map(fn ($material) => ['raw_material_id' => $material->id, 'quantity' => $material->pivot->quantity_per_unit, 'print_width_ft' => $material->pivot->print_width_ft, 'print_height_ft' => $material->pivot->print_height_ft, 'allowance_cm' => $material->pivot->allowance_cm])->all())])
            @include('products.pricing-preview', ['pricingPrefix' => 'edit_page', 'markupValue' => old('markup_percentage', $product->markup_percentage), 'useSuggestion' => old('use_suggested_price', false)])
            <div class="form-group full">
                <label for="image">Product Image</label>
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" @if($errors->has('image')) aria-describedby="image_error" @endif @if($errors->has('image')) aria-invalid="true" @endif>

                @error('image')<p class="field-error" id="image_error" role="alert">{{ $message }}</p>@enderror
            </div>
            @if($product->image)
            <div class="form-group full">
                <img src="{{ route('products.image', $product, false) }}" alt="{{ $product->name }}" width="100" height="100" style="object-fit:cover;border-radius:10px" data-product-image="{{ asset('images/product-placeholder.svg') }}">
                <label style="display:flex;align-items:center;gap:8px;margin-top:12px"><input type="checkbox" name="remove_image" value="1" style="width:auto" @checked(old('remove_image'))>Remove saved photo</label>

            </div>
            @endif
        </div>
        <div class="form-actions"><a class="button secondary" href="{{ route('products.index', $product->isService() ? ['type' => 'service'] : []) }}">Cancel</a><button type="submit">Save Changes</button></div>
    </form>
</section>
@endsection
