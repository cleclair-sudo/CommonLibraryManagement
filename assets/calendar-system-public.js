(function () {
    'use strict';

    var labels = window.calsysPublic || {};
    var changedForms = new WeakSet();
    var changedContent = false;
    var submitting = null;

    ['input', 'change'].forEach(function (name) {
        document.addEventListener(name, function (event) {
            if (!(event.target instanceof Element)) {
                return;
            }
            var form = event.target.closest('form');
            if (form && !form.matches('[data-calsys-auto-submit]')) {
                changedForms.add(form);
            } else if (!form && event.target.closest('[contenteditable="true"]')) {
                changedContent = true;
            }
        });
    });

    document.addEventListener('close', function (event) {
        if (event.target instanceof HTMLDialogElement) {
            event.target.querySelectorAll('form').forEach(function (form) {
                changedForms.delete(form);
            });
        }
    }, true);

    document.addEventListener('submit', function (event) {
        submitting = event;
        window.setTimeout(function () {
            if (submitting === event && event.defaultPrevented) {
                submitting = null;
            }
        }, 0);
    });

    window.setInterval(function () {
        if (!document.querySelector('.calsys-calendar-widget') || document.hidden || changedContent || submitting ||
            document.querySelector('dialog[open], .media-modal, [contenteditable="true"]:focus, iframe:focus') ||
            (document.activeElement && document.activeElement.matches('input, textarea, select')) ||
            Array.from(document.forms).some(function (form) { return changedForms.has(form); })) {
            return;
        }
        window.location.reload();
    }, 60000);

    document.addEventListener('click', function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }
        var button = event.target.closest('[data-calsys-print]');
        if (!button) {
            return;
        }
        var calendar = button.closest('.calsys-calendar');
        var stylesheet = document.getElementById('calsys-public-css') || document.getElementById('calsys-public-calendar-css');
        if (!calendar || !stylesheet) {
            window.alert(labels.printUnavailable || 'The printable view could not be loaded.');
            return;
        }
        var printWindow = window.open('', '_blank');
        if (!printWindow) {
            window.alert(labels.printBlocked || 'Please allow pop-ups to print the calendar.');
            return;
        }
        var printDocument = printWindow.document;
        printDocument.documentElement.lang = document.documentElement.lang;
        printDocument.body.className = 'calsys-print-page';
        var period = calendar.querySelector('.calsys-calendar-navigation > span').textContent;
        var heading = calendar.querySelector('.calsys-calendar-heading h2').textContent;
        printDocument.title = heading + ' - ' + period;
        if (button.getAttribute('data-calsys-print') === 'events') {
            var list = calendar.querySelector('.calsys-print-events').cloneNode(true);
            list.removeAttribute('hidden');
            printDocument.body.appendChild(list);
        } else {
            var title = printDocument.createElement('h1');
            title.textContent = heading;
            printDocument.body.appendChild(title);
            var subtitle = printDocument.createElement('p');
            subtitle.className = 'calsys-print-period';
            subtitle.textContent = period;
            printDocument.body.appendChild(subtitle);
            var table = calendar.querySelector('.calsys-calendar-table').cloneNode(true);
            table.classList.add(calendar.classList.contains('calsys-view-week') ? 'calsys-print-week' :
                (calendar.classList.contains('calsys-view-day') ? 'calsys-print-day' : 'calsys-print-month'));
            table.querySelectorAll('.calsys-day-action, .calsys-entry-action').forEach(function (control) {
                control.remove();
            });
            table.querySelectorAll('.calsys-calendar-date-link').forEach(function (control) {
                control.replaceWith.apply(control, Array.from(control.childNodes));
            });
            table.querySelectorAll('button.calsys-calendar-entry-title').forEach(function (control) {
                var text = printDocument.createElement('span');
                text.className = 'calsys-calendar-entry-title';
                text.textContent = control.textContent;
                control.replaceWith(text);
            });
            printDocument.body.appendChild(table);
        }
        var link = printDocument.createElement('link');
        link.rel = 'stylesheet';
        link.href = stylesheet.href;
        link.onload = function () {
            printWindow.focus();
            printWindow.print();
        };
        link.onerror = function () {
            printWindow.close();
            window.alert(labels.printUnavailable || 'The printable view could not be loaded.');
        };
        printDocument.head.appendChild(link);
    });

    function setValue(form, name, value) {
        var field = form.elements.namedItem(name);
        if (!field && (name === 'starts_at' || name === 'ends_at')) {
            var dateField = form.elements.namedItem(name + '_date');
            var timeField = form.elements.namedItem(name + '_time');
            if (dateField && timeField) {
                var parts = (value || '').split('T');
                dateField.value = parts[0] || '';
                setValue(form, name + '_time', parts[1] || '');
            }
            return;
        }
        if (field) {
            if (value && field instanceof HTMLSelectElement &&
                (field.hasAttribute('data-calsys-room-time') || field.hasAttribute('data-calsys-existing-time-select')) &&
                !Array.prototype.some.call(field.options, function (option) { return option.value === value; })) {
                var previousTime = document.createElement('option');
                previousTime.value = value;
                var parts = value.split(':');
                var hour = Number(parts[0]);
                previousTime.textContent = (hour % 12 || 12) + ':' + parts[1] + (hour < 12 ? ' AM' : ' PM');
                previousTime.setAttribute('data-calsys-existing-time', '');
                field.appendChild(previousTime);
            }
            field.value = value || '';
        }
    }

    function setEquipment(form, encoded) {
        var quantities;
        try {
            quantities = JSON.parse(encoded || '{}');
            if (!quantities || typeof quantities !== 'object') {
                throw new Error('Invalid equipment quantities.');
            }
        } catch (error) {
            console.error('Unable to load equipment reservations.', error);
            return;
        }
        Object.keys(quantities).forEach(function (id) {
            setValue(form, 'equipment[' + id + ']', String(quantities[id]));
        });
    }

    function filterRoomTimes(form, hours) {
        if (form.dataset.staffBooking === '1') {
            return;
        }
        form.querySelectorAll('select[data-calsys-room-time]').forEach(function (select) {
            // iphones ignore hidden options, so closed times get pulled out of the list
            select._calsysTimes = select._calsysTimes || Array.prototype.slice.call(select.options, 1);
            var picked = select.value;
            select._calsysTimes.forEach(function (option) {
                var allowed = hours && (hours.mode === 'unrestricted' ||
                    (hours.mode === 'open' && (select.name === 'starts_at'
                        ? option.value >= hours.open && option.value < hours.close
                        : option.value > hours.open && option.value <= hours.close)));
                if (allowed) {
                    select.appendChild(option);
                } else {
                    option.remove();
                }
            });
            select.value = picked;
            if (select.selectedIndex < 0) {
                select.value = '';
            }
        });
    }

    // Checks availability without exposing booking details; the server checks again on save.
    function updateRoomAvailability(form) {
        var message = form.querySelector('[data-calsys-availability]');
        var date = form.elements.namedItem('booking_date');
        var room = form.elements.namedItem('room_id');
        var start = form.elements.namedItem('starts_at');
        var end = form.elements.namedItem('ends_at');
        var acknowledgement = form.querySelector('[data-calsys-conflict-ack]');
        var checkbox = acknowledgement && acknowledgement.querySelector('input');
        if (checkbox) {
            checkbox.checked = false;
            checkbox.required = false;
            checkbox.disabled = true;
            acknowledgement.hidden = true;
        }
        if (!message || !date || !room || !start || !end) {
            return;
        }
        form._calsysAvailabilityRequest = (form._calsysAvailabilityRequest || 0) + 1;
        var requestId = form._calsysAvailabilityRequest;
        message.textContent = '';
        if (!date.value) {
            filterRoomTimes(form, null);
            return;
        }
        var params = new URLSearchParams({
            action: 'calsys_room_availability',
            nonce: form.dataset.availabilityNonce,
            date: date.value
        });
        var publicEvent = form.elements.namedItem('public_event');
        var overnight = form.dataset.staffBooking === '1' && publicEvent && publicEvent.checked;
        if (room.value && start.value && end.value && (start.value < end.value || overnight)) {
            params.set('room_id', room.value);
            params.set('start', start.value);
            params.set('end', end.value);
            if (overnight) {
                params.set('overnight', '1');
            }
            var roomBuffer = form.elements.namedItem('room_buffer_minutes');
            if (roomBuffer && (overnight || form.dataset.staffBooking !== '1')) {
                params.set('room_buffer_minutes', roomBuffer.value);
            }
            var bookingId = form.elements.namedItem('booking_id');
            if (bookingId && bookingId.value) {
                params.set('booking_id', bookingId.value);
            }
        }
        fetch(form.dataset.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
            body: params.toString()
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Room availability request failed.');
            }
            return response.json();
        }).then(function (result) {
            if (requestId !== form._calsysAvailabilityRequest) {
                return;
            }
            if (!result.success || !result.data || !result.data.hours) {
                throw new Error('Invalid room availability response.');
            }
            var hours = result.data.hours;
            var previousStart = start.value;
            var previousEnd = end.value;
            filterRoomTimes(form, hours);
            if (start.value !== previousStart || end.value !== previousEnd) {
                updateRoomAvailability(form);
                return;
            }
            var messages = [];
            if (hours.mode === 'closed') {
                messages.push(message.dataset.closed);
            }
            if (result.data.buffer_day) {
                messages.push(message.dataset.bufferDay);
            }
            if (result.data.buffer_outside) {
                messages.push(message.dataset.bufferOutside);
            }
            if (form.dataset.staffBooking === '1' && start.value && end.value &&
                (hours.mode === 'closed' || (hours.mode === 'open' && (start.value < hours.open || end.value > hours.close)))) {
                messages.push(message.dataset.outside);
            }
            if (result.data.conflict) {
                var repeat = form.elements.namedItem('recurring');
                var scope = form.elements.namedItem('room_scope');
                var skippingConflicts = (!publicEvent || !publicEvent.checked) &&
                    ((repeat && repeat.checked && !repeat.disabled) || (scope && scope.value !== 'one'));
                messages.push(skippingConflicts ? message.dataset.seriesConflict : message.dataset.conflict);
                if (checkbox && !skippingConflicts) {
                    acknowledgement.hidden = false;
                    checkbox.disabled = false;
                    checkbox.required = true;
                }
            }
            message.textContent = messages.join(' ');
        }).catch(function (error) {
            if (requestId === form._calsysAvailabilityRequest) {
                filterRoomTimes(form, { mode: 'unrestricted' });
                message.textContent = message.dataset.error;
                console.error('Unable to check room availability.', error);
            }
        });
    }

    function updateEventImage(field, imageId, imageUrl, imageAlt) {
        if (!field) {
            return;
        }
        var imageField = field.querySelector('[data-calsys-event-image-id]');
        var preview = field.querySelector('[data-calsys-event-image-preview]');
        var removeButton = field.querySelector('[data-calsys-remove-event-image]');
        if (!imageField || !preview) {
            return;
        }
        var hasImage = Number(imageId) > 0;
        imageField.value = hasImage ? String(imageId) : '0';
        preview.innerHTML = '';
        if (hasImage && imageUrl) {
            var image = document.createElement('img');
            image.className = 'calsys-event-image-preview-img';
            image.src = imageUrl;
            image.alt = imageAlt || '';
            image.loading = 'lazy';
            preview.appendChild(image);
        }
        if (removeButton) {
            removeButton.hidden = !hasImage;
        }
    }

    function updateProgramControls(form, publicEvent) {
        var programSection = form.querySelector('[data-calsys-non-library-program]');
        if (programSection) {
            programSection.hidden = publicEvent;
            programSection.querySelectorAll('input, textarea').forEach(function (input) {
                input.disabled = publicEvent;
            });
            var programToggle = programSection.querySelector('[data-calsys-toggle-program]');
            var programTitle = programSection.querySelector('[name="public_program_title"]');
            var programFields = programSection.querySelector('[data-calsys-program-fields]');
            programFields.hidden = !programToggle.checked;
            programTitle.required = !publicEvent && programToggle.checked;
        }
    }

    function updateBookingControls(form, publicEventToggle) {
        var publicEvent = !!(publicEventToggle && publicEventToggle.checked);
        updateProgramControls(form, publicEvent);
        if (!publicEventToggle) {
            return;
        }
        var publicEventFields = form.querySelector('[data-calsys-public-event-fields]');
        var privateBookingFields = form.querySelectorAll('[data-calsys-private-booking-field]');
        if (publicEventFields) {
            publicEventFields.hidden = !publicEvent;
            var publicInputs = publicEventFields.querySelectorAll('input, select, textarea, button');
            for (var i = 0; i < publicInputs.length; i++) {
                publicInputs[i].disabled = !publicEvent;
            }
        }
        for (var i = 0; i < privateBookingFields.length; i++) {
            privateBookingFields[i].hidden = publicEvent;
            var privateInputs = privateBookingFields[i].querySelectorAll('input, select, textarea');
            for (var j = 0; j < privateInputs.length; j++) {
                privateInputs[j].disabled = publicEvent;
                privateInputs[j].required = !publicEvent;
            }
        }
        var initialsLabel = form.querySelector('[data-calsys-room-initials]');
        var bookingId = form.elements.namedItem('booking_id');
        if (initialsLabel) {
            var needsInitials = publicEvent || !bookingId || bookingId.value === '0';
            initialsLabel.hidden = !needsInitials;
            initialsLabel.querySelector('input').required = needsInitials;
        }
        var roomSaveButton = form.querySelector('[data-calsys-save-room]');
        if (roomSaveButton) {
            roomSaveButton.textContent = publicEvent
                ? (labels.savePublicEvent || 'Save public event')
                : (labels.confirmRoomBooking || 'Send request');
        }
    }

    function updateRegistrationControls(form, publicEventToggle) {
        var registrationToggle = form.querySelector('[data-calsys-toggle-registration]');
        var registrationSettings = form.querySelector('[data-calsys-registration-settings]');
        if (registrationToggle && registrationSettings) {
            registrationSettings.hidden = !registrationToggle.checked;
            var registrationInputs = registrationSettings.querySelectorAll('input, select, textarea, button');
            for (var i = 0; i < registrationInputs.length; i++) {
                registrationInputs[i].disabled = !registrationToggle.checked || (publicEventToggle && !publicEventToggle.checked);
            }
        }
        var seriesChoice = form.querySelector('[name="series_id"]');
        var seriesName = form.querySelector('[name="series_name"]');
        if (seriesChoice && seriesName) {
            var creatingSeries = seriesChoice.value === 'new';
            var seriesNameField = form.querySelector('[data-calsys-series-name]');
            if (seriesNameField) {
                seriesNameField.hidden = !creatingSeries;
            }
            seriesName.required = !seriesChoice.disabled && creatingSeries;
        }
    }

    function updateRoomControls(form) {
        var roomToggle = form.querySelector('[data-calsys-toggle-room]');
        var roomSelect = form.querySelector('[data-calsys-room-select]');
        if (roomToggle && roomSelect) {
            roomSelect.disabled = !roomToggle.checked;
            roomSelect.required = roomToggle.checked;
            if (!roomToggle.checked) {
                roomSelect.value = '';
            }
        }
    }

    function updateRecurrenceControls(form, publicEventToggle) {
        var recurrenceToggle = form.querySelector('[data-calsys-toggle-recurrence]');
        var staffRepeat = form.querySelector('[data-calsys-staff-repeat]');
        if (staffRepeat && recurrenceToggle) {
            var entryId = form.elements.namedItem('entry_id');
            var editing = entryId && entryId.value !== '0' && entryId.value !== '';
            staffRepeat.hidden = !!editing;
            recurrenceToggle.disabled = !!editing;
            if (editing) {
                recurrenceToggle.checked = false;
            }
            var roomRepeat = form.querySelector('[data-calsys-room-repeat]');
            if (roomRepeat && recurrenceToggle) {
                var bookingId = form.elements.namedItem('booking_id');
                var editingBooking = bookingId && bookingId.value !== '0' && bookingId.value !== '';
                roomRepeat.hidden = !!editingBooking;
                recurrenceToggle.disabled = !!editingBooking;
                if (editingBooking) {
                    recurrenceToggle.checked = false;
                }
                var publicToggleRow = form.querySelector('[data-calsys-public-event-toggle-row]');
                if (publicToggleRow) {
                    publicToggleRow.hidden = !!editingBooking;
                }
            }
        }
        var recurrenceFields = form.querySelectorAll('[data-calsys-recurrence-field]');
        var recurrenceVisible = recurrenceToggle && recurrenceToggle.checked;
        var registerRecurrences = form.querySelector('[data-calsys-register-recurrences]');
        if (registerRecurrences) {
            registerRecurrences.hidden = (!recurrenceVisible && !form.dataset.calsysEditingRecurrence) ||
                !!(publicEventToggle && !publicEventToggle.checked);
            var registerRecurrencesInput = registerRecurrences.querySelector('input');
            if (registerRecurrencesInput) {
                registerRecurrencesInput.disabled = registerRecurrences.hidden || (publicEventToggle && !publicEventToggle.checked);
            }
        }
        for (var i = 0; i < recurrenceFields.length; i++) {
            recurrenceFields[i].hidden = !recurrenceVisible;
        }
        var endType = form.querySelector('[data-calsys-recurrence-end]');
        var occurrences = form.querySelector('[data-calsys-occurrences]');
        var endDate = form.querySelector('[data-calsys-end-date]');
        if (occurrences && endDate) {
            occurrences.hidden = !recurrenceVisible || !endType || endType.value !== 'count';
            endDate.hidden = !recurrenceVisible || !endType || endType.value !== 'date';
            var countInput = occurrences.querySelector('input');
            var dateInput = endDate.querySelector('input');
            if (countInput) {
                countInput.required = recurrenceVisible && endType.value === 'count';
            }
            if (dateInput) {
                dateInput.required = recurrenceVisible && endType.value === 'date';
            }
        }
    }

    function updateFormControls(form) {
        var publicEventToggle = form.querySelector('[data-calsys-toggle-public-event]');
        updateBookingControls(form, publicEventToggle);
        updateRegistrationControls(form, publicEventToggle);
        updateRoomControls(form);
        updateRecurrenceControls(form, publicEventToggle);
    }

    function initializeFormControls(scope) {
        var forms = scope.querySelectorAll('.calsys-action-form, .calsys-admin-form');
        for (var i = 0; i < forms.length; i++) {
            updateFormControls(forms[i]);
        }
    }

    function openDialog(dialog) {
        if (!dialog) {
            return;
        }
        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) {
                dialog.showModal();
            }
        } else {
            dialog.setAttribute('open', '');
        }
        dialog.classList.add('is-open');
        var mobile = window.matchMedia && window.matchMedia('(max-width: 34rem)').matches;
        var focusTarget = mobile
            ? dialog.querySelector('.calsys-dialog-close')
            : dialog.querySelector('input:not([type="hidden"]), select');
        if (focusTarget) {
            focusTarget.focus();
        }
        dialog.scrollTop = 0;
    }

    function closeDialog(dialog) {
        if (!dialog) {
            return;
        }
        dialog.classList.remove('is-open');
        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    }

    // Fills the read-only staff entry popup from the clicked entry's data attributes.
    function openStaffDetails(widget, button) {
        var dialog = widget.querySelector('.calsys-staff-details-dialog');
        if (!dialog) {
            return;
        }
        var heading = dialog.querySelector('[data-calsys-details-title]');
        if (heading) {
            heading.textContent = button.dataset.title || '';
        }
        var fields = {
            when: button.dataset.when,
            type: button.dataset.type,
            room: button.dataset.room,
            initials: button.dataset.initials,
            notes: button.dataset.notes
        };
        Object.keys(fields).forEach(function (key) {
            var row = dialog.querySelector('[data-calsys-details-row="' + key + '"]');
            if (!row) {
                return;
            }
            var value = fields[key] || '';
            var valueNode = row.querySelector('[data-calsys-details-value]');
            if (valueNode) {
                valueNode.textContent = value !== '' ? value : '\u2014';
            }
        });
        var actions = dialog.querySelector('[data-calsys-details-actions]');
        var editButton = dialog.querySelector('[data-calsys-edit-staff]');
        if (actions && editButton) {
            actions.hidden = button.dataset.editable !== '1';
            ['entryId', 'recurrenceGroup', 'staffInitials', 'title', 'notes', 'entryType', 'roomId', 'start', 'end', 'allDay'].forEach(function (key) {
                editButton.dataset[key] = button.dataset[key] || '';
            });
        }
        openDialog(dialog);
    }

    function copyEntryActions(button, target) {
        var entry = button.closest('.calsys-calendar-entry');
        var source = entry && entry.querySelector('[data-calsys-entry-actions]');
        target.textContent = '';
        if (source) {
            Array.prototype.forEach.call(source.children, function (action) {
                target.appendChild(action.cloneNode(true));
            });
        }
        target.hidden = !target.children.length;
    }

    function openRoomDetails(widget, button) {
        var dialog = widget.querySelector('.calsys-room-details-dialog');
        if (!dialog) {
            return;
        }
        dialog.querySelector('[data-calsys-room-details-title]').textContent = button.dataset.title || '';
        ['room', 'when', 'status', 'name', 'email'].forEach(function (key) {
            dialog.querySelector('[data-calsys-room-details-value="' + key + '"]').textContent = button.dataset[key] || '\u2014';
        });
        copyEntryActions(button, dialog.querySelector('[data-calsys-room-details-actions]'));
        openDialog(dialog);
    }

    function makeCloseX(dialog, label) {
        var x = document.createElement('button');
        x.type = 'button';
        x.className = 'calsys-dialog-close';
        x.setAttribute('aria-label', label);
        x.textContent = '\u00d7';
        x.addEventListener('click', function () { closeDialog(dialog); });
        return x;
    }

    // Enhances the first result notice while keeping an inline fallback without JavaScript.
    function showResultNotice() {
        var notices = document.querySelectorAll('[data-calsys-result-notice]');
        if (!notices.length) {
            return;
        }
        var notice = notices[0];
        var dialog = document.createElement('dialog');
        dialog.className = 'calsys-modal calsys-result-dialog';
        dialog.setAttribute('aria-label', notice.dataset.calsysNoticeTitle);
        var card = document.createElement('section');
        card.className = 'calsys-action-card';
        var titleRow = document.createElement('div');
        titleRow.className = 'calsys-dialog-title-row';
        var heading = document.createElement('h2');
        heading.textContent = notice.dataset.calsysNoticeTitle;
        var closeX = makeCloseX(dialog, notice.dataset.calsysNoticeClose);
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'calsys-result-close';
        button.textContent = notice.dataset.calsysNoticeClose;
        button.addEventListener('click', function () { closeDialog(dialog); });
        dialog.addEventListener('close', function () { dialog.classList.remove('is-open'); });
        dialog.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeDialog(dialog);
            }
        });
        titleRow.appendChild(heading);
        titleRow.appendChild(closeX);
        card.appendChild(titleRow);
        card.appendChild(button);
        dialog.appendChild(card);
        notice.parentNode.insertBefore(dialog, notice);
        openDialog(dialog);
        card.insertBefore(notice, button);
        for (var i = 1; i < notices.length; i++) {
            notices[i].hidden = true;
        }
        button.focus();

        // drop the message from the address so the auto refresh doesn't pop it up again
        var url = new URL(window.location.href);
        if (url.searchParams.has('calsys_notice')) {
            url.searchParams.delete('calsys_notice');
            url.searchParams.delete('calsys_registration_result');
            window.history.replaceState(window.history.state, '', url.href);
        }
    }

    function showMessageDialog(title, message) {
        var dialog = document.createElement('dialog');
        dialog.className = 'calsys-modal calsys-message-dialog';
        dialog.setAttribute('aria-label', title);
        var card = document.createElement('section');
        card.className = 'calsys-action-card';
        var heading = document.createElement('h2');
        heading.textContent = title;
        var content = document.createElement('p');
        content.textContent = message;
        content.style.marginBottom = '0';
        var buttonContainer = document.createElement('div');
        buttonContainer.className = 'calsys-action-buttons';
        buttonContainer.style.marginTop = '1.5rem';
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'calsys-result-close';
        button.textContent = 'Close';
        button.style.width = '100%';
        button.addEventListener('click', function () { closeDialog(dialog); });
        dialog.addEventListener('close', function () { dialog.classList.remove('is-open'); });
        dialog.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeDialog(dialog);
            }
        });
        var titleRow = document.createElement('div');
        titleRow.className = 'calsys-dialog-title-row';
        titleRow.appendChild(heading);
        titleRow.appendChild(makeCloseX(dialog, 'Close'));
        card.appendChild(titleRow);
        card.appendChild(content);
        buttonContainer.appendChild(button);
        card.appendChild(buttonContainer);
        dialog.appendChild(card);
        document.body.appendChild(dialog);
        openDialog(dialog);
        button.focus();
    }

    function openEventDialog(widget) {
        openDialog(widget.querySelector('.calsys-event-dialog'));
    }

    function openRoomDialog(widget) {
        openDialog(widget.querySelector('.calsys-room-dialog'));
    }

    function openStaffDialog(widget) {
        openDialog(widget.querySelector('.calsys-staff-dialog'));
    }

    function resetEventForm(widget) {
        var form = widget.querySelector('.calsys-event-editor form');
        if (!form) {
            return null;
        }
        form.reset();
        form.querySelectorAll('[data-calsys-existing-time]').forEach(function (option) { option.remove(); });
        form.querySelectorAll('.calsys-event-options').forEach(function (panel) {
            panel.open = false;
        });
        var facebookStatus = form.querySelector('[data-calsys-facebook-status]');
        if (facebookStatus) {
            facebookStatus.textContent = '';
        }
        delete form.dataset.calsysEditingRecurrence;
        var savedInitials = form.querySelector('[data-calsys-saved-initials]');
        if (savedInitials) {
            savedInitials.textContent = '';
        }
        var seriesScope = form.querySelector('[data-calsys-series-scope]');
        if (seriesScope) {
            seriesScope.hidden = true;
        }
        form.querySelectorAll('[data-calsys-event-image-field]').forEach(function (field) {
            updateEventImage(field, 0, '', '');
        });
        setValue(form, 'event_id', '0');
        var deleteForm = widget.querySelector('[data-calsys-delete-event-form]');
        if (deleteForm) {
            deleteForm.reset();
            deleteForm.querySelectorAll('.calsys-event-options').forEach(function (panel) {
                panel.open = false;
            });
            deleteForm.hidden = true;
            setValue(deleteForm, 'event_id', '0');
        }
        var saveButton = form.querySelector('[data-calsys-save-event]');
        if (saveButton) {
            saveButton.textContent = labels.saveEvent || 'Save event';
        }
        var registrationToggle = form.querySelector('[data-calsys-toggle-registration]');
        if (registrationToggle) {
            registrationToggle.checked = registrationToggle.defaultChecked;
        }
        var fieldsContainer = form.querySelector('[data-calsys-registration-fields]');
        if (fieldsContainer) {
            fieldsContainer.innerHTML = '';
            fieldsContainer.dataset.nextIndex = '0';
            try {
                var defaultFields = JSON.parse(fieldsContainer.dataset.defaultFields || '[]');
                if (!Array.isArray(defaultFields)) {
                    throw new Error('Default registration fields must be an array.');
                }
                defaultFields.forEach(function (field) {
                    createRegistrationField(fieldsContainer, field);
                });
            } catch (error) {
                console.error('Unable to restore default registration fields.', error);
            }
        }
        var registrationRecipients = form.querySelector('[name="registration_recipients"]');
        if (registrationRecipients) {
            registrationRecipients.value = '';
        }
        initializeFormControls(form.parentNode);
        var recurrenceRow = widget.querySelector('[data-calsys-recurrence-toggle-row]');
        if (recurrenceRow) {
            recurrenceRow.hidden = false;
        }
        var heading = widget.querySelector('.calsys-event-editor h2');
        if (heading) {
            heading.textContent = labels.addEvent || 'Add an event';
        }
        return form;
    }

    function updateRegistrationFieldOptions(row) {
        var type = row.querySelector('[data-calsys-registration-field-type]');
        var options = row.querySelector('[data-calsys-registration-field-options]');
        if (type && options) {
            options.hidden = type.value !== 'select';
            var input = options.querySelector('textarea');
            if (input) {
                input.required = type.value === 'select';
            }
        }
    }

    function createRegistrationField(container, field) {
        var types = labels.registrationFieldTypes || {};
        var index = parseInt(container.dataset.nextIndex || '0', 10);
        container.dataset.nextIndex = String(index + 1);
        var fieldPrefix = container.dataset.namePrefix || 'registration_fields';
        var prefix = fieldPrefix + '[' + index + ']';
        var row = document.createElement('div');
        row.className = 'calsys-registration-field-row';
        row.setAttribute('data-calsys-registration-field-row', '');

        var labelWrap = document.createElement('label');
        labelWrap.appendChild(document.createTextNode(labels.registrationFieldLabel || 'Field label'));
        var labelInput = document.createElement('input');
        labelInput.name = prefix + '[label]';
        labelInput.type = 'text';
        labelInput.maxLength = 100;
        labelInput.required = true;
        labelInput.value = field.label || '';
        labelWrap.appendChild(labelInput);
        row.appendChild(labelWrap);

        var typeWrap = document.createElement('label');
        typeWrap.appendChild(document.createTextNode(labels.registrationFieldType || 'Field type'));
        var typeSelect = document.createElement('select');
        typeSelect.name = prefix + '[type]';
        typeSelect.setAttribute('data-calsys-registration-field-type', '');
        Object.keys(types).forEach(function (key) {
            var option = document.createElement('option');
            option.value = key;
            option.textContent = types[key];
            typeSelect.appendChild(option);
        });
        typeSelect.value = field.type || 'text';
        typeWrap.appendChild(typeSelect);
        row.appendChild(typeWrap);

        var optionsWrap = document.createElement('label');
        optionsWrap.setAttribute('data-calsys-registration-field-options', '');
        optionsWrap.appendChild(document.createTextNode(labels.registrationFieldOptions || 'Dropdown options (one per line)'));
        var optionsInput = document.createElement('textarea');
        optionsInput.name = prefix + '[options]';
        optionsInput.rows = 2;
        optionsInput.value = Array.isArray(field.options) ? field.options.join('\n') : '';
        optionsWrap.appendChild(optionsInput);
        row.appendChild(optionsWrap);

        var requiredWrap = document.createElement('label');
        requiredWrap.className = 'calsys-registration-field-required';
        var requiredInput = document.createElement('input');
        requiredInput.name = prefix + '[required]';
        requiredInput.type = 'checkbox';
        requiredInput.value = '1';
        requiredInput.checked = !!field.required;
        requiredWrap.appendChild(requiredInput);
        requiredWrap.appendChild(document.createTextNode(' ' + (labels.registrationFieldRequired || 'Required')));
        row.appendChild(requiredWrap);

        var removeButton = document.createElement('button');
        removeButton.className = 'button';
        removeButton.type = 'button';
        removeButton.setAttribute('data-calsys-remove-registration-field', '');
        removeButton.textContent = labels.registrationFieldRemove || 'Remove field';
        row.appendChild(removeButton);
        container.appendChild(row);
        updateRegistrationFieldOptions(row);
    }

    function resetStaffForm(widget) {
        var form = widget.querySelector('.calsys-staff-editor form');
        if (!form) {
            return null;
        }
        form.reset();
        setValue(form, 'entry_id', '0');
        var staffScope = form.querySelector('[data-calsys-staff-scope]');
        if (staffScope) {
            staffScope.hidden = true;
        }
        form.querySelectorAll('[data-calsys-existing-time]').forEach(function (option) { option.remove(); });
        var savedInitials = form.querySelector('[data-calsys-saved-initials]');
        if (savedInitials) {
            savedInitials.textContent = '';
        }
        var deleteForm = widget.querySelector('[data-calsys-delete-staff-form]');
        if (deleteForm) {
            deleteForm.hidden = true;
            setValue(deleteForm, 'entry_id', '0');
        }
        var saveButton = form.querySelector('[data-calsys-save-staff]');
        if (saveButton) {
            saveButton.textContent = labels.saveStaffEntry || 'Save staff entry';
        }
        initializeFormControls(form.parentNode);
        var heading = widget.querySelector('.calsys-staff-editor h2');
        if (heading) {
            heading.textContent = labels.addStaffTime || 'Add staff time';
        }
        return form;
    }

    function resetRoomForm(widget) {
        var form = widget.querySelector('.calsys-room-request form');
        if (!form) {
            return null;
        }
        form.reset();
        form.querySelectorAll('[data-calsys-event-image-field]').forEach(function (field) {
            updateEventImage(field, 0, '', '');
        });
        var equipment = form.querySelector('.calsys-room-equipment');
        if (equipment) {
            equipment.open = false;
        }
        var savedInitials = form.querySelector('[data-calsys-saved-initials]');
        if (savedInitials) {
            savedInitials.textContent = '';
        }
        var initialsLabel = form.querySelector('[data-calsys-room-initials]');
        if (initialsLabel) {
            initialsLabel.hidden = false;
            initialsLabel.querySelector('input').required = true;
        }
        form._calsysAvailabilityRequest = (form._calsysAvailabilityRequest || 0) + 1;
        var availability = form.querySelector('[data-calsys-availability]');
        if (availability) {
            availability.textContent = '';
        }
        var acknowledgement = form.querySelector('[data-calsys-conflict-ack]');
        if (acknowledgement) {
            acknowledgement.hidden = true;
            var checkbox = acknowledgement.querySelector('input');
            checkbox.checked = false;
            checkbox.required = false;
            checkbox.disabled = true;
        }
        form.querySelectorAll('[data-calsys-existing-time]').forEach(function (option) { option.remove(); });
        setValue(form, 'booking_id', '0');
        var roomScope = form.querySelector('[data-calsys-room-scope]');
        if (roomScope) {
            roomScope.hidden = true;
        }
        var deleteForm = widget.querySelector('[data-calsys-delete-room-booking-form]');
        if (deleteForm) {
            deleteForm.reset();
            deleteForm.hidden = true;
            setValue(deleteForm, 'booking_id', '0');
        }
        var saveButton = form.querySelector('[data-calsys-save-room]');
        if (saveButton) {
            saveButton.textContent = form.elements.namedItem('staff_booking')
                ? (labels.confirmRoomBooking || 'Send request')
                : (labels.sendRequest || 'Send request');
        }
        initializeFormControls(form.parentNode);
        var heading = widget.querySelector('.calsys-room-request h2');
        if (heading) {
            heading.textContent = form.elements.namedItem('staff_booking')
                ? (labels.addRoomBooking || 'Add a booking')
                : (labels.requestRoom || 'Request a study room');
        }
        var submit = form.querySelector('button[type="submit"]');
        if (submit) {
            submit.textContent = form.elements.namedItem('staff_booking')
                ? (labels.confirmRoomBooking || 'Send request')
                : (labels.sendRequest || 'Send request');
        }
        return form;
    }

    // Adds and removes custom registration-field rows.
    document.addEventListener('click', function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }
        var chooseImageButton = event.target.closest('[data-calsys-select-event-image]');
        if (chooseImageButton) {
            var imageField = chooseImageButton.closest('[data-calsys-event-image-field]');
            if (!imageField || !window.wp || !window.wp.media) {
                window.alert(labels.mediaLibraryUnavailable || 'The WordPress Media Library is not available on this page.');
                return;
            }
            var eventDialog = chooseImageButton.closest('.calsys-modal');
            try {
                var imageFrame = window.wp.media({
                    title: labels.chooseEventImage || 'Choose event image',
                    button: { text: labels.useEventImage || 'Use this image' },
                    library: { type: 'image' },
                    multiple: false
                });
                imageFrame.on('close', function () {
                    if (eventDialog) {
                        openDialog(eventDialog);
                    }
                });
                imageFrame.on('select', function () {
                    var attachment = imageFrame.state().get('selection').first().toJSON();
                    if (!attachment || !attachment.mime || attachment.mime.indexOf('image/') !== 0) {
                        window.alert(labels.invalidEventImage || 'Please choose an image file.');
                        return;
                    }
                    var imageSize = attachment.sizes && (attachment.sizes.thumbnail || attachment.sizes.medium);
                    updateEventImage(
                        imageField,
                        attachment.id,
                        imageSize ? imageSize.url : attachment.url,
                        attachment.alt || ''
                    );
                });
                if (eventDialog) {
                    closeDialog(eventDialog);
                }
                imageFrame.open();
            } catch (error) {
                if (eventDialog && !eventDialog.open) {
                    openDialog(eventDialog);
                }
                console.error('Unable to open the WordPress Media Library.', error);
                window.alert(labels.mediaLibraryUnavailable || 'The WordPress Media Library is not available on this page.');
            }
            return;
        }
        var removeImageButton = event.target.closest('[data-calsys-remove-event-image]');
        if (removeImageButton) {
            updateEventImage(removeImageButton.closest('[data-calsys-event-image-field]'), 0, '', '');
            return;
        }
        var addFieldButton = event.target.closest('[data-calsys-add-registration-field]');
        if (addFieldButton) {
            var fieldContainer = addFieldButton.parentNode.querySelector('[data-calsys-registration-fields]');
            if (fieldContainer && fieldContainer.querySelectorAll('[data-calsys-registration-field-row]').length < 20) {
                createRegistrationField(fieldContainer, {});
            }
            return;
        }
        var removeFieldButton = event.target.closest('[data-calsys-remove-registration-field]');
        if (removeFieldButton) {
            var fieldRow = removeFieldButton.closest('[data-calsys-registration-field-row]');
            if (fieldRow) {
                fieldRow.remove();
            }
        }
    });

    // Handles calendar dialog opening, editing, date prefill, and reset actions.
    document.addEventListener('click', function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }
        if (event.target.matches('.calsys-modal')) {
            closeDialog(event.target);
            return;
        }
        var button = event.target.closest('[data-calsys-open-registration], [data-calsys-open-event-details], [data-calsys-close-registration], [data-calsys-open-room], [data-calsys-close-room], [data-calsys-add-room], [data-calsys-edit-room], [data-calsys-room-details], [data-calsys-close-room-details], [data-calsys-add-event], [data-calsys-edit-event], [data-calsys-open-event], [data-calsys-close-event], [data-calsys-reset-event], [data-calsys-open-staff], [data-calsys-close-staff], [data-calsys-add-staff], [data-calsys-edit-staff], [data-calsys-reset-staff], [data-calsys-reset-room], [data-calsys-staff-details], [data-calsys-close-staff-details]');
        if (!button) {
            return;
        }

        if (button.hasAttribute('data-calsys-open-registration') || button.hasAttribute('data-calsys-open-event-details')) {
            var registrationId = button.getAttribute('data-calsys-open-registration') || button.getAttribute('data-calsys-open-event-details');
            var registrationScope = button.closest('.calsys-calendar-widget') || document;
            var registrationDialogs = registrationScope.querySelectorAll('.calsys-registration-dialog');
            for (var i = 0; i < registrationDialogs.length; i++) {
                if (registrationDialogs[i].getAttribute('data-calsys-registration-dialog') === registrationId) {
                    var eventActions = registrationDialogs[i].querySelector('[data-calsys-event-details-actions]');
                    if (eventActions) {
                        copyEntryActions(button, eventActions);
                    }
                    openDialog(registrationDialogs[i]);
                    break;
                }
            }
            return;
        }

        if (button.hasAttribute('data-calsys-close-registration')) {
            var registrationDialog = button.closest('.calsys-registration-dialog');
            closeDialog(registrationDialog);
            return;
        }

        var widget = button.closest('.calsys-calendar-widget');
        if (!widget) {
            return;
        }

        if (button.hasAttribute('data-calsys-open-room')) {
            var openRoomForm = resetRoomForm(widget);
            if (openRoomForm) {
                updateRoomAvailability(openRoomForm);
            }
            openRoomDialog(widget);
        } else if (button.hasAttribute('data-calsys-close-room')) {
            closeDialog(widget.querySelector('.calsys-room-dialog'));
        } else if (button.hasAttribute('data-calsys-room-details')) {
            openRoomDetails(widget, button);
        } else if (button.hasAttribute('data-calsys-close-room-details')) {
            closeDialog(widget.querySelector('.calsys-room-details-dialog'));
        } else if (button.hasAttribute('data-calsys-open-staff')) {
            resetStaffForm(widget);
            openStaffDialog(widget);
        } else if (button.hasAttribute('data-calsys-close-staff')) {
            closeDialog(widget.querySelector('.calsys-staff-dialog'));
        } else if (button.hasAttribute('data-calsys-staff-details')) {
            openStaffDetails(widget, button);
        } else if (button.hasAttribute('data-calsys-close-staff-details')) {
            closeDialog(widget.querySelector('.calsys-staff-details-dialog'));
        } else if (button.hasAttribute('data-calsys-open-event')) {
            resetEventForm(widget);
            openEventDialog(widget);
        } else if (button.hasAttribute('data-calsys-close-event')) {
            var eventDialog = widget.querySelector('.calsys-event-dialog');
            closeDialog(eventDialog);
        } else if (button.hasAttribute('data-calsys-add-room')) {
            if (button.dataset.staffBooking !== '1' && button.dataset.date) {
                var maxAdvanceDate = button.dataset.maxAdvanceDate;
                if (maxAdvanceDate && button.dataset.date > maxAdvanceDate) {
                    var message = button.dataset.advanceBookingMessage || 'Please submit your request closer to your desired event date.';
                    showMessageDialog(labels.advanceBookingTitle || 'Booking Policy', message);
                    return;
                }
            }
            var roomForm = resetRoomForm(widget);
            if (roomForm) {
                setValue(roomForm, 'booking_date', button.dataset.date);
                updateRoomAvailability(roomForm);
                openRoomDialog(widget);
            }
        } else if (button.hasAttribute('data-calsys-edit-room')) {
            closeDialog(button.closest('.calsys-room-details-dialog'));
            var editRoomForm = resetRoomForm(widget);
            if (editRoomForm) {
                setValue(editRoomForm, 'booking_id', button.dataset.bookingId);
                setValue(editRoomForm, 'room_id', button.dataset.roomId);
                setValue(editRoomForm, 'booking_date', button.dataset.date);
                setValue(editRoomForm, 'starts_at', button.dataset.start);
                setValue(editRoomForm, 'ends_at', button.dataset.end);
                setValue(editRoomForm, 'title', button.dataset.title);
                var programToggle = editRoomForm.querySelector('[data-calsys-toggle-program]');
                if (programToggle) {
                    programToggle.checked = !!button.dataset.programTitle;
                    setValue(editRoomForm, 'public_program_title', button.dataset.programTitle || '');
                    setValue(editRoomForm, 'public_program_description', button.dataset.programDescription || '');
                    var programSection = programToggle.closest('details');
                    programSection.open = programToggle.checked;
                }
                var roomScope = editRoomForm.querySelector('[data-calsys-room-scope]');
                if (roomScope) {
                    roomScope.hidden = !button.dataset.recurrenceGroup;
                    if (button.dataset.recurrenceGroup) {
                        setValue(editRoomForm, 'room_scope', 'all');
                    }
                }
                initializeFormControls(editRoomForm.parentNode);
                var roomInitialsLabel = editRoomForm.querySelector('[data-calsys-room-initials]');
                if (roomInitialsLabel) {
                    roomInitialsLabel.hidden = true;
                    roomInitialsLabel.querySelector('input').required = false;
                }
                var roomSavedInitials = editRoomForm.querySelector('[data-calsys-saved-initials]');
                if (roomSavedInitials && button.dataset.staffInitials) {
                    roomSavedInitials.textContent = (labels.roomBookedBy || 'Booked or approved by: %s').replace('%s', button.dataset.staffInitials);
                }
                setEquipment(editRoomForm, button.dataset.equipment);
                updateRoomAvailability(editRoomForm);
                var roomHeading = widget.querySelector('.calsys-room-request h2');
                if (roomHeading) {
                    roomHeading.textContent = labels.editRoomBooking || 'Edit room booking';
                }
                var roomSubmit = editRoomForm.querySelector('button[type="submit"]');
                if (roomSubmit) {
                    roomSubmit.textContent = labels.saveChanges || 'Save changes';
                }
                var roomDeleteForm = widget.querySelector('[data-calsys-delete-room-booking-form]');
                if (roomDeleteForm) {
                    roomDeleteForm.hidden = false;
                    setValue(roomDeleteForm, 'booking_id', button.dataset.bookingId);
                    var cancellationMessage = roomDeleteForm.querySelector('[data-calsys-room-cancellation-message]');
                    if (cancellationMessage) {
                        cancellationMessage.hidden = button.dataset.sourceType === 'staff' || !button.dataset.email;
                    }
                }
                openRoomDialog(widget);
            }
        } else if (button.hasAttribute('data-calsys-add-event')) {
            var eventForm = resetEventForm(widget);
            if (eventForm) {
                setValue(eventForm, 'starts_at', button.dataset.date + 'T10:00');
                setValue(eventForm, 'ends_at', button.dataset.date + 'T11:00');
                openEventDialog(widget);
            }
        } else if (button.hasAttribute('data-calsys-edit-event')) {
            closeDialog(button.closest('.calsys-registration-dialog'));
            var editEventForm = resetEventForm(widget);
            if (editEventForm) {
                setValue(editEventForm, 'event_id', button.dataset.eventId);
                var facebookSchedule = editEventForm.querySelector('[name="facebook_schedule"]');
                if (facebookSchedule) {
                    facebookSchedule.checked = button.dataset.facebookDays !== undefined && button.dataset.facebookDays !== '';
                    setValue(editEventForm, 'facebook_days_before', facebookSchedule.checked ? button.dataset.facebookDays : '7');
                    editEventForm.querySelector('[data-calsys-facebook-status]').textContent = button.dataset.facebookStatus || '';
                }
                if (button.dataset.recurrenceGroup) {
                    editEventForm.dataset.calsysEditingRecurrence = '1';
                }
                setValue(editEventForm, 'series_id', button.dataset.seriesId || '0');
                var registerRecurrences = editEventForm.querySelector('[name="register_all_recurrences"]');
                if (registerRecurrences) {
                    registerRecurrences.checked = button.dataset.registerAllRecurrences === '1';
                }
                var seriesScope = editEventForm.querySelector('[data-calsys-series-scope]');
                if (seriesScope) {
                    seriesScope.hidden = !button.dataset.recurrenceGroup;
                    if (button.dataset.recurrenceGroup) {
                        setValue(editEventForm, 'event_scope', 'all');
                    }
                }
                var eventDeleteForm = widget.querySelector('[data-calsys-delete-event-form]');
                if (eventDeleteForm) {
                    eventDeleteForm.hidden = false;
                    setValue(eventDeleteForm, 'event_id', button.dataset.eventId);
                }
                var eventSaveButton = editEventForm.querySelector('[data-calsys-save-event]');
                if (eventSaveButton) {
                    eventSaveButton.textContent = labels.saveChanges || 'Save changes';
                }
                setValue(editEventForm, 'title', button.dataset.title);
                var savedInitials = editEventForm.querySelector('[data-calsys-saved-initials]');
                if (savedInitials && button.dataset.staffInitials) {
                    savedInitials.textContent = (labels.lastSavedBy || 'Last saved by: %s').replace('%s', button.dataset.staffInitials);
                }
                setEquipment(editEventForm, button.dataset.equipment);
                setValue(editEventForm, 'description', button.dataset.description);
                updateEventImage(editEventForm.querySelector('[data-calsys-event-image-field="cover"]'), button.dataset.imageId, button.dataset.imageUrl, button.dataset.imageAlt);
                updateEventImage(editEventForm.querySelector('[data-calsys-event-image-field="flyer"]'), button.dataset.flyerId, button.dataset.flyerUrl, button.dataset.flyerAlt);
                setValue(editEventForm, 'starts_at', button.dataset.start);
                setValue(editEventForm, 'ends_at', button.dataset.end);
                setValue(editEventForm, 'capacity', button.dataset.capacity);
                var showRegistrationCounts = editEventForm.querySelector('[name="show_registration_counts"]');
                if (showRegistrationCounts) {
                    showRegistrationCounts.checked = button.dataset.showRegistrationCounts === '1';
                }
                var showRegistrationCapacity = editEventForm.querySelector('[name="show_registration_capacity"]');
                if (showRegistrationCapacity) {
                    showRegistrationCapacity.checked = button.dataset.showRegistrationCapacity === '1';
                }
                setValue(editEventForm, 'status', button.dataset.status);
                setValue(editEventForm, 'category', button.dataset.category);
                var registrationToggle = editEventForm.querySelector('[data-calsys-toggle-registration]');
                if (registrationToggle) {
                    registrationToggle.checked = button.dataset.registrationEnabled === '1';
                }
                var registrationRecipients = editEventForm.querySelector('[name="registration_recipients"]');
                if (registrationRecipients) {
                    try {
                        var eventRecipients = JSON.parse(button.dataset.registrationRecipients || '[]');
                        registrationRecipients.value = Array.isArray(eventRecipients) ? eventRecipients.join('\n') : '';
                    } catch (error) {
                        console.error('Unable to load event registration recipients.', error);
                    }
                }
                var fieldsContainer = editEventForm.querySelector('[data-calsys-registration-fields]');
                if (fieldsContainer) {
                    try {
                        var eventFields = JSON.parse(button.dataset.registrationFields || '[]');
                        if (!Array.isArray(eventFields)) {
                            throw new Error('Registration fields must be an array.');
                        }
                        eventFields.forEach(function (field) {
                            createRegistrationField(fieldsContainer, field);
                        });
                    } catch (error) {
                        console.error('Unable to load event registration fields.', error);
                    }
                }
                var eventRoomToggle = editEventForm.querySelector('[data-calsys-toggle-room]');
                if (eventRoomToggle) {
                    eventRoomToggle.checked = !!button.dataset.roomId && button.dataset.roomId !== '0';
                }
                setValue(editEventForm, 'room_id', button.dataset.roomId);
                setValue(editEventForm, 'room_buffer_minutes', button.dataset.roomBufferMinutes || '0');
                var addToStaff = editEventForm.elements.namedItem('add_to_staff_calendar');
                if (addToStaff) {
                    addToStaff.checked = false;
                }
                var createRoom = editEventForm.elements.namedItem('create_room_booking');
                if (createRoom) {
                    createRoom.checked = false;
                }
                initializeFormControls(editEventForm.parentNode);
                var recurrenceRow = widget.querySelector('[data-calsys-recurrence-toggle-row]');
                if (recurrenceRow) {
                    recurrenceRow.hidden = true;
                }
                var eventHeading = widget.querySelector('.calsys-event-editor h2');
                if (eventHeading) {
                    eventHeading.textContent = labels.editEvent || 'Edit event';
                }
                openEventDialog(widget);
            }
        } else if (button.hasAttribute('data-calsys-add-staff')) {
            var staffForm = resetStaffForm(widget);
            if (staffForm) {
                setValue(staffForm, 'starts_at', button.dataset.date + 'T09:00');
                setValue(staffForm, 'ends_at', button.dataset.date + 'T17:00');
                openStaffDialog(widget);
            }
        } else if (button.hasAttribute('data-calsys-edit-staff')) {
            var editStaffForm = resetStaffForm(widget);
            if (editStaffForm) {
                setValue(editStaffForm, 'entry_id', button.dataset.entryId);
                var staffScope = editStaffForm.querySelector('[data-calsys-staff-scope]');
                if (staffScope) {
                    staffScope.hidden = !button.dataset.recurrenceGroup;
                    if (button.dataset.recurrenceGroup) {
                        setValue(editStaffForm, 'staff_scope', 'all');
                    }
                }
                var staffDeleteForm = widget.querySelector('[data-calsys-delete-staff-form]');
                if (staffDeleteForm) {
                    staffDeleteForm.hidden = false;
                    setValue(staffDeleteForm, 'entry_id', button.dataset.entryId);
                }
                var staffSaveButton = editStaffForm.querySelector('[data-calsys-save-staff]');
                if (staffSaveButton) {
                    staffSaveButton.textContent = labels.saveChanges || 'Save changes';
                }
                setValue(editStaffForm, 'title', button.dataset.title);
                setValue(editStaffForm, 'notes', button.dataset.notes);
                var staffSavedInitials = editStaffForm.querySelector('[data-calsys-saved-initials]');
                if (staffSavedInitials && button.dataset.staffInitials) {
                    staffSavedInitials.textContent = (labels.lastSavedBy || 'Last saved by: %s').replace('%s', button.dataset.staffInitials);
                }
                setValue(editStaffForm, 'entry_type', button.dataset.entryType);
                setValue(editStaffForm, 'starts_at', button.dataset.start);
                setValue(editStaffForm, 'ends_at', button.dataset.end);
                var staffRoomToggle = editStaffForm.querySelector('[data-calsys-toggle-room]');
                if (staffRoomToggle) {
                    staffRoomToggle.checked = !!button.dataset.roomId && button.dataset.roomId !== '0';
                }
                setValue(editStaffForm, 'room_id', button.dataset.roomId);
                initializeFormControls(editStaffForm.parentNode);
                var allDay = editStaffForm.elements.namedItem('all_day');
                if (allDay) {
                    allDay.checked = button.dataset.allDay === '1';
                }
                var staffHeading = widget.querySelector('.calsys-staff-editor h2');
                if (staffHeading) {
                    staffHeading.textContent = labels.editStaffTime || 'Edit staff time';
                }
                closeDialog(button.closest('.calsys-staff-details-dialog'));
                openStaffDialog(widget);
            }
        } else if (button.hasAttribute('data-calsys-reset-event')) {
            resetEventForm(widget);
        } else if (button.hasAttribute('data-calsys-reset-staff')) {
            resetStaffForm(widget);
        } else if (button.hasAttribute('data-calsys-reset-room')) {
            resetRoomForm(widget);
        }
    }, true);

    // Updates conditional form controls after a user changes a setting.
    document.addEventListener('change', function (event) {
        if (event.target instanceof HTMLInputElement && event.target.matches('[data-calsys-select-series-events]')) {
            event.target.closest('.calsys-series-selection').querySelectorAll('input[name="series_events[]"]').forEach(function (choice) {
                choice.checked = event.target.checked;
            });
        } else if (event.target instanceof HTMLInputElement && event.target.matches('input[name="series_events[]"]')) {
            var selection = event.target.closest('.calsys-series-selection');
            var selectAll = selection.querySelector('[data-calsys-select-series-events]');
            var choices = selection.querySelectorAll('input[name="series_events[]"]');
            var checkedChoices = selection.querySelectorAll('input[name="series_events[]"]:checked');
            selectAll.checked = checkedChoices.length === choices.length;
            selectAll.indeterminate = checkedChoices.length > 0 && checkedChoices.length < choices.length;
        }
        if (event.target instanceof Element &&
            event.target.matches('.calsys-category-filter input[name="calsys_category[]"], .calsys-category-filter input[name="calsys_staff_type[]"], .calsys-category-filter input[name="calsys_room[]"], .calsys-category-filter input[name="calsys_recurring"], .calsys-category-filter input[name="calsys_series"]')) {
            var categoryFilter = event.target.closest('[data-calsys-auto-submit]');
            if (categoryFilter) {
                categoryFilter.requestSubmit();
            }
        }
        if (event.target instanceof Element) {
            var fieldType = event.target.closest('[data-calsys-registration-field-type]');
            if (fieldType) {
                updateRegistrationFieldOptions(fieldType.closest('[data-calsys-registration-field-row]'));
            }
        }
        if (event.target instanceof Element && event.target.closest('.calsys-action-form, .calsys-admin-form')) {
            updateFormControls(event.target.closest('.calsys-action-form, .calsys-admin-form'));
        }
        if (event.target instanceof Element && event.target.matches('[name="booking_date"], [name="room_id"], [name="starts_at"], [name="ends_at"], [name="public_event"], [name="recurring"], [name="room_scope"], [name="room_buffer_minutes"]')) {
            var roomForm = event.target.closest('[data-calsys-room-availability]');
            if (roomForm) {
                updateRoomAvailability(roomForm);
            }
        }
    });

    // Confirms destructive calendar actions before allowing their forms to submit.
    document.addEventListener('invalid', function (event) {
        if (!(event.target instanceof Element) || !event.target.closest('.calsys-event-form, .calsys-room-request form')) {
            return;
        }
        for (var parent = event.target.parentElement; parent; parent = parent.parentElement) {
            if (parent.tagName === 'DETAILS') {
                parent.open = true;
            }
            if (parent.matches('.calsys-event-form, .calsys-room-request form')) {
                break;
            }
        }
    }, true);

    function checkCalendarRoomConflict(form) {
        var room = form.elements.namedItem('room_id');
        var createRoom = form.elements.namedItem('create_room_booking');
        if (!room || !room.value || (createRoom && !createRoom.checked)) {
            return Promise.resolve(false);
        }
        var startDate = form.elements.namedItem('starts_at_date');
        var startTime = form.elements.namedItem('starts_at_time');
        var endDate = form.elements.namedItem('ends_at_date');
        var endTime = form.elements.namedItem('ends_at_time');
        if (!startDate || !startTime || !endDate || !endTime) {
            return Promise.reject(new Error('Calendar form is missing its schedule fields.'));
        }
        var allDay = form.elements.namedItem('all_day');
        var startsAt = startDate.value + 'T' + (allDay && allDay.checked ? '00:00' : startTime.value);
        var endsAt = endDate.value + 'T' + (allDay && allDay.checked ? '23:59' : endTime.value);
        var eventId = form.elements.namedItem('event_id');
        var entryId = form.elements.namedItem('entry_id');
        var sourceType = eventId ? 'event' : 'staff';
        var sourceId = eventId ? eventId.value : (entryId ? entryId.value : '0');
        var params = new URLSearchParams({
            action: 'calsys_calendar_room_conflict',
            nonce: form.dataset.conflictNonce,
            room_id: room.value,
            starts_at: startsAt,
            ends_at: endsAt,
            source_type: sourceType,
            source_id: sourceId
        });
        var roomBuffer = form.elements.namedItem('room_buffer_minutes');
        if (sourceType === 'event' && roomBuffer) {
            params.set('room_buffer_minutes', roomBuffer.value);
        }
        return fetch(form.dataset.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
            body: params.toString()
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Room availability request failed.');
            }
            return response.json();
        }).then(function (result) {
            if (!result.success || !result.data || typeof result.data.conflict !== 'boolean') {
                throw new Error('Invalid room availability response.');
            }
            return result.data.conflict;
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if (form.matches('[data-calsys-calendar-room-conflict]')) {
            if (form._calsysCalendarConflictApproved) {
                delete form._calsysCalendarConflictApproved;
                return;
            }
            if (form._calsysCalendarConflictPending) {
                event.preventDefault();
                return;
            }
            var room = form.elements.namedItem('room_id');
            if (room && room.value) {
                event.preventDefault();
                form._calsysCalendarConflictPending = true;
                var submitter = event.submitter;
                var submitButton = submitter && submitter.form === form ? submitter : null;
                var wasDisabled = submitButton ? submitButton.disabled : false;
                if (submitButton) {
                    submitButton.disabled = true;
                }
                checkCalendarRoomConflict(form).then(function (conflict) {
                    form._calsysCalendarConflictPending = false;
                    if (submitButton) {
                        submitButton.disabled = wasDisabled;
                    }
                    if (conflict) {
                        window.alert(form.dataset.conflictMessage);
                        var roomDetails = room.closest('details');
                        if (roomDetails) {
                            roomDetails.open = true;
                        }
                        room.focus();
                        return;
                    }
                    form._calsysCalendarConflictApproved = true;
                    if (submitter && submitter.form === form) {
                        form.requestSubmit(submitter);
                    } else {
                        form.requestSubmit();
                    }
                }).catch(function (error) {
                    form._calsysCalendarConflictPending = false;
                    if (submitButton) {
                        submitButton.disabled = wasDisabled;
                    }
                    window.alert(form.dataset.conflictError);
                    console.error('Unable to check calendar room availability.', error);
                });
                return;
            }
        }
        if (form.matches('[data-calsys-delete-event-form]')) {
            if (!window.confirm(labels.confirmDeleteEvent || 'Delete this event and its registrations? Separate room bookings and staff entries will remain. This cannot be undone.')) {
                event.preventDefault();
            }
        } else if (form.matches('[data-calsys-delete-staff-form]')) {
            if (!window.confirm(labels.confirmDeleteStaffEntry || 'Delete this staff entry and its linked room reservation?')) {
                event.preventDefault();
            }
        } else if (form.matches('[data-calsys-delete-room-booking-form]')) {
            if (!window.confirm(labels.confirmDeleteRoomBooking || 'Delete this room booking?')) {
                event.preventDefault();
            }
        }
    });

    document.addEventListener('formdata', function (event) {
        var selectAllSeries = event.target.querySelector('[data-calsys-select-series-events]');
        if (selectAllSeries && selectAllSeries.checked) {
            event.formData.delete('series_events[]');
        }
    }, true);

    // Initializes forms rendered after the script was loaded.
    document.addEventListener('DOMContentLoaded', function () {
        initializeFormControls(document);
        document.querySelectorAll('[data-calsys-room-availability]').forEach(updateRoomAvailability);
    });
    initializeFormControls(document);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', showResultNotice);
    } else {
        showResultNotice();
    }
})();
