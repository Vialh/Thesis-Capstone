(() => {
    let timer;
    let content;
    let wasInert = false;

    function clear() {
        clearTimeout(timer);
        document.documentElement.classList.remove('section-loading');
        document.querySelector('.workspace-skeleton')?.remove();
        document.querySelector('.skeleton-loading-status')?.remove();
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
        const block = (name = '') => `<span class="skeleton-block ${name}"></span>`;
        const panel = body => `<div class="skeleton-panel">${body}</div>`;
        const cards = (count = 4) => `<div class="skeleton-cards" style="--skeleton-columns:${count}">${Array.from({length: count}, () => panel(block('skeleton-caption') + block('skeleton-number'))).join('')}</div>`;
        const toolbar = () => `<div class="skeleton-toolbar">${block('skeleton-search')}${block('skeleton-button')}</div>`;
        const table = (columns = 4) => panel(`<div class="skeleton-table" style="--skeleton-columns:${columns}">${Array.from({length: 6}, () => `<div class="skeleton-row">${Array.from({length: columns}, () => block()).join('')}</div>`).join('')}</div>`);
        const chart = () => panel(block('skeleton-caption') + block('skeleton-chart'));
        const fields = (count = 6) => panel(`<div class="skeleton-fields">${Array.from({length: count}, () => `<div>${block('skeleton-caption')}${block('skeleton-input')}</div>`).join('')}</div>${block('skeleton-button')}`);
        const split = (left, right) => `<div class="skeleton-sale">${left}${right}</div>`;
        const path = new URL(url, location.href).pathname.replace(/\/$/, '') || '/';
        let layout;
        let kind;
        if (/dashboard$/.test(path) || path === '/') {
            kind = 'overview';
            layout = `<div class="skeleton-overview-intro">${panel(block('skeleton-title') + block('skeleton-caption'))}${cards()}</div>` + split(chart(), panel(block('skeleton-caption') + '<div class="skeleton-doughnut"></div>')) + `<div class="skeleton-cards" style="--skeleton-columns:3">${chart()}${chart()}${chart()}</div>`;
        } else if (path === '/sales/payment') {
            kind = 'payment'; layout = split(table(3), fields(3));
        } else if (path === '/sales') {
            kind = 'sales';
            const catalog = `<div>${toolbar()}<div class="skeleton-products">${Array.from({length: 6}, () => panel(block('skeleton-image') + block('skeleton-caption') + block('skeleton-button'))).join('')}</div></div>`;
            layout = split(catalog, panel(block('skeleton-title') + table(2) + block('skeleton-number') + block('skeleton-input') + block('skeleton-button')));
        } else if (/\/(create|edit|in|out)$/.test(path) || path === '/change-password' || /\/admin\/manage\/(settings|password)$/.test(path)) {
            kind = 'form'; layout = fields(path.includes('password') ? 3 : 6);
        } else if (path === '/reports') {
            kind = 'reports'; layout = toolbar() + cards() + table(5);
        } else if (path === '/admin/manage/backups') {
            kind = 'backups'; layout = split(fields(2), fields(2));
        } else if (path === '/admin/manage') {
            kind = 'management'; layout = cards(3) + `<div class="skeleton-fields">${fields(2)}${fields(2)}</div>`;
        } else if (path === '/admin/password-recovery') {
            kind = 'recovery'; layout = toolbar() + table(5);
        } else if (path === '/admin/backlogs') {
            kind = 'activity'; layout = toolbar() + table(5);
        } else if (/^\/admin\/(accounts|manage\/access)/.test(path)) {
            kind = 'accounts'; layout = toolbar() + table(5);
        } else if (/^\/raw-materials\/\d+\/(history|stock)$/.test(path)) {
            kind = 'material-details'; layout = cards(3) + toolbar() + table(5);
        } else if (/^\/raw-materials/.test(path)) {
            kind = 'materials'; layout = cards(3) + toolbar() + table(6);
        } else if (/^\/products/.test(path)) {
            kind = 'products'; layout = cards(3) + toolbar() + table(4);
        } else if (path === '/stock') {
            kind = 'stock'; layout = toolbar() + table(5);
        } else {
            kind = 'list'; layout = toolbar() + table(3);
        }
        overlay.dataset.skeletonPage = kind;
        overlay.innerHTML = `<div class="skeleton-header">${block('skeleton-title')}${block('skeleton-avatar')}</div>` + layout;
        document.body.append(overlay);
        const status = document.createElement('div');
        status.className = 'skeleton-loading-status';
        status.setAttribute('role', 'status');
        status.textContent = `Loading ${label || 'page'}…`;
        document.body.append(status);
        // A failed or cancelled request must not leave the current page blocked.
        timer = setTimeout(clear, 15000);
    }

    document.addEventListener('click', event => {
        const link = event.target.closest('.sidebar a[href], main.content a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        if ((link.target && link.target !== '_self') || link.hasAttribute('download') || link.hasAttribute('data-download') || link.getAttribute('href').startsWith('#')) return;
        const url = new URL(link.href, location.href);
        if (/\/(print|download)\/?$/.test(url.pathname) || url.pathname.includes('/backups/safety/') || url.origin !== location.origin || !/^https?:$/.test(url.protocol) || url.pathname === location.pathname && url.search === location.search) return;
        queueMicrotask(() => { if (!event.defaultPrevented) begin(url.href, (link.querySelector('.nav-text')?.textContent || link.textContent).trim().slice(0, 60), link); });
    });

    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.method.toLowerCase() !== 'get' || form.target && form.target !== '_self') return;
        const url = new URL(form.action, location.href);
        if (url.origin === location.origin) queueMicrotask(() => { if (!event.defaultPrevented) begin(url.href, 'results'); });
    });
    window.addEventListener('pageshow', clear);
    window.addEventListener('pagehide', clear);
    document.addEventListener('keydown', event => { if (event.key === 'Escape') clear(); });
})();
