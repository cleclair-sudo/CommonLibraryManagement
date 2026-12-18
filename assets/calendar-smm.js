(function () {
    'use strict';

    var form = document.getElementById('calsys-smm-form');
    if (!form || typeof calsysSmm === 'undefined') {
        return;
    }

    var all = document.getElementById('calsys-smm-all');
    var button = form.querySelector('button[type="submit"]');
    var status = document.getElementById('calsys-smm-status');
    var results = document.getElementById('calsys-smm-results');
    var running = false;

    all.addEventListener('change', function () {
        form.querySelectorAll('input[name="event"]').forEach(function (input) {
            input.checked = all.checked;
        });
    });

    window.addEventListener('beforeunload', function (event) {
        if (running) {
            event.preventDefault();
            event.returnValue = calsysSmm.leave;
        }
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (running) {
            return;
        }
        var events = Array.from(form.querySelectorAll('input[name="event"]:checked'));
        var platforms = Array.from(form.querySelectorAll('input[name="platform"]:checked'));
        if (!events.length || !platforms.length) {
            status.textContent = calsysSmm.choose;
            return;
        }
        if (!window.confirm(calsysSmm.confirm)) {
            return;
        }

        running = true;
        button.disabled = true;
        form.querySelectorAll('input').forEach(function (input) {
            input.disabled = true;
        });
        results.replaceChildren();
        status.textContent = calsysSmm.working;
        var interrupted = false;
        for (var selected of events) {
            var title = selected.closest('tr').cells[1].textContent.trim();
            for (var platform of platforms) {
                var item = document.createElement('li');
                var label = platform.value === 'facebook' ? 'Facebook' : 'Instagram';
                item.textContent = title + ' - ' + label + ': ' + calsysSmm.working;
                results.appendChild(item);
                var data = new FormData();
                data.append('action', 'calsys_smm_publish');
                data.append('nonce', calsysSmm.nonce);
                data.append('event_id', selected.value);
                data.append('platform', platform.value);
                try {
                    var result;
                    var checks = 0;
                    do {
                        var response = await fetch(calsysSmm.ajaxUrl, {
                            method: 'POST',
                            credentials: 'same-origin',
                            body: data
                        });
                        result = await response.json();
                        if (!result || !result.data || typeof result.data.message !== 'string') {
                            throw new Error('Unexpected response');
                        }
                        item.textContent = title + ' - ' + label + ': ' + result.data.message;
                        if (!result.success || !result.data.pending) {
                            break;
                        }
                        if (checks >= 5) {
                            item.textContent = title + ' - ' + label + ': ' + calsysSmm.processingTimeout;
                            break;
                        }
                        if (checks > 0) {
                            item.textContent = title + ' - ' + label + ': ' + calsysSmm.processing;
                            await new Promise(function (resolve) { window.setTimeout(resolve, 60000); });
                        }
                        checks++;
                        data.set('phase', 'check');
                    } while (true);
                } catch (error) {
                    item.textContent = title + ' - ' + label + ': ' + calsysSmm.unknown;
                    interrupted = true;
                    break;
                }
            }
            if (interrupted) {
                break;
            }
        }
        status.textContent = interrupted ? calsysSmm.unknown : calsysSmm.done;
        running = false;
        button.disabled = false;
        form.querySelectorAll('input').forEach(function (input) {
            input.disabled = false;
        });
    });
}());
