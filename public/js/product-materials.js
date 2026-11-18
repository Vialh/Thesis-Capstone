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

    const applySelection = (prefix, materials) => {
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

    const pickerStates = new WeakMap();
    const stateFor = picker => {
        if (!pickerStates.has(picker)) pickerStates.set(picker, {next: null, controller: null, selectionVersion: 0});
        return pickerStates.get(picker);
    };
    const appendOptions = (picker, html) => {
        const template = document.createElement('template');
        template.innerHTML = html;
        template.content.querySelectorAll('.material-option').forEach(row => {
            if (picker.querySelector('.material-option[data-material-id="' + row.dataset.materialId + '"]')) return;
            picker.querySelector('.material-options').append(row);
            refresh(row);
        });
    };
    const loadOptions = async (picker, more = false) => {
        const state = stateFor(picker);
        state.controller?.abort();
        state.controller = new AbortController();
        const controller = state.controller;
        const button = picker.querySelector('[data-material-more]');
        const status = picker.querySelector('[data-material-status]');
        const url = new URL(more && state.next ? state.next : picker.dataset.optionsUrl, location.origin);
        url.searchParams.set('prefix', picker.dataset.prefix);
        const search = picker.querySelector('[data-material-search]');
        const category = picker.closest('form').elements.category_id;
        if (!search && !category.value) {
            state.next = null;
            button.hidden = true;
            button.disabled = false;
            status.textContent = '';
            return;
        }
        if (!search) url.searchParams.set('product_category', category.value);
        if (!more) {
            state.next = null;
            if (search) url.searchParams.set('search', search.value.trim());
            picker.querySelectorAll('.material-option').forEach(row => {
                if (!row.querySelector('[type=checkbox]').checked) row.remove();
            });
        }
        status.textContent = 'Loading materials…';
        button.disabled = true;
        try {
            const response = await window.RequestErrors.fetch(url, {signal: controller.signal, headers: {Accept: 'application/json'}});
            const result = await window.RequestErrors.json(response);
            appendOptions(picker, result.html);
            state.next = result.next;
            button.hidden = !result.next;
            button.textContent = 'Load more materials';
            status.textContent = result.count
                ? ''
                : 'No matching materials. Your selections are kept below.';
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.RequestErrors.show(status, error, 'Could not load materials. Please try again.');
                button.hidden = false;
                button.textContent = 'Retry';
            }
        } finally { if (state.controller === controller) button.disabled = false; }
    };
    window.setProductMaterials = async (prefix, materials) => {
        const picker = document.getElementById(prefix + '_materials');
        if (!picker) return;
        const state = stateFor(picker);
        state.controller?.abort();
        const version = ++state.selectionVersion;
        const selected = materials || [];
        applySelection(prefix, []);
        const missing = selected.filter(material => !picker.querySelector('.material-option[data-material-id="' + material.raw_material_id + '"]'));
        const submit = picker.closest('form').querySelector('[type=submit]');
        if (submit) submit.disabled = missing.length > 0;
        if (missing.length) {
            const url = new URL(picker.dataset.optionsUrl, location.origin);
            url.searchParams.set('prefix', prefix);
            missing.forEach(material => url.searchParams.append('ids[]', material.raw_material_id));
            picker.querySelector('[data-material-status]').textContent = 'Loading linked materials…';
            try {
                const response = await window.RequestErrors.fetch(url, {headers: {Accept: 'application/json'}});
                const result = await window.RequestErrors.json(response);
                if (state.selectionVersion !== version) return;
                appendOptions(picker, result.html);
            } catch (error) {
                if (state.selectionVersion !== version) return;
                window.RequestErrors.show(picker.querySelector('[data-material-status]'), error, 'Could not load linked materials. Close and reopen this form to retry.');
                return;
            }
        }
        if (state.selectionVersion !== version) return;
        applySelection(prefix, selected);
        if (submit) submit.disabled = false;
        picker.querySelector('[data-material-status]').textContent = '';
        picker.dispatchEvent(new Event('product-materials-updated', {bubbles: true}));
    };
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-material-picker]').forEach(picker => {
            const search = picker.querySelector('[data-material-search]');
            picker.querySelector('[data-material-more]').addEventListener('click', () => loadOptions(picker, Boolean(stateFor(picker).next)));
            if (!search) {
                const category = picker.closest('form').elements.category_id;
                category.addEventListener('change', () => {
                    picker.querySelector('.material-options').replaceChildren();
                    picker.dispatchEvent(new Event('product-materials-updated', {bubbles: true}));
                    loadOptions(picker);
                });
                if (category.value) loadOptions(picker);
                return;
            }
            let timer;
            picker.querySelector('[data-material-search]').addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(() => loadOptions(picker), 300);
            });
            picker.querySelector('[data-material-search]').addEventListener('keydown', event => {
                if (event.key === 'Enter') { event.preventDefault(); clearTimeout(timer); loadOptions(picker); }
            });
            picker.querySelector('[data-material-find]').addEventListener('click', () => { clearTimeout(timer); loadOptions(picker); });
        });
    });

    for (const eventName of ['change', 'input']) {
        document.addEventListener(eventName, event => {
            const row = event.target.closest('.material-option');
            if (row) refresh(row);
        });
    }
    document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('.material-option').forEach(refresh));
})();
