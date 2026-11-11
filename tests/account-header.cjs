const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

async function scenario(statusCode, {redirected = false, network = false} = {}) {
    let removedBadge = 0, clearedUnread = 0, submit;
    const button = {disabled: false};
    const status = {textContent: '', children: [], append(...children) { this.children.push(...children); }};
    const form = {action: 'http://localhost/notifications/read', addEventListener(type, callback) { if (type === 'submit') submit = callback; },
        querySelector: selector => selector === 'button' ? button : selector === '.notification-read-status' ? status : {value: 'test-token'}};
    const menu = {querySelector: selector => selector === '.mark-all-read' ? form : {remove() { removedBadge++; }},
        querySelectorAll: () => [{classList: {remove() { clearedUnread++; }}}]};
    const document = {
        querySelector: selector => selector === 'script[data-login-url]' ? {dataset: {loginUrl: 'http://localhost/login/admin'}} : null,
        querySelectorAll: () => [], getElementById: id => id === 'notificationMenu' ? menu : null,
        addEventListener() {}, createElement: () => ({}), createTextNode: text => ({textContent: text}),
    };
    const context = {window: {}, document, URL, location: {origin: 'http://localhost'}, AbortController,
        setTimeout: () => 1, clearTimeout() {},
        fetch: async () => {
            if (network) throw new TypeError('Failed to fetch: TECHNICAL CONNECTION DETAIL');
            return {status: statusCode, ok: statusCode >= 200 && statusCode < 300, redirected,
                url: redirected ? 'http://localhost/login/admin' : form.action,
                headers: {get: key => key === 'content-type' ? (redirected ? 'text/html' : 'application/json') : '60'},
                json: async () => ({login_url: 'http://localhost/login/admin'})};
        }};
    vm.runInNewContext(fs.readFileSync('public/js/request-errors.js', 'utf8'), context);
    vm.runInNewContext(fs.readFileSync('public/js/account-header.js', 'utf8'), context);
    await submit({preventDefault() {}});
    return {removedBadge, clearedUnread, button, status};
}
(async () => {
    for (const code of [401, 403, 419, 429, 500, 503, 200]) {
        const result = await scenario(code);
        assert.equal(result.removedBadge, 0); assert.equal(result.clearedUnread, 0);
        assert.equal(result.button.disabled, false); assert.ok(result.status.textContent);
    }
    const redirect = await scenario(200, {redirected: true});
    assert.equal(redirect.removedBadge, 0);
    assert.match(redirect.status.textContent, /session ended/);
    assert.equal(redirect.status.children[1].href, 'http://localhost/login/admin');
    const offline = await scenario(0, {network: true});
    assert.equal(offline.clearedUnread, 0);
    assert.match(offline.status.textContent, /Check your connection/);
    assert.doesNotMatch(offline.status.textContent, /TECHNICAL|Failed to fetch/);
    const success = await scenario(204);
    assert.equal(success.removedBadge, 1); assert.equal(success.clearedUnread, 1);
    console.log('Passed: unread indicators survive HTTP, login-redirect and network failures; only confirmed success clears them.');
})().catch(error => { console.error(error); process.exitCode = 1; });
