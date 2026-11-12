(() => {
    const script = document.querySelector('script[data-super-settings-lock]');
    if (!script) return;
    const config = script.dataset;
    const content = document.querySelector('[data-super-settings-content]');
    let locked = false;

    const lock = () => {
        if (locked) return;
        locked = true;
        // Remove private form values before a background tab or cached page can show them.
        if (content) {
            content.hidden = true;
            content.replaceChildren();
        }
        const data = new URLSearchParams({_token: config.csrf, lock_token: config.lockToken});
        try {
            if (navigator.sendBeacon?.(config.lockUrl, data)) return;
        } catch {}
        try {
            fetch(config.lockUrl, {method: 'POST', body: data, credentials: 'same-origin', keepalive: true}).catch(() => {});
        } catch {}
    };
    const returnToGate = () => location.replace(config.gateUrl);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            lock();
            // The gate also locks on the server if the background request fails.
            returnToGate();
        } else if (locked) returnToGate();
    });
    window.addEventListener('pagehide', lock);
    window.addEventListener('pageshow', event => {
        if (event.persisted || locked) {
            lock();
            returnToGate();
        }
    });
    if (document.hidden) {
        lock();
        returnToGate();
    }
})();
