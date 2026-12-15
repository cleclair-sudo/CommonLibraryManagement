(function () {
    'use strict';

    var form = document.getElementById('calsys-calendar-import-form');
    if (!form || typeof calsysImport === 'undefined') {
        return;
    }

    var input = document.getElementById('calsys-calendar-import-file');
    var group = document.getElementById('calsys-calendar-import-group');
    var button = form.querySelector('button');
    var status = document.getElementById('calsys-calendar-import-status');
    var report = document.getElementById('calsys-calendar-import-report');
    var reasons = document.getElementById('calsys-calendar-import-reasons');
    var reportUrl = '';

    function csvCell(value) {
        var text = String(value == null ? '' : value);
        if (/^[\s]*[=+\-@]/.test(text)) {
            text = "'" + text;
        }
        return '"' + text.replace(/"/g, '""') + '"';
    }

    function showReport(rows) {
        if (reportUrl) {
            URL.revokeObjectURL(reportUrl);
            reportUrl = '';
        }
        if (!rows.length) {
            report.hidden = true;
            return;
        }
        var columns = ['reason', 'source', 'id', 'date', 'title'];
        var lines = [columns.map(csvCell).join(',')];
        rows.forEach(function (row) {
            lines.push(columns.map(function (key) { return csvCell(row[key]); }).join(','));
        });
        reportUrl = URL.createObjectURL(new Blob(['\uFEFF' + lines.join('\r\n')], {type: 'text/csv;charset=utf-8'}));
        report.href = reportUrl;
        report.download = 'calendar-import-review.csv';
        report.textContent = calsysImport.report;
        report.hidden = false;
    }

    function showReasons(rows) {
        reasons.replaceChildren();
        if (!rows.length) {
            return;
        }
        var counts = {};
        rows.forEach(function (row) {
            var reason = (calsysImport[row.source] || row.source) + ': ' + row.reason;
            counts[reason] = (counts[reason] || 0) + 1;
        });
        var heading = document.createElement('strong');
        heading.textContent = calsysImport.reasons;
        var list = document.createElement('ul');
        Object.keys(counts).sort(function (a, b) { return counts[b] - counts[a]; }).slice(0, 10).forEach(function (reason) {
            var item = document.createElement('li');
            item.textContent = counts[reason] + ': ' + reason;
            list.appendChild(item);
        });
        reasons.appendChild(heading);
        reasons.appendChild(list);
    }

    function summary(counts) {
        return calsysImport.summary.replace('%1$d', counts.inserted)
            .replace('%2$d', counts.updated)
            .replace('%3$d', counts.reviews.length);
    }

    function phaseSummary(phases, counts) {
        return phases.map(function (phase) {
            return calsysImport[phase] + ': ' + summary(counts[phase]);
        }).join(' ');
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!input.files.length || !window.confirm(calsysImport.confirm)) {
            return;
        }
        var file = input.files[0];
        var counts = {inserted: 0, updated: 0, reviews: []};
        var groups = {staff: ['staff'], events: ['public'], rooms: ['room'], events_rooms: ['public', 'room']};
        var phases = groups[group.value];
        if (!phases) {
            status.textContent = calsysImport.failed;
            return;
        }
        var phaseCounts = {};
        phases.forEach(function (phase) {
            phaseCounts[phase] = {inserted: 0, updated: 0, reviews: []};
        });
        var generation = '';
        button.disabled = true;
        input.disabled = true;
        group.disabled = true;
        showReport(counts.reviews);
        showReasons(counts.reviews);
        try {
            for (var phase of phases) {
                var offset = 0;
                var done = false;
                while (!done) {
                    status.textContent = calsysImport.working + ' ' + calsysImport[phase] + ': ' + offset + '. ' + summary(counts);
                    var data = new FormData();
                    data.append('action', 'calsys_import_calendar_bundle');
                    data.append('nonce', calsysImport.nonce);
                    data.append('phase', phase);
                    data.append('calendar_group', group.value);
                    data.append('offset', String(offset));
                    data.append('generation', generation);
                    data.append('bundle', file);
                    var response = await fetch(calsysImport.url, {method: 'POST', credentials: 'same-origin', body: data});
                    var json = await response.json();
                    if (!response.ok || !json.success || !json.data) {
                        throw new Error(json && json.data && json.data.message ? json.data.message : calsysImport.failed);
                    }
                    var batch = json.data;
                    if (batch.phase !== phase || !batch.generation || (generation && batch.generation !== generation) ||
                        batch.offset < offset || (!batch.done && batch.offset === offset)) {
                        throw new Error(calsysImport.failed);
                    }
                    generation = batch.generation;
                    offset = batch.offset;
                    done = batch.done;
                    counts.inserted += batch.inserted;
                    counts.updated += batch.updated;
                    counts.reviews = counts.reviews.concat(batch.reviews);
                    phaseCounts[phase].inserted += batch.inserted;
                    phaseCounts[phase].updated += batch.updated;
                    phaseCounts[phase].reviews = phaseCounts[phase].reviews.concat(batch.reviews);
                    showReport(counts.reviews);
                    showReasons(counts.reviews);
                }
            }
            status.textContent = calsysImport.complete + ' ' + phaseSummary(phases, phaseCounts);
        } catch (error) {
            status.textContent = calsysImport.failed + ' ' + error.message + ' ' + phaseSummary(phases, phaseCounts);
        } finally {
            showReport(counts.reviews);
            button.disabled = false;
            input.disabled = false;
            group.disabled = false;
        }
    });
}());
