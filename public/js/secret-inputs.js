(() => {
    const eye = 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12ZM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0';
    const eyeOff = 'm3 3 18 18M10.6 5.1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-3 3.8M6.2 6.2A19 19 0 0 0 2 12s3.5 7 10 7a12 12 0 0 0 5.8-1.8M9.9 9.9a3 3 0 0 0 4.2 4.2';
    let nextId = 0;
    const enhance = () => {
        document.querySelectorAll('input[type="password"]').forEach(input => {
            if (input.closest('.secret-input-control') || input.parentElement.querySelector('.password-toggle')) return;
            const wrapper = document.createElement('span');
            const isPin = input.inputMode === 'numeric' && input.maxLength === 6;
            wrapper.className = `secret-input-control${isPin ? ' secret-pin' : ''}`;
            input.before(wrapper);
            wrapper.append(input);
            input.dataset.secretField = 'true';
            if (!input.id) input.id = `secret-input-${++nextId}`;
            const label = input.labels?.[0]?.textContent.trim() || (isPin ? 'PIN' : 'password');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'secret-input-toggle';
            button.setAttribute('aria-controls', input.id);
            button.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path></path></svg>';
            const sync = () => {
                const visible = input.type === 'text';
                button.disabled = input.disabled;
                button.setAttribute('aria-pressed', String(visible));
                button.setAttribute('aria-label', `${visible ? 'Hide' : 'Show'} ${label}`);
                button.title = `${visible ? 'Hide' : 'Show'} ${label}`;
                button.querySelector('path').setAttribute('d', visible ? eyeOff : eye);
            };
            button.addEventListener('click', () => {
                if (input.disabled) return;
                const start = input.selectionStart, end = input.selectionEnd;
                input.type = input.type === 'password' ? 'text' : 'password';
                sync();
                input.focus({preventScroll: true});
                if (start !== null) input.setSelectionRange(start, end);
            });
            wrapper.append(button);
            new MutationObserver(sync).observe(input, {attributes: true, attributeFilter: ['disabled', 'type']});
            sync();
        });
    };
    const start = () => {
        enhance();
        new MutationObserver(records => {
            if (records.some(record => [...record.addedNodes].some(node => node.nodeType === 1 &&
                (node.matches('input[type="password"]') || node.querySelector('input[type="password"]'))))) enhance();
        }).observe(document.body, {childList: true, subtree: true});
    };
    if (document.readyState === 'loading' || document.readyState === 'interactive') document.addEventListener('DOMContentLoaded', start, {once: true});
    else start();
})();
