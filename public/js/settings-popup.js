(() => {
    if (document.body.classList.contains('settings-popup-page')) return;
    const dialog = document.createElement('dialog');
    dialog.className = 'settings-popup-window';
    dialog.setAttribute('aria-label', 'Account settings');
    const frame = document.createElement('iframe');
    frame.title = 'Account settings';
    dialog.append(frame);
    document.body.append(dialog);
    let opener;
    const close = () => {
        dialog.close();
        frame.removeAttribute('src');
        opener?.focus();
    };
    document.addEventListener('click', event => {
        const link = event.target.closest('a.super-admin-settings-link');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (dialog.open) return;
        opener = link;
        link.closest('details')?.removeAttribute('open');
        dialog.classList.toggle('settings-popup-compact', /\/super-admin\/settings\/?$/.test(new URL(link.href).pathname));
        dialog.style.removeProperty('--settings-popup-height');
        frame.src = link.href;
        dialog.showModal();
    });
    // Close only through Cancel or X; backdrop clicks and Escape never dismiss settings.
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
    });
    window.addEventListener('message', event => {
        if (event.origin !== location.origin || event.source !== frame.contentWindow) return;
        if (event.data?.type === 'settings:close') close();
        if (event.data?.type === 'settings:size') {
            dialog.classList.toggle('settings-popup-compact', event.data.compact === true);
            if (event.data.compact === true && Number.isFinite(event.data.height)) {
                dialog.style.setProperty('--settings-popup-height', `${Math.max(260, Math.min(1000, event.data.height))}px`);
            }
        }
    });
    frame.addEventListener('load', () => {
        if (!dialog.open || !frame.getAttribute('src')) return;
        const url = new URL(frame.contentWindow.location.href);
        if (url.origin !== location.origin) return;
        const isSettings = url.pathname === '/admin/settings' || url.pathname.startsWith('/super-admin/settings');
        if (!isSettings && url.href !== 'about:blank') {
            close();
            // Successful saves refresh the name and other account details on the underlying page.
            location.reload();
        }
    });
})();
