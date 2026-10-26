document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    const label = button.getAttribute('aria-label').replace(/^Show /, '');
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.textContent = visible ? 'Hide' : 'Show';
        button.setAttribute('aria-pressed', String(visible));
        button.setAttribute('aria-label', `${visible ? 'Hide' : 'Show'} ${label}`);
    });
});

document.querySelectorAll('[data-copy-password]').forEach((button) => {
    button.addEventListener('click', async () => {
        const input = document.getElementById(button.dataset.copyPassword);
        const status = button.closest('.credential-note').querySelector('.copy-status');
        try {
            await navigator.clipboard.writeText(input.value);
            status.textContent = 'Password copied. Share it directly with the employee.';
        } catch {
            input.focus();
            input.select();
            status.textContent = 'Select and copy the password manually.';
        }
    });
});

const setupForm = document.getElementById('passwordSetupForm');
if (setupForm) {
    const current = document.getElementById('current_password');
    const password = document.getElementById('password');
    const confirmation = document.getElementById('password_confirmation');
    const updateRequirements = () => {
        const checks = {
            length: password.value.length >= 8,
            uppercase: /\p{Lu}/u.test(password.value),
            number: /\p{N}/u.test(password.value),
            symbol: /[^\p{L}\p{N}\s]/u.test(password.value),
            different: current.value.length > 0 && password.value.length > 0 && current.value !== password.value,
            match: password.value.length > 0 && password.value === confirmation.value,
        };
        password.setCustomValidity(checks.uppercase && checks.number && checks.symbol ? '' : 'Include at least one uppercase letter, one number, and one symbol.');
        confirmation.setCustomValidity(checks.match ? '' : 'Both new passwords must match.');
        Object.entries(checks).forEach(([name, passed]) => {
            setupForm.querySelector(`[data-rule="${name}"]`).classList.toggle('met', passed);
        });
    };
    [current, password, confirmation].forEach((input) => input.addEventListener('input', updateRequirements));
    updateRequirements();
}
