const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');

(async () => {
    const events = {}, windowEvents = {}, timers = new Map();
    let timerId = 0;
    const document = {
        hidden: false, querySelector: () => null, querySelectorAll: () => [],
        addEventListener: (type, fn) => { (events[type] ||= []).push(fn); },
    };
    const window = {addEventListener: (type, fn) => { windowEvents[type] = fn; }};
    const context = {document, window, AbortController,
        setTimeout(fn, delay) { timers.set(++timerId, {fn, delay}); return timerId; },
        clearTimeout(id) { timers.delete(id); },
    };
    vm.runInNewContext(fs.readFileSync('public/js/workspace-refresh.js', 'utf8'), context);
    const next = () => { const entry = [...timers].find(([, value]) => value.delay === 5000); assert.ok(entry); timers.delete(entry[0]); return entry[1].fn(); };
    let calls = 0, finish, signal;
    window.WorkspaceRefresh.register(async current => { calls++; signal = current; await new Promise(resolve => { finish = resolve; }); });
    const pending = next();
    assert.equal(calls, 1);
    events.visibilitychange[0](); // A resume event cannot overlap an active request.
    assert.equal(calls, 1);
    events.input[0](); assert.equal(signal.aborted, true);
    finish(); await pending;
    document.hidden = true;
    await next(); assert.equal(calls, 1);
    document.hidden = false;
    const resumed = next(); assert.equal(calls, 2);
    finish(); await resumed;
    window.WorkspaceRefresh.register(async () => { throw new Error('offline'); });
    const failing = next(); finish(); await failing;
    assert.ok([...timers.values()].some(timer => timer.delay === 5000));
    console.log('Passed: no overlapping checks, edits abort stale requests, hidden tabs pause, resume works, failures retry.');
})();
