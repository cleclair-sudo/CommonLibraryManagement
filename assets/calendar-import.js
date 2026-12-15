(function () {
    'use strict';

    var form = document.getElementById('calsys-calendar-import-form');
    if (!form || typeof calsysImport === 'undefined') {
        return;
    }

    var input = document.getElementById('calsys-calendar-import-file');
    var button = form.querySelector('button');
    var status = document.getElementById('calsys-calendar-import-status');
    var report = document.getElementById('calsys-calendar-import-report');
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
        var columns = ['source', 'id', 'date', 'title', 'reason'];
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

    function summary(counts) {
        return calsysImport.summary.replace('%1$d', counts.inserted)
            .replace('%2$d', counts.updated)
            .replace('%3$d', counts.reviews.length);
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!input.files.length || !window.confirm(calsysImport.confirm)) {
            return;
        }
        var file = input.files[0];
        var counts = {inserted: 0, updated: 0, reviews: []};
        var phases = ['staff', 'room', 'public'];
        var generation = '';
        button.disabled = true;
        input.disabled = true;
        showReport(counts.reviews);
        try {
            for (var phase of phases) {
                var offset = 0;
                var done = false;
                while (!done) {
                    status.textContent = calsysImport.working + ' ' + phase + ': ' + offset + '. ' + summary(counts);
                    var data = new FormData();
                    data.append('action', 'calsys_import_calendar_bundle');
                    data.append('nonce', calsysImport.nonce);
                    data.append('phase', phase);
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
                    showReport(counts.reviews);
                }
            }
            status.textContent = calsysImport.complete + ' ' + summary(counts);
        } catch (error) {
            status.textContent = calsysImport.failed + ' ' + error.message + ' ' + summary(counts);
        } finally {
            showReport(counts.reviews);
            button.disabled = false;
            input.disabled = false;
        }
    });
}());
