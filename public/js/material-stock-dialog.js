(() => {
    const dialog = document.getElementById('materialStockDialog');
    if (!dialog) return;
    let opener;
    const positionWindow = () => {
        if (!dialog.open) return;
        if (!opener?.isConnected) { dialog.close(); return; }
        const panel = opener.closest('.dashboard-stock-overview').getBoundingClientRect();
        const row = opener.getBoundingClientRect();
        const gap = 12;
        const width = dialog.offsetWidth;
        const height = dialog.offsetHeight;
        let left = panel.right + gap;
        if (left + width > window.innerWidth - gap) left = panel.left - width - gap;
        let top = row.top;
        if (left < gap) {
            left = Math.max(gap, Math.min(row.left, window.innerWidth - width - gap));
            top = row.bottom + gap;
        }
        dialog.style.left = `${left}px`;
        dialog.style.top = `${Math.max(gap, Math.min(top, window.innerHeight - height - gap))}px`;
    };

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-material-group]');
        if (!button) {
            if (dialog.open && !dialog.contains(event.target)) dialog.close();
            return;
        }
        const template = button.closest('.material-stock-group').querySelector('template[data-material-list]');
        if (!template) return;
        opener = button;
        dialog.querySelector('#materialStockTitle').textContent = button.dataset.materialLabel;
        dialog.querySelector('[data-material-stock-content]').replaceChildren(template.content.cloneNode(true));
        if (!dialog.open) dialog.show();
        positionWindow();
    });

    dialog.querySelector('[data-material-stock-close]').addEventListener('click', () => dialog.close());
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && dialog.open) {
            event.preventDefault();
            dialog.close();
        }
    });
    window.addEventListener('resize', positionWindow);
    window.addEventListener('scroll', positionWindow, true);
    dialog.addEventListener('close', () => {
        dialog.querySelector('[data-material-stock-content]').replaceChildren();
        if (opener?.isConnected) opener.focus();
    });
})();
