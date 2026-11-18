for (const selector of document.querySelectorAll('[data-product-type]')) {
    const form = selector.closest('form');
    const updateFields = () => {
        const service = selector.value === 'service';
        for (const group of form.querySelectorAll('[data-physical-fields]')) {
            const hidden = service || group.dataset.hasRecipe === 'true';
            group.hidden = hidden;
            for (const input of group.querySelectorAll('input, select')) input.disabled = hidden;
        }
        const materialPicker = form.querySelector('[data-material-picker]');
        if (materialPicker) {
            const hideRecipe = !service && materialPicker.dataset.hasRecipe !== 'true';
            materialPicker.hidden = materialPicker.disabled = hideRecipe;
        }
        const priceLabel = form.querySelector('[data-product-price-label]');
        if (priceLabel) priceLabel.textContent = service ? 'Service Price (₱)' : 'Selling Price (₱)';
    };
    selector.addEventListener('change', updateFields);
    updateFields();
}
