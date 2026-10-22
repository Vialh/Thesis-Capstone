<fieldset class="form-group full product-materials" id="{{ $prefix }}_materials">
    <legend>Raw materials</legend>
    <input type="hidden" name="material_editor" value="1">
    <p class="material-help">Choose what this product uses. Add paper and ink separately. Enter ink in ml; for tarpaulin, enter the print size.</p>
    @php($selectedMaterials = collect($selectedMaterials ?? [])->keyBy('raw_material_id'))
    <div class="material-options">
        @forelse($rawMaterials as $material)
            @php($selected = $selectedMaterials->get($material->id))
            <div class="material-option" data-material-id="{{ $material->id }}" data-roll-width="{{ $material->roll_width_ft }}">
                <label class="material-choice" for="{{ $prefix }}_material_{{ $material->id }}">
                    <input type="checkbox" id="{{ $prefix }}_material_{{ $material->id }}" name="materials[{{ $loop->index }}][raw_material_id]" value="{{ $material->id }}" @checked($selected)>
                    <span>{{ $material->name }}<small>{{ number_format((float) $material->quantity, 3) }} {{ $material->unit }} available</small></span>
                </label>
                <div class="material-amount">
                    @if($material->roll_width_ft)
                    <details class="material-advanced"><summary>Advanced: enter material use manually</summary>
                    <label for="{{ $prefix }}_mode_{{ $material->id }}">Material usage ({{ (float) $material->roll_width_ft }} ft-wide roll)</label>
                    <select class="material-mode" id="{{ $prefix }}_mode_{{ $material->id }}" name="materials[{{ $loop->index }}][mode]" @disabled(!$selected)>
                        <option value="fixed">Enter quantity manually</option><option value="size" @selected(($selected['mode'] ?? (!empty($selected['quantity']) && empty($selected['print_width_ft']) ? 'fixed' : 'size')) === 'size')>Calculate from print size</option>
                    </select></details>
                    @endif
                    <label for="{{ $prefix }}_quantity_{{ $material->id }}">Amount used for one item ({{ $material->unit }})</label>
                    <input type="number" id="{{ $prefix }}_quantity_{{ $material->id }}" name="materials[{{ $loop->index }}][quantity]" value="{{ $selected['quantity'] ?? '' }}" min="0.001" max="999999999.999" step="0.001" placeholder="e.g. 1" @disabled(!$selected) required>
                    @if($material->roll_width_ft)
                    <div class="material-size-fields" hidden>
                        <label for="{{ $prefix }}_width_{{ $material->id }}">Print width (feet)</label><input data-dimension="print_width_ft" id="{{ $prefix }}_width_{{ $material->id }}" name="materials[{{ $loop->index }}][print_width_ft]" type="number" min="0.001" max="999.999" step="0.001" value="{{ $selected['print_width_ft'] ?? '' }}" disabled>
                        <label for="{{ $prefix }}_height_{{ $material->id }}">Print height (feet)</label><input data-dimension="print_height_ft" id="{{ $prefix }}_height_{{ $material->id }}" name="materials[{{ $loop->index }}][print_height_ft]" type="number" min="0.001" max="999.999" step="0.001" value="{{ $selected['print_height_ft'] ?? '' }}" disabled>
                        <label for="{{ $prefix }}_allowance_{{ $material->id }}">Extra space for cutting (cm, leave 0 if none)</label><input data-dimension="allowance_cm" id="{{ $prefix }}_allowance_{{ $material->id }}" name="materials[{{ $loop->index }}][allowance_cm]" type="number" min="0" max="1000" step="0.01" value="{{ $selected['allowance_cm'] ?? 0 }}" disabled>
                    </div>
                    <p class="material-calculation" aria-live="polite"></p>
                    @endif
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
    .material-options { max-height:420px; overflow:auto; border:1px solid #dedfd8; border-radius:8px; padding:12px; }
    .material-option { display:grid; grid-template-columns:1fr; gap:12px; align-items:start; padding:10px 0; }
    .material-option + .material-option { border-top:1px solid #eeeee8; }
    .material-choice { display:flex !important; align-items:center; gap:10px; margin:0 !important; cursor:pointer; }
    .material-choice input[type=checkbox] { width:18px !important; height:18px !important; flex:0 0 18px; margin:0; accent-color:#292e25; }
    .material-choice small { display:block; color:#62665e; font-size:12px; margin-top:4px; font-weight:400; }
    .material-amount label { display:block; font-size:12px; margin-bottom:6px; }
    .material-amount select { width:100%; margin-bottom:12px; }
    .material-size-fields label { margin-top:10px; }
    .material-advanced { margin-bottom:12px; font-size:12px; color:#62665e; }
    .material-advanced summary { cursor:pointer; margin-bottom:8px; }
    .material-calculation { color:#62665e; font-size:12px; line-height:1.5; }
    .material-amount input { width:100%; box-sizing:border-box; }
    .material-amount input:disabled { background:#f3f3ef; }
    @media(max-width:480px) { .material-option { grid-template-columns:1fr; gap:10px; } }
</style>
<script src="{{ asset('js/product-materials.js') }}?v={{ filemtime(public_path('js/product-materials.js')) }}"></script>
@endonce
