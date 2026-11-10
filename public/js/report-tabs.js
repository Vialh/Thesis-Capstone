(() => {
    const tabs = document.querySelector('.report-tabs');
    const content = document.querySelector('.report-tab-content');
    if (!tabs || !content) return;
    const panels = [...content.querySelectorAll('[data-report-panel]')];
    const select = (url) => {
        const key = url.searchParams.get('tab') || 'movements';
        const selected = panels.find(panel => panel.dataset.reportPanel === key) || panels[0];
        const scrollX = window.scrollX;
        const scrollY = window.scrollY;
        // Preserve enough page height when the next report has fewer rows.
        content.style.minHeight = `${content.getBoundingClientRect().height}px`;
        panels.forEach(panel => { panel.hidden = panel !== selected; });
        tabs.querySelectorAll('a').forEach(link => {
            if (new URL(link.href).searchParams.get('tab') === selected.dataset.reportPanel) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
        document.querySelector('.report-filters input[name="tab"]').value = selected.dataset.reportPanel;
        const reset = document.querySelector('.report-filters .filter-actions a');
        const resetUrl = new URL(reset.href);
        resetUrl.searchParams.set('tab', selected.dataset.reportPanel);
        reset.href = resetUrl.href;
        panels.forEach(panel => panel.querySelectorAll('.pagination a').forEach(link => {
            const pageUrl = new URL(link.href);
            pageUrl.searchParams.set('tab', panel.dataset.reportPanel);
            link.href = pageUrl.href;
        }));
        window.scrollTo({left: scrollX, top: scrollY, behavior: 'instant'});
    };
    tabs.addEventListener('click', event => {
        const link = event.target.closest('a');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const url = new URL(link.href);
        if (url.href !== location.href) history.pushState(null, '', url);
        select(url);
    });
    window.addEventListener('popstate', () => select(new URL(location.href)));
})();
