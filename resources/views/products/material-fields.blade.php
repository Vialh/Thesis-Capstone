<fieldset class="form-group full product-materials" id="{{ $prefix }}_materials" data-material-picker data-prefix="{{ $prefix }}" data-options-url="{{ route('raw-materials.options') }}">
    <legend>Raw materials</legend>
    <input type="hidden" name="material_editor" value="1">
    <p class="material-help">Select paper, tarpaulin, film, or other materials used for this item and enter the amount needed per print. For tarpaulin, enter the print size.</p>
    @php($selectedMaterials = collect($selectedMaterials ?? [])->keyBy('raw_material_id'))
    @if($prefix !== 'modal')
    <div class="material-picker-search search-control">
        <input type="search" data-material-search placeholder="Search raw materials..." aria-label="Search raw materials" autocomplete="off">
        <button type="button" data-material-find>Search</button>
    </div>
    <p data-material-status role="status" aria-live="polite">Search for materials or browse available choices.</p>
    @else
    <p data-material-status role="status" aria-live="polite">Choose a product category to load materials.</p>
    @endif
    <div class="material-options">
        @include('products.material-option-list')
    </div>
    <button type="button" class="button secondary" data-material-more @if($prefix === 'modal') hidden @endif>Browse materials</button>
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
    .material-help { color:#62665e; font-size:1rem; line-height:1.5; margin:0 0 12px; }
    .product-materials [data-material-more] { margin-top:16px; }
    .material-options { max-height:420px; overflow:auto; border:1px solid #dedfd8; border-radius:8px; padding:12px; }
    .material-option { display:grid; grid-template-columns:1fr; gap:12px; align-items:start; padding:10px 0; }
    .material-option + .material-option { border-top:1px solid #eeeee8; }
    .material-choice { display:flex !important; align-items:center; gap:10px; margin:0 !important; cursor:pointer; }
    .material-choice input[type=checkbox] { width:18px !important; height:18px !important; flex:0 0 18px; margin:0; accent-color:#292e25; }
    .material-choice small { display:block; color:#62665e; font-size:0.875rem; margin-top:4px; font-weight:400; }
    .material-amount label { display:block; font-size:0.875rem; margin-bottom:6px; }
    .material-amount select { width:100%; margin-bottom:12px; }
    .material-size-fields label { margin-top:10px; }
    .material-advanced { margin-bottom:12px; font-size:0.875rem; color:#62665e; }
    .material-advanced summary { cursor:pointer; margin-bottom:8px; }
    .material-calculation { color:#62665e; font-size:0.875rem; line-height:1.5; }
    .material-amount input { width:100%; box-sizing:border-box; }
    .material-amount input:disabled { background:#f3f3ef; }
    @media(max-width:480px) { .material-option { grid-template-columns:1fr; gap:10px; } }
</style>
<script src="{{ asset('js/product-materials.js') }}?v={{ filemtime(public_path('js/product-materials.js')) }}"></script>
@endonce
