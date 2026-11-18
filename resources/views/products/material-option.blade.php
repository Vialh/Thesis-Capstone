            <div class="material-option" data-material-id="{{ $material->id }}" data-roll-width="{{ $material->roll_width_ft }}" data-unit-cost="{{ $material->unit_cost }}">
                <label class="material-choice" for="{{ $prefix }}_material_{{ $material->id }}">
                    <input type="checkbox" id="{{ $prefix }}_material_{{ $material->id }}" name="materials[{{ $material->id }}][raw_material_id]" value="{{ $material->id }}" @checked($selected)>
                    <span>{{ $material->name }}<small>{{ \App\Services\MaterialQuantity::format($material->quantity) }} {{ $material->unit }} available</small></span>
                </label>
                <div class="material-amount">
                    @if($material->roll_width_ft)
                    <details class="material-advanced"><summary>Advanced: enter material use manually</summary>
                    <label for="{{ $prefix }}_mode_{{ $material->id }}">Material usage ({{ (float) $material->roll_width_ft }} ft-wide roll)</label>
                    <select class="material-mode" id="{{ $prefix }}_mode_{{ $material->id }}" name="materials[{{ $material->id }}][mode]" @disabled(!$selected)>
                        <option value="fixed">Enter quantity manually</option><option value="size" @selected(($selected['mode'] ?? (!empty($selected['quantity']) && empty($selected['print_width_ft']) ? 'fixed' : 'size')) === 'size')>Calculate from print size</option>
                    </select></details>
                    @endif
                    <label for="{{ $prefix }}_quantity_{{ $material->id }}">Amount used for one item ({{ $material->unit }})</label>
                    <input type="number" id="{{ $prefix }}_quantity_{{ $material->id }}" name="materials[{{ $material->id }}][quantity]" value="{{ $selected['quantity'] ?? '' }}" min="0.001" max="999999999.999" step="0.001" placeholder="e.g. 1" @disabled(!$selected) required>
                    @if($material->roll_width_ft)
                    <div class="material-size-fields" hidden>
                        <label for="{{ $prefix }}_width_{{ $material->id }}">Print width (feet)</label><input data-dimension="print_width_ft" id="{{ $prefix }}_width_{{ $material->id }}" name="materials[{{ $material->id }}][print_width_ft]" type="number" min="0.001" max="999.999" step="0.001" value="{{ $selected['print_width_ft'] ?? '' }}" disabled>
                        <label for="{{ $prefix }}_height_{{ $material->id }}">Print height (feet)</label><input data-dimension="print_height_ft" id="{{ $prefix }}_height_{{ $material->id }}" name="materials[{{ $material->id }}][print_height_ft]" type="number" min="0.001" max="999.999" step="0.001" value="{{ $selected['print_height_ft'] ?? '' }}" disabled>
                        <label for="{{ $prefix }}_allowance_{{ $material->id }}">Extra space for cutting (cm, leave 0 if none)</label><input data-dimension="allowance_cm" id="{{ $prefix }}_allowance_{{ $material->id }}" name="materials[{{ $material->id }}][allowance_cm]" type="number" min="0" max="1000" step="0.01" value="{{ $selected['allowance_cm'] ?? 0 }}" disabled>
                    </div>
                    <p class="material-calculation" aria-live="polite"></p>
                    @endif
                </div>
            </div>
