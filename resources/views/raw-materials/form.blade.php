@extends('admin.accounts.layout')
@section('title', $material->exists ? 'Edit Material' : 'Add Material')
@section('heading', $material->exists ? 'Edit Material' : 'Add Material')
@section('content')
<section class="panel">
    <form method="POST" action="{{ $material->exists ? route('raw-materials.update', $material) : route('raw-materials.store') }}">
        @csrf
        @if($material->exists) @method('PUT') @endif
        <div class="form-grid">
            <div><label for="name">Material Name</label><input id="name" name="name" maxlength="255" value="{{ old('name', $material->name) }}" required></div>
            <div><label for="category">Category</label><input id="category" name="category" list="material-categories" maxlength="255" placeholder="Choose or enter a category" value="{{ old('category', $material->category) }}"><datalist id="material-categories">@foreach($categories as $category)<option value="{{ $category }}">@endforeach</datalist></div>
            <div><label for="unit">Stock Unit</label><input id="unit" name="unit" maxlength="30" placeholder="e.g. sheet, liter, meter" value="{{ old('unit', $material->unit) }}" required></div>
            <div><label for="roll_width_ft">Roll Width in Feet (optional)</label><input id="roll_width_ft" name="roll_width_ft" type="number" min="0.001" max="999.999" step="0.001" placeholder="e.g. 6 for a 6 ft-wide roll" value="{{ old('roll_width_ft', $material->roll_width_ft) }}"><p class="material-help">For tarpaulin rolls, set Stock Unit to meter. Enter remaining roll length as stock, not the number of rolls. Leave width empty for paper or ink.</p></div>
            @unless($material->exists)<div><label for="quantity">Opening Stock</label><input id="quantity" type="number" name="quantity" min="0" max="999999999.999" step="0.001" value="{{ old('quantity', 0) }}" required></div>@endunless
            <div><label for="minimum_stock">Minimum Stock / Low Stock Threshold</label><input id="minimum_stock" type="number" name="minimum_stock" min="0" max="999999999.999" step="0.001" value="{{ old('minimum_stock', $material->minimum_stock ?? 0) }}" required></div>
            <div><label for="unit_cost">Unit Cost (PHP)</label><input id="unit_cost" type="number" name="unit_cost" min="0" max="9999999999.99" step="0.01" value="{{ old('unit_cost', $material->unit_cost ?? 0) }}" required></div>
            <div><label for="description">Description</label><input id="description" name="description" maxlength="5000" value="{{ old('description', $material->description) }}"></div>
        </div>
        @if($material->exists)<p>Current stock: {{ $material->quantity }} {{ $material->unit }}. Use Adjust Stock in the materials list to record stock movements.</p>@endif
        <p>Example: Standard Tarpaulin, width 6 ft, stock unit meter, opening stock 50. Different print sizes can share this roll in Add Product.</p>
        <div class="form-actions"><a class="button secondary" href="{{ route('raw-materials.index') }}">Cancel</a><button type="submit">{{ $material->exists ? 'Save Material' : 'Add Material' }}</button></div>
    </form>
</section>
<script>
    const rollWidth = document.getElementById('roll_width_ft');
    const stockUnit = document.getElementById('unit');
    const updateRollUnit = () => {
        if (Number(rollWidth.value) > 0) stockUnit.value = 'meter';
        stockUnit.readOnly = Number(rollWidth.value) > 0;
    };
    rollWidth.addEventListener('input', updateRollUnit);
    updateRollUnit();
</script>
@endsection
