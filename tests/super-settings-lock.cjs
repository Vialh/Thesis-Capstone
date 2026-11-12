const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/js/super-admin-settings-lock.js', 'utf8');

function page({hidden = false, beacon = true, offline = false} = {}) {
    const events = {}, windowEvents = {}, requests = [], redirects = [];
    const content = {hidden: false, cleared: false, replaceChildren() { this.cleared = true; }};
    const document = {hidden, addEventListener: (name, callback) => events[name] = callback,
        querySelector: selector => selector.startsWith('script') ? {dataset: {
            csrf: 'csrf-probe', lockToken: 'unlock-probe', lockUrl: '/super-admin/settings/lock', gateUrl: '/super-admin/settings',
        }} : content};
    vm.runInNewContext(source, {
        document, URLSearchParams,
        window: {addEventListener: (name, callback) => windowEvents[name] = callback},
        location: {replace: url => redirects.push(url)},
        navigator: {sendBeacon: (url, body) => { requests.push({kind: 'beacon', url, body}); return beacon; }},
        fetch: (url, options) => { requests.push({kind: 'fetch', url, ...options});
            return offline ? Promise.reject(new Error('offline')) : Promise.resolve({ok: true}); },
    });
    return {document, events, windowEvents, content, requests, redirects};
}

const switched = page();
assert.equal(switched.content.hidden, false);
switched.document.hidden = true;
switched.events.visibilitychange();
assert.equal(switched.content.hidden, true);
assert.equal(switched.content.cleared, true);
assert.equal(switched.requests.length, 1);
assert.equal(switched.requests[0].body.get('_token'), 'csrf-probe');
assert.equal(switched.requests[0].body.get('lock_token'), 'unlock-probe');
assert.equal(switched.redirects[0], '/super-admin/settings');
switched.windowEvents.pagehide();
assert.equal(switched.requests.length, 1, 'The same page must not send duplicate lock events.');
switched.document.hidden = false;
switched.events.visibilitychange();
assert.equal(switched.redirects.at(-1), '/super-admin/settings');

const navigating = page();
navigating.windowEvents.pagehide();
assert.equal(navigating.content.cleared, true);
assert.equal(navigating.requests.length, 1);
assert.equal(navigating.redirects.length, 0, 'Do not override the chosen navigation destination.');
navigating.windowEvents.pageshow({persisted: true});
assert.equal(navigating.redirects[0], '/super-admin/settings');

const cached = page();
cached.windowEvents.pageshow({persisted: true});
assert.equal(cached.content.cleared, true);
assert.equal(cached.redirects[0], '/super-admin/settings');

const offline = page({beacon: false, offline: true});
offline.document.hidden = true;
offline.events.visibilitychange();
assert.equal(offline.requests[1].kind, 'fetch');
assert.equal(offline.requests[1].keepalive, true);
assert.equal(offline.requests[1].credentials, 'same-origin');
assert.equal(offline.content.cleared, true);
assert.equal(offline.redirects[0], '/super-admin/settings');

const background = page({hidden: true});
assert.equal(background.content.cleared, true);
assert.equal(background.redirects[0], '/super-admin/settings');
console.log('Passed: tab switch, server-lock payload, repeat events, navigation, cached return, network fallback and background load.');
