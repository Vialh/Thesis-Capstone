(() => {
    const script = document.querySelector('script[data-activity-url]');
    if (!script) return;
    const config = script.dataset;
    const key = `cmt-activity-${config.sessionKey}`;
    const timeout = 180000;
    let lastActivity = Date.now() - Number(config.idleSeconds) * 1000;
    let sentActivity = lastActivity;
    let pending = false;
    let leaving = false;
    const readShared = () => {
        try { lastActivity = Math.max(lastActivity, Number(localStorage.getItem(key)) || 0); } catch {}
    };
    const headers = {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf};
    const expire = () => {
        if (leaving) return;
        leaving = true;
        fetch(config.logoutUrl, {method: 'POST', headers, credentials: 'same-origin', keepalive: true}).catch(() => {});
        location.replace(config.loginUrl);
    };
    const check = async () => {
        readShared();
        if (Date.now() - lastActivity >= timeout) { expire(); return; }
        if (pending || leaving || lastActivity <= sentActivity) return;
        pending = true;
        const activity = lastActivity;
        try {
            const response = await fetch(config.activityUrl, {
                method: 'POST', headers, credentials: 'same-origin',
                body: JSON.stringify({idle_seconds: Math.floor((Date.now() - activity) / 1000)}),
            });
            if ([401, 419].includes(response.status)) {
                leaving = true;
                location.replace(config.loginUrl);
            } else if (response.ok) sentActivity = activity;
        } catch {
            // Retry on the next check; activity still expires locally while offline.
        } finally { pending = false; }
    };
    const activity = event => {
        if (!event.isTrusted || leaving) return;
        readShared();
        if (Date.now() - lastActivity >= timeout) { expire(); return; }
        lastActivity = Date.now();
        try { localStorage.setItem(key, String(lastActivity)); } catch {}
    };
    ['pointerdown', 'pointermove', 'keydown', 'input', 'wheel', 'touchstart'].forEach(type => {
        document.addEventListener(type, activity, {passive: true});
    });
    window.addEventListener('storage', event => { if (event.key === key) check(); });
    document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });
    window.addEventListener('pageshow', check);
    setInterval(check, 1000);
    check();
})();
