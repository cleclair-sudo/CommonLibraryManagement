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
const timers = [];
let refresh;
let reloads = 0;
const source = fs.readFileSync(path.join(__dirname, '..', 'assets', 'calendar-system-public.js'), 'utf8');
vm.runInNewContext(source, {
    window: {
        setInterval(callback) { refresh = callback; },
        setTimeout(callback) { timers.push(callback); },
        location: { reload() { reloads++; } }
    },
    Element,
    document: {
        readyState: 'loading',
        hidden: false,
        forms: [],
        activeElement: null,
        querySelector(selector) { return selector === '.calsys-calendar-widget' ? {} : null; },
        querySelectorAll() { return []; },
        addEventListener(type, callback, capture) {
            if (!handlers[type]) {
                handlers[type] = [];
            }
            handlers[type].push({ callback, capture });
        }
    }
});

const submit = handlers.submit[0].callback;
const cancelled = { defaultPrevented: false };
submit(cancelled);
cancelled.defaultPrevented = true;
timers.shift()();
refresh();
assert.strictEqual(reloads, 1, 'Cancelled submissions must not permanently stop automatic refresh');
submit({ defaultPrevented: false });
timers.shift()();
refresh();
assert.strictEqual(reloads, 1, 'A proceeding submission must still pause automatic refresh');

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

const start = source.indexOf('    function openDialog(dialog) {');
const end = source.indexOf('    function closeDialog(dialog) {', start);
assert(start >= 0 && end > start, 'The calendar dialog opener must be available');
for (const mobile of [true, false]) {
    const focused = [];
    const dialog = {
        open: false,
        classList: { add() {} },
        showModal() { this.open = true; },
        querySelector(selector) {
            return { focus() { focused.push(selector); } };
        }
    };
    const context = {
        window: { matchMedia() { return { matches: mobile }; } },
        dialog
    };
    vm.runInNewContext(source.slice(start, end) + '\nopenDialog(dialog);', context);
    assert.deepStrictEqual(focused, [mobile ? '.calsys-dialog-close' : 'input:not([type="hidden"]), select'],
        'Mobile dialogs must focus the close button while desktop dialogs keep focusing the first field');
    assert.strictEqual(dialog.scrollTop, 0, 'Dialogs must open at the top');
}

const imageStart = source.indexOf("    document.addEventListener('click', function (event) {", source.indexOf('// Adds and removes custom registration-field rows.'));
const imageEnd = source.indexOf("        var removeImageButton =", imageStart);
assert(imageStart >= 0 && imageEnd > imageStart, 'The image picker handler must be available');
const imageHandler = source.slice(imageStart, imageEnd) + '    });';

function imagePicker(media) {
    const form = {};
    const dialog = { open: true };
    const alerts = [];
    const errors = [];
    const updates = [];
    let click;
    const button = new Element('BUTTON');
    button.closest = function (selector) {
        if (selector === '[data-calsys-select-event-image]') return button;
        if (selector === '[data-calsys-event-image-field]') return {};
        if (selector === 'form') return form;
        if (selector === '.calsys-modal') return dialog;
        return null;
    };
    vm.runInNewContext(imageHandler, {
        Element,
        labels: {},
        window: { wp: { media }, alert(message) { alerts.push(message); } },
        console: { error(...args) { errors.push(args); } },
        document: { addEventListener(type, handler) { click = handler; } },
        closeDialog(target) { target.open = false; },
        openDialog(target) { target.open = true; },
        updateEventImage(...args) { updates.push(args); }
    });
    click({ target: button });
    return { form, dialog, alerts, errors, updates };
}

for (const media of [
    () => { throw new Error('Media initialization failed'); },
    () => ({ on() {}, open() { throw new Error('Media open failed'); } })
]) {
    const result = imagePicker(media);
    assert.strictEqual(result.dialog.open, true, 'An image picker failure must leave the event editor open');
    assert.strictEqual(result.alerts.length, 1, 'An image picker failure must be reported to the user');
    assert.strictEqual(result.errors.length, 1, 'An image picker failure must be logged');
}

const frameHandlers = {};
let mediaOpened = false;
const result = imagePicker(() => ({
    on(name, callback) { frameHandlers[name] = callback; },
    open() { mediaOpened = true; },
    state() {
        return { get() { return { first() { return { toJSON() {
            return { id: 12, mime: 'image/png', url: 'image.png', alt: 'Event image' };
        } }; } }; } };
    }
}));
assert.strictEqual(mediaOpened, true, 'The WordPress media picker must open');
assert.strictEqual(result.dialog.open, false, 'The event editor must make way for the media picker');
frameHandlers.select();
assert.deepStrictEqual(result.updates[0], [result.form, 12, 'image.png', 'Event image']);
frameHandlers.close();
assert.strictEqual(result.dialog.open, true, 'Closing the media picker must restore the event editor');
console.log('Event editor passed.');
