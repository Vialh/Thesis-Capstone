(() => {
    function updatePresetVisibility(form) {
        const preset = form.querySelector('[data-tarpaulin-preset]');
        if (!preset) return;
        const category = form.querySelector('[name=category_id]');
        const isTarpaulin = /^tarpaulins?$/i.test(category?.selectedOptions[0]?.text.trim() || '');
        preset.closest('.tarpaulin-preset').hidden = !isTarpaulin;
        preset.disabled = !isTarpaulin;
        if (!isTarpaulin) preset.value = '';
    }

    document.querySelectorAll('[data-tarpaulin-preset]').forEach(preset => {
        const form = preset.closest('form');
        updatePresetVisibility(form);
        form.addEventListener('reset', () => setTimeout(() => updatePresetVisibility(form), 0));
    });

    function fillSelectedRoll(form, size) {
        if (!size) return;
        form.querySelectorAll('.material-option[data-roll-width]').forEach(row => {
            if (!row.querySelector('[type=checkbox]').checked || !Number(row.dataset.rollWidth)) return;
            const mode = row.querySelector('.material-mode');
            if (!mode) return;
            mode.value = 'size';
            row.querySelector('[data-dimension=print_width_ft]').value = size.dataset.width;
            row.querySelector('[data-dimension=print_height_ft]').value = size.dataset.height;
            mode.dispatchEvent(new Event('change', {bubbles: true}));
        });
    }

    document.addEventListener('change', event => {
        const form = event.target.closest('form');
        if (!form) return;
        const preset = form.querySelector('[data-tarpaulin-preset]');
        if (!preset) return;
        if (event.target.matches('[name=category_id]')) {
            updatePresetVisibility(form);
            return;
        }
        if (preset.disabled) return;
        if (event.target === preset) {
            const size = preset.selectedOptions[0];
            if (!size?.dataset.price) return;
            const name = form.querySelector('[name=name]');
            if (!name.value.trim() || /^Tarpaulin \d+\s*[×x]\s*\d+ ft$/i.test(name.value.trim())) {
                name.value = `Tarpaulin ${size.dataset.width} × ${size.dataset.height} ft`;
            }
            form.querySelector('[name=price]').value = size.dataset.price;
            const category = form.querySelector('[name=category_id]');
            const tarpOption = [...category.options].find(option => /^tarpaulins?$/i.test(option.text.trim()));
            if (tarpOption) category.value = tarpOption.value;
            fillSelectedRoll(form, size);
        } else if (event.target.matches('.material-option input[type=checkbox]')) {
            fillSelectedRoll(form, preset.selectedOptions[0]);
        }
    });
})();
