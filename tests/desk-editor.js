// Run with: node tests/desk-editor.js
'use strict';

const assert = require('assert');
const fs = require('fs');
const vm = require('vm');

function element(value = '') {
    return {
        value,
        textContent: '',
        disabled: false,
        handlers: {},
        attributes: {},
        classList: { toggle() {} },
        setAttribute(name, value) { this.attributes[name] = value; },
        addEventListener(name, handler) { this.handlers[name] = handler; }
    };
}
const key = '0|2026-11-30|09:30';
const cell = element();
cell.dataset = { deskCell: key };
const label = element();
const noteLabel = element();
cell.querySelector = selector => selector === 'strong' ? label : noteLabel;
const staff = [element('JH'), element('CL')];
staff.forEach(checkbox => { checkbox.checked = true; });
const note = element('Desk cover');
const programs = element('Monday: Story time at 10 AM');
const desk = element('0');
const status = element();
const entries = element();
const buttons = [element('save'), element('pdf')];
const panel = { dataset: { deskPanel: '0' } };
const form = element();
const endpoint = 'https://example.org/wp-admin/admin-post.php';
form.action = { value: 'calsys_desk_save' };
form.getAttribute = name => name === 'action' ? endpoint : null;
form.elements = { week: element('2026-11-30'), version: element('old-version') };
form.querySelectorAll = function (selector) {
    if (selector === '[data-desk-initials]') { return staff; }
    if (selector === '[data-desk-cell]') { return [cell]; }
    if (selector === '[data-desk-panel]') { return [panel]; }
    if (selector === 'button[name="intent"]') { return buttons; }
    if (selector === 'input, select, textarea, button') { return [desk, note, programs, ...staff, ...buttons, cell]; }
    throw new Error('Unexpected selector: ' + selector);
};
const nodes = {
    'calsys-desk-editor': form,
    'calsys-desk-data': { textContent: '{"entries":{}}' },
    'calsys-desk-desk': desk,
    'calsys-desk-note': note,
    'calsys-desk-programs': programs,
    'calsys-desk-save-status': status,
    'calsys-desk-entries': entries
};
let request;
let link;
let prompts = 0;
let beforeUnload = 0;
const context = {
    document: {
        getElementById(id) { return nodes[id] || null; },
        createElement() { link = { click() {}, remove() {} }; return link; },
        body: { appendChild() {} }
    },
    calsysDesk: {
        empty: 'Click to assign', noteOnly: 'Note', selectStaff: 'Select staff',
        unsaved: 'Unsaved changes', generating: 'Generating', downloaded: 'Downloaded', pdfError: 'PDF error'
    },
    FormData: class {
        constructor() { this.values = { entries: entries.value, programs: programs.value }; }
        set(key, value) { this.values[key] = value; }
    },
    URL: { createObjectURL() { return 'blob:desk-pdf'; }, revokeObjectURL() {} },
    window: {
        confirm() { prompts++; return false; },
        addEventListener(name) { if (name === 'beforeunload') { beforeUnload++; } },
        setTimeout() {}
    },
    fetch: async function (url, options) {
        request = { url, options };
        return {
            ok: true,
            headers: { get(name) { return name === 'Content-Type' ? 'application/pdf' : 'new-version'; } },
            async blob() { return {}; }
        };
    }
};
vm.runInNewContext(fs.readFileSync(__dirname + '/../assets/calendar-desk.js', 'utf8'), context);

(async function () {
    programs.handlers.input();
    assert.strictEqual(status.textContent, 'Unsaved changes');
    cell.handlers.click();
    assert.strictEqual(label.textContent, 'JH CL');
    assert.strictEqual(noteLabel.textContent, 'Desk cover');
    assert.strictEqual(cell.attributes['aria-pressed'], 'true');
    cell.handlers.click();
    assert.strictEqual(label.textContent, 'Click to assign');
    assert.strictEqual(noteLabel.textContent, '');
    assert.strictEqual(cell.attributes['aria-pressed'], 'false');
    assert.strictEqual(prompts, 0);
    assert.strictEqual(beforeUnload, 0);
    assert.strictEqual(note.value, 'Desk cover');
    cell.handlers.click();
    form.handlers.submit({ submitter: buttons[1], preventDefault() {} });
    await new Promise(resolve => setImmediate(resolve));
    assert.strictEqual(request.url, endpoint, 'A named action input must not shadow the PDF endpoint');
    assert.strictEqual(request.options.body.values.programs, programs.value);
    assert.deepStrictEqual(JSON.parse(request.options.body.values.entries)[key], { staff: ['JH', 'CL'], note: 'Desk cover' });
    assert.strictEqual(form.elements.version.value, 'new-version');
    assert.strictEqual(link.download, 'CLM-desk-2026-11-30.pdf');
    assert.strictEqual(buttons[1].disabled, false);
    cell.handlers.click();
    staff.forEach(checkbox => { checkbox.checked = false; });
    note.value = '';
    cell.handlers.click();
    assert.strictEqual(label.textContent, 'Click to assign');
    assert.strictEqual(status.textContent, 'Select staff');
    note.value = 'Meeting';
    cell.handlers.click();
    assert.strictEqual(label.textContent, 'Note');
    form.handlers.submit({ submitter: buttons[0] });
    assert.deepStrictEqual(JSON.parse(entries.value)[key], { staff: [], note: 'Meeting' });
    console.log('Desk editor passed.');
}()).catch(function (error) {
    console.error(error);
    process.exitCode = 1;
});
