(() => {
    let compact = Boolean(document.querySelector('[data-settings-compact]:not([hidden])'));
    document.body.classList.toggle('settings-popup-compact-page', compact);
    const content = document.querySelector('.settings-popup-content');
    const updateSize = () => {
        if (window.parent === window || !content) return;
        window.parent.postMessage({type: 'settings:size', compact,
            height: Math.ceil(content.getBoundingClientRect().height) + 2}, location.origin);
    };
    if (content) new ResizeObserver(updateSize).observe(content);
    updateSize();
    window.SettingsPopup = {
        close() {
            if (window.parent !== window) {
                // Explicitly lock private settings before removing their frame.
                window.dispatchEvent(new Event('pagehide'));
                window.parent.postMessage({type: 'settings:close'}, location.origin);
            } else {
                location.assign('/dashboard');
            }
        },
    };
    window.requestSettingsClose ??= () => window.SettingsPopup.close();
    document.querySelectorAll('[data-close-settings]').forEach(button => button.addEventListener('click', () => window.requestSettingsClose()));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);
    // Native dialog cancellation may also be dispatched without a keydown event.
    document.querySelectorAll('dialog').forEach(dialog => {
        dialog.addEventListener('cancel', event => event.preventDefault());
    });
    document.querySelectorAll('[data-settings-tab]').forEach(tab => {
        tab.addEventListener('click', () => {
            const selected = tab.dataset.settingsTab;
            document.querySelectorAll('[data-settings-tab]').forEach(button => {
                button.setAttribute('aria-selected', String(button.dataset.settingsTab === selected));
            });
            document.querySelectorAll('[data-settings-pane]').forEach(pane => {
                pane.hidden = pane.dataset.settingsPane !== selected;
            });
            compact = Boolean(document.querySelector('[data-settings-compact]:not([hidden])'));
            document.body.classList.toggle('settings-popup-compact-page', compact);
            updateSize();
        });
    });
    document.querySelectorAll('a[data-popup-cancel]').forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            window.requestSettingsClose();
        });
    });
})();
