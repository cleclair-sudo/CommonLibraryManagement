// Run with: node tests/careers.js
'use strict';

const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const script = fs.readFileSync(path.join(__dirname, '..', 'assets', 'calendar-careers.js'), 'utf8');

async function run() {
    let listener;
    let resolveFetch;
    let requests = 0;
    let submissions = 0;
    const button = { disabled: false };
    const error = { hidden: true, textContent: 'Please try again.' };
    const form = {
        elements: { career_id: { value: '42' }, _wpnonce: { value: 'expired' } },
        dataset: { nonceUrl: 'https://example.test/wp-admin/admin-ajax.php' },
        querySelector(selector) { return selector === 'button[type="submit"]' ? button : error; },
        addEventListener(name, callback) { listener = callback; },
        submit() { submissions++; }
    };
    const context = {
        document: { querySelectorAll() { return [form]; } },
        URLSearchParams,
        fetch(url, options) {
            requests++;
            assert.strictEqual(url, form.dataset.nonceUrl);
            assert.strictEqual(options.body.get('action'), 'calsys_career_application_nonce');
            assert.strictEqual(options.body.get('career_id'), '42');
            assert.strictEqual(options.cache, 'no-store');
            return new Promise(resolve => { resolveFetch = resolve; });
        }
    };
    vm.runInNewContext(script, context);
    const event = { preventDefault() {} };
    listener(event);
    listener(event);
    assert.strictEqual(requests, 1, 'Repeated clicks must not send duplicate requests');
    assert.strictEqual(button.disabled, true);
    resolveFetch({ ok: true, json: () => Promise.resolve({ success: true, data: { nonce: 'fresh' } }) });
    await new Promise(resolve => setImmediate(resolve));
    assert.strictEqual(form.elements._wpnonce.value, 'fresh');
    assert.strictEqual(submissions, 1, 'The form must submit with the refreshed nonce');

    submissions = 0;
    vm.runInNewContext(script, context);
    listener(event);
    resolveFetch({ ok: false, json: () => Promise.resolve({ success: false, data: { message: 'This job listing is no longer available.' } }) });
    await new Promise(resolve => setImmediate(resolve));
    assert.strictEqual(submissions, 0, 'Refresh failure must not submit an expired nonce');
    assert.strictEqual(error.hidden, false, 'Refresh failure must be visible');
    assert.strictEqual(error.textContent, 'This job listing is no longer available.', 'Closed listings must report the reason');
    assert.strictEqual(button.disabled, false, 'Refresh failure must allow retry');
    listener(event);
    resolveFetch({ ok: true, json: () => Promise.resolve({ success: true, data: {} }) });
    await new Promise(resolve => setImmediate(resolve));
    assert.strictEqual(submissions, 0, 'Invalid nonce responses must not submit');
    assert.strictEqual(error.hidden, false);
    assert.strictEqual(error.textContent, 'Please try again.', 'Retry must restore the generic error message');
    listener(event);
    resolveFetch({ ok: true, json: () => Promise.resolve({ success: true, data: { nonce: 'retry' } }) });
    await new Promise(resolve => setImmediate(resolve));
    assert.strictEqual(form.elements._wpnonce.value, 'retry');
    assert.strictEqual(submissions, 1, 'Retry must preserve and submit the application');
    console.log('Careers application refresh passed.');
}

run().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
