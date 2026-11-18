for (const editor of document.querySelectorAll('[data-specification-editor]')) {
    const rows = editor.querySelector('[data-specification-rows]');
    const template = editor.querySelector('[data-specification-template]');
    const addButton = editor.querySelector('[data-add-specification]');
    const maxRows = 20;
    let nextIndex = rows.children.length;

    function appendRow(specification = {}) {
        const row = template.content.firstElementChild.cloneNode(true);
        const label = row.querySelector('[data-specification-label]');
        const value = row.querySelector('[data-specification-value]');
        label.name = `specifications[${nextIndex}][label]`;
        value.name = `specifications[${nextIndex}][value]`;
        nextIndex++;
        label.value = specification.label ?? '';
        value.value = specification.value ?? '';
        rows.append(row);
        addButton.disabled = rows.children.length >= maxRows;
        return label;
    }

    addButton.disabled = rows.children.length >= maxRows;
    addButton.addEventListener('click', () => appendRow().focus());
    rows.addEventListener('click', event => {
        const remove = event.target.closest('[data-remove-specification]');
        if (!remove) return;
        const row = remove.closest('[data-specification-row]');
        const adjacent = row.nextElementSibling ?? row.previousElementSibling;
        row.remove();
        addButton.disabled = false;
        (adjacent?.querySelector('[data-specification-label]') ?? addButton).focus();
    });
    editor.addEventListener('product-specifications-reset', event => {
        rows.replaceChildren();
        nextIndex = 0;
        addButton.disabled = false;
        event.detail.slice(0, maxRows).forEach(specification => appendRow(specification));
    });
}
