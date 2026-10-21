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
            <div><label for="unit">Stock Unit</label><input id="unit" name="unit" maxlength="30" placeholder="e.g. ream, liter, meter, roll" value="{{ old('unit', $material->unit) }}" required></div>
            @unless($material->exists)<div><label for="quantity">Opening Stock</label><input id="quantity" type="number" name="quantity" min="0" max="999999999.999" step="0.001" value="{{ old('quantity', 0) }}" required></div>@endunless
            <div><label for="minimum_stock">Minimum Stock / Low Stock Threshold</label><input id="minimum_stock" type="number" name="minimum_stock" min="0" max="999999999.999" step="0.001" value="{{ old('minimum_stock', $material->minimum_stock ?? 0) }}" required></div>
            <div><label for="unit_cost">Unit Cost (PHP)</label><input id="unit_cost" type="number" name="unit_cost" min="0" max="9999999999.99" step="0.01" value="{{ old('unit_cost', $material->unit_cost ?? 0) }}" required></div>
            <div><label for="description">Description</label><input id="description" name="description" maxlength="5000" value="{{ old('description', $material->description) }}"></div>
        </div>
        @if($material->exists)<p>Current stock: {{ $material->quantity }} {{ $material->unit }}. Use Adjust Stock in the materials list to record stock movements.</p>@endif
        <div class="form-actions"><a class="button secondary" href="{{ route('raw-materials.index') }}">Cancel</a><button type="submit">{{ $material->exists ? 'Save Material' : 'Add Material' }}</button></div>
    </form>
</section>
@endsection
