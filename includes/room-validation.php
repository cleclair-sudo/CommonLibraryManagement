<?php
if (!defined('ABSPATH')) {
    exit;
}

/** Parses a submitted local datetime and returns its database representation. */
function calsys_parse_datetime($value) {
    if (is_array($value)) {
        if (count($value) !== 2 || !is_string($value[0] ?? null) || !is_string($value[1] ?? null)) {
            return false;
        }
        $value = $value[0] . 'T' . $value[1];
    }
    if (!is_string($value)) {
        return false;
    }
    $value = sanitize_text_field(wp_unslash($value));
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, wp_timezone());
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d\TH:i') !== $value) {
        return false;
    }
    return $date->format('Y-m-d H:i:s');
}

function calsys_parse_room_buffer($value) {
    return in_array($value, array('0', '30', '60'), true) ? (int) $value : false;
}

function calsys_public_room_buffer_times($date, $start, $end, $minutes) {
    $start_at = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $start, wp_timezone());
    $end_at = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $end, wp_timezone());
    if (!$start_at || !$end_at || $start_at->format('Y-m-d H:i') !== $date . ' ' . $start ||
        $end_at->format('Y-m-d H:i') !== $date . ' ' . $end || $end_at <= $start_at ||
        !in_array($minutes, array(0, 30, 60), true)) {
        return false;
    }
    $start_at = $start_at->modify('-' . $minutes . ' minutes');
    $end_at = $end_at->modify('+' . $minutes . ' minutes');
    if ($start_at->format('Y-m-d') !== $date || $end_at->format('Y-m-d') !== $date) {
        return false;
    }
    return array($start_at->format('H:i'), $end_at->format('H:i'));
}

function calsys_room_duration_exceeds_limit($start, $end, $limit) {
    if (!$limit || !is_string($start) || !is_string($end) ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $start) ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $end) || $start >= $end) {
        return false;
    }
    return ((int) substr($end, 0, 2) * 60 + (int) substr($end, 3, 2)) -
        ((int) substr($start, 0, 2) * 60 + (int) substr($start, 3, 2)) > $limit;
}

function calsys_advance_booking_last_date($max_advance_months) {
    if (!$max_advance_months) {
        return '';
    }
    $current_month = substr(current_time('Y-m-d'), 0, 7) . '-01';
    return DateTimeImmutable::createFromFormat('!Y-m-d', $current_month, wp_timezone())
        ->add(DateInterval::createFromDateString($max_advance_months . ' months'))
        ->sub(DateInterval::createFromDateString('1 day'))
        ->format('Y-m-d');
}

/** The booking window runs from the first of this month through the last allowed month. */
function calsys_booking_exceeds_advance_limit($booking_date, $max_advance_months) {
    if (!is_string($booking_date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_date)) {
        return false;
    }
    $last_date = calsys_advance_booking_last_date($max_advance_months);
    return $last_date !== '' && $booking_date > $last_date;
}

/** Returns the booking details or an error code. */
function calsys_valid_booking_input($room_id, $name, $email, $date, $start, $end, $staff_booking = false, $editing = false) {
    $room = absint($room_id);
    $name = sanitize_text_field(wp_unslash($name));
    $email = sanitize_email(wp_unslash($email));
    $date = sanitize_text_field(wp_unslash($date));
    $start = sanitize_text_field(wp_unslash($start));
    $end = sanitize_text_field(wp_unslash($end));
    global $wpdb;
    $room_record = $room ? $wpdb->get_row($wpdb->prepare(
        "SELECT id, active, hide_public_requests, name FROM " . calsys_table('rooms') . " WHERE id = %d",
        $room
    )) : null;

    if (!$room_record || !$room_record->active || (!$staff_booking && $room_record->hide_public_requests)) {
        return 'invalid_room';
    }
    if ((!$staff_booking && $name === '') || strlen($name) > 200) {
        return 'invalid_name';
    }
    if ((!$staff_booking && !is_email($email)) || ($email !== '' && !is_email($email)) || strlen($email) > 200) {
        return 'invalid_email';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end) || $start >= $end) {
        return 'invalid_format';
    }
    $booking_date = DateTimeImmutable::createFromFormat('!Y-m-d', $date, wp_timezone());
    $date_errors = DateTimeImmutable::getLastErrors();
    if (!$booking_date || ($date_errors && ($date_errors['warning_count'] || $date_errors['error_count'])) || $booking_date->format('Y-m-d') !== $date || (!$editing && $date < current_time('Y-m-d'))) {
        return 'invalid_date';
    }
    $start_time = DateTimeImmutable::createFromFormat('!H:i', $start, wp_timezone());
    $start_errors = DateTimeImmutable::getLastErrors();
    $end_time = DateTimeImmutable::createFromFormat('!H:i', $end, wp_timezone());
    $end_errors = DateTimeImmutable::getLastErrors();
    if (!$start_time || ($start_errors && ($start_errors['warning_count'] || $start_errors['error_count'])) || $start_time->format('H:i') !== $start ||
        !$end_time || ($end_errors && ($end_errors['warning_count'] || $end_errors['error_count'])) || $end_time->format('H:i') !== $end) {
        return 'invalid_time';
    }
    if (!$editing && $date === current_time('Y-m-d') && $start <= current_time('H:i')) {
        return 'past_time';
    }
    if (!$staff_booking) {
        $rules = calsys_get_settings()['booking_rules'];
        if (calsys_booking_exceeds_advance_limit($date, $rules['max_advance_months'])) {
            return 'advance_booking_limit';
        }
        if (calsys_room_duration_exceeds_limit($start, $end, $rules['max_duration_minutes'])) {
            return 'duration_limit';
        }
        if ($rules['max_advance_days'] > 0) {
            $last_bookable_day = DateTimeImmutable::createFromFormat('!Y-m-d', current_time('Y-m-d'), wp_timezone())
                ->modify('+' . (int) $rules['max_advance_days'] . ' days')
                ->format('Y-m-d');
            if ($date > $last_bookable_day) {
                return 'date_too_far';
            }
        }
        $booking_start = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $start, wp_timezone());
        if ($rules['min_notice_hours'] > 0 &&
            $booking_start->getTimestamp() < time() + ((int) $rules['min_notice_hours'] * HOUR_IN_SECONDS)) {
            return 'insufficient_notice';
        }
        if ($rules['time_increment'] > 0) {
            $increment = (int) $rules['time_increment'];
            $start_minutes = ((int) $start_time->format('G') * 60) + (int) $start_time->format('i');
            $end_minutes = ((int) $end_time->format('G') * 60) + (int) $end_time->format('i');
            if ($start_minutes % $increment !== 0 || $end_minutes % $increment !== 0) {
                return 'invalid_time_increment';
            }
        }
        if (!calsys_room_is_within_hours($date, $start, $end, $rules)) {
            return 'outside_hours';
        }
    }
    return array(
        'room_id' => $room,
        'room_name' => $room_record->name,
        'name' => $name,
        'email' => $email,
        'date' => $date,
        'start' => $start . ':00',
        'end' => $end . ':00',
    );
}

/** Checks whether a room has an overlapping pending or approved booking. */
function calsys_booking_conflict($room_id, $date, $start, $end, $exclude_id = 0, $exclude_source_type = '', $exclude_source_id = 0) {
    global $wpdb;
    $table = calsys_table('bookings');
    $sql = "SELECT COUNT(*) FROM $table WHERE room_id = %d AND booking_date = %s AND status IN ('pending', 'approved') AND starts_at < %s AND ends_at > %s";
    $args = array($room_id, $date, $end, $start);
    if ($exclude_id) {
        $sql .= ' AND id != %d';
        $args[] = $exclude_id;
    }
    if (in_array($exclude_source_type, array('event', 'staff'), true) && $exclude_source_id) {
        $sql .= " AND NOT (COALESCE(source_type, '') = %s AND source_id = %d)";
        $args[] = $exclude_source_type;
        $args[] = $exclude_source_id;
    }
    $conflicts = $wpdb->get_var($wpdb->prepare($sql, $args));
    if ($conflicts === null || $conflicts === false) {
        return null;
    }
    return (int) $conflicts > 0;
}

/** Checks a staff event or calendar entry against room reservations before saving. */
function calsys_check_calendar_room_conflict() {
    check_ajax_referer('calsys_calendar_room_conflict', 'nonce');
    if (!current_user_can('manage_calendar_system')) {
        wp_send_json_error(array('message' => __('You are not allowed to manage calendar entries.', 'community-calendar-study-rooms')), 403);
    }

    $room_id = isset($_POST['room_id']) && is_string($_POST['room_id']) ? wp_unslash($_POST['room_id']) : '';
    $starts_at = isset($_POST['starts_at']) && is_string($_POST['starts_at']) ? wp_unslash($_POST['starts_at']) : '';
    $ends_at = isset($_POST['ends_at']) && is_string($_POST['ends_at']) ? wp_unslash($_POST['ends_at']) : '';
    $source_type = isset($_POST['source_type']) && is_string($_POST['source_type']) ? sanitize_key(wp_unslash($_POST['source_type'])) : '';
    $source_id = isset($_POST['source_id']) && is_string($_POST['source_id']) ? absint(wp_unslash($_POST['source_id'])) : 0;
    $room_id = ctype_digit($room_id) ? absint($room_id) : 0;
    $starts_at = calsys_parse_datetime($starts_at);
    $ends_at = calsys_parse_datetime($ends_at);
    if (!$room_id || !$starts_at || !$ends_at || $ends_at <= $starts_at ||
        !in_array($source_type, array('event', 'staff'), true)) {
        wp_send_json_error(array('message' => __('Choose a valid room and time range.', 'community-calendar-study-rooms')), 400);
    }

    global $wpdb;
    $active_room = $wpdb->get_var($wpdb->prepare(
        "SELECT active FROM " . calsys_table('rooms') . " WHERE id = %d",
        $room_id
    ));
    if ($active_room === false || ($active_room === null && $wpdb->last_error)) {
        error_log('CommonCalendar: unable to check calendar room availability: ' . $wpdb->last_error);
        wp_send_json_error(array('message' => __('Room availability could not be checked. Please try again.', 'community-calendar-study-rooms')), 500);
    }
    if ($active_room === null || (!$active_room && !$source_id)) {
        wp_send_json_success(array('conflict' => true));
    }
    if (!$active_room && $source_id) {
        $existing_room = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM " . calsys_table('bookings') . " WHERE source_type = %s AND source_id = %d AND room_id = %d LIMIT 1",
            $source_type,
            $source_id,
            $room_id
        ));
        if ($wpdb->last_error) {
            error_log('CommonCalendar: unable to check calendar room availability: ' . $wpdb->last_error);
            wp_send_json_error(array('message' => __('Room availability could not be checked. Please try again.', 'community-calendar-study-rooms')), 500);
        }
        if (!$existing_room) {
            wp_send_json_success(array('conflict' => true));
        }
    }

    $buffer = $source_type === 'event' ? calsys_parse_room_buffer($_POST['room_buffer_minutes'] ?? '0') : 0;
    $segments = $buffer === false ? false : calsys_schedule_segments($starts_at, $ends_at, $buffer);
    if ($segments === false) {
        wp_send_json_error(array('message' => __('Choose a valid room and time range.', 'community-calendar-study-rooms')), 400);
    }
    foreach ($segments as $segment) {
        $conflict = calsys_booking_conflict(
            $room_id,
            $segment['date'],
            $segment['start'],
            $segment['end'],
            0,
            $source_type,
            $source_id
        );
        if ($conflict === null) {
            error_log('CommonCalendar: unable to check calendar room conflicts: ' . $wpdb->last_error);
            wp_send_json_error(array('message' => __('Room availability could not be checked. Please try again.', 'community-calendar-study-rooms')), 500);
        }
        if ($conflict) {
            wp_send_json_success(array('conflict' => true));
        }
    }
    wp_send_json_success(array('conflict' => false));
}
add_action('wp_ajax_calsys_calendar_room_conflict', 'calsys_check_calendar_room_conflict');

/** Checks approved bookings, excluding pending requests. */
function calsys_has_confirmed_booking_conflict($room_id, $date, $start, $end, $exclude_id = 0) {
    global $wpdb;
    $table = calsys_table('bookings');
    $sql = "SELECT COUNT(*) FROM $table WHERE room_id = %d AND booking_date = %s AND status = 'approved' AND starts_at < %s AND ends_at > %s";
    $args = array($room_id, $date, $end, $start);
    if ($exclude_id) {
        $sql .= ' AND id != %d';
        $args[] = $exclude_id;
    }
    $conflicts = $wpdb->get_var($wpdb->prepare($sql, $args));
    if ($conflicts === null || $conflicts === false) {
        return null;
    }
    return (int) $conflicts > 0;
}

/** Returns opening hours and a privacy-preserving room conflict check. */
function calsys_check_room_availability() {
    check_ajax_referer('calsys_room_availability', 'nonce');
    $date = isset($_POST['date']) && is_string($_POST['date']) ? wp_unslash($_POST['date']) : '';
    $hours = calsys_room_hours_for_date($date);
    if ($hours === false) {
        wp_send_json_error(array('message' => __('Please choose a valid date.', 'community-calendar-study-rooms')), 400);
    }
    $room = isset($_POST['room_id']) && is_string($_POST['room_id']) ? wp_unslash($_POST['room_id']) : '';
    $start = isset($_POST['start']) && is_string($_POST['start']) ? wp_unslash($_POST['start']) : '';
    $end = isset($_POST['end']) && is_string($_POST['end']) ? wp_unslash($_POST['end']) : '';
    $overnight = current_user_can('manage_calendar_system') && ($_POST['overnight'] ?? '') === '1';
    $conflict = null;
    $buffer_day = false;
    $buffer_outside = false;
    if ($room !== '' && $start !== '' && $end !== '') {
        if (!ctype_digit($room) || (int) $room < 1 ||
            !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $start) ||
            !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $end) || (!$overnight && $start >= $end)) {
            wp_send_json_error(array('message' => __('Choose a valid room and time range.', 'community-calendar-study-rooms')), 400);
        }
        global $wpdb;
        $room_visibility = current_user_can('manage_calendar_system') ? '' : ' AND hide_public_requests = 0';
        $active = $wpdb->get_var($wpdb->prepare("SELECT id FROM " . calsys_table('rooms') . " WHERE id = %d AND active = 1" . $room_visibility, (int) $room));
        if ($wpdb->last_error) {
            error_log('CommonCalendar: unable to check room availability: ' . $wpdb->last_error);
            wp_send_json_error(array('message' => __('Room availability could not be checked. Please try again.', 'community-calendar-study-rooms')), 500);
        }
        if (!$active) {
            wp_send_json_error(array('message' => __('That room is unavailable. Please choose another.', 'community-calendar-study-rooms')), 400);
        }
        $exclude_id = current_user_can('manage_calendar_system') ? absint($_POST['booking_id'] ?? 0) : 0;
        $ends_date = $overnight && $end <= $start
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $date, wp_timezone())->modify('+1 day')->format('Y-m-d')
            : $date;
        // staff using the public form still send a buffer for same-day requests
        $public_request = !current_user_can('manage_calendar_system') || (!$overnight && isset($_POST['room_buffer_minutes']));
        $buffer = ($overnight || $public_request) ? calsys_parse_room_buffer($_POST['room_buffer_minutes'] ?? '0') : 0;
        if ($public_request && $buffer !== false) {
            $buffer_times = calsys_public_room_buffer_times($date, $start, $end, $buffer);
            if ($buffer_times === false) {
                $buffer_day = true;
            } elseif ($buffer > 0 && !calsys_room_is_within_hours($date, $buffer_times[0], $buffer_times[1])) {
                $buffer_outside = true;
            }
        }
        $segments = $buffer === false ? false : calsys_schedule_segments($date . ' ' . $start . ':00', $ends_date . ' ' . $end . ':00', $buffer);
        if ($segments === false) {
            wp_send_json_error(array('message' => __('Choose a valid room and time range.', 'community-calendar-study-rooms')), 400);
        }
        $conflict = false;
        foreach ($buffer_day ? array() : $segments as $segment) {
            $overlap = calsys_booking_conflict((int) $room, $segment['date'], $segment['start'], $segment['end'], $exclude_id);
            if ($overlap === null) {
                error_log('CommonCalendar: unable to check room conflicts: ' . $wpdb->last_error);
                wp_send_json_error(array('message' => __('Room availability could not be checked. Please try again.', 'community-calendar-study-rooms')), 500);
            }
            if ($overlap) {
                $conflict = true;
                break;
            }
        }
    }
    wp_send_json_success(array(
        'hours' => array('mode' => $hours['mode'], 'open' => $hours['open'], 'close' => $hours['close']),
        'conflict' => $conflict,
        'buffer_day' => $buffer_day,
        'buffer_outside' => $buffer_outside,
    ));
}
add_action('wp_ajax_calsys_room_availability', 'calsys_check_room_availability');
add_action('wp_ajax_nopriv_calsys_room_availability', 'calsys_check_room_availability');

/** Splits a datetime range into daily intervals suitable for room reservations. */
function calsys_schedule_segments($starts_at, $ends_at, $buffer_minutes = 0) {
    $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $starts_at, wp_timezone());
    $end = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $ends_at, wp_timezone());
    if (!$start || !$end || $end <= $start || !in_array($buffer_minutes, array(0, 30, 60), true)) {
        return false;
    }
    if ($buffer_minutes) {
        $buffer = new DateInterval('PT' . $buffer_minutes . 'M');
        $start = $start->sub($buffer);
        $end = $end->add($buffer);
    }
    if ($end->format('H:i:s') === '00:00:00') {
        $end = $end->modify('-1 second');
    }
    $segments = array();
    for ($day = $start->setTime(0, 0); $day <= $end->setTime(0, 0); $day = $day->modify('+1 day')) {
        $date = $day->format('Y-m-d');
        $segment_start = $date === $start->format('Y-m-d') ? $start : $day;
        $segment_end = $date === $end->format('Y-m-d') ? $end : $day->setTime(23, 59, 59);
        $segments[] = array(
            'date' => $date,
            'start' => $segment_start->format('H:i:s'),
            'end' => $segment_end->format('H:i:s'),
        );
    }
    return $segments;
}

/** Locks rooms linked to a source booking to prevent concurrent conflicting updates. */
function calsys_lock_linked_room_ids($source_type, $source_id, $new_room_id = 0) {
    global $wpdb;
    $room_ids = array();
    $existing_room_ids = array();
    if ($source_id) {
        $existing = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT room_id FROM " . calsys_table('bookings') . " WHERE source_type = %s AND source_id = %d",
            $source_type,
            $source_id
        ));
        if ($existing === null) {
            return false;
        }
        $existing_room_ids = array_map('absint', $existing);
        $room_ids = $existing_room_ids;
    }
    if ($new_room_id) {
        $room_ids[] = absint($new_room_id);
    }
    $room_ids = array_values(array_unique(array_filter($room_ids)));
    sort($room_ids, SORT_NUMERIC);
    if (!$room_ids) {
        return true;
    }
    $placeholders = implode(',', array_fill(0, count($room_ids), '%d'));
    $locked = $wpdb->get_col($wpdb->prepare(
        "SELECT id FROM " . calsys_table('rooms') . " WHERE id IN ($placeholders) ORDER BY id FOR UPDATE",
        $room_ids
    ));
    if (count($locked) !== count($room_ids) || ($new_room_id && !in_array((string) $new_room_id, array_map('strval', $locked), true))) {
        return false;
    }
    return !$new_room_id || in_array(absint($new_room_id), $existing_room_ids, true) || (int) $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM " . calsys_table('rooms') . " WHERE id = %d AND active = 1 FOR UPDATE",
        $new_room_id
    )) === $new_room_id;
}

/** Reconciles linked room reservations with the current source schedule. */
function calsys_sync_linked_room_reservations($source_type, $source_id, $room_id, $starts_at, $ends_at, $allow_conflict, $staff_initials, $buffer_minutes = 0, &$double_booked = null) {
    global $wpdb;
    $double_booked = false;
    $bookings_table = calsys_table('bookings');
    if ($wpdb->delete($bookings_table, array('source_type' => $source_type, 'source_id' => $source_id), array('%s', '%d')) === false) {
        return false;
    }
    if (!$room_id) {
        return 0;
    }
    $segments = calsys_schedule_segments($starts_at, $ends_at, $source_type === 'event' ? $buffer_minutes : 0);
    if ($segments === false) {
        return false;
    }
    foreach ($segments as $segment) {
        $conflict = calsys_booking_conflict($room_id, $segment['date'], $segment['start'], $segment['end']);
        if ($conflict === null) {
            return false;
        }
        $double_booked = $double_booked || $conflict;
        if ($conflict && !$allow_conflict) {
            return 1;
        }
    }
    foreach ($segments as $segment) {
        $inserted = $wpdb->insert($bookings_table, array(
            'room_id' => $room_id,
            'requester_name' => $source_type === 'event' ? __('Calendar event', 'community-calendar-study-rooms') : __('Staff calendar', 'community-calendar-study-rooms'),
            'requester_email' => sanitize_email(get_option('admin_email')),
            'request_reason' => '',
            'booking_date' => $segment['date'],
            'starts_at' => $segment['start'],
            'ends_at' => $segment['end'],
            'status' => 'approved',
            'source_type' => $source_type,
            'source_id' => $source_id,
            'staff_initials' => $staff_initials,
            'room_buffer_minutes' => $source_type === 'event' ? $buffer_minutes : 0,
            'event_starts_at' => $source_type === 'event' ? $starts_at : null,
            'event_ends_at' => $source_type === 'event' ? $ends_at : null,
            'created_at' => current_time('mysql'),
        ), array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s', '%s', '%s'));
        if ($inserted === false) {
            return false;
        }
    }
    return 0;
}
