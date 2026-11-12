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
    const failure = (message, kind = 'request', loginUrl = null) => Object.assign(new Error(message), {userMessage: message, kind, loginUrl});
    const loginUrl = data => {
        const origin = location.origin;
        const hint = document.querySelector('script[data-login-url]')?.dataset?.loginUrl;
        for (const value of [hint?.endsWith('/login/admin') ? hint : null, data?.login_url, hint, '/login']) {
            if (!value) continue;
            try {
                const url = new URL(value, origin);
                if (url.origin === origin && ['/login', '/login/admin'].includes(url.pathname)) return url.href;
            } catch {}
        }
        return `${origin}/login`;
    };
    const message = (error, fallback = 'The request could not be completed. Please try again.') => error?.userMessage || fallback;
    window.RequestErrors = {
        failure, message,
        show(target, error, fallback) {
            target.textContent = message(error, fallback);
            if (error?.kind === 'session' && error.loginUrl) {
                const link = document.createElement('a');
                link.href = error.loginUrl; link.textContent = 'Sign in again';
                target.append(document.createTextNode(' '), link);
            }
        },
        async fetch(url, options = {}) {
            try { return await fetch(url, options); }
            catch (error) {
                const saving = options.method && !['GET', 'HEAD'].includes(options.method.toUpperCase());
                const text = error.name === 'AbortError'
                    ? 'The request took too long. Check your connection and try again.'
                    : 'Could not connect to the shop. Check your connection and try again.';
                const result = failure(saving ? `${text} Before retrying a save, check the relevant history to avoid recording it twice.` : text, 'connection');
                result.name = error.name;
                throw result;
            }
        },
        async json(response) {
            if (response.redirected) throw failure('Your session ended. Sign in again before continuing. Your entries have been kept on this screen.', 'session', loginUrl({login_url: response.url}));
            const isJson = (response.headers.get('content-type') || '').includes('json');
            let data = {};
            if (isJson) {
                try { data = await response.json(); } catch { throw failure('The server returned an incomplete response. Check the relevant history before trying again.'); }
            }
            if (!data || typeof data !== 'object') data = {};
            if (!response.ok || response.redirected || !isJson) {
                document.querySelectorAll('input[type="password"], input[data-secret-field], input[name="pin"], input[name="pin_confirmation"], input[name="current_pin"]').forEach(input => input.value = '');
                const messages = {
                    401: 'Your session ended. Sign in again before continuing. Your entries have been kept on this screen.',
                    403: 'You do not have permission to perform this action.',
                    404: 'This item is no longer available. Refresh the list.',
                    419: 'Your form expired. Reload the page and sign in again if needed.',
                    429: `Too many attempts. Try again in ${Number(response.headers.get('Retry-After')) || 60} seconds.`,
                    500: 'We could not confirm this change. Check the relevant history before trying again.',
                    503: 'Another update is in progress. Please wait a moment and try again.',
                };
                const detail = response.status === 422 ? Object.values(data.errors || {}).flat().filter(value => typeof value === 'string').join(' ') : '';
                const session = [401, 419].includes(response.status);
                throw failure(detail || messages[response.status] || 'The request could not be completed. Please reload the page.', session ? 'session' : 'request', session ? loginUrl(data) : null);
            }
            return data;
        }
    };
})();
