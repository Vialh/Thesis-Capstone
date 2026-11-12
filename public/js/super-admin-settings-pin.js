(() => {
    const form = document.querySelector('[data-pin-settings-form]');
    if (!form) return;
    const password = form.querySelector('[name="current_password"]');
    const pin = form.querySelector('[name="pin"]');
    const confirmation = form.querySelector('[name="pin_confirmation"]');
    const button = form.querySelector('button[type="submit"]');
    const status = document.createElement('small');
    status.setAttribute('role', 'status');
    password.insertAdjacentElement('afterend', status);
    let verified = false;
    let version = 0;
    let timer;

    const sync = () => {
        button.disabled = !verified || !password.value || !/^[0-9]{6}$/.test(pin.value) || pin.value !== confirmation.value;
    };
    const checkPassword = () => {
        clearTimeout(timer);
        const requestVersion = ++version;
        verified = false;
        sync();
        status.textContent = password.value ? 'Checking current password…' : '';
        if (!password.value) return;
        timer = setTimeout(async () => {
            try {
                const response = await fetch(form.dataset.passwordCheckUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json',
                        'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value},
                    body: JSON.stringify({current_password: password.value}),
                });
                const result = response.ok ? await response.json() : null;
                if (version !== requestVersion) return;
                verified = result?.valid === true;
                status.textContent = verified ? '' : response.ok ? 'Current password is incorrect.' :
                    response.status === 429 ? 'Too many checks. Wait a minute, then re-enter your current password.' :
                        'Unable to verify your password. Re-enter it to try again.';
            } catch {
                if (version !== requestVersion) return;
                status.textContent = 'Unable to verify your password. Re-enter it to try again.';
            }
            sync();
        }, 700);
    };
    for (const event of ['input', 'change']) {
        password.addEventListener(event, checkPassword);
        pin.addEventListener(event, sync);
        confirmation.addEventListener(event, sync);
    }
    form.addEventListener('submit', event => {
        sync();
        if (button.disabled) event.preventDefault();
    });
    window.addEventListener('pageshow', checkPassword);
    checkPassword();
})();
