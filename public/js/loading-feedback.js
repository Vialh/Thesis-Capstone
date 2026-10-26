(() => {
    let delay;
    let timeout;
    let activeLink;
    function clear() {
        clearTimeout(delay);
        clearTimeout(timeout);
        document.querySelector('.navigation-loading')?.remove();
        activeLink?.removeAttribute('aria-busy');
        activeLink = null;
    }
    function begin(event, label, link) {
        if (!document.querySelector('main.content')) return;
        clear();
        delay = setTimeout(() => {
            // Let local searches and other handlers cancel navigation first.
            if (event.defaultPrevented) return;
            activeLink = link;
            activeLink?.setAttribute('aria-busy', 'true');
            const indicator = document.createElement('div');
            indicator.className = 'navigation-loading';
            indicator.setAttribute('role', 'status');
            const bar = document.createElement('span');
            bar.className = 'navigation-loading-bar';
            bar.setAttribute('aria-hidden', 'true');
            const status = document.createElement('span');
            status.className = 'navigation-loading-label';
            status.textContent = `Loading ${label || 'page'}...`;
            indicator.append(bar, status);
            document.body.append(indicator);
            timeout = setTimeout(clear, 15000);
        }, 250);
    }
    document.addEventListener('click', event => {
        const link = event.target.closest('.sidebar a[href], main.content a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        if ((link.target && link.target !== '_self') || link.hasAttribute('download') || link.hasAttribute('data-download') || link.getAttribute('href').startsWith('#')) return;
        const url = new URL(link.href, location.href);
        if (url.pathname.includes('/backups/safety/') || url.origin !== location.origin || !/^https?:$/.test(url.protocol) || /\/(print|download)\/?$/.test(url.pathname) || url.pathname === location.pathname && url.search === location.search) return;
        begin(event, (link.querySelector('.nav-text')?.textContent || link.textContent).trim().slice(0, 60), link);
    });
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.method.toLowerCase() !== 'get' || form.hasAttribute('data-download') || form.target && form.target !== '_self') return;
        const url = new URL(form.action, location.href);
        if (url.origin === location.origin) begin(event, 'results');
    });
    window.addEventListener('pageshow', clear);
    window.addEventListener('pagehide', clear);
    document.addEventListener('keydown', event => { if (event.key === 'Escape') clear(); });
})();
