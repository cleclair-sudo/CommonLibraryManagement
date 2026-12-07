// Run with: node tests/event-editor.js
'use strict';

const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

class Element {
    constructor(tagName, parent = null, eventForm = false) {
        this.tagName = tagName;
        this.parentElement = parent;
        this.eventForm = eventForm;
        this.open = false;
    }

    matches(selector) {
        return selector === '.calsys-event-form' && this.eventForm;
    }

    closest(selector) {
        for (let node = this; node; node = node.parentElement) {
            if (node.matches(selector)) {
                return node;
            }
        }
        return null;
    }
}

const handlers = {};
vm.runInNewContext(fs.readFileSync(path.join(__dirname, '..', 'assets', 'calendar-system-public.js'), 'utf8'), {
    window: {},
    Element,
    document: {
        readyState: 'loading',
        querySelectorAll() { return []; },
        addEventListener(type, callback, capture) {
            if (!handlers[type]) {
                handlers[type] = [];
            }
            handlers[type].push({ callback, capture });
        }
    }
});

assert.strictEqual(handlers.invalid.length, 1);
assert.strictEqual(handlers.invalid[0].capture, true, 'Invalid events must be captured before the browser tries to focus a hidden field');
const reveal = handlers.invalid[0].callback;
const form = new Element('FORM', null, true);
const outer = new Element('DETAILS', form);
const inner = new Element('DETAILS', outer);
reveal({ target: new Element('INPUT', inner) });
assert.strictEqual(outer.open, true);
assert.strictEqual(inner.open, true, 'A nested invalid field must reveal every enclosing accordion');

const unrelated = new Element('DETAILS', new Element('FORM'));
reveal({ target: new Element('INPUT', unrelated) });
assert.strictEqual(unrelated.open, false, 'Event-editor behavior must not change unrelated forms');
reveal({ target: new Element('INPUT', form) });
console.log('Event editor passed.');
