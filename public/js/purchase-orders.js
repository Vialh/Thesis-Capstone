(() => {
    document.querySelector('[data-print-purchase-order]')?.addEventListener('click', () => window.print());
    const form = document.querySelector('[data-purchase-order-form]');
    if (!form) return;

    const {inventory_item: item, quantity_ordered: quantity, unit_cost: unitCost} = form.elements;
    const total = document.getElementById('po-total');
    const units = form.querySelector('[data-po-unit]');
    const format = new Intl.NumberFormat('en-PH');

    function scaled(value, precision) {
        if (!/^\d*(?:\.\d+)?$/.test(value) || !value) return null;
        const [whole, fraction = ''] = value.split('.');
        return fraction.length <= precision ? BigInt(whole + fraction.padEnd(precision, '0')) : null;
    }

    function update() {
        const option = item.selectedOptions[0];
        const unit = option?.dataset.unit;
        const whole = option?.dataset.whole === '1';
        quantity.min = quantity.step = whole ? '1' : '0.001';
        quantity.max = whole ? '999999999' : '999999999.999';
        units.textContent = unit ? `(${unit})` : '';

        const ordered = scaled(quantity.value, 3);
        const cost = scaled(unitCost.value, 2);
        if (ordered === null || cost === null || !quantity.validity.valid || !unitCost.validity.valid) {
            total.textContent = '—';
            return;
        }
        const cents = (ordered * cost + 500n) / 1000n;
        total.textContent = `₱ ${format.format(cents / 100n)}.${String(cents % 100n).padStart(2, '0')}`;
    }

    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
})();
