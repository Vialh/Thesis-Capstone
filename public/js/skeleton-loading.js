(() => {
    let timer;
    let content;
    let wasInert = false;

    function clear() {
        clearTimeout(timer);
        document.documentElement.classList.remove('section-loading');
        document.querySelector('.workspace-skeleton')?.remove();
        document.querySelector('.section-loading-status')?.remove();
        document.querySelectorAll('.sidebar [aria-busy]').forEach(link => link.removeAttribute('aria-busy'));
        if (content) {
            content.inert = wasInert;
            content.removeAttribute('aria-busy');
            content = null;
        }
    }

    function begin(url, label, link) {
        if (!document.querySelector('main.content')) return;
        clear();
        // Close the mobile menu before covering the destination's content area.
        document.querySelector('.mobile-menu-toggle[aria-expanded="true"]')?.click();
        content = document.querySelector('main.content');
        wasInert = content.inert;
        content.inert = true;
        content.setAttribute('aria-busy', 'true');
        document.documentElement.classList.add('section-loading');
        link?.setAttribute('aria-busy', 'true');

        const overlay = document.createElement('div');
        overlay.className = 'workspace-skeleton';
        overlay.setAttribute('aria-hidden', 'true');
        const bounds = content.getBoundingClientRect();
        const style = getComputedStyle(content);
        overlay.style.left = `${Math.max(0, bounds.left)}px`;
        overlay.style.padding = `${style.paddingTop} ${style.paddingRight} ${style.paddingBottom} ${style.paddingLeft}`;
        const block = (className = '') => `<span class="skeleton-block ${className}"></span>`;
        const cards = `<div class="skeleton-cards">${Array.from({length:4}, () => `<div class="skeleton-panel">${block('skeleton-caption')}${block('skeleton-number')}</div>`).join('')}</div>`;
        const table = `<div class="skeleton-panel skeleton-table">${block('skeleton-caption')}${Array.from({length:5}, () => `<div class="skeleton-row">${block()}${block()}${block()}</div>`).join('')}</div>`;
        const chart = `<div class="skeleton-panel">${block('skeleton-caption')}${block('skeleton-chart')}</div>`;
        const catalog = `<div class="skeleton-sale"><div class="skeleton-products">${Array.from({length:6}, () => `<div class="skeleton-panel">${block('skeleton-image')}${block()}${block('skeleton-caption')}</div>`).join('')}</div>${chart}</div>`;
        const path = new URL(url, location.href).pathname;
        overlay.innerHTML = `<div class="skeleton-header">${block('skeleton-title')}${block('skeleton-avatar')}</div><div class="skeleton-toolbar">${block('skeleton-search')}${block('skeleton-button')}</div>`
            + (/^\/sales\/?$/.test(path) ? catalog : cards + (/dashboard/.test(path) ? chart + table : table));
        document.body.append(overlay);
        const status = document.createElement('div');
        status.className = 'section-loading-status';
        status.setAttribute('role', 'status');
        status.innerHTML = '<div class="loading-emblem" aria-hidden="true"><span class="loading-spinner"></span><span class="loading-monogram">cmt</span></div><strong class="loading-label"></strong><span class="loading-subtitle">Please wait a moment</span>';
        status.querySelector('.loading-label').textContent = `Loading ${label || 'page'}…`;
        document.body.append(status);
        // A failed or cancelled request must not leave the current page blocked.
        timer = setTimeout(clear, 15000);
    }

    document.addEventListener('click', event => {
        const link = event.target.closest('.sidebar a[href], main.content a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        if ((link.target && link.target !== '_self') || link.hasAttribute('download') || link.getAttribute('href').startsWith('#')) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || !/^https?:$/.test(url.protocol) || url.pathname === location.pathname && url.search === location.search) return;
        begin(url.href, (link.querySelector('.nav-text')?.textContent || link.textContent).trim().slice(0, 60), link);
    });

    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.method.toLowerCase() !== 'get' || form.target && form.target !== '_self') return;
        const url = new URL(form.action, location.href);
        if (url.origin === location.origin) begin(url.href, 'results');
    });
    window.addEventListener('pageshow', clear);
    window.addEventListener('pagehide', clear);
    document.addEventListener('keydown', event => { if (event.key === 'Escape') clear(); });
})();
