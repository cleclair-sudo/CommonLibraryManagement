(function () {
    'use strict';

    var form = document.getElementById('calsys-desk-editor');
    if (!form) {
        return;
    }
    var data = JSON.parse(document.getElementById('calsys-desk-data').textContent);
    var entries = Object.assign({}, data.entries);
    var desk = document.getElementById('calsys-desk-desk');
    var note = document.getElementById('calsys-desk-note');
    var staff = Array.from(form.querySelectorAll('[data-desk-initials]'));
    var cells = {};
    form.querySelectorAll('[data-desk-cell]').forEach(function (button) {
        cells[button.dataset.deskCell] = button;
    });
    var status = document.getElementById('calsys-desk-save-status');
    var busy = false;
    var intent = 'save';

    function message(node, text, error) {
        node.textContent = text;
        node.classList.toggle('is-error', !!error);
        node.setAttribute('role', error ? 'alert' : 'status');
    }

    function showDesk() {
        form.querySelectorAll('[data-desk-panel]').forEach(function (panel) {
            panel.hidden = panel.dataset.deskPanel !== desk.value;
        });
    }

    function paint(key) {
        var button = cells[key];
        var entry = entries[key] || { staff: [], note: '' };
        button.querySelector('strong').textContent = entry.staff.join(' ') || (entry.note ? calsysDesk.noteOnly : calsysDesk.empty);
        button.querySelector('small').textContent = entry.note;
        button.classList.toggle('has-assignment', entry.staff.length > 0 || entry.note !== '');
        button.setAttribute('aria-pressed', entry.staff.length > 0 || entry.note !== '' ? 'true' : 'false');
    }

    function toggleCell(button) {
        var key = button.dataset.deskCell;
        if (entries[key]) {
            delete entries[key];
        } else {
            var initials = staff.filter(function (checkbox) {
                return checkbox.checked;
            }).map(function (checkbox) { return checkbox.value; });
            var text = note.value.trim();
            if (!initials.length && !text) {
                message(status, calsysDesk.selectStaff, true);
                return;
            }
            entries[key] = { staff: initials, note: text };
        }
        paint(key);
        message(status, calsysDesk.unsaved);
    }

    async function downloadPdf() {
        var payload = new FormData(form);
        payload.set('intent', 'pdf');
        var controls = Array.from(form.querySelectorAll('input, select, textarea, button'));
        var disabled = controls.map(function (control) { return control.disabled; });
        busy = true;
        controls.forEach(function (control) { control.disabled = true; });
        message(status, calsysDesk.generating);
        try {
            // The input named "action" can shadow form.action.
            var response = await fetch(form.getAttribute('action'), { method: 'POST', body: payload, credentials: 'same-origin' });
            var version = response.headers.get('X-CLM-Schedule-Version');
            if (version) {
                form.elements.version.value = version;
            }
            if (!response.ok || (response.headers.get('Content-Type') || '').indexOf('application/pdf') === -1) {
                var html = await response.text();
                var page = new DOMParser().parseFromString(html, 'text/html');
                var detail = page.querySelector('.wp-die-message');
                throw new Error(detail ? detail.textContent.trim() : calsysDesk.pdfError + ' (HTTP ' + response.status + ')');
            }
            var file = await response.blob();
            var url = URL.createObjectURL(file);
            var link = document.createElement('a');
            link.href = url;
            link.download = 'CLM-desk-' + form.elements.week.value + '.pdf';
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.setTimeout(function () { URL.revokeObjectURL(url); }, 5000);
            message(status, calsysDesk.downloaded);
        } catch (error) {
            message(status, error.message, true);
        } finally {
            busy = false;
            controls.forEach(function (control, i) { control.disabled = disabled[i]; });
        }
    }

    form.querySelectorAll('button[name="intent"]').forEach(function (button) {
        button.disabled = false;
        button.addEventListener('click', function () { intent = button.value; });
    });
    form.addEventListener('submit', function (event) {
        if (busy) {
            event.preventDefault();
            return;
        }
        document.getElementById('calsys-desk-entries').value = JSON.stringify(entries);
        var action = event.submitter ? event.submitter.value : intent;
        if (action === 'pdf') {
            event.preventDefault();
            downloadPdf();
            return;
        }
    });
    document.getElementById('calsys-desk-programs').addEventListener('input', function () {
        message(status, calsysDesk.unsaved);
    });
    if (!desk) {
        return;
    }
    desk.addEventListener('change', showDesk);
    form.querySelectorAll('[data-desk-cell]').forEach(function (button) {
        paint(button.dataset.deskCell);
        button.addEventListener('click', function () { toggleCell(button); });
    });
    showDesk();
}());
