<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_admin_redirect($page, $notice, $extra_args = array()) {
    wp_safe_redirect(add_query_arg(
        array_merge(array('page' => $page, 'calsys_notice' => $notice), $extra_args),
        admin_url('admin.php')
    ));
    exit;
}

function calsys_action_redirect($frontend, $page, $notice, $skipped = 0) {
    $extra_args = $skipped ? array('calsys_skipped' => absint($skipped)) : array();
    if ($frontend) {
        if ($page === 'calsys-events' && $notice === 'saved' && current_user_can('manage_calendar_system')) {
            $destination = wp_validate_redirect(wp_get_referer(), home_url('/'));
            if (set_transient('calsys_saved_event_' . get_current_user_id(), true, 60)) {
                wp_safe_redirect(preg_replace('/[?#].*$/', '', $destination));
                exit;
            }
            error_log('CommonCalendar: unable to store event save confirmation.');
        }
        calsys_frontend_redirect($notice, $extra_args);
    }
    calsys_admin_redirect($page, $notice, $extra_args);
}

function calsys_frontend_redirect($notice, $extra_args = array()) {
    $referer = wp_get_referer();
    $destination = wp_validate_redirect($referer, home_url('/'));
    wp_safe_redirect(add_query_arg(array_merge(array('calsys_notice' => $notice), $extra_args), $destination));
    exit;
}

/** Wraps an escaped result in a notice that can be enhanced into a popup. */
function calsys_result_notice($content, $popup) {
    $attributes = $popup ? ' data-calsys-result-notice data-calsys-notice-title="' .
        esc_attr__('Calendar message', 'community-calendar-study-rooms') . '" data-calsys-notice-close="' .
        esc_attr__('Close', 'community-calendar-study-rooms') . '"' : '';
    return '<div class="calsys-notice" role="status"' . $attributes . '>' . $content . '</div>';
}

function calsys_public_notice($popup = false) {
    $key = sanitize_key(wp_unslash($_GET['calsys_notice'] ?? ''));
    if ($key === '' && current_user_can('manage_calendar_system')) {
        $saved_key = 'calsys_saved_event_' . get_current_user_id();
        if (get_transient($saved_key)) {
            delete_transient($saved_key);
            $key = 'saved';
        }
    }
    $settings = calsys_get_settings();
    $registration_settings = $settings['event_registration'];
    $room_requests_settings = $settings['room_requests'];
    $messages = array(
        'registration_complete' => $registration_settings['confirmation_message'],
        'registration_email_failed' => __('Your registration is complete, but we could not send your confirmation email. Please contact staff.', 'community-calendar-study-rooms'),
        'registration_results_unavailable' => __('Some registrations may have been saved, but their results could not be displayed. Please contact staff before trying again.', 'community-calendar-study-rooms'),
        'event_deleted' => __('Event deleted.', 'community-calendar-study-rooms'),
        'event_deleted_email_failed' => __('The event was deleted, but one or more cancellation emails failed. Check the site error log.', 'community-calendar-study-rooms'),
        'staff_event_deleted' => __('Staff calendar entry deleted.', 'community-calendar-study-rooms'),
        'room_booking_deleted' => __('Room booking deleted.', 'community-calendar-study-rooms'),
        'room_cancel_email_failed' => __('The room booking was cancelled, but the requester email failed. Check the site error log.', 'community-calendar-study-rooms'),
        'room_status_email_failed' => __('The room request was updated, but the requester email failed. Check the site error log.', 'community-calendar-study-rooms'),
        'registration_disabled' => $registration_settings['disabled_message'],
        'registration_closed' => $registration_settings['closed_message'],
        'already_registered' => __('That email address is already registered or on the waitlist for this event.', 'community-calendar-study-rooms'),
        'waitlist_joined' => __('You have joined the waitlist. We will email you if a place becomes available.', 'community-calendar-study-rooms'),
        'waitlist_joined_email_failed' => __('You joined the waitlist, but we could not send your confirmation email. Please contact staff.', 'community-calendar-study-rooms'),
        'saved_waitlist_error' => __('The event was saved, but its waitlist could not be updated. Check the site error log.', 'community-calendar-study-rooms'),
        'saved_waitlist_email_failed' => __('The event was saved and waitlist places were assigned, but one or more notification emails failed. Check the site error log.', 'community-calendar-study-rooms'),
        'saved_equipment_email_failed' => __('Your request was saved, but an equipment notification could not be sent. Please contact staff.', 'community-calendar-study-rooms'),
        'room_outside_hours_equipment_email_failed' => __('The room booking was saved outside opening hours, but an equipment notification failed. Please contact staff.', 'community-calendar-study-rooms'),
        'event_full' => $registration_settings['full_message'],
        'invalid_registration' => __('Please check the registration details and try again.', 'community-calendar-study-rooms'),
        'room_request_sent' => $room_requests_settings['submitted_message'],
        'room_already_booked' => $room_requests_settings['already_booked_message'],
        'room_booking_saved' => __('The room booking has been added to the calendar.', 'community-calendar-study-rooms'),
        'room_conflict' => __('That room and time are already requested or booked. Please choose another time.', 'community-calendar-study-rooms'),
        'room_series_conflicts' => '',
        'room_series_saved' => __('Recurring room bookings saved.', 'community-calendar-study-rooms'),
        'room_series_all_conflicts' => __('No bookings were changed because all selected times conflict with existing bookings.', 'community-calendar-study-rooms'),
        'room_series_transaction_required' => __('Recurring room bookings require InnoDB database tables. Contact the site administrator.', 'community-calendar-study-rooms'),
        'room_series_email_failed' => __('Bookings were saved, but an equipment notification failed. Check the site error log.', 'community-calendar-study-rooms'),
        'advance_booking_limit' => __('You cannot book more than the maximum advance period allows. Please choose an earlier date.', 'community-calendar-study-rooms'),
        'outside_hours' => __('The requested time is outside opening hours or on a closed day.', 'community-calendar-study-rooms'),
        'duration_limit' => __('That request exceeds the maximum room booking duration. Please choose a shorter time.', 'community-calendar-study-rooms'),
        'room_booking_saved_outside_hours' => __('Staff booking confirmed, but it is outside opening hours.', 'community-calendar-study-rooms'),
        'invalid_room' => __('The selected room is not available. Please choose another room.', 'community-calendar-study-rooms'),
        'invalid_name' => __('Please enter a valid name (1-200 characters).', 'community-calendar-study-rooms'),
        'invalid_email' => __('Please enter a valid email address.', 'community-calendar-study-rooms'),
        'invalid_format' => __('Please check the date and time format and try again.', 'community-calendar-study-rooms'),
        'invalid_date' => __('Please enter a valid date in the future.', 'community-calendar-study-rooms'),
        'invalid_time' => __('Please enter valid start and end times.', 'community-calendar-study-rooms'),
        'past_time' => __('Please choose a time in the future.', 'community-calendar-study-rooms'),
        'date_too_far' => __('The requested date is too far in the future. Please choose an earlier date.', 'community-calendar-study-rooms'),
        'insufficient_notice' => __('The booking requires more advance notice. Please choose a later date or time.', 'community-calendar-study-rooms'),
        'invalid_time_increment' => __('The times must align with the required time increments. Please adjust your times.', 'community-calendar-study-rooms'),
        'room_buffer_day' => __('Setup and cleanup time must stay within the selected day.', 'community-calendar-study-rooms'),
        'transaction_failed' => __('A system error occurred while processing your booking. Please try again.', 'community-calendar-study-rooms'),
        'room_lock_failed' => __('The room is not available for booking. Please try again or choose another room.', 'community-calendar-study-rooms'),
        'conflict_check_failed' => __('A system error occurred while checking availability. Please try again.', 'community-calendar-study-rooms'),
        'invalid_room_request' => __('Please check the room request details and try again.', 'community-calendar-study-rooms'),
        'equipment_conflict' => __('An equipment item is no longer accepting new requests. Remove that item or contact staff.', 'community-calendar-study-rooms'),
        'equipment_disabled' => __('Equipment requests are disabled for room bookings. Please reload the form and try again.', 'community-calendar-study-rooms'),
        'invalid' => __('Please check the submitted information and try again.', 'community-calendar-study-rooms'),
        'saved' => __('Event saved.', 'community-calendar-study-rooms'),
        'saved_room_conflicts' => '',
        'staff_event_saved' => __('Staff calendar entry saved.', 'community-calendar-study-rooms'),
        'staff_entries_saved' => __('Staff calendar entries saved.', 'community-calendar-study-rooms'),
        'staff_recurring_double_bookings' => __('Double bookings were found, please review the calendar', 'community-calendar-study-rooms'),
        'staff_series_transaction_required' => __('Editing multiple staff entries requires InnoDB database tables. Contact the site administrator.', 'community-calendar-study-rooms'),
        'staff_event_saved_room_conflicts' => '',
        'approved' => __('Room request approved.', 'community-calendar-study-rooms'),
        'denied' => __('Room request denied.', 'community-calendar-study-rooms'),
    );
    if (!isset($messages[$key])) {
        if ($key === 'registration_results') {
            $token = isset($_GET['calsys_registration_result']) && is_string($_GET['calsys_registration_result']) ? wp_unslash($_GET['calsys_registration_result']) : '';
            $results = preg_match('/^[a-f0-9-]{36}$/i', $token) ? get_transient('calsys_registration_result_' . $token) : false;
            if (!is_array($results)) {
                return calsys_result_notice(esc_html__('Registration results are unavailable or have expired. Please contact staff before trying again.', 'community-calendar-study-rooms'), $popup);
            }
            $statuses = array(
                'registration_complete' => __('Registered', 'community-calendar-study-rooms'),
                'registration_email_failed' => __('Registered; confirmation email failed. Please contact staff.', 'community-calendar-study-rooms'),
                'waitlist_joined' => __('Joined waitlist', 'community-calendar-study-rooms'),
                'waitlist_joined_email_failed' => __('Joined waitlist; email failed', 'community-calendar-study-rooms'),
                'event_full' => __('Full; not registered', 'community-calendar-study-rooms'),
                'already_registered' => __('Already registered or waitlisted', 'community-calendar-study-rooms'),
                'registration_disabled' => __('Registration disabled', 'community-calendar-study-rooms'),
                'registration_closed' => __('Registration closed', 'community-calendar-study-rooms'),
                'invalid_registration' => __('Not registered; event unavailable or questions changed', 'community-calendar-study-rooms'),
            );
            $html = '<p>' . esc_html__('Registration results:', 'community-calendar-study-rooms') . '</p><ul>';
            foreach ($results as $result) {
                $title = $result['title'] !== '' ? $result['title'] : sprintf(__('Event #%d', 'community-calendar-study-rooms'), $result['id']);
                if ($result['starts_at'] !== '') {
                    $title .= ' — ' . mysql2date(get_option('date_format') . ' g:i A', $result['starts_at']);
                }
                $html .= '<li>' . esc_html($title) . ': ' . esc_html($statuses[$result['status']] ?? $statuses['invalid_registration']) . '</li>';
            }
            return calsys_result_notice($html . '</ul>', $popup);
        }
        return '';
    }
    $message = $messages[$key];
    if ($key === 'saved_room_conflicts') {
        $skipped = absint($_GET['calsys_skipped'] ?? 0);
        $message = sprintf(_n('Event saved. Room reservation was skipped for %d conflicting occurrence.', 'Event saved. Room reservations were skipped for %d conflicting occurrences.', $skipped, 'community-calendar-study-rooms'), $skipped);
    } elseif ($key === 'saved_equipment_email_failed' && !empty($_GET['calsys_skipped'])) {
        $skipped = absint($_GET['calsys_skipped']);
        $message .= ' ' . sprintf(_n('Room reservation was skipped for %d conflicting occurrence.', 'Room reservations were skipped for %d conflicting occurrences.', $skipped, 'community-calendar-study-rooms'), $skipped);
    } elseif ($key === 'staff_event_saved_room_conflicts') {
        $skipped = absint($_GET['calsys_skipped'] ?? 0);
        $message = sprintf(_n('Staff entry saved. Room reservation was skipped for %d conflicting day.', 'Staff entry saved. Room reservations were skipped for %d conflicting days.', $skipped, 'community-calendar-study-rooms'), $skipped);
    } elseif ($key === 'room_series_conflicts' || ($key === 'room_series_email_failed' && !empty($_GET['calsys_skipped']))) {
        $skipped = absint($_GET['calsys_skipped'] ?? 0);
        $message .= ' ' . sprintf(_n('Bookings saved; %d conflicting occurrence was skipped.', 'Bookings saved; %d conflicting occurrences were skipped.', $skipped, 'community-calendar-study-rooms'), $skipped);
    }
    if (in_array($key, array('room_series_conflicts', 'room_series_all_conflicts', 'room_series_email_failed'), true)) {
        $message .= ' ' . calsys_room_series_notice_details();
    }
    if (in_array($key, array('room_series_saved', 'room_series_conflicts', 'room_series_email_failed'), true) && !empty($_GET['calsys_outside_hours'])) {
        $count = absint($_GET['calsys_outside_hours']);
        $message .= ' ' . sprintf(_n('%d saved booking is outside opening hours.', '%d saved bookings are outside opening hours.', $count, 'community-calendar-study-rooms'), $count);
    }
    return calsys_result_notice(esc_html($message), $popup);
}

/** Renders a short privacy disclosure with a link to the site's policy when set. */
function calsys_privacy_note($message) {
    $html = esc_html($message);
    $policy_url = get_privacy_policy_url();
    if ($policy_url) {
        $html .= ' ' . sprintf(
            '<a href="%s">%s</a>',
            esc_url($policy_url),
            esc_html__('Read our privacy policy.', 'community-calendar-study-rooms')
        );
    }
    return '<p class="calsys-privacy-note">' . $html . '</p>';
}

/** Parses the requested calendar month and falls back to the configured default. */
function calsys_calendar_month() {
    $month = sanitize_text_field(wp_unslash($_GET['calsys_month'] ?? ''));
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        $month = current_time('Y-m');
        if (calsys_get_settings()['calendar_display']['initial_month'] === 'next') {
            $month = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01', wp_timezone())
                ->modify('+1 month')->format('Y-m');
        }
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01', wp_timezone());
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m') !== $month) {
        return DateTimeImmutable::createFromFormat('!Y-m-d', current_time('Y-m') . '-01', wp_timezone());
    }
    return $date;
}

/** Selects the public calendar view and its reference date. */
function calsys_calendar_view_state($month) {
    $view = isset($_GET['calsys_view']) && is_string($_GET['calsys_view']) ? sanitize_key(wp_unslash($_GET['calsys_view'])) : 'month';
    if (!in_array($view, array('day', 'week', 'month'), true)) {
        $view = 'month';
    }
    $raw_date = isset($_GET['calsys_date']) && is_string($_GET['calsys_date']) ? wp_unslash($_GET['calsys_date']) : '';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw_date, wp_timezone());
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d') !== $raw_date) {
        $date = $month;
        if ($month->format('Y-m') === current_time('Y-m')) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', current_time('Y-m-d'), wp_timezone());
        }
    }
    if ($view === 'day' && !empty(calsys_get_settings()['calendar_display']['hide_sundays']) && $date->format('w') === '0') {
        $date = $date->modify('+1 day');
    }
    return array($view, $date);
}

/** Returns the inclusive start and exclusive end of a calendar view. */
function calsys_calendar_range($month, $view, $date) {
    $start = ($view === 'month' ? $month : $date)->setTime(0, 0, 0);
    if ($view !== 'day') {
        $offset = ((int) $start->format('w') - calsys_week_start_day() + 7) % 7;
        $start = $start->modify('-' . $offset . ' days');
    }
    $days = $view === 'day' ? 1 : ($view === 'week' ? 7 : 42);
    return array($start, $start->modify('+' . $days . ' days'));
}

/** Preserves unrelated query parameters when a GET filter form is submitted. */
function calsys_calendar_hidden_query_fields($values, $prefix = '') {
    $html = '';
    foreach ($values as $key => $value) {
        $name = $prefix === '' ? (string) $key : $prefix . '[' . $key . ']';
        if (is_array($value)) {
            $html .= calsys_calendar_hidden_query_fields($value, $name);
        } elseif (is_scalar($value)) {
            $html .= '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr((string) $value) . '">';
        }
    }
    return $html;
}

function calsys_calendar_view_switcher($view, $selected_date, $calendar_url) {
    ob_start();
    ?>
    <nav class="calsys-view-switcher" aria-label="<?php esc_attr_e('Calendar view', 'community-calendar-study-rooms'); ?>">
        <div class="calsys-view-options">
        <?php foreach (array('day' => __('Day', 'community-calendar-study-rooms'), 'week' => __('Week', 'community-calendar-study-rooms'), 'month' => __('Month', 'community-calendar-study-rooms')) as $view_key => $view_label) : ?>
            <a href="<?php echo esc_url(add_query_arg(array('calsys_view' => $view_key, 'calsys_date' => $selected_date->format('Y-m-d'), 'calsys_month' => $selected_date->format('Y-m')), $calendar_url)); ?>"<?php if ($view === $view_key) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html($view_label); ?></a>
        <?php endforeach; ?>
        </div>
    </nav>
    <?php
    return ob_get_clean();
}

function calsys_calendar_toolbar($month, $calendar_type, $view, $access_action, $has_active_rooms, $show_print = true) {
    ob_start();
    ?>
    <nav class="calsys-calendar-toolbar" aria-label="<?php esc_attr_e('Calendar tools', 'community-calendar-study-rooms'); ?>">
        <?php if ($show_print) : ?>
            <button type="button" data-calsys-print="calendar">
                <?php echo calsys_calendar_icon('print'); ?>
                <span><?php esc_html_e('Print calendar', 'community-calendar-study-rooms'); ?></span>
            </button>
            <?php if ($view !== 'day' && in_array($calendar_type, array('events', 'combined'), true)) : ?>
                <button type="button" data-calsys-print="events">
                    <?php echo calsys_calendar_icon('newsletter'); ?>
                    <span><?php esc_html_e('Print events list', 'community-calendar-study-rooms'); ?></span>
                </button>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (is_user_logged_in() && current_user_can('manage_calendar_system')) : ?>
            <a href="<?php echo esc_url(add_query_arg(array('page' => 'calsys-event-calendar', 'calsys_month' => $month->format('Y-m')), admin_url('admin.php'))); ?>"><?php esc_html_e('Event calendar', 'community-calendar-study-rooms'); ?></a>
            <a href="<?php echo esc_url(add_query_arg(array('page' => 'calsys-rooms', 'calsys_month' => $month->format('Y-m')), admin_url('admin.php'))); ?>"><?php esc_html_e('Room calendar', 'community-calendar-study-rooms'); ?></a>
            <a href="<?php echo esc_url(add_query_arg(array('page' => 'calsys-staff-calendar', 'calsys_month' => $month->format('Y-m')), admin_url('admin.php'))); ?>"><?php esc_html_e('Staff calendar', 'community-calendar-study-rooms'); ?></a>
        <?php endif; ?>
        <?php if (!current_user_can('manage_calendar_system') && $has_active_rooms && in_array($access_action, array('rooms', 'combined'), true)) : ?>
            <button class="calsys-request-room" type="button" data-calsys-open-room><?php esc_html_e('Request Room', 'community-calendar-study-rooms'); ?></button>
        <?php endif; ?>
        <?php echo calsys_staff_access_link($access_action === 'rooms' ? 'room' : $access_action, true); ?>
    </nav>
    <?php
    return ob_get_clean();
}

function calsys_calendar_entry_style($event, $settings) {
    $color = calsys_calendar_entry_color($event->calendar_type ?? 'event', $event->entry_type ?? '', $event->room_color ?? '', $event->category_color ?? '');
    $text = calsys_calendar_entry_text_color($color);
    $readable_color = calsys_calendar_readable_color($color, $text);
    $background = $readable_color;
    $type = $event->entry_type ?? '';
    $calendar_type = $event->calendar_type ?? 'event';
    $mode = 'background';
    if ($calendar_type === 'staff' || ($calendar_type === 'sync' && $type !== '')) {
        $mode = $settings['staff_types'][$type]['color_mode'] ?? 'background';
    } elseif ($calendar_type === 'sync') {
        $mode = $event->room_color_mode ?? 'background';
    } elseif ($calendar_type === 'event' && !empty($event->category_color)) {
        $mode = $event->category_color_mode ?? 'background';
    } elseif ($calendar_type === 'room' || ($calendar_type === 'event' && !empty($event->room_color))) {
        $mode = $event->room_color_mode ?? 'background';
    }
    if ($mode === 'text') {
        $background = $text;
        $text = $readable_color;
    }
    return '--calsys-entry-color: ' . $color . '; --calsys-entry-background: ' . $background . '; --calsys-entry-text: ' . $text;
}

function calsys_room_calendar_key($settings, $rooms, $selected, $month, $view, $selected_date, $enable_views) {
    if (!$rooms) {
        return '';
    }
    $filter_url = remove_query_arg(array('calsys_notice', 'calsys_room', 'calsys_month', 'calsys_date', 'calsys_view'));
    $clear_url = remove_query_arg(array('calsys_notice', 'calsys_room'));
    $query = array();
    parse_str((string) wp_parse_url($filter_url, PHP_URL_QUERY), $query);
    ob_start();
    ?>
    <form class="calsys-category-filter calsys-room-key" method="get" action="<?php echo esc_url($filter_url); ?>" data-calsys-auto-submit>
        <?php echo calsys_calendar_hidden_query_fields($query); ?>
        <input type="hidden" name="calsys_month" value="<?php echo esc_attr($month->format('Y-m')); ?>">
        <?php if ($enable_views) : ?>
            <input type="hidden" name="calsys_date" value="<?php echo esc_attr($selected_date->format('Y-m-d')); ?>">
            <input type="hidden" name="calsys_view" value="<?php echo esc_attr($view); ?>">
        <?php endif; ?>
        <fieldset class="calsys-category-filter-options">
            <legend><?php esc_html_e('Filter by room', 'community-calendar-study-rooms'); ?></legend>
            <p class="calsys-group-filter-help screen-reader-text"><?php esc_html_e('Choose one or more rooms. Leave all unchecked to show every room.', 'community-calendar-study-rooms'); ?></p>
            <div class="calsys-category-checkboxes">
                <?php foreach ($rooms as $room) :
                    $entry = (object) array(
                        'calendar_type' => 'room',
                        'room_color' => $room->color,
                        'room_color_mode' => $room->color_mode,
                    );
                    ?>
                    <label class="calsys-category-choice calsys-calendar-key-choice" style="<?php echo esc_attr(calsys_calendar_entry_style($entry, $settings)); ?>">
                        <input type="checkbox" name="calsys_room[]" value="<?php echo esc_attr($room->id); ?>" <?php checked(in_array((int) $room->id, $selected, true)); ?>>
                        <span><?php echo esc_html($room->name); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <div class="calsys-category-filter-actions">
            <noscript><button type="submit"><?php esc_html_e('Apply filters', 'community-calendar-study-rooms'); ?></button></noscript>
            <?php if ($selected) : ?><a href="<?php echo esc_url($clear_url); ?>"><?php esc_html_e('Clear room filters', 'community-calendar-study-rooms'); ?></a><?php endif; ?>
        </div>
    </form>
    <?php
    return ob_get_clean();
}

function calsys_selected_rooms($rooms) {
    $raw = wp_unslash($_GET['calsys_room'] ?? array());
    $ids = array_map(function ($room) { return (int) $room->id; }, $rooms);
    $selected = array();
    foreach (is_array($raw) ? $raw : array($raw) as $value) {
        if (!is_string($value) || !ctype_digit($value)) {
            continue;
        }
        $id = (int) $value;
        if (in_array($id, $ids, true) && !in_array($id, $selected, true)) {
            $selected[] = $id;
        }
    }
    return $selected;
}

function calsys_staff_entry_details($event, $starts_at, $ends_at, $room_names, $timezone) {
    $date_format = get_option('date_format');
    if (!empty($event->all_day)) {
        $when = wp_date($date_format, $starts_at->getTimestamp(), $timezone);
        if ($starts_at->format('Y-m-d') !== $ends_at->format('Y-m-d')) {
            $when .= ' - ' . wp_date($date_format, $ends_at->getTimestamp(), $timezone);
        }
        $when .= ' (' . __('All day', 'community-calendar-study-rooms') . ')';
    } else {
        $when = wp_date($date_format . ' g:i A', $starts_at->getTimestamp(), $timezone) .
            ' - ' . wp_date($date_format . ' g:i A', $ends_at->getTimestamp(), $timezone);
    }
    return array(
        'when' => $when,
        'type' => $event->calendar_detail ?? '',
        'room' => $room_names[(int) ($event->room_id ?? 0)] ?? '',
        'initials' => $event->staff_initials ?? '',
        'notes' => $event->notes ?? '',
    );
}

function calsys_calendar_title_with_initials($title, $initials) {
    return $initials !== '' ? $title . ' - ' . $initials : $title;
}

function calsys_calendar_buffer_label($event, $calendar_type) {
    if (!current_user_can('manage_calendar_system') || !in_array($calendar_type, array('staff', 'rooms'), true)) {
        return '';
    }
    $minutes = (int) ($event->room_buffer_minutes ?? 0);
    if (!$minutes || !empty($event->shown_start) || !empty($event->all_day) || (($event->calendar_type ?? '') === 'event' && empty($event->room_id))) {
        return '';
    }
    $timezone = wp_timezone();
    $room = ($event->calendar_type ?? '') === 'room';
    $starts_at = $room && !empty($event->event_starts_at) ? $event->event_starts_at : $event->starts_at;
    $ends_at = $room && !empty($event->event_ends_at) ? $event->event_ends_at : $event->ends_at;
    $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $starts_at, $timezone);
    $end = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $ends_at, $timezone);
    if (!$start || !$end) {
        error_log('CommonCalendar: unable to read original event times for calendar entry ' . (int) ($event->id ?? 0));
        return '';
    }
    if ($room && (empty($event->event_starts_at) || empty($event->event_ends_at))) {
        if ($start->format('H:i:s') === '00:00:00' || $end->format('H:i:s') === '23:59:59') {
            error_log('CommonCalendar: original event times are unavailable for legacy split room booking ' . (int) ($event->id ?? 0));
            return '';
        }
        $start = $start->modify("+$minutes minutes");
        $end = $end->modify("-$minutes minutes");
    }
    if ($end <= $start) {
        error_log('CommonCalendar: invalid original event time range for calendar entry ' . (int) ($event->id ?? 0));
        return '';
    }
    $format = $start->format('Y-m-d') === $end->format('Y-m-d') ? 'g:i A' : 'M j, g:i A';
    return sprintf(__('Event: %1$s - %2$s', 'community-calendar-study-rooms'),
        wp_date($format, $start->getTimestamp(), $timezone),
        wp_date($format, $end->getTimestamp(), $timezone));
}

function calsys_calendar_display_times($event, $start, $end) {
    if (!empty($event->shown_start) && !empty($event->shown_end)) {
        $timezone = wp_timezone();
        return array(
            DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $event->shown_start, $timezone),
            DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $event->shown_end, $timezone),
        );
    }
    if (!current_user_can('manage_calendar_system') || !empty($event->all_day) ||
        in_array($event->calendar_type ?? 'event', array('event', 'room'), true) || empty($event->room_buffer_minutes)) {
        return array($start, $end);
    }
    $minutes = (int) $event->room_buffer_minutes;
    return array($start->modify("-$minutes minutes"), $end->modify("+$minutes minutes"));
}

function calsys_staff_entry_button($event, $details, $time_label = '', $event_label = '') {
    $display_title = calsys_calendar_title_with_initials($event->title, $details['initials']);
    ob_start();
    ?>
    <button class="calsys-staff-details-link" type="button" data-calsys-staff-details aria-label="<?php echo esc_attr($display_title . ', ' . $details['when']); ?>"
        <?php if (empty($event->is_personal)) : ?>
        data-editable="1"
        data-entry-id="<?php echo esc_attr($event->id); ?>"
        data-recurrence-group="<?php echo esc_attr($event->recurrence_group ?? ''); ?>"
        data-staff-initials="<?php echo esc_attr($event->staff_initials ?? ''); ?>"
        data-entry-type="<?php echo esc_attr($event->entry_type ?? 'other'); ?>"
        data-room-id="<?php echo esc_attr($event->room_id ?? 0); ?>"
        data-start="<?php echo esc_attr(str_replace(' ', 'T', substr($event->starts_at, 0, 16))); ?>"
        data-end="<?php echo esc_attr(str_replace(' ', 'T', substr($event->ends_at, 0, 16))); ?>"
        data-all-day="<?php echo esc_attr(!empty($event->all_day) ? '1' : '0'); ?>"
        <?php endif; ?>
        data-title="<?php echo esc_attr($event->title); ?>"
        data-when="<?php echo esc_attr($details['when']); ?>"
        data-type="<?php echo esc_attr($details['type']); ?>"
        data-room="<?php echo esc_attr($details['room']); ?>"
        data-initials="<?php echo esc_attr($details['initials']); ?>"
        data-notes="<?php echo esc_attr($details['notes']); ?>">
        <?php if ($time_label !== '') : ?><span class="calsys-calendar-entry-time"><?php echo esc_html($time_label); ?></span><?php endif; ?>
        <?php if ($event_label !== '') : ?><span class="calsys-calendar-buffer-tag"><?php echo esc_html($event_label); ?></span><?php endif; ?>
        <span class="calsys-calendar-entry-title"><?php echo esc_html($display_title); ?></span>
    </button>
    <?php
    return ob_get_clean();
}

function calsys_staff_span_lanes($spans, $week_start, $columns, $hide_sundays = false) {
    $week_end = $week_start->modify('+' . ($hide_sundays ? 6 : $columns - 1) . ' days');
    $lanes = array();
    foreach ($spans as $span) {
        if ($span['last_day'] < $week_start || $span['first_day'] > $week_end) {
            continue;
        }
        $first = $span['first_day'] < $week_start ? $week_start : $span['first_day'];
        $last = $span['last_day'] > $week_end ? $week_end : $span['last_day'];
        $span['column'] = 0;
        $span['length'] = 0;
        for ($day = $week_start; $day <= $week_end; $day = $day->modify('+1 day')) {
            if ($hide_sundays && $day->format('w') === '0') {
                continue;
            }
            if ($day < $first) {
                $span['column']++;
            } elseif ($day <= $last) {
                $span['length']++;
            }
        }
        if (!$span['length']) {
            continue;
        }
        $lane_index = 0;
        while (isset($lanes[$lane_index])) {
            $overlap = false;
            foreach ($lanes[$lane_index] as $placed) {
                if ($span['column'] < $placed['column'] + $placed['length'] &&
                    $placed['column'] < $span['column'] + $span['length']) {
                    $overlap = true;
                    break;
                }
            }
            if (!$overlap) {
                break;
            }
            $lane_index++;
        }
        $lanes[$lane_index][] = $span;
    }
    foreach ($lanes as &$lane) {
        usort($lane, function ($a, $b) {
            return $a['column'] <=> $b['column'];
        });
    }
    unset($lane);
    return $lanes;
}

function calsys_calendar_date($date, $calendar_type, $room_action = false) {
    $timezone = wp_timezone();
    $date_key = $date->format('Y-m-d');
    $action = '';
    $label = '';
    if ($date_key >= current_time('Y-m-d') && current_user_can('manage_calendar_system')) {
        if ($calendar_type === 'events') {
            $action = 'event';
            $label = __('Create an event on %s', 'community-calendar-study-rooms');
        } elseif ($calendar_type === 'staff') {
            $action = 'staff';
            $label = __('Add a staff entry on %s', 'community-calendar-study-rooms');
        } elseif ($room_action) {
            $action = 'room';
            $label = __('Book a room on %s', 'community-calendar-study-rooms');
        }
    }
    ob_start();
    ?>
    <time class="calsys-calendar-date" datetime="<?php echo esc_attr($date_key); ?>">
        <?php if ($action !== '') : ?>
            <button type="button" class="calsys-calendar-date-link" data-calsys-add-<?php echo esc_attr($action); ?> data-date="<?php echo esc_attr($date_key); ?>"<?php if ($action === 'room') : ?> data-staff-booking="1"<?php endif; ?> aria-label="<?php echo esc_attr(sprintf($label, wp_date(get_option('date_format'), $date->getTimestamp(), $timezone))); ?>">
        <?php endif; ?>
        <span class="calsys-date-compact"><?php echo esc_html($date->format('j')); ?></span><span class="calsys-date-mobile"><?php echo esc_html(wp_date('l, M j', $date->getTimestamp(), $timezone)); ?></span>
        <?php if ($action !== '') : ?>
            </button>
        <?php endif; ?>
    </time>
    <?php
    return ob_get_clean();
}

/** Renders an accessible calendar grid with entries and staff controls. */
function calsys_render_calendar($title, $events, $month, $calendar_type, $view = 'month', $selected_date = null, $enable_views = false, $access_action = null) {
    global $wpdb;
    $timezone = wp_timezone();
    $settings = calsys_get_settings();
    $staff_access = current_user_can('manage_calendar_system');
    $room_visibility = $staff_access ? '' : ' AND hide_public_requests = 0';
    $has_active_rooms = !in_array($calendar_type, array('rooms', 'combined'), true) ||
        (bool) $wpdb->get_var("SELECT id FROM " . calsys_table('rooms') . " WHERE active = 1" . $room_visibility . " LIMIT 1");
    $filter_rooms = array();
    $selected_rooms = array();
    if ($staff_access && in_array($calendar_type, array('rooms', 'combined'), true)) {
        $filter_rooms = $wpdb->get_results("SELECT id, name, color, color_mode FROM " . calsys_table('rooms') . " ORDER BY name");
        if (!is_array($filter_rooms)) {
            error_log('CommonCalendar: unable to load room calendar filters: ' . $wpdb->last_error);
            return '<div class="calsys-notice" role="status">' .
                esc_html__('The room filters could not be loaded. Please contact the site administrator.', 'community-calendar-study-rooms') . '</div>';
        }
        $selected_rooms = calsys_selected_rooms($filter_rooms);
        if ($selected_rooms) {
            $events = array_values(array_filter($events, function ($event) use ($selected_rooms, $calendar_type, $access_action) {
                if ($calendar_type === 'combined' && $access_action !== 'rooms' && ($event->calendar_type ?? '') !== 'room') {
                    return true;
                }
                return in_array((int) ($event->room_id ?? 0), $selected_rooms, true);
            }));
        }
    }
    $booking_rules = $settings['booking_rules'];
    $latest_month_date = calsys_advance_booking_last_date($booking_rules['max_advance_months']);
    $room_requests_settings = $settings['room_requests'];
    $room_rules = !$staff_access && $has_active_rooms && in_array($calendar_type, array('rooms', 'combined'), true)
        ? $booking_rules : null;
    // Name lookups for the read-only staff entry details popup.
    $staff_room_names = array();
    if ($calendar_type === 'staff' && $staff_access) {
        foreach ((array) $wpdb->get_results("SELECT id, name FROM " . calsys_table('rooms')) as $room_row) {
            $staff_room_names[(int) $room_row->id] = $room_row->name;
        }
    }
    $selected_date = $selected_date ?? $month;
    list($grid_start, $range_end) = calsys_calendar_range($month, $view, $selected_date);
    $grid_end = $range_end->modify('-1 second');
    $hide_sundays = !empty($settings['calendar_display']['hide_sundays']) && $view !== 'day';
    $columns = $view === 'day' ? 1 : ($hide_sundays ? 6 : 7);
    $rows = $view === 'month' ? (int) ceil(((int) $grid_start->diff($month)->days + (int) $month->format('t')) / 7) : 1;
    $display_start = $view === 'month' ? $month->setTime(0, 0, 0) : $grid_start;
    $display_end = $view === 'month' ? $month->modify('first day of next month')->setTime(0, 0, 0)->modify('-1 second') : $grid_end;
    $events_by_date = array();
    $staff_spans = array();
    $equipment_by_entry = array();
    $equipment_sources = array();

    foreach ($events as $event) {
        $starts_at = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $event->starts_at, $timezone);
        $ends_at = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $event->ends_at, $timezone);
        if (!$starts_at || !$ends_at) {
            continue;
        }
        list($starts_at, $ends_at) = calsys_calendar_display_times($event, $starts_at, $ends_at);
        if ($ends_at < $grid_start || $starts_at > $grid_end) {
            continue;
        }
        $type = $event->calendar_type ?? 'event';
        if ($staff_access && empty($event->is_room_program) && in_array($type, array('event', 'room'), true)) {
            $equipment_sources[$type][] = (int) $event->id;
        }

        $first_day = $starts_at->setTime(0, 0, 0);
        $last_day = $ends_at->setTime(0, 0, 0);
        if (!$event->all_day && $ends_at->format('H:i:s') === '00:00:00' && $ends_at > $starts_at) {
            $last_day = $last_day->modify('-1 day');
        }
        $is_staff_span = $calendar_type === 'staff' && $staff_access && $columns > 1 &&
            $type === 'staff' && empty($event->is_personal) && $last_day > $first_day;
        if ($first_day < $display_start) {
            $first_day = $display_start;
        }
        if ($last_day > $display_end) {
            $last_day = $display_end;
        }
        if ($first_day > $last_day) {
            continue;
        }

        if ($is_staff_span) {
            $staff_spans[] = array(
                'event' => $event,
                'starts_at' => $starts_at,
                'ends_at' => $ends_at,
                'first_day' => $first_day,
                'last_day' => $last_day,
            );
            continue;
        }
        for ($day = $first_day; $day <= $last_day; $day = $day->modify('+1 day')) {
            $key = $day->format('Y-m-d');
            $events_by_date[$key][] = array(
                'event' => $event,
                'starts_at' => $starts_at,
                'ends_at' => $ends_at,
            );
        }
    }

    if ($equipment_sources) {
        $equipment_by_entry = calsys_equipment_for_sources($equipment_sources);
        if ($equipment_by_entry === false) {
            return '<div class="calsys-notice" role="status">' .
                esc_html__('Calendar equipment could not be loaded. Please contact the site administrator.', 'community-calendar-study-rooms') . '</div>';
        }
    }

    $previous_date = $view === 'month' ? $month->modify('-1 month') : $selected_date->modify($view === 'week' ? '-7 days' : '-1 day');
    $next_date = $view === 'month' ? $month->modify('+1 month') : $selected_date->modify($view === 'week' ? '+7 days' : '+1 day');
    if ($view === 'day' && !empty($settings['calendar_display']['hide_sundays'])) {
        if ($previous_date->format('w') === '0') {
            $previous_date = $previous_date->modify('-1 day');
        }
        if ($next_date->format('w') === '0') {
            $next_date = $next_date->modify('+1 day');
        }
    }
    $calendar_url = remove_query_arg('calsys_notice');
    $previous_args = array('calsys_month' => $previous_date->format('Y-m'));
    $next_args = array('calsys_month' => $next_date->format('Y-m'));
    if ($enable_views) {
        $previous_args += array('calsys_view' => $view, 'calsys_date' => $previous_date->format('Y-m-d'));
        $next_args += array('calsys_view' => $view, 'calsys_date' => $next_date->format('Y-m-d'));
    }
    $period_label = $view === 'day'
        ? wp_date(get_option('date_format'), $selected_date->getTimestamp(), $timezone)
        : ($view === 'week'
            ? sprintf(__('%1$s – %2$s', 'community-calendar-study-rooms'), wp_date('M j', $grid_start->getTimestamp(), $timezone), wp_date('M j, Y', $grid_end->getTimestamp(), $timezone))
            : wp_date('F Y', $month->getTimestamp(), $timezone));
    $calendar_navigation = '<nav class="calsys-calendar-navigation" aria-label="' . esc_attr__('Calendar navigation', 'community-calendar-study-rooms') . '">' .
        '<a href="' . esc_url(add_query_arg($previous_args, $calendar_url)) . '" aria-label="' . esc_attr__('Previous period', 'community-calendar-study-rooms') . '"><span aria-hidden="true">&larr;</span></a>' .
        '<span aria-live="polite">' . esc_html($period_label) . '</span>' .
        '<a href="' . esc_url(add_query_arg($next_args, $calendar_url)) . '" aria-label="' . esc_attr__('Next period', 'community-calendar-study-rooms') . '"><span aria-hidden="true">&rarr;</span></a>' .
        '</nav>';
    $week_start = DateTimeImmutable::createFromFormat('!Y-m-d', '2024-01-07', $timezone);
    $week_start = $week_start->modify('+' . calsys_week_start_day() . ' days');
    $list_start = $view === 'month' ? $month->setTime(0, 0, 0) : $grid_start;
    $list_end = $view === 'month' ? $list_start->modify('+1 month') : $range_end;
    $print_events = array();
    if ($view !== 'day' && in_array($calendar_type, array('events', 'combined'), true)) {
        foreach ($events as $event) {
            if (($event->calendar_type ?? '') !== 'event') {
                continue;
            }
            $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $event->starts_at, $timezone);
            $end = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $event->ends_at, $timezone);
            if ($start && $end) {
                list($start, $end) = calsys_calendar_display_times($event, $start, $end);
            }
            if ($start && $end && $start < $list_end && ($end > $list_start || ($end == $start && $start >= $list_start))) {
                $print_events[] = array('event' => $event, 'start' => $start, 'end' => $end);
            }
        }
        usort($print_events, function ($a, $b) {
            return $a['start'] <=> $b['start'];
        });
    }
    $print_buttons = '<button type="button" data-calsys-print="calendar">' . esc_html__('Print calendar', 'community-calendar-study-rooms') . '</button>';
    if ($view !== 'day' && in_array($calendar_type, array('events', 'combined'), true)) {
        $print_buttons .= '<button type="button" data-calsys-print="events">' . esc_html__('Print events list', 'community-calendar-study-rooms') . '</button>';
    }
    if ($enable_views) {
        $print_buttons = '';
    }
    ob_start();
    ?>
    <section class="calsys-calendar calsys-calendar-<?php echo esc_attr($calendar_type); ?><?php echo $hide_sundays ? ' calsys-hide-sundays' : ''; ?><?php echo $settings['calendar_display']['white_background'] ? ' calsys-white-background' : ''; ?><?php echo $settings['calendar_display']['rounded_entries'] ? ' calsys-rounded-entries' : ''; ?><?php echo $enable_views ? ' calsys-public-calendar calsys-view-' . esc_attr($view) : ''; ?><?php echo $enable_views && $access_action === 'rooms' && $view !== 'day' ? ' calsys-mobile-grid' : ''; ?>" aria-label="<?php echo esc_attr($title); ?>" style="<?php echo esc_attr('--calsys-button-text: ' . $settings['calendar_colors']['button_text'] . '; --calsys-button-background: ' . $settings['calendar_colors']['button_background']); ?>">
        <div class="calsys-calendar-heading">
            <h2><?php echo esc_html($title); ?></h2>
            <?php if (!in_array($calendar_type, array('events', 'combined', 'staff'), true)) : ?>
                <?php echo $calendar_navigation; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php endif; ?>
        </div>
        <?php if (in_array($calendar_type, array('events', 'combined'), true)) :
            $selected_categories = calsys_selected_event_categories();
            $categories = calsys_event_categories();
            $recurrence_filter = calsys_event_group_filter('calsys_recurring');
            $series_filter = calsys_event_group_filter('calsys_series');
            $filter_url = remove_query_arg(array('calsys_notice', 'calsys_month', 'calsys_date', 'calsys_view', 'calsys_category', 'calsys_recurring', 'calsys_series'));
            $clear_url = remove_query_arg(array('calsys_notice', 'calsys_category', 'calsys_recurring', 'calsys_series'));
            $filter_query = array();
            parse_str((string) wp_parse_url($filter_url, PHP_URL_QUERY), $filter_query);
            ?>
            <form class="calsys-category-filter" method="get" action="<?php echo esc_url($filter_url); ?>" data-calsys-auto-submit>
                <?php echo calsys_calendar_hidden_query_fields($filter_query); ?>
                <?php if ($enable_views) : ?>
                    <input type="hidden" name="calsys_month" value="<?php echo esc_attr($month->format('Y-m')); ?>">
                    <input type="hidden" name="calsys_date" value="<?php echo esc_attr($selected_date->format('Y-m-d')); ?>">
                    <input type="hidden" name="calsys_view" value="<?php echo esc_attr($view); ?>">
                <?php elseif (!empty($_GET['calsys_month'])) : ?><input type="hidden" name="calsys_month" value="<?php echo esc_attr(sanitize_text_field(wp_unslash($_GET['calsys_month']))); ?>"><?php endif; ?>
                <div class="calsys-filter-groups">
                    <fieldset class="calsys-category-filter-options">
                        <legend<?php if (!calsys_get_settings()['calendar_display']['show_filter_heading']) : ?> class="screen-reader-text"<?php endif; ?>><?php esc_html_e('Filter by category', 'community-calendar-study-rooms'); ?></legend>
                        <p class="calsys-category-filter-help screen-reader-text"><?php esc_html_e('Choose categories to filter events by category. Recurring and series selections further limit the results to events matching either selection. Leave a set unchecked to show all in that set.', 'community-calendar-study-rooms'); ?></p>
                        <div class="calsys-category-checkboxes">
                            <?php foreach ($categories as $key => $category_data) :
                                if ($enable_views && !is_admin() && is_array($category_data) && !empty($category_data['hide_public_filter'])) {
                                    continue;
                                }
                                $label = is_array($category_data) ? ($category_data['label'] ?? '') : $category_data;
                                $filter_entry = (object) array(
                                    'calendar_type' => 'event',
                                    'category_color' => is_array($category_data) ? ($category_data['color'] ?? '') : '',
                                    'category_color_mode' => is_array($category_data) ? ($category_data['color_mode'] ?? 'background') : 'background',
                                );
                                ?>
                                <label class="calsys-category-choice<?php echo $staff_access ? ' calsys-calendar-key-choice' : ''; ?>"<?php if ($staff_access) : ?> style="<?php echo esc_attr(calsys_calendar_entry_style($filter_entry, $settings)); ?>"<?php endif; ?>>
                                    <input type="checkbox" name="calsys_category[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $selected_categories, true)); ?>>
                                    <span><?php echo esc_html($label); ?></span>
                                </label>
                            <?php endforeach; ?>
                            <label class="calsys-category-choice">
                                <input type="checkbox" name="calsys_recurring" value="yes" <?php checked($recurrence_filter === 'yes'); ?>>
                                <span><?php esc_html_e('Recurring events', 'community-calendar-study-rooms'); ?></span>
                            </label>
                            <label class="calsys-category-choice">
                                <input type="checkbox" name="calsys_series" value="yes" <?php checked($series_filter === 'yes'); ?>>
                                <span><?php esc_html_e('Series events', 'community-calendar-study-rooms'); ?></span>
                            </label>
                        </div>
                    </fieldset>
                </div>
                <div class="calsys-filter-navigation">
                    <?php echo $calendar_navigation; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php if ($enable_views) : ?>
                        <?php echo calsys_calendar_view_switcher($view, $selected_date, $calendar_url); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php endif; ?>
                </div>
                <div class="calsys-category-filter-actions">
                    <noscript><button type="submit"><?php esc_html_e('Apply filters', 'community-calendar-study-rooms'); ?></button></noscript>
                    <?php echo $print_buttons; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php if ($selected_categories || $recurrence_filter !== 'all' || $series_filter !== 'all') : ?><a href="<?php echo esc_url($clear_url); ?>"><?php esc_html_e('Clear filters', 'community-calendar-study-rooms'); ?></a><?php endif; ?>
                </div>
            </form>
        <?php elseif ($calendar_type === 'staff') :
            $selected_types = calsys_selected_staff_types();
            $filter_url = remove_query_arg(array('calsys_notice', 'calsys_month', 'calsys_staff_type'));
            $clear_url = remove_query_arg(array('calsys_notice', 'calsys_staff_type'));
            $filter_query = array();
            parse_str((string) wp_parse_url($filter_url, PHP_URL_QUERY), $filter_query);
            ?>
            <form class="calsys-category-filter" method="get" action="<?php echo esc_url($filter_url); ?>" data-calsys-auto-submit>
                <?php echo calsys_calendar_hidden_query_fields($filter_query); ?>
                <input type="hidden" name="calsys_month" value="<?php echo esc_attr($month->format('Y-m')); ?>">
                <div class="calsys-filter-groups">
                    <fieldset class="calsys-category-filter-options">
                        <legend><?php esc_html_e('Filter by staff entry type', 'community-calendar-study-rooms'); ?></legend>
                        <p class="calsys-group-filter-help screen-reader-text"><?php esc_html_e('Choose one or more types. Leave all unchecked to show every entry.', 'community-calendar-study-rooms'); ?></p>
                        <div class="calsys-category-checkboxes">
                            <?php foreach (calsys_staff_types() as $key => $label) :
                                $filter_entry = (object) array('calendar_type' => 'staff', 'entry_type' => $key);
                                ?>
                                <label
                                    class="calsys-category-choice calsys-staff-type-choice"
                                    style="<?php echo esc_attr(calsys_calendar_entry_style($filter_entry, $settings)); ?>">
                                    <input type="checkbox" name="calsys_staff_type[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $selected_types, true)); ?>>
                                    <span><?php echo esc_html($label); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                </div>
                <div class="calsys-filter-navigation">
                    <?php echo $calendar_navigation; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
                <div class="calsys-category-filter-actions">
                    <noscript><button type="submit"><?php esc_html_e('Apply filters', 'community-calendar-study-rooms'); ?></button></noscript>
                    <?php echo $print_buttons; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php if ($selected_types) : ?><a href="<?php echo esc_url($clear_url); ?>"><?php esc_html_e('Clear filters', 'community-calendar-study-rooms'); ?></a><?php endif; ?>
                </div>
            </form>
        <?php elseif ($enable_views) : ?>
            <?php echo calsys_calendar_view_switcher($view, $selected_date, $calendar_url); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php else : ?>
            <div class="calsys-print-actions"><?php echo $print_buttons; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
        <?php endif; ?>
        <?php if ($staff_access && in_array($calendar_type, array('rooms', 'combined'), true)) : ?>
            <?php echo calsys_room_calendar_key($settings, $filter_rooms, $selected_rooms, $month, $view, $selected_date, $enable_views); ?>
        <?php endif; ?>
        <?php if ($view !== 'day' && in_array($calendar_type, array('events', 'combined'), true)) : ?>
            <div class="calsys-print-events" hidden>
                <h1><?php esc_html_e('Events', 'community-calendar-study-rooms'); ?></h1>
                <p class="calsys-print-period"><?php echo esc_html($period_label); ?></p>
                <?php if (!$print_events) : ?>
                    <p><?php esc_html_e('No events for this period.', 'community-calendar-study-rooms'); ?></p>
                <?php endif; ?>
                <?php foreach ($print_events as $entry) : $event = $entry['event']; ?>
                    <article class="calsys-print-event">
                        <h2><?php echo esc_html($event->title); ?></h2>
                        <p><?php echo esc_html(wp_date(get_option('date_format') . ' g:i A', $entry['start']->getTimestamp(), $timezone)); ?> &ndash; <?php echo esc_html(wp_date(get_option('date_format') . ' g:i A', $entry['end']->getTimestamp(), $timezone)); ?></p>
                        <?php if (!empty($event->category_label) && calsys_show_public_category_labels()) : ?>
                            <p><?php echo esc_html($event->category_label); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($event->description)) : ?>
                            <p class="calsys-print-description"><?php echo esc_html(wp_strip_all_tags($event->description, true)); ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="calsys-calendar-scroll">
            <table class="calsys-calendar-table" role="table">
                <caption class="screen-reader-text"><?php echo esc_html(sprintf(__('%1$s for %2$s', 'community-calendar-study-rooms'), $title, $period_label)); ?></caption>
                <thead><tr>
                <?php for ($column = 0; $column < ($view === 'day' ? 1 : 7); $column++) :
                    $weekday = $view === 'day' ? $selected_date : $week_start->modify('+' . $column . ' days');
                    if ($hide_sundays && $weekday->format('w') === '0') { continue; } ?>
                    <th scope="col"><span class="calsys-weekday-short"><?php echo esc_html(wp_date('D', $weekday->getTimestamp(), $timezone)); ?></span><span class="calsys-weekday-long"><?php echo esc_html(wp_date('l', $weekday->getTimestamp(), $timezone)); ?></span></th>
                <?php endfor; ?>
                </tr></thead>
                <tbody>
                <?php for ($week = 0; $week < $rows; $week++) :
                    $week_start_date = $grid_start->modify('+' . ($week * 7) . ' days');
                    $span_lanes = calsys_staff_span_lanes($staff_spans, $week_start_date, $columns, $hide_sundays);
                    if ($span_lanes) :
                    ?>
                    <tr class="calsys-calendar-date-row">
                        <?php for ($column = 0; $column < 7; $column++) :
                            $date = $week_start_date->modify('+' . $column . ' days');
                            if ($hide_sundays && $date->format('w') === '0') { continue; }
                            $date_key = $date->format('Y-m-d');
                            if ($view === 'month' && $date->format('Y-m') !== $month->format('Y-m')) {
                                echo '<td class="calsys-calendar-date-cell is-outside-month"></td>';
                                continue;
                            }
                            ?>
                            <td class="calsys-calendar-date-cell<?php echo $date->format('Y-m') !== $month->format('Y-m') ? ' is-outside-month' : ''; ?><?php echo $date_key === current_time('Y-m-d') ? ' is-today' : ''; ?>">
                                <?php echo calsys_calendar_date($date, $calendar_type); ?>
                            </td>
                        <?php endfor; ?>
                    </tr>
                    <?php foreach ($span_lanes as $lane) : $position = 0; ?>
                        <tr class="calsys-calendar-span-row">
                            <?php foreach ($lane as $span) :
                                if ($span['column'] > $position) : ?>
                                    <td class="calsys-calendar-span-empty" colspan="<?php echo esc_attr($span['column'] - $position); ?>"></td>
                                <?php endif;
                                $event = $span['event'];
                                $details = calsys_staff_entry_details($event, $span['starts_at'], $span['ends_at'], $staff_room_names, $timezone);
                                $buffer_label = calsys_calendar_buffer_label($event, $access_action ?? $calendar_type);
                                ?>
                                <td class="calsys-calendar-span-cell" colspan="<?php echo esc_attr($span['length']); ?>">
                                    <div class="calsys-calendar-entry is-staff-<?php echo esc_attr(sanitize_html_class($event->entry_type ?? 'other')); ?>" style="<?php echo esc_attr(calsys_calendar_entry_style($event, $settings)); ?>">
                                        <?php echo calsys_staff_entry_button($event, $details, $buffer_label !== '' ? $details['when'] : '', $buffer_label); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                        <?php if ($settings['calendar_display']['show_staff_entry_types'] && $details['type'] !== '') : ?>
                                            <span class="calsys-calendar-entry-detail"><?php echo esc_html($details['type']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php $position = $span['column'] + $span['length']; ?>
                            <?php endforeach; ?>
                            <?php if ($position < $columns) : ?><td class="calsys-calendar-span-empty" colspan="<?php echo esc_attr($columns - $position); ?>"></td><?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    <tr role="row">
                    <?php for ($column = 0; $column < ($view === 'day' ? 1 : 7); $column++) :
                        $date = $grid_start->modify('+' . (($week * 7) + $column) . ' days');
                        if ($hide_sundays && $date->format('w') === '0') { continue; }
                        $date_key = $date->format('Y-m-d');
                        if ($view === 'month' && $date->format('Y-m') !== $month->format('Y-m')) {
                            echo '<td role="cell" class="calsys-calendar-day is-outside-month"></td>';
                            continue;
                        }
                        $classes = array('calsys-calendar-day');
                        if ($date->format('Y-m') !== $month->format('Y-m')) {
                            $classes[] = 'is-outside-month';
                        }
                        if ($date_key === current_time('Y-m-d')) {
                            $classes[] = 'is-today';
                        }
                        $show_room_action = in_array($calendar_type, array('rooms', 'combined'), true) &&
                            $has_active_rooms && $date_key >= current_time('Y-m-d');
                        if ($show_room_action && !$staff_access) {
                            $hours = calsys_room_hours_for_date($date_key, $room_rules);
                            $show_room_action = $hours !== false && $hours['mode'] !== 'closed';
                        }
                        ?>
                        <td role="cell" class="<?php echo esc_attr(implode(' ', $classes)); ?>"<?php if ($span_lanes) : ?> aria-label="<?php echo esc_attr(wp_date(get_option('date_format'), $date->getTimestamp(), $timezone)); ?>"<?php endif; ?>>
                            <?php if (!$span_lanes) : ?>
                            <?php echo calsys_calendar_date($date, $calendar_type, $show_room_action); ?>
                            <?php if ($show_room_action && !$staff_access) : ?>
                                <button class="calsys-day-action" type="button" data-calsys-add-room data-date="<?php echo esc_attr($date_key); ?>" data-staff-booking="<?php echo esc_attr($staff_access ? '1' : '0'); ?>" data-max-advance-date="<?php echo esc_attr($latest_month_date); ?>" data-advance-booking-message="<?php echo esc_attr($room_requests_settings['advance_booking_message'] ?? ''); ?>"><?php echo esc_html($staff_access ? __('Add', 'community-calendar-study-rooms') : __('Request', 'community-calendar-study-rooms')); ?></button>
                            <?php endif; ?>
                            <?php endif; ?>
                            <?php if (!empty($events_by_date[$date_key])) : ?>
                                <ul class="calsys-calendar-entries">
                                <?php foreach ($events_by_date[$date_key] as $entry) :
                                    $event = $entry['event'];
                                    $event_type = sanitize_html_class($event->calendar_type ?? 'event');
                                    if (!empty($event->entry_type)) {
                                        $event_type .= '-' . sanitize_html_class($event->entry_type);
                                    }
                                    $start_label = $entry['starts_at']->format('Y-m-d') === $date_key
                                        ? wp_date('g:i A', $entry['starts_at']->getTimestamp(), $timezone)
                                        : '';
                                    $end_label = $entry['ends_at']->format('Y-m-d') === $date_key && $entry['ends_at']->format('H:i:s') !== '00:00:00'
                                        ? wp_date('g:i A', $entry['ends_at']->getTimestamp(), $timezone)
                                        : '';
                                    if (!empty($event->all_day)) {
                                        $time_label = __('All day', 'community-calendar-study-rooms');
                                    } elseif ($start_label && $end_label) {
                                        $time_label = $start_label . ' - ' . $end_label;
                                    } elseif ($start_label) {
                                        $time_label = $start_label;
                                    } elseif ($end_label) {
                                        $time_label = sprintf(__('Until %s', 'community-calendar-study-rooms'), $end_label);
                                    } else {
                                        $time_label = __('Continues', 'community-calendar-study-rooms');
                                    }
                                    $detail = $event->calendar_detail ?? '';
                                    $display_title = $event->title;
                                    if ($staff_access && ($event->calendar_type ?? '') === 'room') {
                                        $display_title = calsys_calendar_title_with_initials($display_title, $event->staff_initials ?? '');
                                    }
                                    $staff_details = null;
                                    $buffer_label = calsys_calendar_buffer_label($event, $access_action ?? $calendar_type);
                                    if ($calendar_type === 'staff' && $staff_access && ($event->calendar_type ?? '') === 'staff') {
                                        $staff_details = calsys_staff_entry_details($event, $entry['starts_at'], $entry['ends_at'], $staff_room_names, $timezone);
                                    }
                                    ?>
                                    <li class="calsys-calendar-entry is-<?php echo esc_attr($event_type); ?>" style="<?php echo esc_attr(calsys_calendar_entry_style($event, $settings)); ?>">
                                        <?php if ($staff_details) : ?>
                                            <?php echo calsys_staff_entry_button($event, $staff_details, $time_label, $buffer_label); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                        <?php else : ?>
                                            <span class="calsys-calendar-entry-time"><?php echo esc_html($time_label); ?></span>
                                            <?php if ($buffer_label !== '') : ?>
                                                <span class="calsys-calendar-buffer-tag"><?php echo esc_html($buffer_label); ?></span>
                                            <?php endif; ?>
                                            <?php if (($event->calendar_type ?? '') === 'event') : ?>
                                                <button class="calsys-calendar-entry-title calsys-event-title-link" type="button" data-calsys-open-event-details="<?php echo esc_attr($event->id); ?>"><?php echo esc_html($event->title); ?></button>
                                            <?php elseif (($event->calendar_type ?? '') === 'room' && $staff_access) : ?>
                                                <button class="calsys-calendar-entry-title calsys-event-title-link" type="button" data-calsys-room-details
                                                    data-title="<?php echo esc_attr($event->title); ?>"
                                                    data-room="<?php echo esc_attr($event->room_name ?? ''); ?>"
                                                    data-when="<?php echo esc_attr(wp_date(get_option('date_format') . ' g:i A', $entry['starts_at']->getTimestamp(), $timezone) . ' - ' . wp_date('g:i A', $entry['ends_at']->getTimestamp(), $timezone)); ?>"
                                                    data-status="<?php echo esc_attr($detail); ?>"
                                                    data-name="<?php echo esc_attr($event->requester_name ?? ''); ?>"
                                                    data-email="<?php echo esc_attr($event->requester_email ?? ''); ?>"><?php echo esc_html($display_title); ?></button>
                                            <?php else : ?>
                                                <span class="calsys-calendar-entry-title"><?php echo esc_html($event->title); ?></span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if ($detail !== '' && (($event->calendar_type ?? '') !== 'staff' || $settings['calendar_display']['show_staff_entry_types'])) : ?>
                                            <span class="calsys-calendar-entry-detail"><?php echo esc_html($detail); ?></span>
                                        <?php endif; ?>
                                        <?php if (($event->calendar_type ?? '') === 'event' && !empty($event->category_label) && $settings['calendar_display']['show_event_entry_categories']) : ?>
                                            <span class="calsys-calendar-entry-category"><?php echo esc_html($event->category_label); ?></span>
                                        <?php endif; ?>
                                        <?php if (current_user_can('manage_calendar_system') && ($event->calendar_type ?? '') === 'event' && empty($event->is_room_program)) : ?>
                                            <div data-calsys-entry-actions hidden>
                                            <button class="calsys-entry-action" type="button" data-calsys-edit-event
                                                data-event-id="<?php echo esc_attr($event->id); ?>"
                                                data-recurrence-group="<?php echo esc_attr($event->recurrence_group ?? ''); ?>"
                                                data-series-id="<?php echo esc_attr($event->series_id ?? 0); ?>"
                                                data-register-all-recurrences="<?php echo esc_attr(!empty($event->register_all_recurrences) ? '1' : '0'); ?>"
                                                data-staff-initials="<?php echo esc_attr($event->staff_initials ?? ''); ?>"
                                                data-title="<?php echo esc_attr($event->title); ?>"
                                                data-description="<?php echo esc_attr($event->description ?? ''); ?>"
                                                data-image-id="<?php echo esc_attr($event->image_id ?? 0); ?>"
                                                data-equipment="<?php echo esc_attr(wp_json_encode($equipment_by_entry['event:' . $event->id])); ?>"
                                                data-image-url="<?php echo esc_url($event->image_id ? wp_get_attachment_image_url($event->image_id, 'thumbnail') : ''); ?>"
                                                data-image-alt="<?php echo esc_attr($event->image_id ? get_post_meta($event->image_id, '_wp_attachment_image_alt', true) : ''); ?>"
                                                data-flyer-id="<?php echo esc_attr($event->flyer_image_id ?? 0); ?>"
                                                data-flyer-url="<?php echo esc_url(!empty($event->flyer_image_id) ? wp_get_attachment_image_url($event->flyer_image_id, 'thumbnail') : ''); ?>"
                                                data-flyer-alt="<?php echo esc_attr(!empty($event->flyer_image_id) ? get_post_meta($event->flyer_image_id, '_wp_attachment_image_alt', true) : ''); ?>"
                                                data-facebook-days="<?php echo esc_attr($event->facebook_days_before ?? ''); ?>"
                                                data-facebook-status="<?php echo esc_attr(calsys_smm_event_status($event)); ?>"
                                                data-room-buffer-minutes="<?php echo esc_attr($event->room_buffer_minutes ?? 0); ?>"
                                                data-start="<?php echo esc_attr(str_replace(' ', 'T', substr($event->starts_at, 0, 16))); ?>"
                                                data-end="<?php echo esc_attr(str_replace(' ', 'T', substr($event->ends_at, 0, 16))); ?>"
                                                data-capacity="<?php echo esc_attr($event->capacity ?? 0); ?>"
                                                data-show-registration-counts="<?php echo esc_attr(!empty($event->show_registration_counts) ? '1' : '0'); ?>"
                                                data-show-registration-capacity="<?php echo esc_attr(!empty($event->show_registration_capacity) ? '1' : '0'); ?>"
                                                data-category="<?php echo esc_attr($event->category ?? 'adult'); ?>"
                                                data-registration-fields="<?php echo esc_attr(wp_json_encode(calsys_decode_registration_fields($event->registration_fields ?? ''))); ?>"
                                                data-registration-enabled="<?php echo esc_attr(!empty($event->registration_enabled) ? '1' : '0'); ?>"
                                                data-registration-recipients="<?php echo esc_attr(wp_json_encode(calsys_decode_registration_recipients($event->registration_recipients ?? ''))); ?>"
                                                data-room-id="<?php echo esc_attr($event->room_id ?? 0); ?>"
                                                data-status="<?php echo esc_attr($event->status ?? 'published'); ?>"><?php esc_html_e('Edit', 'community-calendar-study-rooms'); ?></button>
                                            </div>
                                        <?php elseif (current_user_can('manage_calendar_system') && ($event->calendar_type ?? '') === 'staff' && (!$staff_details || !empty($event->is_personal))) : ?>
                                            <button class="calsys-entry-action" type="button" data-calsys-edit-staff
                                                data-entry-id="<?php echo esc_attr($event->id); ?>"
                                                data-recurrence-group="<?php echo esc_attr($event->recurrence_group ?? ''); ?>"
                                                data-staff-initials="<?php echo esc_attr($event->staff_initials ?? ''); ?>"
                                                data-title="<?php echo esc_attr($event->title); ?>"
                                                data-notes="<?php echo esc_attr($event->notes ?? ''); ?>"
                                                data-entry-type="<?php echo esc_attr($event->entry_type ?? 'other'); ?>"
                                                data-room-id="<?php echo esc_attr($event->room_id ?? 0); ?>"
                                                data-start="<?php echo esc_attr(str_replace(' ', 'T', substr($event->starts_at, 0, 16))); ?>"
                                                data-end="<?php echo esc_attr(str_replace(' ', 'T', substr($event->ends_at, 0, 16))); ?>"
                                                data-all-day="<?php echo esc_attr(!empty($event->all_day) ? '1' : '0'); ?>"><?php esc_html_e('Edit', 'community-calendar-study-rooms'); ?></button>
                                        <?php elseif (current_user_can('manage_calendar_system') && ($event->calendar_type ?? '') === 'room' && ($event->source_type ?? '') === 'event') : ?>
                                            <div data-calsys-entry-actions hidden>
                                            <?php if (!empty($event->source_event_exists)) : ?>
                                                <a class="calsys-entry-action" href="<?php echo esc_url(add_query_arg(array('page' => 'calsys-events', 'edit_event' => (int) $event->source_id), admin_url('admin.php'))); ?>"><?php esc_html_e('Edit event', 'community-calendar-study-rooms'); ?></a>
                                            <?php endif; ?>
                                            </div>
                                        <?php elseif (current_user_can('manage_calendar_system') && ($event->calendar_type ?? '') === 'room' && ($event->status ?? '') === 'pending') : ?>
                                            <div data-calsys-entry-actions hidden>
                                            <a class="calsys-entry-action" href="<?php echo esc_url(admin_url('admin.php?page=calsys-room-approvals') . '#calsys-room-request-' . absint($event->id)); ?>"><?php esc_html_e('Approve / Deny', 'community-calendar-study-rooms'); ?></a>
                                            <button class="calsys-entry-action" type="button" data-calsys-edit-room
                                                data-booking-id="<?php echo esc_attr($event->id); ?>"
                                                data-recurrence-group="<?php echo esc_attr($event->recurrence_group ?? ''); ?>"
                                                data-staff-initials="<?php echo esc_attr($event->staff_initials ?? ''); ?>"
                                                data-equipment="<?php echo esc_attr(wp_json_encode($equipment_by_entry['room:' . $event->id])); ?>"
                                                data-room-id="<?php echo esc_attr($event->room_id ?? 0); ?>"
                                                data-date="<?php echo esc_attr(substr($event->starts_at, 0, 10)); ?>"
                                                data-start="<?php echo esc_attr(substr($event->starts_at, 11, 5)); ?>"
                                                data-end="<?php echo esc_attr(substr($event->ends_at, 11, 5)); ?>"
                                                data-source-type="<?php echo esc_attr($event->source_type ?? ''); ?>"
                                                data-program-title="<?php echo esc_attr($event->public_program_title ?? ''); ?>"
                                                data-program-description="<?php echo esc_attr($event->public_program_description ?? ''); ?>"
                                                data-title="<?php echo esc_attr($event->booking_title ?? $event->title); ?>"
                                                data-name="<?php echo esc_attr($event->requester_name ?? ''); ?>"
                                                data-email="<?php echo esc_attr($event->requester_email ?? ''); ?>"><?php esc_html_e('Edit', 'community-calendar-study-rooms'); ?></button>
                                            </div>
                                        <?php elseif (current_user_can('manage_calendar_system') && ($event->calendar_type ?? '') === 'room') : ?>
                                            <div data-calsys-entry-actions hidden>
                                            <button class="calsys-entry-action" type="button" data-calsys-edit-room
                                                data-booking-id="<?php echo esc_attr($event->id); ?>"
                                                data-recurrence-group="<?php echo esc_attr($event->recurrence_group ?? ''); ?>"
                                                data-staff-initials="<?php echo esc_attr($event->staff_initials ?? ''); ?>"
                                                data-equipment="<?php echo esc_attr(wp_json_encode($equipment_by_entry['room:' . $event->id])); ?>"
                                                data-room-id="<?php echo esc_attr($event->room_id ?? 0); ?>"
                                                data-date="<?php echo esc_attr(substr($event->starts_at, 0, 10)); ?>"
                                                data-start="<?php echo esc_attr(substr($event->starts_at, 11, 5)); ?>"
                                                data-end="<?php echo esc_attr(substr($event->ends_at, 11, 5)); ?>"
                                                data-source-type="<?php echo esc_attr($event->source_type ?? ''); ?>"
                                                data-program-title="<?php echo esc_attr($event->public_program_title ?? ''); ?>"
                                                data-program-description="<?php echo esc_attr($event->public_program_description ?? ''); ?>"
                                                data-title="<?php echo esc_attr($event->booking_title ?? $event->title); ?>"
                                                data-name="<?php echo esc_attr($event->requester_name ?? ''); ?>"
                                                data-email="<?php echo esc_attr($event->requester_email ?? ''); ?>"><?php esc_html_e('Edit', 'community-calendar-study-rooms'); ?></button>
                                            </div>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </td>
                    <?php endfor; ?>
                    </tr>
                <?php endfor; ?>
                </tbody>
            </table>
        </div>
        <?php if ($calendar_type === 'staff' && $staff_access) : ?>
            <dialog class="calsys-modal calsys-staff-details-dialog" aria-label="<?php esc_attr_e('Staff entry details', 'community-calendar-study-rooms'); ?>">
                <section class="calsys-action-card calsys-staff-details-card">
                    <div class="calsys-action-card-heading">
                        <span class="calsys-action-kicker"><?php esc_html_e('Staff calendar', 'community-calendar-study-rooms'); ?></span>
                        <div class="calsys-dialog-title-row">
                            <h2 data-calsys-details-title></h2>
                            <button class="calsys-dialog-close" type="button" data-calsys-close-staff-details aria-label="<?php esc_attr_e('Close entry details', 'community-calendar-study-rooms'); ?>">&times;</button>
                        </div>
                    </div>
                    <dl class="calsys-staff-details-list">
                        <div data-calsys-details-row="when">
                            <dt><?php esc_html_e('When', 'community-calendar-study-rooms'); ?></dt>
                            <dd data-calsys-details-value="when"></dd>
                        </div>
                        <div data-calsys-details-row="type">
                            <dt><?php esc_html_e('Type', 'community-calendar-study-rooms'); ?></dt>
                            <dd data-calsys-details-value="type"></dd>
                        </div>
                        <div data-calsys-details-row="room">
                            <dt><?php esc_html_e('Room', 'community-calendar-study-rooms'); ?></dt>
                            <dd data-calsys-details-value="room"></dd>
                        </div>
                        <div data-calsys-details-row="initials">
                            <dt><?php esc_html_e('Staff initials', 'community-calendar-study-rooms'); ?></dt>
                            <dd data-calsys-details-value="initials"></dd>
                        </div>
                        <div data-calsys-details-row="notes">
                            <dt><?php esc_html_e('Notes', 'community-calendar-study-rooms'); ?></dt>
                            <dd data-calsys-details-value="notes"></dd>
                        </div>
                    </dl>
                    <div class="calsys-staff-details-actions" data-calsys-details-actions hidden>
                        <button type="button" data-calsys-edit-staff><?php esc_html_e('Edit entry', 'community-calendar-study-rooms'); ?></button>
                    </div>
                </section>
            </dialog>
        <?php endif; ?>
        <?php if ($staff_access && in_array($calendar_type, array('rooms', 'combined'), true)) : ?>
            <dialog class="calsys-modal calsys-room-details-dialog" aria-label="<?php esc_attr_e('Room booking details', 'community-calendar-study-rooms'); ?>">
                <section class="calsys-action-card calsys-staff-details-card">
                    <div class="calsys-action-card-heading">
                        <span class="calsys-action-kicker"><?php esc_html_e('Room calendar', 'community-calendar-study-rooms'); ?></span>
                        <div class="calsys-dialog-title-row">
                            <h2 data-calsys-room-details-title></h2>
                            <button class="calsys-dialog-close" type="button" data-calsys-close-room-details aria-label="<?php esc_attr_e('Close room booking details', 'community-calendar-study-rooms'); ?>">&times;</button>
                        </div>
                    </div>
                    <dl class="calsys-staff-details-list">
                        <div><dt><?php esc_html_e('Room', 'community-calendar-study-rooms'); ?></dt><dd data-calsys-room-details-value="room"></dd></div>
                        <div><dt><?php esc_html_e('When', 'community-calendar-study-rooms'); ?></dt><dd data-calsys-room-details-value="when"></dd></div>
                        <div><dt><?php esc_html_e('Status', 'community-calendar-study-rooms'); ?></dt><dd data-calsys-room-details-value="status"></dd></div>
                        <div><dt><?php esc_html_e('Name', 'community-calendar-study-rooms'); ?></dt><dd data-calsys-room-details-value="name"></dd></div>
                        <div><dt><?php esc_html_e('Email', 'community-calendar-study-rooms'); ?></dt><dd data-calsys-room-details-value="email"></dd></div>
                    </dl>
                    <div class="calsys-staff-details-actions" data-calsys-room-details-actions></div>
                </section>
            </dialog>
        <?php endif; ?>
        <?php if ($enable_views || $staff_access) : ?>
            <?php echo calsys_calendar_toolbar($month, $calendar_type, $view, $access_action ?? $calendar_type, $has_active_rooms, $enable_views); ?>
        <?php endif; ?>
    </section>
    <?php
    return ob_get_clean();
}

function calsys_selected_event_categories() {
    $raw_selected = wp_unslash($_GET['calsys_category'] ?? array());
    $categories = calsys_event_categories();
    if (!is_array($raw_selected)) {
        $raw_selected = array($raw_selected);
    }
    $selected = array();
    foreach ($raw_selected as $value) {
        if (!is_string($value)) {
            continue;
        }
        $key = sanitize_key($value);
        $category = $categories[$key] ?? null;
        if (!is_admin() && is_array($category) && !empty($category['hide_public_filter'])) {
            continue;
        }
        if ($category !== null && !in_array($key, $selected, true)) {
            $selected[] = $key;
        }
    }
    return $selected;
}

function calsys_selected_staff_types() {
    $raw_selected = wp_unslash($_GET['calsys_staff_type'] ?? array());
    $types = calsys_staff_types();
    if (!is_array($raw_selected)) {
        $raw_selected = array($raw_selected);
    }
    $selected = array();
    foreach ($raw_selected as $value) {
        if (!is_string($value)) {
            continue;
        }
        $key = sanitize_key($value);
        if (isset($types[$key]) && !in_array($key, $selected, true)) {
            $selected[] = $key;
        }
    }
    return $selected;
}

function calsys_staff_type_sql() {
    global $wpdb;
    $types = calsys_selected_staff_types();
    if (!$types) {
        return '';
    }
    $placeholders = implode(', ', array_fill(0, count($types), '%s'));
    return $wpdb->prepare(" AND entry_type IN ($placeholders)", $types);
}

function calsys_event_category_sql($column = 'e.category', $use_selection = true) {
    global $wpdb;
    $categories = $use_selection ? calsys_selected_event_categories() : array();
    if (!$categories) {
        $categories = array_keys(calsys_event_categories());
    }
    if (!$categories) {
        return ' AND 1=0';
    }
    $placeholders = implode(', ', array_fill(0, count($categories), '%s'));
    return $wpdb->prepare(" AND $column IN ($placeholders)", $categories);
}

function calsys_event_group_filter($key) {
    $value = isset($_GET[$key]) && is_string($_GET[$key]) ? wp_unslash($_GET[$key]) : 'all';
    return $value === 'yes' ? 'yes' : 'all';
}

function calsys_event_group_filter_sql() {
    $conditions = array();
    if (calsys_event_group_filter('calsys_recurring') === 'yes') {
        $conditions[] = "e.recurrence_group <> ''";
    }
    if (calsys_event_group_filter('calsys_series') === 'yes') {
        $conditions[] = 'e.series_id > 0';
    }
    return $conditions ? ' AND (' . implode(' OR ', $conditions) . ')' : '';
}

function calsys_hide_guest_room_bookings() {
    return !is_user_logged_in() && !empty(calsys_get_settings()['privacy']['hide_guest_room_bookings']);
}

/** Loads visible room bookings for a calendar range without exposing patron data publicly. */
function calsys_room_calendar_entries($grid_start, $grid_end, $include_event_bookings = false) {
    global $wpdb;
    if (calsys_hide_guest_room_bookings()) {
        return array();
    }
    $staff_access = current_user_can('manage_calendar_system');
    $include_event_bookings = $staff_access && $include_event_bookings;
    $staff_columns = $staff_access ? ', b.title AS booking_title, b.requester_name, b.requester_email, b.source_type, b.source_id, b.staff_initials, b.recurrence_group, b.public_program_title, b.public_program_description, b.room_buffer_minutes' : '';
    $event_columns = $include_event_bookings ? ', e.title AS event_title' : '';
    $staff_columns .= $staff_access ? ', s.title AS staff_title' : '';
    $event_join = $staff_access ? "LEFT JOIN " . calsys_table('staff_calendar') . " s ON b.source_type = 'staff' AND b.source_id = s.id" : '';
    if ($include_event_bookings) {
        $event_join .= " LEFT JOIN " . calsys_table('events') . " e ON b.source_type = 'event' AND b.source_id = e.id";
    }
    $bookings = $wpdb->get_results($wpdb->prepare(
        "SELECT b.id, b.room_id, r.name AS room_name, r.color AS room_color, r.color_mode AS room_color_mode, b.booking_date, b.starts_at, b.ends_at, b.event_starts_at, b.event_ends_at, b.status $staff_columns $event_columns
        FROM " . calsys_table('bookings') . " b
        INNER JOIN " . calsys_table('rooms') . " r ON r.id = b.room_id
        $event_join
        WHERE b.status IN ('pending', 'approved')
        " . ($include_event_bookings ? '' : "AND b.source_type <> 'event'") . "
        " . ($staff_access ? '' : "AND b.source_type <> 'private'") . "
        AND b.booking_date >= %s AND b.booking_date < %s
        ORDER BY b.booking_date ASC, b.starts_at ASC",
        $grid_start->format('Y-m-d'),
        $grid_end->format('Y-m-d')
    ));
    if (!is_array($bookings)) {
        error_log('CommonCalendar: unable to load room bookings for calendar: ' . $wpdb->last_error);
        return false;
    }

    $settings = calsys_get_settings();
    $entries = array();
    foreach ($bookings as $booking) {
        $event_booking = $include_event_bookings && ($booking->source_type ?? '') === 'event';
        $event_exists = $event_booking && is_string($booking->event_title);
        if ($event_booking && !$event_exists) {
            error_log('CommonCalendar: event-linked room booking has no matching event: ' . (int) $booking->id);
        }
        $detail = $booking->status === 'pending' && ($staff_access || $settings['privacy']['show_room_status'])
            ? __('Request pending approval', 'community-calendar-study-rooms')
            : '';
        if ($event_booking) {
            $detail = $event_exists
                ? sprintf(__('Event: %s', 'community-calendar-study-rooms'), $booking->event_title)
                : __('Event booking', 'community-calendar-study-rooms');
        }
        $title = $staff_access || $settings['privacy']['show_room_names']
            ? $booking->room_name
            : __('Reserved room', 'community-calendar-study-rooms');
        $program_title = $booking->status === 'approved' ? ($booking->public_program_title ?? '') : '';
        $booking_title = ($booking->booking_title ?? '') ?: ($program_title !== '' ? $program_title : (($booking->staff_title ?? '') ?: ($booking->requester_name ?? '')));
        if ($include_event_bookings) {
            $title = (($booking->source_type ?? '') === 'event' ? ($booking->event_title ?? '') : $booking_title)
                ?: __('Room booking', 'community-calendar-study-rooms');
        }
        $entries[] = (object) array(
            'id' => $booking->id,
            'room_id' => $booking->room_id,
            'room_name' => $staff_access ? $booking->room_name : '',
            'room_color' => $staff_access || $settings['privacy']['show_room_names'] ? $booking->room_color : '',
            'room_color_mode' => $staff_access || $settings['privacy']['show_room_names'] ? $booking->room_color_mode : 'background',
            'title' => $title,
            'starts_at' => $booking->booking_date . ' ' . $booking->starts_at,
            'ends_at' => $booking->booking_date . ' ' . $booking->ends_at,
            // public calendars leave out setup/cleanup, only the staff room calendar shows it
            'shown_start' => $include_event_bookings ? null : ($booking->event_starts_at ?? null),
            'shown_end' => $include_event_bookings ? null : ($booking->event_ends_at ?? null),
            'all_day' => 0,
            'calendar_type' => 'room',
            'status' => $booking->status,
            'requester_name' => $staff_access ? $booking->requester_name : '',
            'requester_email' => $staff_access ? $booking->requester_email : '',
            'booking_title' => $staff_access ? $booking_title : '',
            'room_buffer_minutes' => $staff_access ? (int) ($booking->room_buffer_minutes ?? 0) : 0,
            'event_starts_at' => $staff_access ? ($booking->event_starts_at ?? null) : null,
            'event_ends_at' => $staff_access ? ($booking->event_ends_at ?? null) : null,
            'public_program_title' => $staff_access ? ($booking->public_program_title ?? '') : '',
            'public_program_description' => $staff_access ? ($booking->public_program_description ?? '') : '',
            'source_type' => $staff_access ? ($booking->source_type ?? '') : '',
            'source_id' => $staff_access ? ($booking->source_id ?? 0) : 0,
            'source_event_exists' => $event_exists,
            'staff_initials' => $staff_access ? ($booking->staff_initials ?? '') : '',
            'recurrence_group' => $staff_access ? ($booking->recurrence_group ?? '') : '',
            'calendar_detail' => $detail,
        );
    }
    return $entries;
}

function calsys_public_room_programs($grid_start, $grid_end) {
    global $wpdb;
    $category = calsys_get_settings()['calendar_display']['public_program_category'];
    $selected = calsys_selected_event_categories();
    $recurring = calsys_event_group_filter('calsys_recurring') === 'yes';
    $series = calsys_event_group_filter('calsys_series') === 'yes';
    if (($selected && !in_array($category, $selected, true)) || ($series && !$recurring)) {
        return array();
    }
    $group_sql = $recurring ? " AND b.recurrence_group <> ''" : '';
    $bookings = $wpdb->get_results($wpdb->prepare(
        "SELECT b.id, b.public_program_title, b.public_program_description, b.booking_date, b.starts_at, b.ends_at, b.event_starts_at, b.event_ends_at, b.recurrence_group
        FROM " . calsys_table('bookings') . " b
        WHERE b.status = 'approved' AND b.public_program_title <> ''
        AND b.booking_date >= %s AND b.booking_date < %s $group_sql
        ORDER BY b.booking_date, b.starts_at, b.id",
        $grid_start->format('Y-m-d'),
        $grid_end->format('Y-m-d')
    ));
    if (!is_array($bookings)) {
        error_log('CommonCalendar: unable to load public room programs: ' . $wpdb->last_error);
        return false;
    }
    $programs = array();
    foreach ($bookings as $booking) {
        $programs[] = (object) array(
            'id' => -(int) $booking->id,
            'title' => $booking->public_program_title,
            'description' => $booking->public_program_description ?? '',
            'starts_at' => !empty($booking->event_starts_at) ? $booking->event_starts_at : $booking->booking_date . ' ' . $booking->starts_at,
            'ends_at' => !empty($booking->event_ends_at) ? $booking->event_ends_at : $booking->booking_date . ' ' . $booking->ends_at,
            'category' => $category,
            'status' => 'published',
            'calendar_type' => 'event',
            'is_room_program' => true,
            'all_day' => 0,
            'capacity' => 0,
            'registration_count' => 0,
            'registration_enabled' => 0,
            'image_id' => 0,
            'recurrence_group' => $booking->recurrence_group,
        );
    }
    return $programs;
}

/** Builds an events-only, rooms-only, or combined public calendar and its dialogs. */
function calsys_event_calendar_view($dialog_events = array(), $calendar_mode = 'combined') {
    global $wpdb;
    if (!in_array($calendar_mode, array('events', 'rooms', 'combined'), true)) {
        $calendar_mode = 'combined';
    }
    $month = calsys_calendar_month();
    list($view, $selected_date) = calsys_calendar_view_state($month);
    $month = $selected_date->modify('first day of this month');
    list($grid_start, $grid_end) = calsys_calendar_range($month, $view, $selected_date);
    $events = array();
    if (in_array($calendar_mode, array('events', 'rooms', 'combined'), true)) {
        $category_sql = calsys_event_category_sql() . calsys_event_group_filter_sql();
        $start_sql = 'e.starts_at';
        $end_sql = 'e.ends_at';
        if (current_user_can('manage_calendar_system')) {
            $start_sql = 'DATE_SUB(e.starts_at, INTERVAL IF(e.room_id > 0, e.room_buffer_minutes, 0) MINUTE)';
            $end_sql = 'DATE_ADD(e.ends_at, INTERVAL IF(e.room_id > 0, e.room_buffer_minutes, 0) MINUTE)';
        }
        $events = $wpdb->get_results($wpdb->prepare(
            "SELECT e.id, e.title, e.description, e.starts_at, e.ends_at, e.capacity, e.status, e.category, e.registration_fields,
            e.registration_enabled, e.registration_recipients, e.image_id, e.flyer_image_id, e.room_buffer_minutes, e.facebook_days_before, e.facebook_post_status, e.facebook_post_message, e.show_registration_counts, e.show_registration_capacity, e.recurrence_group, e.staff_initials, e.series_id, e.register_all_recurrences,
            e.room_id,
            (SELECT r.color FROM " . calsys_table('rooms') . " r WHERE r.id = e.room_id) AS room_color,
            (SELECT r.color_mode FROM " . calsys_table('rooms') . " r WHERE r.id = e.room_id) AS room_color_mode,
            0 AS all_day, 'event' AS calendar_type,
            (SELECT COUNT(*) FROM " . calsys_table('registrations') . " r WHERE r.event_id = e.id) AS registration_count
            FROM " . calsys_table('events') . " e
            WHERE e.status = 'published' AND $start_sql < %s AND $end_sql >= %s $category_sql
            ORDER BY e.starts_at ASC",
            $grid_end->format('Y-m-d H:i:s'),
            $grid_start->format('Y-m-d H:i:s')
        ));
        if (!is_array($events)) {
            error_log('CommonCalendar: unable to load calendar events: ' . $wpdb->last_error);
            return '<div class="calsys-calendar-widget calsys-calendar-widget-events">' .
                '<div class="calsys-notice" role="status">' .
                esc_html__('The event calendar is temporarily unavailable. Please contact the site administrator.', 'community-calendar-study-rooms') .
                '</div></div>';
        }
        $programs = calsys_public_room_programs($grid_start, $grid_end);
        if ($programs === false) {
            return '<div class="calsys-calendar-widget calsys-calendar-widget-events"><div class="calsys-notice" role="status">' .
                esc_html__('The event calendar is temporarily unavailable. Please contact the site administrator.', 'community-calendar-study-rooms') .
                '</div></div>';
        }
        $events = array_merge($events, $programs);
        usort($events, function ($a, $b) {
            return strcmp($a->starts_at, $b->starts_at);
        });
    }
    $room_entries = array();
    if (in_array($calendar_mode, array('rooms', 'combined'), true)) {
        $room_entries = calsys_room_calendar_entries($grid_start, $grid_end);
        if ($room_entries === false) {
            return '<div class="calsys-calendar-widget calsys-calendar-widget-events">' .
                '<div class="calsys-notice" role="status">' .
                esc_html__('The calendar is temporarily unavailable. Please contact the site administrator.', 'community-calendar-study-rooms') .
                '</div></div>';
        }
    }
    $calendar_entries = array_merge($events, $room_entries);
    foreach ($events as $event) {
        $categories = calsys_event_categories();
        $category_data = $categories[$event->category] ?? null;
        if (is_array($category_data)) {
            $event->category_label = $category_data['label'] ?? '';
            $event->category_color = $category_data['color'] ?? '';
            $event->category_color_mode = $category_data['color_mode'] ?? 'background';
        } else {
            // Handle legacy string format
            $event->category_label = is_string($category_data) ? $category_data : '';
            $event->category_color = '';
        }
        $details = array();
        if (calsys_show_public_registration_counts($event)) {
            $details[] = sprintf(
                _n('%d registered', '%d registered', (int) $event->registration_count, 'community-calendar-study-rooms'),
                (int) $event->registration_count
            );
        }
        $capacity = calsys_event_capacity($event->capacity);
        if ($capacity > 0 && calsys_show_public_registration_capacity($event)) {
            $details[] = sprintf(__('Capacity: %d', 'community-calendar-study-rooms'), $capacity);
        }
        $event->calendar_detail = implode(' · ', $details);
    }
    $all_dialog_events = array();
    $events_for_dialogs = in_array($calendar_mode, array('events', 'rooms', 'combined'), true)
        ? array_merge($events, is_array($dialog_events) ? $dialog_events : array())
        : array();
    foreach ($events_for_dialogs as $dialog_event) {
        $all_dialog_events[(int) $dialog_event->id] = $dialog_event;
    }
    $output = '<div class="calsys-calendar-widget calsys-calendar-widget-' . esc_attr($calendar_mode) . '">';
    $output .= calsys_public_notice(true);
    $calendar_title = $calendar_mode === 'events' || calsys_hide_guest_room_bookings()
        ? __('Events', 'community-calendar-study-rooms')
        : ($calendar_mode === 'rooms'
            ? __('Room bookings and upcoming events', 'community-calendar-study-rooms')
            : __('Events and room bookings', 'community-calendar-study-rooms'));
    $custom_title = calsys_get_settings()['calendar_display']['combined_title'];
    if ($calendar_mode === 'combined' && $custom_title !== '') {
        $calendar_title = $custom_title;
    }
    $render_mode = $calendar_mode === 'rooms' ? 'combined' : $calendar_mode;
    $output .= calsys_render_calendar($calendar_title, $calendar_entries, $month, $render_mode, $view, $selected_date, true, $calendar_mode);
    $output .= calsys_render_event_registration_forms(array_values($all_dialog_events), true);
    if (current_user_can('manage_calendar_system')) {
        $output .= calsys_front_event_form();
    }
    if (in_array($calendar_mode, array('rooms', 'combined'), true)) {
        $output .= calsys_front_room_form();
    }
    return $output . '</div>';
}

function calsys_event_calendar_shortcode() {
    return calsys_event_calendar_view();
}
add_shortcode('calendar_event_calendar', 'calsys_event_calendar_shortcode');

function calsys_events_calendar_shortcode() {
    return calsys_event_calendar_view(array(), 'events');
}
add_shortcode('calendar_events', 'calsys_events_calendar_shortcode');

function calsys_rooms_calendar_shortcode() {
    calsys_disable_calendar_page_cache();
    if (!current_user_can('manage_calendar_system')) {
        return '<div class="calsys-calendar-widget calsys-calendar-widget-rooms">' .
            calsys_staff_access_link() .
            '<div class="calsys-notice" role="status">' . esc_html__('The room calendar is available to staff only.', 'community-calendar-study-rooms') . '</div>' .
            '</div>';
    }

    $month = calsys_calendar_month();
    list($view, $selected_date) = calsys_calendar_view_state($month);
    $month = $selected_date->modify('first day of this month');
    list($grid_start, $grid_end) = calsys_calendar_range($month, $view, $selected_date);
    $entries = calsys_room_calendar_entries($grid_start, $grid_end, true);
    if ($entries === false) {
        return '<div class="calsys-calendar-widget calsys-calendar-widget-rooms"><div class="calsys-notice" role="status">' .
            esc_html__('The room calendar could not be loaded. Please contact the site administrator.', 'community-calendar-study-rooms') .
            '</div></div>';
    }

    return '<div class="calsys-calendar-widget calsys-calendar-widget-rooms">' .
        calsys_public_notice(true) .
        calsys_render_calendar(__('Room bookings', 'community-calendar-study-rooms'), $entries, $month, 'rooms', $view, $selected_date, true, 'rooms') .
        calsys_front_room_form() .
        '</div>';
}
add_shortcode('calendar_rooms', 'calsys_rooms_calendar_shortcode');

function calsys_combined_calendar_shortcode() {
    return calsys_event_calendar_view(array(), 'combined');
}
add_shortcode('calendar_combined', 'calsys_combined_calendar_shortcode');

/** Renders a compact list of three to five upcoming event cards. */
function calsys_upcoming_events_shortcode($attributes = array()) {
    global $wpdb;
    $attributes = shortcode_atts(array('count' => 3), $attributes, 'calendar_upcoming_events');
    $count = absint($attributes['count']);
    $count = min(5, max(3, $count ?: 3));
    $category_sql = calsys_event_category_sql() . calsys_event_group_filter_sql();
    $now = current_time('mysql');
    $events = $wpdb->get_results($wpdb->prepare(
        "SELECT e.*, (SELECT COUNT(*) FROM " . calsys_table('registrations') . " r WHERE r.event_id = e.id) AS registration_count
        FROM " . calsys_table('events') . " e
        WHERE e.status = %s AND e.ends_at > %s $category_sql
        ORDER BY e.starts_at ASC LIMIT %d",
        'published',
        $now,
        $count
    ));
    if (!is_array($events)) {
        error_log('CommonCalendar: unable to load upcoming event cards: ' . $wpdb->last_error);
        return '<div class="calsys-upcoming-events"><div class="calsys-notice" role="status">' .
            esc_html__('Upcoming events are temporarily unavailable. Please contact the site administrator.', 'community-calendar-study-rooms') .
            '</div></div>';
    }
    if (!$events) {
        return '<div class="calsys-upcoming-events">' . calsys_public_notice(true) . '<p>' .
            esc_html__('There are no upcoming events right now.', 'community-calendar-study-rooms') .
            '</p></div>';
    }

    $categories = calsys_event_categories();
    $show_categories = calsys_show_public_category_labels();
    ob_start();
    ?>
    <div class="calsys-upcoming-events">
        <?php echo calsys_public_notice(true); ?>
        <div class="calsys-upcoming-events-grid">
            <?php foreach ($events as $event) : ?>
                <?php
                $category = $categories[$event->category] ?? '';
                $category_label = is_array($category) ? ($category['label'] ?? '') : $category;
                ?>
                <article class="calsys-upcoming-event-card">
                    <?php if (!empty($event->image_id)) : ?>
                        <button
                            type="button"
                            class="calsys-upcoming-event-image-link"
                            data-calsys-open-event-details="<?php echo esc_attr($event->id); ?>"
                            aria-label="<?php echo esc_attr(sprintf(__('View details for %s', 'community-calendar-study-rooms'), $event->title)); ?>">
                            <?php echo wp_get_attachment_image((int) $event->image_id, 'medium_large', false, array('class' => 'calsys-upcoming-event-image', 'loading' => 'lazy')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </button>
                    <?php endif; ?>
                    <div class="calsys-upcoming-event-content">
                        <div class="calsys-upcoming-event-heading">
                            <h3><button type="button" class="calsys-event-title-link" data-calsys-open-event-details="<?php echo esc_attr($event->id); ?>"><?php echo esc_html($event->title); ?></button></h3>
                            <?php if ($event->starts_at <= $now) : ?>
                                <span class="calsys-upcoming-event-live"><?php esc_html_e('Happening now', 'community-calendar-study-rooms'); ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="calsys-upcoming-event-meta">
                            <span class="calsys-upcoming-event-date"><?php echo esc_html(mysql2date(get_option('date_format') . ' g:i A', $event->starts_at)); ?></span>
                            <?php if ($show_categories && $category_label !== '') : ?>
                                <span class="calsys-upcoming-event-category"><?php echo esc_html($category_label); ?></span>
                            <?php endif; ?>
                        </p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php echo calsys_render_event_registration_forms($events); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('calendar_upcoming_events', 'calsys_upcoming_events_shortcode');

function calsys_registration_form_fields($fields) {
    if (!$fields) {
        return '';
    }
    ob_start();
    ?>
    <div class="calsys-registration-custom-fields">
        <?php foreach (array_values($fields) as $index => $field) :
            $name = 'registration_fields[' . $index . ']';
            $required = !empty($field['required']);
            ?>
            <p class="calsys-form-wide">
                <?php if ($field['type'] === 'checkbox') : ?>
                    <label class="calsys-checkbox-label"><input name="<?php echo esc_attr($name); ?>" type="checkbox" value="1" <?php if ($required) : ?>required<?php endif; ?>> <?php echo esc_html($field['label']); ?></label>
                <?php else : ?>
                    <label><?php echo esc_html($field['label']); ?>
                <?php if ($field['type'] === 'textarea') : ?>
                    <textarea name="<?php echo esc_attr($name); ?>" rows="3" maxlength="1000" <?php if ($required) : ?>required<?php endif; ?>></textarea>
                <?php elseif ($field['type'] === 'select') : ?>
                    <select name="<?php echo esc_attr($name); ?>" <?php if ($required) : ?>required<?php endif; ?>>
                        <option value=""><?php esc_html_e('Choose an option', 'community-calendar-study-rooms'); ?></option>
                        <?php foreach ($field['options'] as $option) : ?><option value="<?php echo esc_attr($option); ?>"><?php echo esc_html($option); ?></option><?php endforeach; ?>
                    </select>
                <?php else : ?>
                    <input name="<?php echo esc_attr($name); ?>" type="<?php echo esc_attr($field['type'] === 'email' ? 'email' : ($field['type'] === 'phone' ? 'tel' : 'text')); ?>" maxlength="500" <?php if ($required) : ?>required<?php endif; ?>>
                <?php endif; ?>
                    </label>
                <?php endif; ?>
            </p>
        <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}

function calsys_render_event_registration_forms($events, $calendar_edit = false) {
    global $wpdb;
    $registration_settings = calsys_get_settings()['event_registration'];
    $series_ids = array();
    foreach ($events as $event) {
        if (!empty($event->series_id)) {
            $series_ids[] = (int) $event->series_id;
        }
    }
    $series_events = array();
    $series_details = array();
    $series_error = false;
    if ($series_ids) {
        $series_ids = array_values(array_unique($series_ids));
        $placeholders = implode(', ', array_fill(0, count($series_ids), '%d'));
        $related = $wpdb->get_results($wpdb->prepare(
            "SELECT e.id, e.title, e.starts_at, e.registration_enabled, e.registration_fields, e.series_id, s.name AS series_name
            FROM " . calsys_table('events') . " e INNER JOIN " . calsys_table('series') . " s ON s.id = e.series_id
            WHERE e.status = 'published' AND e.series_id IN ($placeholders) ORDER BY e.starts_at, e.id",
            $series_ids
        ));
        if (!is_array($related) || $wpdb->last_error) {
            error_log('CommonCalendar: unable to load series events: ' . $wpdb->last_error);
            $series_error = true;
        } else {
            foreach ($related as $related_event) {
                $series_events[(int) $related_event->series_id][] = $related_event;
            }
        }
    }
    ob_start();
    foreach ($events as $event) {
        $related = $series_events[(int) ($event->series_id ?? 0)] ?? array();
        $event_fields = calsys_decode_registration_fields($event->registration_fields ?? '');
        $capacity = calsys_event_capacity($event->capacity);
        $full = $capacity > 0 && (int) $event->registration_count >= $capacity;
        $registration_available = !empty($event->registration_enabled) && !empty($registration_settings['enabled']);
        $registration_open = $registration_available && calsys_event_registration_is_open($event->starts_at);
        $choices = array();
        if ($registration_open) {
            foreach ($related as $related_event) {
                $related_id = (int) $related_event->id;
                if ($related_id === (int) $event->id || empty($related_event->registration_enabled)) {
                    continue;
                }
                if (!isset($series_details[$related_id]['open'])) {
                    $series_details[$related_id]['open'] = calsys_event_registration_is_open($related_event->starts_at);
                }
                if ($series_details[$related_id]['open']) {
                    if (!isset($series_details[$related_id]['fields'])) {
                        $series_details[$related_id]['fields'] = calsys_decode_registration_fields($related_event->registration_fields ?? '');
                    }
                    if ($series_details[$related_id]['fields'] === $event_fields) {
                        $choices[$related_id] = true;
                    }
                }
            }
        }
        $series_markup = '';
        if ($series_error && !empty($event->series_id)) {
            $series_markup = '<p class="calsys-series-error">' . esc_html__('Series events could not be loaded. Please contact staff.', 'community-calendar-study-rooms') . '</p>';
        } elseif ($related) {
            $series_markup = '<details class="calsys-series-selection"><summary>' .
                esc_html(sprintf(__('Events in %s', 'community-calendar-study-rooms'), $related[0]->series_name)) . '</summary><div class="calsys-series-content">';
            if ($choices) {
                $series_markup .= '<p class="calsys-series-help">' . esc_html__('Select other open events with matching registration questions. Full or unavailable events will be reported after submission.', 'community-calendar-study-rooms') . '</p>';
                $series_markup .= '<label class="calsys-checkbox-label calsys-series-select-all"><input type="checkbox" name="series_select_all" value="1" data-calsys-select-series-events> ' . esc_html__('Select all eligible events', 'community-calendar-study-rooms') . '</label>';
            }
            $series_markup .= '<ul class="calsys-series-list">';
            foreach ($related as $related_event) {
                $id = (int) $related_event->id;
                if (!isset($series_details[$id]['title'])) {
                    $series_details[$id]['title'] = esc_html($related_event->title);
                    $series_details[$id]['date'] = esc_html(mysql2date(get_option('date_format') . ' g:i A', $related_event->starts_at));
                }
                $title = $series_details[$id]['title'];
                $date = $series_details[$id]['date'];
                $series_markup .= '<li>';
                if (isset($choices[$id])) {
                    $series_markup .= '<label class="calsys-checkbox-label"><input type="checkbox" name="series_events[]" value="' . esc_attr($id) . '"><span><strong>' . $title . '</strong><span class="calsys-series-date">' . $date . '</span></span></label>';
                } elseif ($id === (int) $event->id && $registration_open) {
                    $series_markup .= '<label class="calsys-checkbox-label"><input type="checkbox" checked disabled><span><strong>' . $title . '</strong><span class="calsys-series-date">' . $date . '</span><span class="calsys-series-status">' . esc_html__('This event (required)', 'community-calendar-study-rooms') . '</span></span></label>';
                } else {
                    $status = $id === (int) $event->id ? __('This event', 'community-calendar-study-rooms') :
                        ($registration_open ? __('Not available for combined registration', 'community-calendar-study-rooms') : '');
                    $series_markup .= '<div class="calsys-series-event"><strong>' . $title . '</strong><span class="calsys-series-date">' . $date . '</span>';
                    if ($status !== '') {
                        $series_markup .= '<span class="calsys-series-status">' . esc_html($status) . '</span>';
                    }
                    $series_markup .= '</div>';
                }
                $series_markup .= '</li>';
            }
            $series_markup .= '</ul></div></details>';
        }
        echo '<dialog class="calsys-modal calsys-registration-dialog" data-calsys-registration-dialog="' . esc_attr($event->id) . '" aria-label="' . esc_attr(sprintf(__('Details for %s', 'community-calendar-study-rooms'), $event->title)) . '">';
        echo '<section class="calsys-action-card calsys-event-registration">';
        echo '<div class="calsys-action-card-heading"><div class="calsys-dialog-title-row"><h2>' . esc_html($event->title) . '</h2>';
        echo '<button class="calsys-dialog-close" type="button" data-calsys-close-registration aria-label="' . esc_attr__('Close event details', 'community-calendar-study-rooms') . '">&times;</button></div>';
        echo '<p class="calsys-event-date">' . esc_html(mysql2date(get_option('date_format') . ' g:i A', $event->starts_at)) . ' - ' . esc_html(mysql2date('g:i A', $event->ends_at)) . '</p></div>';
        if (!empty($event->image_id)) {
            echo '<div class="calsys-event-detail-image">' . wp_get_attachment_image((int) $event->image_id, 'large', false, array('loading' => 'lazy')) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        if ($event->description !== '') {
            echo '<div class="calsys-event-description">' . wpautop(wp_kses_post($event->description)) . '</div>';
        }
        if (!$registration_open) {
            echo $series_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        if (empty($event->is_room_program) && $registration_settings['form_intro'] !== '') {
            echo '<p class="calsys-registration-intro">' . esc_html($registration_settings['form_intro']) . '</p>';
        }
        if (empty($event->is_room_program) && !$registration_available) {
            echo '<p class="calsys-registration-full">' . esc_html($registration_settings['disabled_message']) . '</p>';
        } elseif ($registration_available && !$registration_open) {
            echo '<p class="calsys-registration-full">' . esc_html($registration_settings['closed_message']) . '</p>';
        } elseif ($registration_available) {
            if ($full) {
                echo '<p class="calsys-registration-full">' . esc_html($registration_settings['full_message']) . ' ' .
                    esc_html__('Join the waitlist to be registered automatically if a place becomes available.', 'community-calendar-study-rooms') . '</p>';
            }
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="calsys-form calsys-action-form">';
            wp_nonce_field('calsys_register_event');
            echo '<input type="hidden" name="action" value="calsys_register_event">';
            echo '<input type="hidden" name="event_id" value="' . esc_attr($event->id) . '">';
            if ($full) {
                echo '<input type="hidden" name="join_waitlist" value="1">';
            }
            if ($registration_settings['show_privacy_notice']) {
                echo calsys_privacy_note($registration_settings['privacy_notice']);
            }
            echo '<div class="calsys-form-grid"><p><label>' . esc_html($registration_settings['name_label']) . '<input name="name" type="text" autocomplete="name" maxlength="200" required></label></p>';
            echo '<p><label>' . esc_html($registration_settings['email_label']) . '<input name="email" type="email" autocomplete="email" maxlength="200" required></label></p></div>';
            echo calsys_registration_form_fields($event_fields);
            echo $series_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            if (!empty($event->register_all_recurrences) && !empty($event->recurrence_group)) {
                echo '<p><label class="calsys-checkbox-label"><input name="all_recurrences" type="checkbox" value="1"> ' .
                    esc_html__('Also register for all upcoming recurring events', 'community-calendar-study-rooms') . '</label></p>';
            }
            if (calsys_get_settings()['notifications']['email_event_reminders']) {
                echo '<p class="calsys-form-wide"><label class="calsys-checkbox-label"><input name="reminder_opt_in" type="checkbox" value="1"> ' .
                    esc_html($registration_settings['reminder_label']) . '</label></p>';
            }
            echo '<div class="calsys-action-buttons"><button type="submit">' . esc_html($full ? __('Join waitlist', 'community-calendar-study-rooms') : $registration_settings['submit_label']) . '</button></div>';
            echo '</form>';
        }

        if ($calendar_edit && current_user_can('manage_calendar_system')) {
            echo '<div class="calsys-staff-details-actions" data-calsys-event-details-actions hidden></div>';
        }
        echo '</section></dialog>';
    }
    return ob_get_clean();
}

/** Backwards-compatible shortcode callback for the unified calendar. */
function calsys_room_calendar_shortcode() {
    return calsys_event_calendar_view();
}
add_shortcode('calendar_room_calendar', 'calsys_room_calendar_shortcode');

function calsys_staff_calendar_shortcode() {
    if (!current_user_can('manage_calendar_system')) {
        return '<div class="calsys-calendar-widget calsys-calendar-widget-staff">' .
            calsys_staff_access_link() .
            '<div class="calsys-notice" role="status">' . esc_html__('The staff calendar is available to staff only.', 'community-calendar-study-rooms') . '</div>' .
            '</div>';
    }
    global $wpdb;
    $month = calsys_calendar_month();
    $grid_start = $month->modify('-' . (((int) $month->format('w') - calsys_week_start_day() + 7) % 7) . ' days');
    $grid_end = $grid_start->modify('+42 days');
    $entries = $wpdb->get_results($wpdb->prepare(
        "SELECT id, title, entry_type, starts_at, ends_at, all_day, room_id, staff_initials, notes, recurrence_group, room_buffer_minutes
        FROM " . calsys_table('staff_calendar') . "
        WHERE DATE_SUB(starts_at, INTERVAL room_buffer_minutes MINUTE) < %s
        AND DATE_ADD(ends_at, INTERVAL room_buffer_minutes MINUTE) >= %s " . calsys_staff_type_sql() . "
        ORDER BY starts_at ASC",
        $grid_end->format('Y-m-d H:i:s'),
        $grid_start->format('Y-m-d H:i:s')
    ));
    if (!is_array($entries)) {
        error_log('CommonCalendar: unable to load staff calendar: ' . $wpdb->last_error);
        return '<div class="calsys-calendar-widget calsys-calendar-widget-staff"><div class="calsys-notice" role="status">' .
            esc_html__('The staff calendar could not be loaded. Please contact the site administrator.', 'community-calendar-study-rooms') .
            '</div></div>';
    }
    foreach ($entries as $entry) {
        $entry->calendar_type = 'staff';
        $types = calsys_staff_types();
        $entry->calendar_detail = $types[$entry->entry_type] ?? __('Other', 'community-calendar-study-rooms');
    }
    return '<div class="calsys-calendar-widget calsys-calendar-widget-staff">' .
        calsys_public_notice(true) .
        calsys_staff_access_link('staff') .
        calsys_render_tasks() .
        calsys_render_calendar(__('Staff calendar', 'community-calendar-study-rooms'), $entries, $month, 'staff') .
        calsys_front_staff_form() .
        '</div>';
}
add_shortcode('calendar_staff_calendar', 'calsys_staff_calendar_shortcode');

function calsys_events_shortcode() {
    global $wpdb;
    $category_sql = calsys_event_category_sql() . calsys_event_group_filter_sql();
    $events = $wpdb->get_results($wpdb->prepare(
        "SELECT e.*, (SELECT COUNT(*) FROM " . calsys_table('registrations') . " r WHERE r.event_id = e.id) AS registration_count
        FROM " . calsys_table('events') . " e
        WHERE e.status = %s AND e.starts_at > %s $category_sql
        ORDER BY e.starts_at ASC",
        'published',
        current_time('mysql')
    ));
    if (!is_array($events)) {
        error_log('CommonCalendar: unable to load events list: ' . $wpdb->last_error);
        return '<div class="calsys-events"><div class="calsys-notice" role="status">' .
            esc_html__('Events are temporarily unavailable. Please contact the site administrator.', 'community-calendar-study-rooms') .
            '</div></div>';
    }
    ob_start();
    echo '<div class="calsys-events">';
    echo calsys_event_calendar_view($events); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    if (!current_user_can('manage_calendar_system') && !$events) {
        echo '<p>' . esc_html__('There are no upcoming events right now.', 'community-calendar-study-rooms') . '</p>';
    }
    if (!current_user_can('manage_calendar_system')) {
        $registration_settings = calsys_get_settings()['event_registration'];
        foreach ($events as $event) {
            $capacity = calsys_event_capacity($event->capacity);
            $full = $capacity > 0 && (int) $event->registration_count >= $capacity;
            echo '<article class="calsys-event" id="calsys-event-registration-' . esc_attr($event->id) . '">';
            if (!empty($event->image_id)) {
                echo wp_get_attachment_image((int) $event->image_id, 'medium', false, array('class' => 'calsys-event-image', 'loading' => 'lazy')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
            echo '<h2><button class="calsys-event-title-link" type="button" data-calsys-open-event-details="' . esc_attr($event->id) . '">' . esc_html($event->title) . '</button></h2>';
            echo '<p class="calsys-event-date">' . esc_html(mysql2date(get_option('date_format') . ' g:i A', $event->starts_at)) . ' - ' . esc_html(mysql2date('g:i A', $event->ends_at)) . '</p>';
            $categories = calsys_event_categories();
            if (calsys_show_public_category_labels() && isset($categories[$event->category])) {
                $category_data = $categories[$event->category];
                $label = is_array($category_data) ? ($category_data['label'] ?? '') : $category_data;
                if ($label) {
                    echo '<p class="calsys-event-category">' . esc_html($label) . '</p>';
                }
            }
            if ($event->description !== '') {
                echo '<div class="calsys-event-description">' . wpautop(wp_kses_post($event->description)) . '</div>';
            }
            if (calsys_show_public_registration_counts($event)) {
                echo '<p>' . esc_html(sprintf(_n('%d registered', '%d registered', (int) $event->registration_count, 'community-calendar-study-rooms'), (int) $event->registration_count)) . '</p>';
            }
            if ($capacity > 0 && calsys_show_public_registration_capacity($event)) {
                echo '<p>' . esc_html(sprintf(__('Capacity: %d', 'community-calendar-study-rooms'), $capacity)) . '</p>';
            }
            if (!$registration_settings['enabled'] || empty($event->registration_enabled)) {
                echo '<p>' . esc_html($registration_settings['disabled_message']) . '</p>';
            } elseif (!calsys_event_registration_is_open($event->starts_at)) {
                echo '<p>' . esc_html($registration_settings['closed_message']) . '</p>';
            } elseif ($full) {
                echo '<p>' . esc_html($registration_settings['full_message']) . '</p>';
            } else {
                echo '<button class="calsys-day-action" type="button" data-calsys-open-registration="' . esc_attr($event->id) . '">' . esc_html($registration_settings['submit_label']) . '</button>';
            }
            echo '</article>';
        }
    }
    echo '</div>';
    return ob_get_clean();
}
add_shortcode('calendar_system', 'calsys_events_shortcode');

function calsys_room_request_shortcode() {
    calsys_disable_calendar_page_cache();
    return '<div class="calsys-calendar-widget calsys-calendar-widget-rooms">' .
        calsys_public_notice(true) .
        calsys_front_room_form(true) .
        '</div>';
}
add_shortcode('calendar_room_request', 'calsys_room_request_shortcode');
