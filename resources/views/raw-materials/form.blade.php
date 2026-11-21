@extends('admin.accounts.layout')
@section('title', $material->exists ? 'Edit Material' : 'Add Material')
@section('heading', $material->exists ? 'Edit Material' : 'Add Material')
@section('content')
<section class="panel">
    <form method="POST" action="{{ $material->exists ? route('raw-materials.update', $material) : route('raw-materials.store') }}">
        @csrf
        @if($material->exists) @method('PUT') @endif

        <div class="form-grid">
            @php
                $stockUnit = $unitLocked ? $material->unit : old('unit', $material->unit);
                $normalizedUnit = strtolower(trim($stockUnit ?? ''));
                $selectedCategory = old('category', $material->category);
                $rollWidth = old('roll_width_ft', $material->roll_width_ft);
                $isTarpaulin = $normalizedUnit === 'meter' && (
                    stripos(old('name', $material->name) ?? '', 'tarpaulin') !== false
                    || strcasecmp($selectedCategory ?? '', 'Banners & Flexible Signage') === 0
                );
                $materialType = match (true) {
                    $rollWidth > 0 || $isTarpaulin => 'roll',
                    $normalizedUnit === 'liter' => 'ink',
                    $normalizedUnit === 'gram' => 'toner',
                    in_array($normalizedUnit, ['', 'sheet'], true) => 'paper',
                    default => 'other',
                };
            @endphp
            <div class="form-group full">
                <label for="material_type">Material Type</label>
                <select id="material_type" @disabled($unitLocked)>
                    <option value="paper" @selected($materialType === 'paper')>Paper (count by sheet)</option>
                    <option value="roll" @selected($materialType === 'roll')>Tarpaulin / roll material (measure by length)</option>
                    <option value="ink" @selected($materialType === 'ink')>Ink (liters)</option>
                    <option value="toner" @selected($materialType === 'toner')>Toner (grams)</option>
                    <option value="other" @selected($materialType === 'other')>Other material</option>
                </select>
            </div>
            <div><label for="name">Material Name</label><input id="name" name="name" maxlength="255" value="{{ old('name', $material->name) }}" required></div>
            <div>
                <label for="category">Category</label>
                @php
                    $categoryOptions = $categories->merge(['Paper', 'Inks', 'Banners & Flexible Signage', 'Self-Adhesive Films & Stickers', 'Laminating Films', $selectedCategory])->filter()->unique()->sort();
                @endphp
                <select id="category" name="category">
                    <option value="">Choose a category</option>
                    @foreach ($categoryOptions as $category)
                        <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div id="material_unit_field"><label for="unit">Count this material in</label><input id="unit" name="unit" maxlength="30" placeholder="e.g. sheet, liter, meter" value="{{ $stockUnit }}" @readonly($unitLocked) required></div>
            <div id="material_roll_field" @if($materialType !== 'roll') hidden @endif><label for="roll_width_ft">Roll Width (feet)</label><input id="roll_width_ft" name="roll_width_ft" type="number" min="0.001" max="999.999" step="0.001" placeholder="e.g. 6 for a 6 ft-wide roll" value="{{ $rollWidth }}"></div>
            @unless($material->exists)<div><label for="quantity" id="quantity_label">How much do you have?</label><input id="quantity" type="number" name="quantity" min="0" max="999999999.999" step="0.001" value="{{ old('quantity', 0) }}" required></div>@endunless
            <div>
                <label for="minimum_stock" id="minimum_label">Floor</label>
                <input id="minimum_stock" type="number" name="minimum_stock" min="0" max="999999999.999" step="0.001" value="{{ old('minimum_stock', $material->minimum_stock ?? 0) }}" aria-describedby="floor-help" required>
                <small id="floor-help">Stock at or below this level is low.</small>
            </div>
            <div>
                <label for="restock_level" id="restock_label">Restock Level</label>
                <input id="restock_level" type="number" name="restock_level" min="0" max="999999999.999" step="0.001" value="{{ old('restock_level', $material->restock_level) }}" aria-describedby="restock-help">
                <small id="restock-help">Optional. Stock at or below this level, but above the floor, needs restocking.</small>
            </div>
            <div>
                <label for="ceiling_stock" id="ceiling_label">Ceiling</label>
                <input id="ceiling_stock" type="number" name="ceiling_stock" min="0" max="999999999.999" step="0.001" value="{{ old('ceiling_stock', $material->ceiling_stock) }}" aria-describedby="ceiling-help">
                <small id="ceiling-help">Optional. Stock above this level is flagged as above ceiling.</small>
            </div>
            <div><label for="unit_cost" id="cost_label">Cost per unit (PHP)</label><input id="unit_cost" type="number" name="unit_cost" min="0" max="9999999999.99" step="0.01" value="{{ old('unit_cost', $material->unit_cost ?? 0) }}" required></div>
            <div><label for="description">Description</label><input id="description" name="description" maxlength="5000" value="{{ old('description', $material->description) }}"></div>
        </div>
        @if($material->exists)<p>Current stock: {{ \App\Services\MaterialQuantity::format($material->quantity) }} {{ $material->unit }}</p>@endif


        <div class="form-actions"><a class="button secondary" href="{{ route('raw-materials.index') }}">Cancel</a><button type="submit">{{ $material->exists ? 'Save Material' : 'Add Material' }}</button></div>
    </form>
</section>
<script>
    const materialType = document.getElementById('material_type');
    const rollWidth = document.getElementById('roll_width_ft');
    const stockUnit = document.getElementById('unit');
    const originalUnit = stockUnit.value;
    function showMaterialFields() {
        const type = materialType.value;
        document.getElementById('material_unit_field').hidden = type !== 'other';
        document.getElementById('material_roll_field').hidden = type !== 'roll';
        rollWidth.required = type === 'roll' && (!stockUnit.readOnly || Number(rollWidth.defaultValue) > 0);
        if (!stockUnit.readOnly) {
            const unitsByType = {roll: 'meter', paper: 'sheet', ink: 'liter', toner: 'gram'};
            stockUnit.value = unitsByType[type] ?? stockUnit.value;
        }
        if (type !== 'roll') rollWidth.value = '';
        const unit = stockUnit.value || 'unit';
        const whole = window.materialUsesWholeQuantities(unit);
        ['quantity', 'minimum_stock', 'restock_level', 'ceiling_stock'].forEach(id => {
            const input = document.getElementById(id);
            if (!input) return;
            input.step = whole ? '1' : '0.001';
            input.max = whole ? '999999999' : '999999999.999';
            if (input.value && Number.isInteger(Number(input.value))) input.value = Number(input.value);
        });
        const quantityLabel = document.getElementById('quantity_label');
        if (quantityLabel) quantityLabel.textContent = type === 'paper' ? 'How many sheets do you have?' : (type === 'roll' ? 'Length remaining (meters)' : (type === 'ink' ? 'Ink available (liters)' : (type === 'toner' ? 'Toner available (grams)' : 'How much do you have?')));
        document.getElementById('minimum_label').textContent = `Floor (${unit})`;
        document.getElementById('restock_label').textContent = `Restock Level (${unit})`;
        document.getElementById('ceiling_label').textContent = `Ceiling (${unit})`;
        document.getElementById('cost_label').textContent = `Cost per ${unit} (PHP)`;
    }
    materialType.addEventListener('change', () => {
        if (materialType.value === 'other') stockUnit.value = originalUnit || '';
        showMaterialFields();
    });
    stockUnit.addEventListener('input', showMaterialFields);
    showMaterialFields();
</script>
@endsection
