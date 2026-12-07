// Run with: node tests/alert-layout.js
'use strict';

const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const source = fs.readFileSync(path.join(__dirname, '..', 'includes', 'alert-banner.php'), 'utf8');
const start = source.indexOf('        var frame = 0;', source.indexOf('function calsys_alert_loader()'));
const end = source.indexOf('        var url = <?php', start);
assert(start >= 0 && end > start, 'The inline banner fitter must be available');
const script = source.slice(start, end);

function layout(options) {
    const properties = {};
    const events = {};
    const frames = [];
    const window = {
        innerWidth: options.innerWidth,
        scrollX: options.scrollX || 0,
        addEventListener(name, callback) { events[name] = callback; }
    };
    if (options.viewport) {
        window.visualViewport = {
            ...options.viewport,
            addEventListener(name, callback) { events['viewport-' + name] = callback; }
        };
    }
    const body = {};
    const bar = {
        parentNode: body,
        style: {
            removeProperty(name) { delete properties[name]; },
            setProperty(name, value) { properties[name] = value; }
        },
        getBoundingClientRect() {
            return { left: (options.left || 0) - window.scrollX, width: options.barWidth };
        }
    };
    const context = {
        window,
        document: {
            body,
            documentElement: { clientWidth: options.rootWidth },
            getElementById() { return bar; }
        },
        requestAnimationFrame(callback) { frames.push(callback); return frames.length; }
    };
    vm.runInNewContext(script, context);
    frames.shift()();
    return {
        properties, events, window, root: context.document.documentElement,
        flush() { frames.shift()(); }
    };
}

const mobile = layout({
    rootWidth: 430, innerWidth: 430, barWidth: 430,
    viewport: { width: 390, scale: 1 }
});
assert.strictEqual(mobile.properties['--calsys-alert-width'], '390px', 'An already-stretched mobile document must not widen the banner');
mobile.window.visualViewport.width = 130;
mobile.window.visualViewport.scale = 3;
mobile.events['viewport-resize']();
mobile.flush();
assert.strictEqual(mobile.properties['--calsys-alert-width'], '390px', 'Pinch zoom must not shrink and reflow the banner');
mobile.window.visualViewport.width = 844;
mobile.window.visualViewport.scale = 1;
mobile.window.innerWidth = 844;
mobile.root.clientWidth = 844;
mobile.events.orientationchange();
mobile.flush();
assert.strictEqual(mobile.properties['--calsys-alert-width'], '844px', 'Rotating the device must update the banner width');

const scrolled = layout({
    rootWidth: 430, innerWidth: 430, barWidth: 410, left: 12, scrollX: 60,
    viewport: { width: 390, scale: 1 }
});
assert.strictEqual(scrolled.properties['--calsys-alert-offset'], '-12px', 'Horizontal scroll must not be added to the theme margin correction');

const desktop = layout({ rootWidth: 1000, innerWidth: 1015, barWidth: 984, left: 8 });
assert.strictEqual(desktop.properties['--calsys-alert-width'], '1000px', 'Desktop sizing must exclude the scrollbar without VisualViewport support');
assert.strictEqual(desktop.properties['--calsys-alert-offset'], '-8px');
const aligned = layout({ rootWidth: 1000, innerWidth: 1015, barWidth: 1000 });
assert.strictEqual(aligned.properties['--calsys-alert-width'], undefined, 'An aligned banner must not need a width override');

const previewStart = source.indexOf('    (function() {', source.indexOf('function calsys_alert_preview_script()'));
const previewEnd = source.indexOf('    </script>', previewStart);
assert(previewStart >= 0 && previewEnd > previewStart, 'The alert editor script must be available');
const previewScript = source.slice(previewStart, previewEnd).replace(/<\?php[\s\S]*?\?>/g, '{}');
const listeners = {};
const panels = [];
const form = {
    elements: { alert_count: { value: '0' } },
    addEventListener(type, callback) { listeners[type] = callback; }
};
const list = {
    querySelectorAll() { return panels; },
    insertAdjacentHTML(position, html) {
        const index = html.match(/data-index="(\d+)"/)[1];
        const name = { focus() { name.focused = true; } };
        const media = {};
        const panel = {
            dataset: { index },
            querySelector(selector) { return selector === '.calsys-alert-name' ? name : media; },
            remove() { panels.splice(panels.indexOf(panel), 1); }
        };
        panels.push(panel);
        this.lastElementChild = panel;
        form.elements['alert_banners[' + index + '][enabled]'] = { checked: false };
    }
};
const box = {
    childElementCount: 0,
    set innerHTML(value) { this.childElementCount = 0; },
    appendChild() { this.childElementCount++; }
};
const elements = {
    'calsys-alert-form': form,
    'calsys-alert-preview': box,
    'calsys-alert-list': list,
    'calsys-alert-template': { innerHTML: '<details data-index="__INDEX__"></details>' }
};
vm.runInNewContext(previewScript, {
    window: { confirm() { return true; } },
    document: {
        getElementById(id) { return elements[id]; },
        createElement() { return { appendChild() {} }; }
    }
});
const add = { closest(selector) { return selector === '#calsys-alert-add' ? this : null; } };
listeners.click({ target: add });
assert.strictEqual(panels.length, 1, 'Adding a banner must insert a panel');
assert.strictEqual(form.elements.alert_count.value, 1, 'Adding a banner must update the submitted count');
const first = panels[0];
const remove = { closest(selector) { return selector === '.calsys-alert-options' ? first : null; } };
listeners.click({ target: { closest(selector) { return selector === '.calsys-alert-remove' ? remove : null; } } });
assert.strictEqual(panels.length, 0, 'Removing a banner must remove its panel');
assert.strictEqual(form.elements.alert_count.value, 0, 'Removing a banner must update the submitted count');
listeners.click({ target: add });
assert.strictEqual(panels[0].dataset.index, '1', 'A new banner must not reuse a removed panel index');
console.log('Alert layout passed.');
