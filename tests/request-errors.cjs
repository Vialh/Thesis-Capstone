const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const secret = {value: 'sensitive'};
const context = {window: {}, URL, location: {origin: 'http://localhost'}, document: {querySelector: () => null, querySelectorAll: () => [secret]}};
vm.runInNewContext(fs.readFileSync('public/js/request-errors.js', 'utf8'), context);
const parse = context.window.RequestErrors.json;
// Reuse the form's existing alert so its countdown cannot disagree with a second message.
let now = 100000, interval;
const notice = {textContent: 'Too many attempts. Please try again in 30 seconds.', setAttribute() {}};
const submit = {disabled: false};
const countdownContext = {
    window: {}, URL, location: {href: 'http://localhost/login'}, Date: {now: () => now},
    setInterval(callback) { interval = callback; return 1; }, clearInterval() {},
    document: {
        querySelector: () => ({content: JSON.stringify({path: '/login', until: 130})}),
        querySelectorAll: () => [notice],
        createElement() { throw new Error('Existing message should be reused'); },
        forms: [{action: 'http://localhost/login', querySelectorAll: () => [submit]}],
    },
};
vm.runInNewContext(fs.readFileSync('public/js/request-errors.js', 'utf8'), countdownContext);
assert.equal(submit.disabled, true);
assert.match(notice.textContent, /30 seconds/);
now = 130000; interval();
assert.equal(submit.disabled, false);
assert.equal(notice.textContent, 'You can try again now.');
const response = (status, data = {}, type = 'application/json') => ({
    status, ok: status < 400, redirected: false,
    headers: {get: name => name === 'content-type' ? type : name === 'Retry-After' ? '37' : null},
    json: async () => data,
});
(async () => {
    assert.equal((await parse(response(200, {saved: true}))).saved, true);
    await assert.rejects(parse(response(429)), /37 seconds/);
    assert.equal(secret.value, '');
    await assert.rejects(parse(response(419)), /form expired/);
    await assert.rejects(parse(response(500, {}, 'text/html')), /Check the relevant history/);
    await assert.rejects(parse(response(422, {errors: {quantity: ['Not enough stock.']}})), /Not enough stock/);
    await assert.rejects(parse({...response(200), redirected: true, url: 'http://localhost/login/admin'}), error => error.kind === 'session' && error.loginUrl === 'http://localhost/login/admin');
    await assert.rejects(parse(response(401, {login_url: 'https://untrusted.example/login/admin'})), error => error.loginUrl === 'http://localhost/login');
    await assert.rejects(parse(response(500, {errors: {debug: ['PRIVATE DATABASE ERROR']}})), error => !error.message.includes('PRIVATE'));
    const networkContext = {...context, window: {}, fetch: async () => { throw new TypeError('Failed to fetch: INTERNAL NETWORK DETAIL'); }};
    vm.runInNewContext(fs.readFileSync('public/js/request-errors.js', 'utf8'), networkContext);
    const network = networkContext.window.RequestErrors;
    await assert.rejects(network.fetch('/materials'), error => /Check your connection/.test(network.message(error)) && !/INTERNAL|Failed to fetch/.test(network.message(error)));
    await assert.rejects(network.fetch('/stock', {method: 'POST'}), error => /history/.test(network.message(error)));
    networkContext.fetch = async () => { const error = new Error('TECHNICAL ABORT'); error.name = 'AbortError'; throw error; };
    await assert.rejects(network.fetch('/stock', {method: 'POST'}), error => error.name === 'AbortError' && /took too long/.test(network.message(error)) && !/TECHNICAL/.test(network.message(error)));
    console.log('Passed: single countdown, submit re-enabled, successful JSON, rate-limit wait, expired form, HTML server error, validation and secret clearing.');
})().catch(error => { console.error(error); process.exitCode = 1; });
