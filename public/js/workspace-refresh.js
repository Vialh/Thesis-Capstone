(() => {
    const tasks = [];
    let timer, running = false, controller;
    const blocked = () => document.hidden || document.querySelector('dialog[open], .modal-backdrop.open, [data-submitting="true"], .floating-description-panel:not([hidden])');
    const schedule = () => { clearTimeout(timer); timer = setTimeout(tick, 5000); };
    async function tick() {
        if (running) return;
        if (blocked()) { schedule(); return; }
        running = true;
        controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 12000);
        try {
            for (const task of tasks) await task(controller.signal);
        } catch {
            // Keep the current screen and draft intact; retry on the next check.
        } finally { clearTimeout(timeout); running = false; schedule(); }
    }
    window.WorkspaceRefresh = {register(task) { tasks.push(task); schedule(); }};
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) { clearTimeout(timer); controller?.abort(); }
        else tick();
    });
    window.addEventListener('pagehide', () => { clearTimeout(timer); controller?.abort(); });
    window.addEventListener('pageshow', schedule);
    // Discard responses started before an edit, save, or navigation interaction.
    ['click', 'input', 'change', 'submit'].forEach(type => document.addEventListener(type, () => controller?.abort(), true));
    const regions = () => [...document.querySelectorAll('[data-live-region]')];
    if (regions().length) window.WorkspaceRefresh.register(async signal => {
        // Leave focused controls, selected text, and unsaved forms alone.
        if (document.activeElement?.matches('input, select, textarea') || String(window.getSelection())) return;
        const url = location.href;
        const response = await fetch(url, {signal, cache:'no-store', headers:{Accept:'text/html'}});
        let notice = document.getElementById('refresh-error');
        if (!response.ok || response.redirected) {
            if (!notice) {
                notice = document.createElement('p'); notice.id = 'refresh-error'; notice.setAttribute('role', 'status');
                (document.querySelector('main') || document.body).prepend(notice);
            }
            notice.textContent = response.redirected || [401,419].includes(response.status)
                ? 'Your session ended. Sign in again to refresh this page. Your entries have been kept on this screen.'
                : 'Updates are temporarily unavailable. Displayed information may be out of date.';
            return;
        }
        notice?.remove();
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        if (signal.aborted || location.href !== url || blocked() || document.activeElement?.matches('input, select, textarea')) return;
        for (const current of regions()) {
            const fresh = [...page.querySelectorAll('[data-live-region]')].find(node => node.dataset.liveRegion === current.dataset.liveRegion);
            if (!fresh || current.contains(document.activeElement)) continue;
            fresh.querySelectorAll('table').forEach(table => {
                table.classList.add('mobile-records');
                const labels = [...table.querySelectorAll('thead th')].map(th => th.textContent.trim());
                table.querySelectorAll('tbody tr').forEach(row => [...row.cells].forEach((cell, i) => { if (cell.colSpan === 1 && labels[i]) cell.dataset.label = labels[i]; }));
            });
            if (fresh.innerHTML !== current.innerHTML) current.replaceChildren(...fresh.childNodes);
        }
        const chartData = page.querySelector('[data-live-charts]');
        if (chartData) {
            const data = JSON.parse(chartData.textContent);
            for (const [id, values] of Object.entries(data)) {
                const chart = window.Chart?.getChart?.(id);
                if (!chart) continue;
                chart.data.labels = values.labels;
                chart.data.datasets[0].data = values.data;
                chart.update('none');
                const container = chart.canvas.parentElement;
                const freshCanvas = page.getElementById(id);
                const freshEmpty = freshCanvas?.parentElement.querySelector('.dashboard-chart-empty');
                container.querySelector('.dashboard-chart-empty')?.remove();
                if (freshEmpty) container.append(freshEmpty.cloneNode(true));
            }
        }
    });
})();
