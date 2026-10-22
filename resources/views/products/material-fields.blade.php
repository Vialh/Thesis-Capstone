<fieldset class="form-group full product-materials" id="{{ $prefix }}_materials">
    <legend>Raw materials</legend>
    <input type="hidden" name="material_editor" value="1">
    <p class="material-help">Select the materials used for one product and enter the quantity of each. Stock is managed in Raw Materials.</p>
    @php($selectedMaterials = collect($selectedMaterials ?? [])->keyBy('raw_material_id'))
    <div class="material-options">
        @forelse($rawMaterials as $material)
            @php($selected = $selectedMaterials->get($material->id))
            <div class="material-option" data-material-id="{{ $material->id }}">
                <label class="material-choice" for="{{ $prefix }}_material_{{ $material->id }}">
                    <input type="checkbox" id="{{ $prefix }}_material_{{ $material->id }}" name="materials[{{ $loop->index }}][raw_material_id]" value="{{ $material->id }}" @checked($selected)>
                    <span>{{ $material->name }}<small>{{ number_format((float) $material->quantity, 3) }} {{ $material->unit }} available</small></span>
                </label>
                <div class="material-amount">
                    <label for="{{ $prefix }}_quantity_{{ $material->id }}">Quantity per item ({{ $material->unit }})</label>
                    <input type="number" id="{{ $prefix }}_quantity_{{ $material->id }}" name="materials[{{ $loop->index }}][quantity]" value="{{ $selected['quantity'] ?? '' }}" min="0.001" max="999999999.999" step="0.001" placeholder="e.g. 1" @disabled(!$selected) required>
                </div>
            </div>
        @empty
            <p>No raw materials available. <a href="{{ route('raw-materials.index') }}">Add a raw material first</a>, then return to this product.</p>
        @endforelse
    </div>
    @if(old('_product_form', 'create') === ($formContext ?? 'create'))
        @foreach($errors->getMessages() as $key => $messages)
            @if($key === 'materials' || str_starts_with($key, 'materials.'))
                @foreach($messages as $message)<p class="field-error" role="alert">{{ $message }}</p>@endforeach
            @endif
        @endforeach
    @endif
</fieldset>
@once
<style>
    .product-materials { border:0; padding:0; min-width:0; }
    .product-materials legend { font-weight:600; padding:0; margin-bottom:8px; }
    .material-help { color:#62665e; font-size:14px; line-height:1.5; margin:0 0 12px; }
    .material-options { max-height:300px; overflow:auto; border:1px solid #dedfd8; border-radius:8px; padding:12px; }
    .material-option { display:grid; grid-template-columns:minmax(0,1fr) minmax(140px,1fr); gap:16px; align-items:center; padding:10px 0; }
    .material-option + .material-option { border-top:1px solid #eeeee8; }
    .material-choice { display:flex !important; align-items:center; gap:10px; margin:0 !important; cursor:pointer; }
    .material-choice input[type=checkbox] { width:18px !important; height:18px !important; flex:0 0 18px; margin:0; accent-color:#292e25; }
    .material-choice small { display:block; color:#62665e; font-size:12px; margin-top:4px; font-weight:400; }
    .material-amount label { display:block; font-size:12px; margin-bottom:6px; }
    .material-amount input { width:100%; box-sizing:border-box; }
    .material-amount input:disabled { background:#f3f3ef; }
    @media(max-width:480px) { .material-option { grid-template-columns:1fr; gap:10px; } }
</style>
<script>
    window.setProductMaterials = (prefix, materials) => {
        const selected = new Map((materials || []).map(material => [String(material.raw_material_id), material.quantity]));
        document.querySelectorAll(`#${prefix}_materials .material-option`).forEach(row => {
            const checked = selected.has(row.dataset.materialId);
            row.querySelector('[type=checkbox]').checked = checked;
            const quantity = row.querySelector('[type=number]');
            quantity.disabled = !checked;
            quantity.value = checked ? selected.get(row.dataset.materialId) : '';
        });
    };
    document.addEventListener('change', event => {
        if (event.target.matches('.material-choice input[type=checkbox]')) {
            const quantity = event.target.closest('.material-option').querySelector('[type=number]');
            quantity.disabled = !event.target.checked;
            if (event.target.checked) quantity.focus();
        }
    });
</script>
@endonce
