(() => {
    const integerFormatter = new Intl.NumberFormat('en-PH');

    function scaled(value, precision) {
        if (!/^\d*(?:\.\d+)?$/.test(value ?? '') || !value) return null;
        const [whole, fraction = ''] = value.split('.');
        if (fraction.length > precision) return null;
        return BigInt(whole + fraction.padEnd(precision, '0'));
    }

    function productCost(form) {
        const ingredients = [...form.querySelectorAll('.material-option')].filter(row => !row.closest('fieldset').disabled && row.querySelector('[type=checkbox]').checked);
        if (!ingredients.length) {
            const purchaseCost = form.elements.purchase_cost;
            return purchaseCost && !purchaseCost.disabled ? scaled(purchaseCost.value, 2) : null;
        }

        let total = 0n;
        for (const ingredient of ingredients) {
            const rate = scaled(ingredient.dataset.unitCost, 2);
            const quantity = scaled(ingredient.querySelector('.material-amount > input[type=number]').value, 3);
            if (rate === null || quantity === null || quantity === 0n) return null;
            total += rate * quantity;
        }
        return (total + 500n) / 1000n;
    }

    function money(cents) {
        return cents === null ? 'Unavailable' : `₱ ${integerFormatter.format(cents / 100n)}.${String(cents % 100n).padStart(2, '0')}`;
    }

    function update(form, preview) {
        const admin = preview.dataset.admin === 'true';
        const markupInput = form.elements.markup_amount;
        const useSuggestion = form.elements.use_suggested_price;
        preview.hidden = false;
        markupInput.disabled = !admin;

        const cost = productCost(form);
        const markup = scaled(markupInput.value, 2);
        const suggested = cost === null || markup === null ? null : cost + markup;
        preview.querySelector('[data-pricing-cost]').textContent = money(cost);
        preview.querySelector('[data-pricing-suggestion]').textContent = money(suggested);

        useSuggestion.disabled = suggested === null;
        if (useSuggestion.disabled) useSuggestion.checked = false;
        const price = form.elements.price;
        price.disabled = useSuggestion.checked;
        price.readOnly = suggested !== null && !admin;

        const sellingPrice = useSuggestion.checked ? suggested : scaled(price.value, 2);
        const exceedsLimit = markup !== null && markup > 0n && sellingPrice !== null && markup * 2n >= sellingPrice;
        const error = preview.querySelector('[data-markup-limit-error]');
        error.textContent = exceedsLimit ? preview.dataset.markupLimitMessage : '';
        const serverError = preview.querySelector('[id$="_markup_amount_error"]');
        error.hidden = !exceedsLimit || serverError?.textContent.trim() === error.textContent;
        markupInput.setCustomValidity(error.textContent);
    }

    for (const preview of document.querySelectorAll('[data-pricing-preview]')) {
        const form = preview.closest('form');
        const refresh = () => update(form, preview);
        for (const eventName of ['input', 'change', 'product-materials-updated']) {
            form.addEventListener(eventName, () => queueMicrotask(refresh));
        }
        document.addEventListener('DOMContentLoaded', refresh);
    }
})();
