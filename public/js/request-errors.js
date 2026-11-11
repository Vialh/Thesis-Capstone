(() => {
    const retry = document.querySelector('meta[name="request-retry"]');
    if (retry) {
        const data = JSON.parse(retry.content);
        for (const form of document.forms) {
            if (new URL(form.action, location.href).pathname !== data.path) continue;
            const buttons = [...form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]')];
            const existing = [...document.querySelectorAll('[role="alert"]')].find(node => node.textContent.includes('Too many attempts.'));
            const notice = existing || document.createElement('p');
            notice.setAttribute('role', 'status');
            if (!existing) form.append(notice);
            const tick = () => {
                const seconds = Math.max(0, Math.ceil(data.until - Date.now() / 1000));
                buttons.forEach(button => button.disabled = seconds > 0);
                notice.textContent = seconds ? `Too many attempts. Please try again in ${seconds} seconds.` : 'You can try again now.';
                if (!seconds) clearInterval(timer);
            };
            const timer = setInterval(tick, 1000); tick();
        }
    }
    window.RequestErrors = {
        async json(response) {
            const isJson = (response.headers.get('content-type') || '').includes('json');
            let data = {};
            if (isJson) {
                try { data = await response.json(); } catch { throw new Error('The server returned an incomplete response. Check the relevant history before trying again.'); }
            }
            if (!response.ok || response.redirected || !isJson) {
                document.querySelectorAll('input[type="password"], input[name="pin"], input[name="pin_confirmation"], input[name="current_pin"]').forEach(input => input.value = '');
                const messages = {
                    401: 'Your session ended. Sign in again before continuing.',
                    403: 'You do not have permission to perform this action.',
                    404: 'This item is no longer available. Refresh the list.',
                    419: 'Your form expired. Reload the page and sign in again if needed.',
                    429: `Too many attempts. Try again in ${Number(response.headers.get('Retry-After')) || 60} seconds.`,
                    500: 'We could not confirm this change. Check the relevant history before trying again.',
                    503: 'Another update is in progress. Please wait a moment and try again.',
                };
                const detail = Object.values(data.errors || {}).flat().join(' ');
                throw new Error(detail || messages[response.status] || (response.redirected ? messages[401] : 'The request could not be completed. Please reload the page.'));
            }
            return data;
        }
    };
})();
