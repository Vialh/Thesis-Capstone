(() => {
    function refresh(row) {
        const checked = row.querySelector('[type=checkbox]').checked;
        const quantity = row.querySelector('.material-amount > input[type=number]');
        const mode = row.querySelector('.material-mode');
        const sized = mode?.value === 'size';
        quantity.disabled = !checked;
        quantity.readOnly = Boolean(sized);
        if (mode) mode.disabled = !checked;
        row.querySelector('.material-amount').hidden = !checked;
        quantity.hidden = Boolean(sized);
        quantity.previousElementSibling.hidden = Boolean(sized);
        const fields = row.querySelector('.material-size-fields');
        if (!fields) return;
        fields.hidden = !sized || !checked;
        fields.querySelectorAll('input').forEach(input => {
            input.disabled = !checked || !sized;
            input.required = checked && sized && input.dataset.dimension !== 'allowance_cm';
        });
        const message = row.querySelector('.material-calculation');
        message.textContent = '';
        quantity.setCustomValidity('');
        const widthInput = fields.querySelector('[data-dimension=print_width_ft]');
        widthInput.setCustomValidity('');
        if (!checked || !sized) return;
        const width = Number(widthInput.value);
        const height = Number(fields.querySelector('[data-dimension=print_height_ft]').value);
        const allowance = Number(fields.querySelector('[data-dimension=allowance_cm]').value);
        const roll = Number(row.dataset.rollWidth);
        if (width <= 0 || height <= 0) { quantity.value = ''; return; }
        const lengths = [];
        if (width <= roll) lengths.push(height);
        if (height <= roll) lengths.push(width);
        if (!lengths.length) {
            quantity.value = '';
            message.textContent = 'This size does not fit the roll, even when rotated. Choose a wider roll.';
            widthInput.setCustomValidity(message.textContent);
            return;
        }
        const length = Math.min(...lengths);
        const meters = Math.ceil((length * 0.3048 + allowance / 100) * 1000 - 0.0000001) / 1000;
        quantity.value = meters.toFixed(3);
        message.textContent = `One print uses ${meters.toFixed(3)} meters from this roll. Stock is deducted after payment. This includes your cutting allowance; leftover width is counted as waste.`;
    }

    window.setProductMaterials = (prefix, materials) => {
        const selected = new Map((materials || []).map(material => [String(material.raw_material_id), material]));
        document.querySelectorAll(`#${prefix}_materials .material-option`).forEach(row => {
            const material = selected.get(row.dataset.materialId);
            row.querySelector('[type=checkbox]').checked = Boolean(material);
            row.querySelector('.material-amount > input[type=number]').value = material?.quantity ?? '';
            const mode = row.querySelector('.material-mode');
            if (mode) mode.value = material?.mode ?? (material?.quantity && !material?.print_width_ft ? 'fixed' : 'size');
            row.querySelectorAll('[data-dimension]').forEach(input => {
                input.value = material?.[input.dataset.dimension] ?? (input.dataset.dimension === 'allowance_cm' ? 0 : '');
            });
            refresh(row);
        });
    };
    for (const eventName of ['change', 'input']) {
        document.addEventListener(eventName, event => {
            const row = event.target.closest('.material-option');
            if (row) refresh(row);
        });
    }
    document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('.material-option').forEach(refresh));
})();
