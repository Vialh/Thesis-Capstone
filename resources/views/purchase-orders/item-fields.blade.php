<fieldset data-po-line class="form-grid">
    <legend>Order item</legend>
    <label class="form-group full">Product or Raw Material
        <select name="items[{{ $index }}][inventory_item]" data-po-item required>
            <option value="">Select an inventory item</option>
            <optgroup label="Stocked products">
                @foreach($products as $product)
                    <option value="product:{{ $product->id }}" data-unit="pieces" data-whole="1" @selected(($line['inventory_item'] ?? '') === 'product:'.$product->id)>{{ $product->name }}</option>
                @endforeach
            </optgroup>
            <optgroup label="Raw materials">
                @foreach($materials as $material)
                    <option value="material:{{ $material->id }}" data-unit="{{ $material->unit }}" data-whole="{{ (int) \App\Services\MaterialQuantity::whole($material->unit) }}" @selected(($line['inventory_item'] ?? '') === 'material:'.$material->id)>{{ $material->name }} ({{ $material->unit }})</option>
                @endforeach
            </optgroup>
        </select>
    </label>
    <label class="form-group">Quantity Ordered <span data-po-unit></span>
        <input name="items[{{ $index }}][quantity_ordered]" data-po-quantity type="number" min="0.001" max="999999999.999" step="0.001" required value="{{ $line['quantity_ordered'] ?? '' }}">
    </label>
    <label class="form-group">Unit Cost (&#8369;)
        <input name="items[{{ $index }}][unit_cost]" data-po-cost type="number" min="0" max="9999999999.99" step="0.01" required value="{{ $line['unit_cost'] ?? '' }}">
    </label>
    <label class="form-group full">Item Description
        <textarea name="items[{{ $index }}][description]" maxlength="5000" rows="2">{{ $line['description'] ?? '' }}</textarea>
    </label>
    <div class="purchase-order-actions full">
        <span>Line total <output data-po-line-total>–</output></span>
        <button type="button" class="secondary" data-po-remove hidden>Remove Item</button>
    </div>
</fieldset>
