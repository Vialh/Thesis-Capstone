(() => {
    const dialog = document.createElement('dialog');
    dialog.className = 'confirmation-dialog';
    dialog.setAttribute('aria-labelledby', 'confirmationTitle');
    dialog.setAttribute('aria-describedby', 'confirmationMessage');
    dialog.innerHTML = `
        <div class="confirmation-heading">
            <h2 id="confirmationTitle">Confirm action</h2>
            <button type="button" class="confirmation-close popup-close" aria-label="Close confirmation">&times;</button>
        </div>
        <p id="confirmationMessage"></p>
        <div class="confirmation-actions">
            <button type="button" class="confirmation-cancel" autofocus>Cancel</button>
            <button type="button" class="confirmation-accept">Confirm</button>
        </div>`;
    document.body.append(dialog);
    const approved = new WeakSet();
    let pending;

    document.addEventListener('submit', event => {
        const form = event.target;
        if (approved.delete(form)) return;
        const message = event.submitter?.dataset.confirm || form.dataset.confirm;
        if (!message || event.defaultPrevented) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        if (dialog.open) return;
        pending = {form, submitter: event.submitter, opener: document.activeElement};
        dialog.querySelector('#confirmationMessage').textContent = message;
        dialog.querySelector('.confirmation-accept').textContent = event.submitter?.textContent.trim() || 'Confirm';
        dialog.showModal();
    }, true);

    dialog.querySelector('.confirmation-accept').addEventListener('click', () => {
        const action = pending;
        if (!action) return;
        dialog.close();
        approved.add(action.form);
        try {
            action.form.requestSubmit(action.submitter || undefined);
        } finally {
            approved.delete(action.form);
        }
    });
    dialog.querySelectorAll('.confirmation-close, .confirmation-cancel').forEach(button => {
        button.addEventListener('click', () => dialog.close());
    });
    dialog.addEventListener('click', event => {
        const bounds = dialog.getBoundingClientRect();
        if (event.target === dialog && (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom)) dialog.close();
    });
    dialog.addEventListener('close', () => {
        pending?.opener?.focus();
        pending = null;
    });
})();
