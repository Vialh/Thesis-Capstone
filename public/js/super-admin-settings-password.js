(() => {
    const password = (document.getElementById('settings_new_password') || document.getElementById('admin_settings_password'));
    const confirmation = (document.getElementById('settings_password_confirmation') || document.getElementById('admin_settings_confirmation'));
    const currentPassword = (document.getElementById('settings_password') || document.getElementById('admin_settings_current_password'));
    const name = (document.getElementById('settings_name') || document.getElementById('admin_settings_name'));
    const email = (document.getElementById('settings_email') || document.getElementById('admin_settings_email'));
    if (!password || !confirmation || !currentPassword || !name || !email) return;
    const saveButton = password.form.querySelector('button[type="submit"]');
    const savedName = name.dataset.savedValue;
    const savedEmail = email.dataset.savedValue;
    const hasAccountChanges = () => name.value.trim() !== savedName.trim() ||
        email.value.trim() !== savedEmail.trim() || password.value.length > 0;
    const hasUnsavedChanges = () => hasAccountChanges() ||
        [...document.querySelectorAll('[data-settings-pane="pin"] input:not([type="hidden"])')].some(input => input.value.length > 0);
    const dialog = document.querySelector('[data-settings-confirmation]');
    const cancelLink = password.form.querySelector('[data-settings-cancel]');
    let pendingAction;
    let opener;
    let saveApproved = false;
    const leaveSettings = () => {
        if (window.SettingsPopup) window.SettingsPopup.close();
        else window.location.assign(cancelLink.href);
    };
    const openConfirmation = (action, trigger) => {
        if (dialog.open) return;
        pendingAction = action;
        opener = trigger;
        const saving = action === 'save';
        dialog.querySelector('#settingsConfirmationTitle').textContent = saving ? 'Save settings?' : 'Discard changes?';
        dialog.querySelector('#settingsConfirmationMessage').textContent = saving ?
            'Save your account settings changes?' : 'You have unsaved changes. Leaving now will discard them.';
        dialog.querySelector('[data-settings-accept]').textContent = saving ? 'Save Settings' : 'Discard changes';
        dialog.showModal();
    };
    cancelLink?.addEventListener('click', event => {
        event.preventDefault();
        if (hasUnsavedChanges()) openConfirmation('cancel', cancelLink);
        else leaveSettings();
    });
    window.requestSettingsClose = () => cancelLink?.click();
    password.form.addEventListener('submit', event => {
        if (saveButton.disabled) {
            event.preventDefault();
            return;
        }
        if (saveApproved) return;
        event.preventDefault();
        openConfirmation('save', event.submitter || saveButton);
    });
    dialog.querySelectorAll('[data-settings-dismiss]').forEach(button => {
        button.addEventListener('click', () => dialog.close());
    });
    dialog.addEventListener('close', () => {
        pendingAction = null;
        opener?.focus();
    });
    dialog.querySelector('[data-settings-accept]').addEventListener('click', () => {
        const action = pendingAction;
        pendingAction = null;
        dialog.close();
        if (action === 'cancel') {
            leaveSettings();
        } else if (action === 'save') {
            syncConfirmation();
            if (saveButton.disabled) return;
            saveApproved = true;
            try {
                password.form.requestSubmit(saveButton);
            } finally {
                saveApproved = false;
            }
        }
    });
    let currentPasswordValid = false;
    let checkTimer;
    let checkVersion = 0;
    let emailAvailable = false;
    let emailTimer;
    let emailVersion = 0;
    const emailStatus = document.createElement('small');
    emailStatus.setAttribute('role', 'status');
    email.insertAdjacentElement('afterend', emailStatus);
    const status = document.createElement('small');
    status.setAttribute('role', 'status');
    currentPassword.insertAdjacentElement('afterend', status);
    const passwordStatus = document.createElement('small');
    passwordStatus.setAttribute('role', 'status');
    passwordStatus.style.color = '#dc2626';
    password.insertAdjacentElement('afterend', passwordStatus);

    const syncConfirmation = () => {
        const hasPassword = password.value.length > 0;
        confirmation.disabled = !hasPassword;
        confirmation.required = hasPassword;
        if (!hasPassword) confirmation.value = '';
        const mismatch = hasPassword && password.value !== confirmation.value;
        const value = password.value;
        const length = Array.from(value).length;
        const maxBytes = Number(password.dataset.maxBytes);
        const invalidPassword = hasPassword && (
            length < 8 || length > 255 ||
            !/\p{Lu}/u.test(value) || !/\p{N}/u.test(value) ||
            !/[^\p{L}\p{N}\s]/u.test(value) || value.includes('\0') ||
            (maxBytes > 0 && new TextEncoder().encode(value).length > maxBytes)
        );
        const samePassword = hasPassword && value === currentPassword.value;
        passwordStatus.textContent = samePassword ? 'New password must be different from your current password.' : '';
        password.setCustomValidity(samePassword ? passwordStatus.textContent : invalidPassword ? 'Use at least 8 characters, including an uppercase letter, a number, and a symbol. Keep the password within the allowed length.' : '');
        confirmation.setCustomValidity(mismatch ? 'The passwords must match.' : '');
        saveButton.disabled = !hasAccountChanges() || name.value.trim().length === 0 || email.value.trim().length === 0 || !email.validity.valid ||
            !emailAvailable || !currentPasswordValid || currentPassword.value.length === 0 || mismatch || invalidPassword || samePassword;
    };

    const checkCurrentPassword = () => {
        clearTimeout(checkTimer);
        const version = ++checkVersion;
        currentPasswordValid = false;
        syncConfirmation();
        status.textContent = currentPassword.value ? 'Checking current password…' : '';
        if (!currentPassword.value) return;
        checkTimer = setTimeout(async () => {
            try {
                const response = await fetch(password.form.dataset.passwordCheckUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json',
                        'X-CSRF-TOKEN': password.form.querySelector('input[name="_token"]').value},
                    body: JSON.stringify({current_password: currentPassword.value}),
                });
                const result = response.ok ? await response.json() : null;
                if (version !== checkVersion) return;
                currentPasswordValid = result?.valid === true;
                status.textContent = currentPasswordValid ? '' : response.ok ? 'Current password is incorrect.' :
                    response.status === 429 ? 'Too many checks. Wait a minute, then re-enter your current password.' :
                        'Unable to verify your password. Re-enter it to try again.';
            } catch {
                if (version !== checkVersion) return;
                status.textContent = 'Unable to verify your password. Re-enter it to try again.';
            }
            syncConfirmation();
        }, 700);
    };

    const checkEmail = () => {
        clearTimeout(emailTimer);
        const version = ++emailVersion;
        emailAvailable = false;
        emailStatus.textContent = '';
        syncConfirmation();
        if (!email.value.trim() || !email.validity.valid) return;
        emailStatus.textContent = 'Checking email availability…';
        emailTimer = setTimeout(async () => {
            try {
                const response = await fetch(password.form.dataset.emailCheckUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json',
                        'X-CSRF-TOKEN': password.form.querySelector('input[name="_token"]').value},
                    body: JSON.stringify({email: email.value.trim()}),
                });
                const result = response.ok ? await response.json() : null;
                if (version !== emailVersion) return;
                emailAvailable = result?.available === true;
                emailStatus.textContent = emailAvailable ? '' : response.ok ? 'This email is unavailable. Choose another email address.' :
                    response.status === 429 ? 'Too many checks. Wait a minute, then re-enter your email.' :
                        'Unable to check email availability. Re-enter it to try again.';
            } catch {
                if (version !== emailVersion) return;
                emailStatus.textContent = 'Unable to check email availability. Re-enter it to try again.';
            }
            syncConfirmation();
        }, 700);
    };

    password.addEventListener('input', syncConfirmation);
    password.addEventListener('change', syncConfirmation);
    confirmation.addEventListener('input', syncConfirmation);
    confirmation.addEventListener('change', syncConfirmation);
    currentPassword.addEventListener('input', checkCurrentPassword);
    currentPassword.addEventListener('change', checkCurrentPassword);
    name.addEventListener('input', syncConfirmation);
    name.addEventListener('change', syncConfirmation);
    email.addEventListener('input', checkEmail);
    email.addEventListener('change', checkEmail);
    window.addEventListener('pageshow', checkCurrentPassword);
    window.addEventListener('pageshow', checkEmail);
    checkCurrentPassword();
    checkEmail();
})();
