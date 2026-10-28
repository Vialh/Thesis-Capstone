(() => {
    const dialog = document.getElementById('stockAdjustDialog');
    if (!dialog) return;
    const form = dialog.querySelector('[data-stock-form]');
    const save = form.querySelector('[data-stock-save]');
    const quantity = form.elements.quantity;
    const error = dialog.querySelector('[data-stock-error]');
    const number = new Intl.NumberFormat('en-PH', {maximumFractionDigits: 3});
    let material, saving = false, ready = false, openVersion = 0, previousPayload = '', requestKey = '';
    let loadController;
    const stockNotice = document.querySelector('[data-stock-feedback]');
    let feedbackTimer;
    const dismissFeedback = () => {
        clearTimeout(feedbackTimer);
        if (stockNotice) stockNotice.hidden = true;
        const recent = document.querySelector('[data-stock-recent]');
        if (recent) recent.hidden = true;
    };
    const scheduleFeedbackDismissal = () => {
        clearTimeout(feedbackTimer);
        if (!stockNotice || stockNotice.hidden || stockNotice.matches(':hover') || stockNotice.contains(document.activeElement)) return;
        feedbackTimer = setTimeout(dismissFeedback, 6000);
    };
    stockNotice?.addEventListener('mouseenter', () => clearTimeout(feedbackTimer));
    stockNotice?.addEventListener('mouseleave', scheduleFeedbackDismissal);
    stockNotice?.addEventListener('focusin', () => clearTimeout(feedbackTimer));
    stockNotice?.addEventListener('focusout', () => setTimeout(scheduleFeedbackDismissal, 0));
    const format = value => number.format(Number(value));
    const message = text => { error.textContent = text; error.hidden = !text; };
    const preview = () => {
        if (!material) return;
        const adding = form.elements.type.value === 'stock_in';
        dialog.querySelector('[data-stock-quantity-label]').textContent = 'Quantity to ' + (adding ? 'add' : 'remove') + ' (' + material.unit + ')';
        const current = Math.round(Number(material.quantity) * 1000);
        const amount = Math.round(Number(quantity.value) * 1000);
        const after = current + (adding ? amount : -amount);
        const invalid = after < 0 || after > 999999999999;
        quantity.setCustomValidity(quantity.value && invalid ? 'The resulting stock must stay between 0 and 999,999,999.999.' : '');
        dialog.querySelector('[data-stock-preview]').textContent = quantity.value
            ? (invalid ? 'This quantity would put stock outside the allowed range.' : 'Stock after saving: ' + format(after / 1000) + ' ' + material.unit)
            : 'Enter a quantity to preview the updated stock.';
        save.disabled = !ready || saving;
    };
    const fill = value => {
        material = value;
        const whole = window.materialUsesWholeQuantities(value.unit);
        quantity.min = whole ? '1' : '0.001';
        quantity.step = whole ? '1' : '0.001';
        quantity.max = whole ? '999999999' : '999999999.999';
        form.action = value.stock_url || form.action;
        dialog.querySelector('[data-stock-name]').textContent = value.name;
        dialog.querySelector('[data-stock-current]').textContent = format(value.quantity) + ' ' + value.unit;
        dialog.querySelector('[data-stock-history-link]').href = value.history_url || '#';
        preview();
    };
    document.addEventListener('click', async event => {
        const opener = event.target.closest('[data-stock-material]');
        if (opener) {
            if (saving) return;
            event.preventDefault();
            const version = ++openVersion;
            loadController?.abort();
            loadController = new AbortController();
            form.reset(); ready = false; previousPayload = ''; requestKey = ''; message('');
            form.action = opener.dataset.stockUrl;
            fill({...JSON.parse(opener.dataset.stockMaterial), stock_url: opener.dataset.stockUrl, history_url: opener.dataset.stockHistory});
            dialog.showModal();
            save.textContent = 'Loading current stock…';
            try {
                const response = await fetch(opener.dataset.stockUrl, {signal: loadController.signal, headers: {Accept: 'application/json'}});
                if (!response.ok) throw new Error();
                const result = await response.json();
                if (version !== openVersion || !dialog.open) return;
                fill(result.material); ready = true; save.textContent = 'Save Stock'; preview(); quantity.focus();
            } catch (failure) {
                if (failure.name !== 'AbortError' && version === openVersion) {
                    save.textContent = 'Save Stock'; message('Could not load the latest stock. Close this window and reopen it to try again.');
                }
            }
            return;
        }
        if (event.target.closest('[data-stock-close]') && !saving) dialog.close();
        if (event.target.closest('[data-stock-dismiss]')) {
            dismissFeedback();
        }
    });
    dialog.addEventListener('cancel', event => { if (saving) event.preventDefault(); });
    dialog.addEventListener('close', () => { ++openVersion; loadController?.abort(); });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog || saving) return;
        const box = dialog.getBoundingClientRect();
        if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) dialog.close();
    });
    form.addEventListener('input', preview);
    form.addEventListener('change', preview);
    const mobileHeaders = container => container.querySelectorAll('table').forEach(table => {
        table.classList.add('mobile-records');
        const labels = [...table.querySelectorAll('thead th')].map(header => header.textContent.trim());
        table.querySelectorAll('tbody tr').forEach(row => [...row.cells].forEach((cell, index) => {
            if (cell.colSpan === 1 && labels[index]) cell.dataset.label = labels[index];
        }));
    });
    const updateDashboard = result => {
        document.querySelectorAll('[data-stock-total]').forEach(el => el.textContent = format(result.counts.total));
        document.querySelectorAll('[data-stock-low-count]').forEach(el => el.textContent = format(result.counts.low));
        document.querySelectorAll('[data-stock-low-caption]').forEach(el => el.textContent = result.counts.low ? 'Need attention' : 'All materials stocked');
        const alerts = document.querySelector('[data-material-alerts]');
        if (alerts) alerts.innerHTML = result.alerts_html;
        const groups = document.querySelector('[data-stock-groups]');
        if (groups) groups.innerHTML = result.groups_html;
        document.querySelectorAll('[data-stock-chart-count]').forEach(el => el.textContent = format(result.counts.chart[Number(el.dataset.stockChartCount)]));
        const chart = window.Chart?.getChart?.('stockChart');
        if (chart) { chart.data.datasets[0].data = result.counts.chart; chart.update(); }
    };
    const feedback = result => {
        const item = result.material;
        const notice = document.querySelector('[data-stock-feedback]');
        notice.querySelector('[data-stock-confirmation]').textContent = item.name + ': ' + format(result.movement.before) + ' → ' + format(result.movement.after) + ' ' + item.unit;
        notice.querySelector('[data-stock-result-label]').textContent = (item.status === 'In Stock' ? 'Restocked' : item.status) + ' · Recorded in Stock History';
        notice.querySelector('[data-stock-result-history]').href = item.history_url;
        notice.hidden = false;
        const recent = document.querySelector('[data-stock-recent]');
        recent.querySelector('[data-stock-recent-name]').textContent = item.name;
        recent.querySelector('[data-stock-recent-quantity]').textContent = format(item.quantity) + ' ' + item.unit;
        const badge = recent.querySelector('[data-stock-recent-status]');
        badge.textContent = item.status;
        badge.className = 'status ' + (item.status === 'In Stock' ? 'active-status' : 'inactive-status');
        recent.hidden = false;
        recent.classList.remove('stock-just-changed');
        requestAnimationFrame(() => recent.classList.add('stock-just-changed'));
        notice.scrollIntoView({block: 'nearest'});
        scheduleFeedbackDismissal();
    };
    const refreshResults = async result => {
        const selector = document.querySelector('[data-material-results]') ? '[data-material-results]' : document.querySelector('[data-stock-history-results]') ? '[data-stock-history-results]' : null;
        if (!selector) return;
        const response = await fetch(location.href, {headers: {Accept: 'text/html'}});
        if (!response.ok || response.redirected) throw new Error();
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const fresh = page.querySelector(selector);
        if (!fresh) throw new Error();
        const current = document.querySelector(selector);
        current.innerHTML = fresh.innerHTML;
        mobileHeaders(current);
        const row = current.querySelector('[data-material-row="' + result.material.id + '"]');
        row?.classList.add('stock-just-changed');
        document.querySelectorAll('[data-history-stock]').forEach(el => el.textContent = format(result.material.quantity));
    };
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving || !ready || !form.reportValidity()) return;
        saving = true; message('');
        const signature = JSON.stringify([material.id, form.elements.type.value, quantity.value, form.elements.notes.value]);
        if (signature !== previousPayload) { requestKey = crypto.randomUUID(); previousPayload = signature; }
        form.elements.request_key.value = requestKey;
        const payload = new FormData(form);
        save.disabled = true; save.textContent = 'Saving…';
        form.querySelectorAll('input:not([type=hidden]), textarea').forEach(input => input.disabled = true);
        dialog.querySelectorAll('[data-stock-close]').forEach(button => button.disabled = true);
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 20000);
        try {
            const response = await fetch(form.action, {method: 'POST', body: payload, signal: controller.signal, headers: {Accept: 'application/json'}});
            const result = await response.json();
            if (!response.ok) {
                message(Object.values(result.errors || {}).flat().join(' ') || 'Could not save this adjustment. Please check your details and try again.');
                return;
            }
            dialog.close();
            updateDashboard(result); feedback(result);
            document.querySelectorAll('[data-stock-material]').forEach(button => {
                if (JSON.parse(button.dataset.stockMaterial).id === result.material.id) button.dataset.stockMaterial = JSON.stringify(result.material);
            });
            try { await refreshResults(result); } catch {
                document.querySelector('[data-stock-result-label]').textContent += ' · Saved successfully. Reload this page to refresh the list.';
            }
        } catch {
            message('Could not confirm the save. Check Stock History, or retry the same adjustment; retries will not record it twice.');
        } finally {
            form.querySelectorAll('input:not([type=hidden]), textarea').forEach(input => input.disabled = false);
            clearTimeout(timeout); saving = false; save.disabled = !ready; save.textContent = 'Save Stock';
            dialog.querySelectorAll('[data-stock-close]').forEach(button => button.disabled = false);
        }
    });
})();
