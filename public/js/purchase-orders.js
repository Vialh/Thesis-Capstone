(() => {
    document.querySelector('[data-print-purchase-order]')?.addEventListener('click', () => window.print());
    const form = document.querySelector('[data-purchase-order-form]');
    if (!form) return;

    const lines = form.querySelector('[data-po-lines]');
    const template = form.querySelector('[data-po-template]');
    const add = form.querySelector('[data-po-add]');
    const total = document.getElementById('po-total');
    const format = new Intl.NumberFormat('en-PH');
    let nextIndex = lines.children.length;

    function scaled(value, precision) {
        if (!/^\d*(?:\.\d+)?$/.test(value) || !value) return null;
        const [whole, fraction = ''] = value.split('.');
        return fraction.length <= precision ? BigInt(whole + fraction.padEnd(precision, '0')) : null;
    }

    function money(cents) {
        return '₱ ' + format.format(cents / 100n) + '.' + String(cents % 100n).padStart(2, '0');
    }

    function updateLine(line) {
        const item = line.querySelector('[data-po-item]');
        const quantity = line.querySelector('[data-po-quantity]');
        const unitCost = line.querySelector('[data-po-cost]');
        const option = item.selectedOptions[0];
        const unit = option?.dataset.unit;
        const whole = option?.dataset.whole === '1';
        quantity.min = quantity.step = whole ? '1' : '0.001';
        quantity.max = whole ? '999999999' : '999999999.999';
        line.querySelector('[data-po-unit]').textContent = unit ? '(' + unit + ')' : '';

        const ordered = scaled(quantity.value, 3);
        const cost = scaled(unitCost.value, 2);
        const cents = item.value && ordered !== null && cost !== null && quantity.validity.valid && unitCost.validity.valid
            ? (ordered * cost + 500n) / 1000n : null;
        line.querySelector('[data-po-line-total]').textContent = cents === null ? '–' : money(cents);
        return cents;
    }

    function update() {
        const amounts = Array.from(lines.children, (line, index) => {
            line.querySelector('legend').textContent = 'Order item ' + (index + 1);
            line.querySelector('[data-po-remove]').hidden = lines.children.length === 1;
            return updateLine(line);
        });
        add.disabled = amounts.length >= 50;
        total.textContent = amounts.includes(null) ? '–' : money(amounts.reduce((sum, amount) => sum + amount, 0n));
    }

    add.hidden = false;
    add.addEventListener('click', () => {
        const line = template.content.firstElementChild.cloneNode(true);
        line.querySelectorAll('[name]').forEach(field => {
            field.name = field.name.replace('__INDEX__', String(nextIndex));
        });
        nextIndex++;
        lines.append(line);
        update();
        line.querySelector('[data-po-item]').focus();
    });
    lines.addEventListener('click', event => {
        const remove = event.target.closest('[data-po-remove]');
        if (!remove || lines.children.length <= 1) return;
        const line = remove.closest('[data-po-line]');
        const neighbor = line.nextElementSibling || line.previousElementSibling;
        line.remove();
        update();
        neighbor.querySelector('[data-po-item]').focus();
    });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
})();
