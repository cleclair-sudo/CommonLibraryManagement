<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_room_series_transactional() {
    global $wpdb;
    foreach (array('rooms', 'bookings', 'equipment', 'equipment_reservations') as $name) {
        $table = calsys_table($name);
        $status = $wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS WHERE Name = %s', $table), ARRAY_A);
        if (!is_array($status) || strcasecmp($status['Engine'] ?? '', 'InnoDB') !== 0) {
            error_log('CommonCalendar: room series require InnoDB for ' . $table . '.');
            return false;
        }
    }
    return true;
}

function calsys_room_series_conflicts($room_id, $schedules) {
    global $wpdb;
    $remaining = $schedules;
    do {
        $removed = false;
        foreach ($remaining as $id => $schedule) {
            $ids = array_keys($remaining);
            $placeholders = implode(',', array_fill(0, count($ids), '%d'));
            $args = array_merge(array($room_id, $schedule['date'], $schedule['end'], $schedule['start']), $ids);
            $count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM " . calsys_table('bookings') . " WHERE room_id = %d AND booking_date = %s
                AND status IN ('pending', 'approved') AND starts_at < %s AND ends_at > %s
                AND id NOT IN ($placeholders)",
                $args
            ));
            if ($count === null || $count === false) {
                return false;
            }
            $conflict = (int) $count > 0;
            foreach ($remaining as $other_id => $other) {
                if ($other_id >= $id) {
                    continue;
                }
                if ($other['date'] === $schedule['date'] && $other['start'] < $schedule['end'] && $other['end'] > $schedule['start']) {
                    $conflict = true;
                    break;
                }
            }
            if ($conflict) {
                unset($remaining[$id]);
                $removed = true;
            }
        }
    } while ($removed && $remaining);
    return $remaining;
}

function calsys_room_series_redirect($frontend, $notice, $skipped, $schedules, $outside_hours = 0) {
    $args = array('calsys_skipped' => $skipped, 'calsys_outside_hours' => $outside_hours);
    if ($skipped) {
        $token = wp_generate_uuid4();
        $saved = set_transient('calsys_room_series_' . $token, array(
            'user_id' => get_current_user_id(),
            'schedules' => array_values($schedules),
        ), 15 * MINUTE_IN_SECONDS);
        if ($saved) {
            $args['calsys_room_series_result'] = $token;
        } else {
            error_log('CommonCalendar: could not save skipped room occurrence details.');
            $args['calsys_room_series_details_failed'] = '1';
        }
    }
    if ($frontend) {
        calsys_frontend_redirect($notice, $args);
    }
    calsys_admin_redirect('calsys-rooms', $notice, $args);
}

function calsys_room_series_notice_details() {
    if (!current_user_can('manage_calendar_system')) {
        return '';
    }
    $token = isset($_GET['calsys_room_series_result']) && is_string($_GET['calsys_room_series_result'])
        ? wp_unslash($_GET['calsys_room_series_result']) : '';
    if (!empty($_GET['calsys_room_series_details_failed'])) {
        return __('The skipped dates could not be displayed; check the site error log.', 'community-calendar-study-rooms');
    }
    if (!preg_match('/^[a-f0-9-]{36}$/', $token)) {
        return '';
    }
    $result = get_transient('calsys_room_series_' . $token);
    if (!is_array($result) || ($result['user_id'] ?? 0) !== get_current_user_id() || !is_array($result['schedules'] ?? null)) {
        return __('The skipped dates are unavailable or have expired.', 'community-calendar-study-rooms');
    }
    $dates = array();
    foreach ($result['schedules'] as $schedule) {
        $dates[] = $schedule['date'] . ' ' . substr($schedule['start'], 0, 5) . '–' . substr($schedule['end'], 0, 5);
    }
    return sprintf(__('Skipped proposed times: %s.', 'community-calendar-study-rooms'), implode(', ', $dates));
}

function calsys_save_room_series($booking_id, $scope, $booking, $title, $staff_initials, $equipment, $frontend, $program = null) {
    global $wpdb;
    $page = 'calsys-rooms';
    if (!calsys_room_series_transactional()) {
        calsys_action_redirect($frontend, $page, 'room_series_transaction_required');
    }
    $occurrences = array();
    if (!$booking_id) {
        $occurrences = calsys_staff_entry_occurrences(
            $booking['date'] . ' ' . $booking['start'], $booking['date'] . ' ' . $booking['end'], 0
        );
        if ($occurrences === false || count($occurrences) < 2) {
            calsys_action_redirect($frontend, $page, 'invalid_room_request');
        }
    }
    if ($wpdb->query('START TRANSACTION') === false) {
        calsys_action_redirect($frontend, $page, 'transaction_failed');
    }
    $table = calsys_table('bookings');
    $entries = array();
    if ($booking_id) {
        $anchor = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d FOR UPDATE", $booking_id));
        if (!$anchor || empty($anchor->recurrence_group) || $anchor->source_type !== 'private' || $anchor->status !== 'approved') {
            $wpdb->query('ROLLBACK');
            calsys_action_redirect($frontend, $page, 'invalid_room_request');
        }
        $sql = "SELECT * FROM $table WHERE recurrence_group = %s";
        $args = array($anchor->recurrence_group);
        if ($scope === 'future') {
            $sql .= ' AND (booking_date > %s OR (booking_date = %s AND (starts_at > %s OR (starts_at = %s AND id >= %d))))';
            array_push($args, $anchor->booking_date, $anchor->booking_date, $anchor->starts_at, $anchor->starts_at, $booking_id);
        }
        $entries = $wpdb->get_results($wpdb->prepare($sql . ' ORDER BY id ASC FOR UPDATE', $args));
        if ($wpdb->last_error || !is_array($entries) || !$entries) {
            $wpdb->query('ROLLBACK');
            calsys_action_redirect($frontend, $page, 'invalid_room_request');
        }
    }
    $room_ids = array($booking['room_id']);
    foreach ($entries as $entry) {
        if ($entry->source_type !== 'private' || $entry->status !== 'approved') {
            $wpdb->query('ROLLBACK');
            calsys_action_redirect($frontend, $page, 'invalid_room_request');
        }
        $room_ids[] = (int) $entry->room_id;
    }
    $room_ids = array_values(array_unique($room_ids));
    sort($room_ids, SORT_NUMERIC);
    $placeholders = implode(',', array_fill(0, count($room_ids), '%d'));
    $locked = $wpdb->get_col($wpdb->prepare(
        'SELECT id FROM ' . calsys_table('rooms') . " WHERE id IN ($placeholders) ORDER BY id FOR UPDATE", $room_ids
    ));
    if ($wpdb->last_error || !is_array($locked) || count($locked) !== count($room_ids) ||
        !$wpdb->get_var($wpdb->prepare('SELECT id FROM ' . calsys_table('rooms') . ' WHERE id = %d AND active = 1', $booking['room_id']))) {
        $wpdb->query('ROLLBACK');
        calsys_action_redirect($frontend, $page, 'room_lock_failed');
    }
    $schedules = array();
    if ($booking_id) {
        $utc = new DateTimeZone('UTC');
        $old_start = new DateTimeImmutable($anchor->booking_date . ' ' . $anchor->starts_at, $utc);
        $old_end = new DateTimeImmutable($anchor->booking_date . ' ' . $anchor->ends_at, $utc);
        $new_start = new DateTimeImmutable($booking['date'] . ' ' . $booking['start'], $utc);
        $new_end = new DateTimeImmutable($booking['date'] . ' ' . $booking['end'], $utc);
        $start_shift = $new_start->getTimestamp() - $old_start->getTimestamp();
        $end_shift = $new_end->getTimestamp() - $old_end->getTimestamp();
        foreach ($entries as $entry) {
            $start = calsys_shift_event_datetime($entry->booking_date . ' ' . $entry->starts_at, $start_shift);
            $end = calsys_shift_event_datetime($entry->booking_date . ' ' . $entry->ends_at, $end_shift);
            if (!$start || !$end || substr($start, 0, 10) !== substr($end, 0, 10) || $end <= $start) {
                $wpdb->query('ROLLBACK');
                calsys_action_redirect($frontend, $page, 'invalid_room_request');
            }
            $schedules[(int) $entry->id] = array('date' => substr($start, 0, 10), 'start' => substr($start, 11), 'end' => substr($end, 11));
        }
        $accepted = calsys_room_series_conflicts($booking['room_id'], $schedules);
    } else {
        foreach ($occurrences as $index => $occurrence) {
            $conflict = calsys_booking_conflict($booking['room_id'], substr($occurrence[0], 0, 10), substr($occurrence[0], 11), substr($occurrence[1], 11));
            if ($conflict === null) {
                $wpdb->query('ROLLBACK');
                calsys_action_redirect($frontend, $page, 'conflict_check_failed');
            }
            $schedules[$index] = array('date' => substr($occurrence[0], 0, 10), 'start' => substr($occurrence[0], 11), 'end' => substr($occurrence[1], 11));
            if (!$conflict) {
                $accepted[$index] = $schedules[$index];
            }
        }
        $accepted = $accepted ?? array();
    }
    if ($accepted === false) {
        $wpdb->query('ROLLBACK');
        calsys_action_redirect($frontend, $page, 'conflict_check_failed');
    }
    $skipped = count($schedules) - count($accepted);
    $skipped_schedules = array_diff_key($schedules, $accepted);
    if (!$accepted) {
        $wpdb->query('ROLLBACK');
        calsys_room_series_redirect($frontend, 'room_series_all_conflicts', $skipped, $skipped_schedules);
    }
    $group = $booking_id ? $anchor->recurrence_group : wp_generate_uuid4();
    $existing_entries = array();
    foreach ($entries as $entry) {
        $existing_entries[(int) $entry->id] = $entry;
    }
    $changes = array();
    $outside_hours = 0;
    foreach ($accepted as $id => $schedule) {
        if (!calsys_room_is_within_hours($schedule['date'], substr($schedule['start'], 0, 5), substr($schedule['end'], 0, 5))) {
            $outside_hours++;
        }
        $data = array('room_id' => $booking['room_id'], 'title' => $title, 'booking_date' => $schedule['date'],
            'starts_at' => $schedule['start'], 'ends_at' => $schedule['end']);
        if (is_array($program)) {
            $data += $program;
        }
        if ($booking_id) {
            $existing = $existing_entries[$id];
            if ((int) $existing->room_id !== (int) $booking['room_id'] || $existing->booking_date !== $schedule['date'] ||
                $existing->starts_at !== $schedule['start'] || $existing->ends_at !== $schedule['end']) {
                $data['room_buffer_minutes'] = 0;
                $data['event_starts_at'] = null;
                $data['event_ends_at'] = null;
            }
        }
        if (!$booking_id) {
            $data += array('requester_name' => '', 'requester_email' => '', 'request_reason' => '', 'status' => 'approved',
                'source_type' => 'private', 'source_id' => 0, 'staff_initials' => $staff_initials,
                'recurrence_group' => $group, 'created_at' => current_time('mysql'));
            $saved = $wpdb->insert($table, $data);
            $id = (int) $wpdb->insert_id;
        } else {
            $saved = $wpdb->update($table, $data, array('id' => $id));
        }
        if ($saved === false || !$id) {
            $wpdb->query('ROLLBACK');
            calsys_action_redirect($frontend, $page, 'invalid_room_request');
        }
        $before = calsys_get_settings()['notifications']['notify_equipment'] ? calsys_equipment_snapshot('room', $id) : null;
        $result = $before === false ? 'error' : calsys_sync_equipment(
            'room', $id, $equipment, $schedule['date'] . ' ' . $schedule['start'], $schedule['date'] . ' ' . $schedule['end'], 'approved'
        );
        if ($result !== 'saved') {
            $wpdb->query('ROLLBACK');
            calsys_action_redirect($frontend, $page, $result === 'conflict' ? 'equipment_conflict' : 'invalid_room_request');
        }
        if (is_array($before)) {
            $after = calsys_equipment_snapshot('room', $id);
            if ($after === false) {
                $wpdb->query('ROLLBACK');
                calsys_action_redirect($frontend, $page, 'invalid_room_request');
            }
            if ($before !== $after) {
                $changes[$id] = array('before' => $before, 'after' => $after);
            }
        }
    }
    if ($wpdb->query('COMMIT') === false) {
        $wpdb->query('ROLLBACK');
        calsys_action_redirect($frontend, $page, 'transaction_failed');
    }
    $label = sprintf(__("Room: %1\$s\nTitle: %2\$s", 'community-calendar-study-rooms'), $booking['room_name'], $title);
    $email_failed = !calsys_notify_equipment_changes($label, $changes);
    $notice = $email_failed ? 'room_series_email_failed' : ($skipped ? 'room_series_conflicts' : 'room_series_saved');
    calsys_room_series_redirect($frontend, $notice, $skipped, $skipped_schedules, $outside_hours);
}
