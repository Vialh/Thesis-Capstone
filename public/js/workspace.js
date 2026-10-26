// Network submissions get feedback; local search and cart controls remain immediate.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.method.toLowerCase() !== 'post' || form.hasAttribute('data-download')) return;
    if (form.dataset.submitting === 'true') { event.preventDefault(); return; }
    if (event.submitter?.name) {
        const submittedAction = document.createElement('input');
        submittedAction.type = 'hidden';
        submittedAction.name = event.submitter.name;
        submittedAction.value = event.submitter.value;
        submittedAction.dataset.submittedAction = 'true';
        form.append(submittedAction);
    }
    form.dataset.submitting = 'true';
    form.setAttribute('aria-busy', 'true');
    form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
        if (button.disabled) return;
        button.dataset.readyText = button.textContent;
        button.dataset.busyButton = 'true';
        button.disabled = true;
        button.textContent = form.id === 'paymentForm' ? 'Processing…'
            : /\/logout$/.test(form.action) ? 'Signing out…'
            : /\/login(?:\/admin)?$/.test(form.action) ? 'Signing in…'
            : /\/archive$/.test(form.action) ? 'Archiving…'
            : /\/restore$/.test(form.action) ? 'Restoring…' : 'Saving…';
    });
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-submitted-action]').forEach(input => input.remove());
    document.querySelectorAll('[data-submitting]').forEach((form) => {
        delete form.dataset.submitting;
        form.removeAttribute('aria-busy');
    });
    document.querySelectorAll('[data-busy-button]').forEach((button) => {
        button.disabled = false;
        button.textContent = button.dataset.readyText;
        delete button.dataset.busyButton;
    });
});

const menuButton = document.querySelector('.mobile-menu-toggle');
const menuBackdrop = document.querySelector('.mobile-menu-backdrop');
const sidebar = document.getElementById('workspaceSidebar');
if (menuButton && sidebar) {
    const setMenu = (open) => {
        document.body.classList.toggle('navigation-open', open);
        menuButton.setAttribute('aria-expanded', String(open));
        menuButton.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
        menuBackdrop.hidden = !open;
        const modalOpen = Boolean(document.querySelector('.modal-backdrop.open'));
        sidebar.inert = modalOpen || (matchMedia('(max-width: 800px)').matches && !open);
        document.querySelector('main.content')?.toggleAttribute('inert', open || modalOpen);
        if (open) sidebar.querySelector('a')?.focus();
    };
    menuButton.addEventListener('click', () => setMenu(!document.body.classList.contains('navigation-open')));
    menuBackdrop.addEventListener('click', () => { setMenu(false); menuButton.focus(); });
    document.addEventListener('keydown', (event) => {
        if (!document.body.classList.contains('navigation-open')) return;
        if (event.key === 'Escape') { setMenu(false); menuButton.focus(); }
        if (event.key === 'Tab') {
            const controls = [menuButton, ...sidebar.querySelectorAll('a, button')];
            const first = controls[0], last = controls.at(-1);
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });
    matchMedia('(min-width: 801px)').addEventListener('change', (event) => { if (event.matches) setMenu(false); });
    matchMedia('(max-width: 800px)').addEventListener('change', () => setMenu(false));
    setMenu(false);
}

// Keep real table headers for assistive technology; expose labels on compact mobile rows.
document.querySelectorAll('table').forEach((table) => {
    table.classList.add('mobile-records');
    const labels = [...table.querySelectorAll('thead th')].map(header => header.textContent.trim());
    table.querySelectorAll('tbody tr').forEach((row) => {
        [...row.cells].forEach((cell, index) => {
            if (cell.colSpan === 1 && labels[index]) cell.dataset.label = labels[index];
        });
    });
});

document.querySelectorAll('.field-error').forEach((message) => {
    const input = document.getElementById(message.id.replace(/_error$/, ''));
    if (input) {
        input.setAttribute('aria-invalid', 'true');
        input.setAttribute('aria-describedby', message.id);
    }
});
