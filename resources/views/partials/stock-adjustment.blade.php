<dialog id="stockAdjustDialog" class="stock-adjust-dialog" aria-labelledby="stockAdjustTitle">
    <div class="stock-adjust-header"><h2 id="stockAdjustTitle">Adjust Stock</h2><button type="button" class="popup-close" data-stock-close aria-label="Close stock adjustment">&times;</button></div>
    <div class="stock-adjust-body">
        <h3 data-stock-name></h3><p>Current stock: <strong data-stock-current></strong></p>
        <p data-stock-ink-help hidden>Ink is counted in liters. Remove stock only when a bottle is empty; enter that bottle's volume (for example, 1 for a 1-liter bottle). No ink is deducted per sale.</p>
        <form method="POST" data-stock-form class="material-stock-form">@csrf
            <input type="hidden" name="request_key">
            <fieldset class="stock-movement-choice"><legend>What would you like to do?</legend><label><input type="radio" name="type" value="stock_in" checked> Add Stock</label><label><input type="radio" name="type" value="adjustment_out"> <span data-stock-remove-label>Remove Stock</span></label></fieldset>
            <label for="stockAdjustQuantity" data-stock-quantity-label>Quantity</label><input id="stockAdjustQuantity" name="quantity" type="number" min="0.001" max="999999999.999" step="0.001" required>
            <label for="stockAdjustNotes">Notes</label><textarea id="stockAdjustNotes" name="notes" maxlength="1000" placeholder="For example: New delivery from supplier"></textarea>
            <p class="stock-after-preview" data-stock-preview aria-live="polite"></p><p class="stock-form-error" data-stock-error role="alert" hidden></p>
            <div class="stock-adjust-actions"><a data-stock-history-link>View Stock History</a><button type="submit" data-stock-save>Save Stock</button></div>
        </form>
    </div>
</dialog>
