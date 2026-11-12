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
        dialog.querySelector('#confirmationTitle').textContent = form.dataset.confirmTitle || 'Confirm action';
        dialog.querySelector('.confirmation-cancel').textContent = form.dataset.confirmCancel || 'Cancel';
        dialog.querySelector('#confirmationMessage').textContent = message;
        const submitter = event.submitter || form.querySelector('button[type="submit"]');
        const accept = dialog.querySelector('.confirmation-accept');
        accept.textContent = submitter?.textContent.trim() || 'Confirm';
        accept.dataset.tone = submitter?.dataset.confirmTone || form.dataset.confirmTone ||
            (submitter?.matches('.restore, .success') ? 'success' : submitter?.matches('.danger, .btn-danger') ? 'danger' : 'primary');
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
    dialog.addEventListener('cancel', event => event.preventDefault());
    dialog.addEventListener('close', () => {
        pending?.opener?.focus();
        pending = null;
    });
})();
