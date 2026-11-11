<link rel="stylesheet" href="{{ asset('css/bulk-restock.css') }}?v={{ filemtime(public_path('css/bulk-restock.css')) }}">
<dialog id="bulkRestockDialog" class="bulk-restock-dialog" aria-labelledby="bulkRestockTitle" data-options-url="{{ route('raw-materials.restock.options') }}" data-save-url="{{ route('raw-materials.restock') }}">
    <form id="bulkRestockForm" novalidate>
        @csrf
        <div class="bulk-heading"><div><h2 id="bulkRestockTitle">Bulk Restock</h2><p>Add a delivery of several raw materials in one update.</p></div><button type="button" class="popup-close" data-bulk-close aria-label="Close bulk restock">&times;</button></div>
        <div class="bulk-error" role="alert" hidden></div>
        <div class="bulk-success" role="status" hidden></div>
        <div class="bulk-fields">
            <label>Supplier<input name="supplier" required maxlength="255" placeholder="Supplier or store name"></label>
            <label>Delivery reference<input name="reference" readonly placeholder="Automatically assigned when saved"><small>A unique reference is generated when you confirm this restock.</small></label>
        </div>
        <div data-bulk-picker>
            <button type="button" data-bulk-open-picker aria-haspopup="dialog" aria-controls="bulkItemDialog">+ Add Item</button>
            <label for="bulkMaterialSearch">Find materials</label>
            <div class="bulk-search"><input id="bulkMaterialSearch" type="search" placeholder="Search materials by name" maxlength="255"><button type="button" class="secondary" data-bulk-search>Search</button></div>
            <div class="bulk-options" aria-live="polite"></div>
            <button type="button" class="secondary" data-bulk-toggle-options aria-expanded="false" hidden>Show more materials</button>
            <button type="button" class="secondary" data-bulk-more hidden>Load more materials</button>
        </div>
        <div class="bulk-items"></div>
        <div class="bulk-total" aria-live="polite"><strong>Total restocking cost</strong><strong data-bulk-total>₱ 0.00</strong></div>
        <label class="bulk-note">Delivery note (optional)<textarea name="notes" rows="2" maxlength="1000" placeholder="Details about this delivery"></textarea></label>
        <p class="bulk-hint">Enter prices per stock unit, not per pack or roll. Unit cost in inventory will use the weighted average of existing stock and this delivery.</p>
        <div class="bulk-footer"><span data-bulk-step>Enter quantities and purchase prices.</span><div class="actions"><button type="button" class="secondary" data-bulk-back hidden>Back to editing</button><button type="submit" data-bulk-next>Review Restock</button></div></div>
    </form>
</dialog>
<dialog id="bulkItemDialog" class="bulk-restock-dialog bulk-item-dialog" aria-labelledby="bulkItemTitle">
    <form id="bulkNewItemForm" action="{{ route('raw-materials.store') }}">
        @csrf
        <input type="hidden" name="quantity" value="0">
        <div class="bulk-heading"><div><h2 id="bulkItemTitle">Add New Item</h2><p>Create a material and add it to this delivery.</p></div><button type="button" class="popup-close" data-bulk-close-picker aria-label="Close add item">&times;</button></div>
        <p class="bulk-picker-error bulk-error" role="alert" hidden></p>
        <div class="bulk-fields">
            <label>Material name<input name="name" required maxlength="255"></label>
            <label>Category (optional)<input name="category" maxlength="255" placeholder="e.g. Paper, Inks"></label>
            <label>Stock unit<input name="unit" required maxlength="30" placeholder="e.g. sheet, meter, liter" aria-describedby="bulk-unit-help"><small id="bulk-unit-help">For ink, use liter. Enter ink quantities and prices per liter.</small></label>
            <label>Roll width in feet (optional)<input name="roll_width_ft" type="number" min="0.001" max="999.999" step="0.001"><small>For rolls, use meter as the stock unit.</small></label>
            <label>Minimum stock<input name="minimum_stock" type="number" min="0" max="999999999.999" step="0.001" value="0" required></label>
            <label>Price per stock unit (₱)<input name="unit_cost" type="number" min="0" max="9999999.99" step="0.01" required></label>
        </div>
        <label>Description (optional)<textarea name="description" maxlength="5000" rows="2"></textarea></label>
        <p class="bulk-hint">The item is created in inventory with zero stock. Enter its delivery quantity in Bulk Restock and confirm the delivery to update stock.</p>
        <div class="bulk-footer"><button type="button" class="secondary" data-bulk-cancel-item>Cancel</button><button type="submit">Create &amp; Add Item</button></div>
    </form>
</dialog>
<script src="{{ asset('js/bulk-restock.js') }}?v={{ filemtime(public_path('js/bulk-restock.js')) }}" defer></script>
