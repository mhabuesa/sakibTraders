const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const source = fs.readFileSync(path.join(__dirname, '../../public/assets/js/install-prompt.js'), 'utf8');

function setup({ dismissed = false, standalone = false } = {}) {
    const listeners = {};
    const storage = new Map(dismissed ? [['installPromptDismissed', 'true']] : []);
    const element = () => ({
        hidden: false, disabled: false, dataset: {}, listeners: {},
        addEventListener(type, handler) { this.listeners[type] = handler; },
        click() { return this.listeners.click?.(); },
    });
    const dialog = Object.assign(element(), {
        open: false, showModal() { this.open = true; }, close() { this.open = false; },
    });
    const later = element();
    const install = element();
    const error = Object.assign(element(), { hidden: true, dataset: { message: 'Install failed' } });
    const trigger = Object.assign(element(), { hidden: true });
    const nodes = { installPrompt: dialog, installPromptLater: later, installPromptInstall: install, installPromptError: error };
    const document = {
        currentScript: { dataset: { serviceWorker: '/service-worker.js' } },
        getElementById: (id) => nodes[id],
        querySelectorAll: () => [trigger],
    };
    const registered = [];
    const navigator = { serviceWorker: { register: (url) => { registered.push(url); return Promise.resolve(); } } };
    const window = {
        addEventListener(type, handler) { listeners[type] = handler; },
        matchMedia: () => ({ matches: standalone }),
    };
    const sessionStorage = { getItem: (key) => storage.get(key), setItem: (key, value) => storage.set(key, value) };
    vm.runInNewContext(source, { document, navigator, window, sessionStorage, console });
    return { listeners, storage, dialog, later, install, trigger, error, registered };
}

test('install prompt can be deferred and reopened during the session', async () => {
    const ui = setup();
    let prompted = 0;
    let prevented = false;
    ui.listeners.beforeinstallprompt({ preventDefault() { prevented = true; }, prompt() { prompted++; return Promise.resolve(); } });
    assert.equal(prevented, true);
    assert.equal(ui.dialog.open, true);
    assert.equal(ui.trigger.hidden, false);
    assert.deepEqual(ui.registered, ['/service-worker.js']);
    ui.later.click();
    assert.equal(ui.dialog.open, false);
    assert.equal(ui.storage.get('installPromptDismissed'), 'true');
    ui.trigger.click();
    assert.equal(ui.dialog.open, true);
    await ui.install.click();
    assert.equal(prompted, 1);
    assert.equal(ui.dialog.open, false);
    assert.equal(ui.trigger.hidden, true);
});

test('appinstalled hides the prompt and install button', () => {
    const ui = setup();
    ui.listeners.beforeinstallprompt({ preventDefault() {} });
    ui.listeners.appinstalled();
    assert.equal(ui.dialog.open, false);
    assert.equal(ui.trigger.hidden, true);
    assert.equal(ui.storage.get('installPromptDismissed'), 'true');
});

test('a session dismissal suppresses the automatic dialog, but not the install button', () => {
    const ui = setup({ dismissed: true });
    ui.listeners.beforeinstallprompt({ preventDefault() {} });
    assert.equal(ui.dialog.open, false);
    assert.equal(ui.trigger.hidden, false);
    ui.trigger.click();
    assert.equal(ui.dialog.open, true);
});

test('installed mode suppresses the prompt and installation errors are visible', async () => {
    const installed = setup({ standalone: true });
    installed.listeners.beforeinstallprompt({ preventDefault() {} });
    assert.equal(installed.dialog.open, false);
    assert.equal(installed.trigger.hidden, true);

    const ui = setup();
    ui.listeners.beforeinstallprompt({ preventDefault() {}, prompt() { return Promise.reject(new Error('unavailable')); } });
    await ui.install.click();
    assert.equal(ui.dialog.open, true);
    assert.equal(ui.error.hidden, false);
    assert.equal(ui.error.textContent, 'Install failed');
    assert.equal(ui.install.disabled, true);
});
