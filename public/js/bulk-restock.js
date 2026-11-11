(() => {
    const dialog = document.getElementById('bulkRestockDialog');
    if (!dialog) return;
    const form = dialog.querySelector('form'), find = s => dialog.querySelector(s);
    const itemDialog = document.getElementById('bulkItemDialog'), itemForm = itemDialog.querySelector('form');
    let creatingItem = false;
    const rows = new Map(), choices = new Map();
    const money = value => new Intl.NumberFormat('en-PH', {style: 'currency', currency: 'PHP'}).format(value);
    const esc = text => String(text).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    let stage = 'edit', saving = false, loading = false, requestKey = null, retryBody = null, next = null, searchSerial = 0, expandedChoices = false;
    function error(message) {
        find('.bulk-error').textContent = message; find('.bulk-error').hidden = !message;
    }
    async function json(url, options = {}) {
        const controller = new AbortController(), timeout = setTimeout(() => controller.abort(), 20000);
        try {
            const response = await fetch(url, {...options, signal: controller.signal, headers: {'Accept':'application/json', ...(options.headers || {})}});
            const data = await window.RequestErrors.json(response);
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' ') || data.message || 'The request could not be completed.');
            return data;
        } finally { clearTimeout(timeout); }
    }
    function renderChoices() {
        const materials = [...choices.values()];
        find('.bulk-options').innerHTML = (expandedChoices ? materials : materials.slice(0, 4)).map(m => `<button type="button" class="secondary" data-bulk-add="${m.id}" ${rows.has(m.id) ? 'disabled' : ''}><span class="bulk-option-name">${esc(m.name)}</span><span class="bulk-option-stock">${esc(Number(m.quantity))} ${esc(m.unit)} · ${rows.has(m.id) ? 'Selected' : '+ Add'}</span></button>`).join('') || '<p>No materials found.</p>';
        const toggle = find('[data-bulk-toggle-options]');
        toggle.hidden = materials.length <= 4;
        toggle.textContent = expandedChoices ? 'Show fewer materials' : `Show more materials (${materials.length - 4})`;
        toggle.setAttribute('aria-expanded', String(expandedChoices));
        find('[data-bulk-more]').hidden = !next || !expandedChoices;
    }
    async function search(url = null) {
        const serial = ++searchSerial;
        loading = true;
        find('[data-bulk-next]').disabled = true;
        try {
            const data = await json(url || `${dialog.dataset.optionsUrl}?search=${encodeURIComponent(find('#bulkMaterialSearch').value)}`);
            if (serial !== searchSerial) return;
            if (!url) { choices.clear(); expandedChoices = false; }
            data.materials.forEach(m => choices.set(Number(m.id), m)); next = data.next;
            renderChoices();
        } catch (e) { if (serial === searchSerial) error(e.message); }
        finally { if (serial === searchSerial) { loading = false; find('[data-bulk-next]').disabled = false; } }
    }
    function totals() {
        let cents = 0;
        rows.forEach((m, id) => {
            const row = find(`[data-bulk-row="${id}"]`);
            const line = Math.round(Number(m.add || 0) * Math.round(Number(m.price || 0) * 100));
            cents += line;
            row.querySelector('[data-line-cost]').textContent = money(line / 100);
            row.querySelector('[data-after]').textContent = `${Number(m.quantity)} → ${(Math.round(Number(m.quantity)*1000) + Math.round(Number(m.add || 0)*1000))/1000} ${m.unit}`;
        });
        find('[data-bulk-total]').textContent = money(cents / 100);
    }
    function render() {
        const locked = stage !== 'edit';
        find('.bulk-items').innerHTML = [...rows.values()].map(m => `<div class="bulk-item" data-bulk-row="${m.id}"><div class="bulk-item-heading"><strong>${esc(m.name)}</strong><small data-after></small></div><label>Quantity (${esc(m.unit)})<input data-quantity type="number" min="${window.materialUsesWholeQuantities(m.unit) ? 1 : 0.001}" max="${window.materialUsesWholeQuantities(m.unit) ? 999999999 : 999999999.999}" step="${window.materialUsesWholeQuantities(m.unit) ? 1 : 0.001}" value="${esc(m.add)}" required ${locked?'disabled':''}></label><label>Price / ${esc(m.unit)} (₱)<input data-price type="number" min="0" max="9999999.99" step="0.01" value="${esc(m.price)}" required ${locked?'disabled':''}></label><div class="bulk-line-total"><small>Line cost</small><strong data-line-cost></strong></div><button type="button" class="secondary" data-bulk-remove="${m.id}" ${locked?'hidden':''}>Remove</button></div>`).join('');
        ['supplier','reference','notes'].forEach(name => form.elements[name].disabled = locked);
        find('[data-bulk-picker]').hidden = locked;
        find('[data-bulk-back]').hidden = stage !== 'review';
        find('[data-bulk-next]').textContent = stage === 'edit' ? 'Review Restock' : stage === 'review' ? 'Confirm Restock' : 'Done';
        find('[data-bulk-step]').textContent = stage === 'edit' ? `${rows.size} materials selected` : stage === 'review' ? 'Review quantities, supplier, and costs before confirming.' : 'Restocking saved.';
        renderChoices(); totals();
    }
    async function review() {
        if (!rows.size || !form.elements.supplier.value.trim() || !form.reportValidity()) { error('Select materials and enter a supplier, quantities, and purchase prices.'); return; }
        loading = true; find('[data-bulk-next]').disabled = true;
        try {
            const url = new URL(dialog.dataset.optionsUrl, location.origin);
            [...rows.keys()].forEach(id => url.searchParams.append('ids[]', id));
            const data = await json(url);
            if (data.materials.length !== rows.size) throw new Error('A material is no longer available. Remove it before continuing.');
            data.materials.forEach(m => {
                const old = rows.get(Number(m.id));
                if (old.unit !== m.unit) throw new Error('A material’s stock unit changed. Remove it and add it again.');
                rows.set(Number(m.id), {...old, ...m});
            });
            stage = 'review'; render();
        } catch(e) { error(e.message); }
        finally { loading = false; find('[data-bulk-next]').disabled = false; }
    }
    document.querySelectorAll('[data-bulk-restock-open]').forEach(button => button.addEventListener('click', () => {dialog.showModal(); if (!choices.size) search();}));
    find('[data-bulk-close]').onclick = () => { if (!saving) dialog.close(); };
    find('[data-bulk-open-picker]').onclick = () => {
        if (stage !== 'edit') return;
        if (rows.size >= 100) { error('A delivery can contain up to 100 materials.'); return; }
        error('');
        itemDialog.querySelector('.bulk-picker-error').hidden = true;
        itemDialog.showModal();
        itemForm.elements.name.focus();
    };
    itemDialog.querySelectorAll('[data-bulk-close-picker], [data-bulk-cancel-item]').forEach(button => button.onclick = () => { if (!creatingItem) itemDialog.close(); });
    itemDialog.addEventListener('cancel', event => { if (creatingItem) event.preventDefault(); });
    itemForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (creatingItem || stage !== 'edit' || !itemForm.reportValidity()) return;
        creatingItem = true;
        itemDialog.querySelectorAll('button').forEach(button => button.disabled = true);
        const message = itemDialog.querySelector('.bulk-picker-error');
        message.hidden = true;
        try {
            const data = await json(itemForm.action, {method: 'POST', headers: {'X-CSRF-TOKEN': itemForm.elements._token.value}, body: new FormData(itemForm)});
            const m = data.material, id = Number(m.id);
            choices.set(id, m);
            rows.set(id, {...m, add: '', price: m.unit_cost});
            retryBody = null; requestKey = null;
            render(); itemForm.reset(); itemDialog.close();
            find(`[data-bulk-row="${id}"] [data-quantity]`).focus();
        } catch (e) { message.textContent = e.message; message.hidden = false; }
        finally { creatingItem = false; itemDialog.querySelectorAll('button').forEach(button => button.disabled = false); }
    });
    dialog.addEventListener('cancel', event => event.preventDefault());
    dialog.addEventListener('close', () => { if (stage === 'saved') location.reload(); });
    find('[data-bulk-search]').onclick = () => search();
    find('[data-bulk-toggle-options]').onclick = () => {expandedChoices = !expandedChoices; renderChoices();};
    find('#bulkMaterialSearch').addEventListener('keydown', event => {if (event.key === 'Enter') {event.preventDefault(); search();}});
    find('[data-bulk-more]').onclick = () => {if (next) search(next);};
    find('.bulk-options').addEventListener('click', event => {
        const button = event.target.closest('[data-bulk-add]'); if (!button || stage !== 'edit') return;
        if (rows.size >= 100) {error('A delivery can contain up to 100 materials.'); return;}
        const m = choices.get(Number(button.dataset.bulkAdd)); rows.set(Number(m.id), {...m, add:'', price:m.unit_cost ?? ''}); retryBody = null; requestKey = null; error(''); render();
        find(`[data-bulk-row="${m.id}"] [data-quantity]`).focus();
    });
    find('.bulk-items').addEventListener('input', event => {
        const row = event.target.closest('[data-bulk-row]'); if (!row || stage !== 'edit') return;
        const material = rows.get(Number(row.dataset.bulkRow));
        if (event.target.matches('[data-quantity]')) material.add = event.target.value;
        if (event.target.matches('[data-price]')) material.price = event.target.value;
        retryBody = null; requestKey = null; totals();
    });
    find('.bulk-items').addEventListener('click', event => {const button = event.target.closest('[data-bulk-remove]'); if (button && stage === 'edit') {rows.delete(Number(button.dataset.bulkRemove)); retryBody = null; requestKey = null; render();}});
    ['supplier','notes'].forEach(name => form.elements[name].addEventListener('input', () => {retryBody = null; requestKey = null;}));
    find('[data-bulk-back]').onclick = () => {stage = 'edit'; error(''); render();};
    form.addEventListener('submit', async event => {
        event.preventDefault(); event.stopImmediatePropagation(); if (saving || loading) return; error('');
        if (stage === 'saved') {location.reload(); return;}
        if (stage === 'edit') {await review(); return;}
        if (!retryBody) {
            requestKey = requestKey || crypto.randomUUID();
            retryBody = JSON.stringify({request_key:requestKey, supplier:form.elements.supplier.value.trim(), notes:form.elements.notes.value,
                items:[...rows.values()].map(m => ({material_id:m.id, quantity:m.add, unit_cost:m.price, unit:m.unit}))});
        }
        saving = true; find('[data-bulk-next]').disabled = true; find('[data-bulk-back]').disabled = true; find('[data-bulk-close]').disabled = true;
        try {
            const data = await json(dialog.dataset.saveUrl, {method:'POST', headers:{'Content-Type':'application/json', 'X-CSRF-TOKEN':form.elements._token.value}, body:retryBody});
            stage = 'saved'; render();
            form.elements.reference.value = data.batch.reference;
            find('.bulk-success').innerHTML = `<strong>${esc(data.batch.reference)} saved · ${money(data.batch.total_cost)}</strong><ul>${data.changes.map(m => `<li>${esc(m.name)}: ${esc(Number(m.before))} → ${esc(Number(m.after))} ${esc(m.unit)}</li>`).join('')}</ul><a href="/reports?inventory=materials">View restocking report</a>`;
            find('.bulk-success').hidden = false;
            dialog.scrollTop = 0;
            // Update the visible filtered page without losing its filters or pagination.
            try {
                const response = await fetch(location.href, {headers:{Accept:'text/html'}});
                if (!response.ok) throw new Error();
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const fresh = page.querySelector('[data-material-results]'), current = document.querySelector('[data-material-results]');
                if (fresh && current) current.innerHTML = fresh.innerHTML;
                data.changes.forEach(m => { const row = document.querySelector(`[data-material-row="${m.id}"]`); if (row) { row.classList.add('bulk-just-updated'); const badge = document.createElement('span'); badge.className = 'bulk-updated-label'; badge.textContent = 'Just restocked'; row.querySelector('td')?.append(badge); } });
                ['[data-stock-total]', '[data-stock-low-count]'].forEach(s => {if (page.querySelector(s) && document.querySelector(s)) document.querySelector(s).textContent = page.querySelector(s).textContent;});
                document.querySelectorAll('[data-material-results] table').forEach(table => {const headers=[...table.querySelectorAll('thead th')].map(th=>th.textContent.trim());table.querySelectorAll('tbody tr').forEach(tr=>[...tr.children].forEach((td,i)=>td.dataset.label=headers[i]||''));});
            } catch {find('.bulk-success').append(document.createTextNode(' Saved successfully. Press Done to refresh the materials list.'));}
        } catch(e) {error(`${e.message} If the connection failed, retry Confirm Restock with the same details; the same delivery will not be added twice. Check stock history before starting a new delivery.`);}
        finally {saving = false; find('[data-bulk-next]').disabled = false; find('[data-bulk-back]').disabled = false; find('[data-bulk-close]').disabled = false;}
    }, true);
})();
