(() => {
    const dialog = document.querySelector('[data-account-in-use-dialog]');
    if (!dialog) return;
    dialog.querySelectorAll('[data-dismiss-account-warning]').forEach(button => {
        button.addEventListener('click', () => dialog.close());
    });
    dialog.addEventListener('close', () => document.getElementById('password')?.focus());
    dialog.showModal();
    const inlineError = document.querySelector('[data-login-error]');
    if (inlineError) inlineError.hidden = true;
})();
