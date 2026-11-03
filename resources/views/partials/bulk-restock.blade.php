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
<script src="{{ asset('js/bulk-restock.js') }}?v={{ filemtime(public_path('js/bulk-restock.js')) }}" defer></script>
