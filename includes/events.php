<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_occurrence_start($start, $frequency, $index) {
    if ($frequency === 'daily') {
        return $start->modify('+' . $index . ' days');
    }
    if ($frequency === 'weekly') {
        return $start->modify('+' . ($index * 7) . ' days');
    }
    if ($frequency === 'biweekly') {
        return $start->modify('+' . ($index * 14) . ' days');
    }

    // Keep the original day where possible, or use the last day of the month.
    $month = $start->modify('first day of this month')->modify('+' . $index . ' months');
    $day = min((int) $start->format('j'), (int) $month->format('t'));
    return $month->setDate((int) $month->format('Y'), (int) $month->format('n'), $day)
        ->setTime((int) $start->format('H'), (int) $start->format('i'), (int) $start->format('s'));
}

function calsys_event_occurrences($starts_at, $ends_at, $frequency, $end_type, $count, $until) {
    $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $starts_at, wp_timezone());
    $end = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $ends_at, wp_timezone());
    if (!$start || !$end) {
        return false;
    }
    $occurrences = array(array($starts_at, $ends_at));
    if ($frequency === 'none') {
        return $occurrences;
    }
    if (!in_array($frequency, array('daily', 'weekly', 'biweekly', 'monthly'), true) || !in_array($end_type, array('count', 'date'), true)) {
        return false;
    }
    $end_day_offset = (int) $start->setTime(0, 0)->diff($end->setTime(0, 0))->format('%a');
    if ($end_type === 'count') {
        if ($count < 2 || $count > 100) {
            return false;
        }
        $limit = $count;
    } else {
        $until_date = DateTimeImmutable::createFromFormat('!Y-m-d', $until, wp_timezone());
        $errors = DateTimeImmutable::getLastErrors();
        if (!$until_date || ($errors && ($errors['warning_count'] || $errors['error_count'])) ||
            $until_date->format('Y-m-d') !== $until || $until_date <= $start->setTime(0, 0) ||
            $until_date > $start->modify('+2 years')->setTime(0, 0)) {
            return false;
        }
        $limit = 100;
    }

    for ($index = 1; $index < $limit; $index++) {
        $next_start = calsys_occurrence_start($start, $frequency, $index);
        if ($end_type === 'date' && $next_start->format('Y-m-d') > $until) {
            break;
        }
        $next_end = $next_start->modify('+' . $end_day_offset . ' days')
            ->setTime((int) $end->format('H'), (int) $end->format('i'), (int) $end->format('s'));
        $occurrences[] = array($next_start->format('Y-m-d H:i:s'), $next_end->format('Y-m-d H:i:s'));
    }
    if ($end_type === 'date' && $occurrences[count($occurrences) - 1][0] === $starts_at && $until !== $start->format('Y-m-d')) {
        return false;
    }
    if ($end_type === 'date' && count($occurrences) === 100) {
        $probe = calsys_occurrence_start($start, $frequency, 100);
        if ($probe->format('Y-m-d') <= $until) {
            return false;
        }
    }
    return $occurrences;
}

function calsys_copy_event_to_staff($event_id) {
    global $wpdb;
    $event = $wpdb->get_row($wpdb->prepare(
        "SELECT e.title, e.starts_at, e.ends_at, e.staff_initials, e.description, e.recurrence_group, e.room_id, e.room_buffer_minutes, r.name AS room_name
        FROM " . calsys_table('events') . " e
        LEFT JOIN " . calsys_table('rooms') . " r ON r.id = e.room_id WHERE e.id = %d",
        $event_id
    ));
    if (!$event || $wpdb->last_error) {
        error_log('CommonCalendar: unable to load event for staff copy: ' . $wpdb->last_error);
        return false;
    }
    $types = calsys_staff_types();
    if (!$types) {
        error_log('CommonCalendar: no staff calendar types are available for the event copy.');
        return false;
    }
    $entry_type = calsys_get_settings()['event_staff_type'];
    if (!isset($types[$entry_type])) {
        error_log('CommonCalendar: the configured staff type is not available for the event copy.');
        return false;
    }
    $notes = wp_strip_all_tags($event->description);
    if (!empty($event->room_name)) {
        $notes .= "\n\n" . sprintf(__('Room: %s', 'community-calendar-study-rooms'), $event->room_name);
    }
    $result = $wpdb->insert(calsys_table('staff_calendar'), array(
        'title' => $event->title,
        'starts_at' => $event->starts_at,
        'ends_at' => $event->ends_at,
        'staff_initials' => $event->staff_initials,
        'room_id' => 0,
        'notes' => trim($notes),
        'room_buffer_minutes' => !empty($event->room_id) ? (int) ($event->room_buffer_minutes ?? 0) : 0,
        'entry_type' => $entry_type,
        'recurrence_group' => $event->recurrence_group,
        'created_at' => current_time('mysql'),
    ));
    if ($result === false) {
        error_log('CommonCalendar: unable to create independent staff entry: ' . $wpdb->last_error);
        return false;
    }
    return true;
}

/** Validates and saves events and any requested independent calendar copies. */
function calsys_save_event($frontend = false) {
    calsys_require_staff();
    check_admin_referer($frontend ? 'calsys_front_save_event' : 'calsys_save_event');
    global $wpdb;
    $add_to_staff = false;
    if (isset($_POST['add_to_staff_calendar_present'])) {
        if ($_POST['add_to_staff_calendar_present'] !== '1' ||
            (isset($_POST['add_to_staff_calendar']) && $_POST['add_to_staff_calendar'] !== '1')) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $add_to_staff = isset($_POST['add_to_staff_calendar']);
    }

    $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
    $description = wp_kses_post(wp_unslash($_POST['description'] ?? ''));
    $staff_initials = calsys_validate_staff_initials($_POST['staff_initials'] ?? null);
    if ($staff_initials === false) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    if (isset($_POST['image_id']) && !is_scalar($_POST['image_id'])) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    if (isset($_POST['flyer_image_id']) && (!is_scalar($_POST['flyer_image_id']) || !calsys_smm_settings()['flyer_enabled'])) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $starts_at = calsys_parse_datetime($_POST['starts_at'] ?? array($_POST['starts_at_date'] ?? null, $_POST['starts_at_time'] ?? null));
    $ends_at = calsys_parse_datetime($_POST['ends_at'] ?? array($_POST['ends_at_date'] ?? null, $_POST['ends_at_time'] ?? null));
    $capacity = absint($_POST['capacity'] ?? 0);
    $status = sanitize_key(wp_unslash($_POST['status'] ?? 'draft'));
    $category = sanitize_key(wp_unslash($_POST['category'] ?? 'adult'));
    $categories = calsys_event_categories();
    $event_id = absint($_POST['event_id'] ?? 0);
    $valid_category = isset($categories[$category]);
    if (!$valid_category && $event_id) {
        $saved_category = $wpdb->get_var($wpdb->prepare(
            "SELECT category FROM " . calsys_table('events') . " WHERE id = %d",
            $event_id
        ));
        if ($wpdb->last_error) {
            error_log('CommonCalendar: unable to load event category: ' . $wpdb->last_error);
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $valid_category = is_string($saved_category) && $category === $saved_category;
    }
    if (isset($_POST['create_room_booking']) && $_POST['create_room_booking'] !== '1') {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $create_room = isset($_POST['create_room_booking_present'])
        ? isset($_POST['create_room_booking']) : !$event_id;
    if (isset($_POST['create_room_booking_present']) && $_POST['create_room_booking_present'] !== '1') {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $room_buffer = calsys_parse_room_buffer($_POST['room_buffer_minutes'] ?? '0');
    if ($room_buffer === false) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    if ($event_id && !isset($_POST['room_buffer_minutes'])) {
        $saved_buffer = $wpdb->get_var($wpdb->prepare(
            "SELECT room_buffer_minutes FROM " . calsys_table('events') . " WHERE id = %d",
            $event_id
        ));
        if ($saved_buffer === null || $saved_buffer === false) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $room_buffer = (int) $saved_buffer;
    }
    $room_form_booking = $frontend && !empty($_POST['staff_booking']) && !empty($_POST['public_event']);
    $equipment = $room_form_booking ? calsys_posted_room_equipment() : calsys_posted_equipment();
    if ($equipment === false) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    if ($equipment === 'disabled') {
        calsys_action_redirect($frontend, 'calsys-events', 'equipment_disabled');
    }
    $image_id = absint(wp_unslash($_POST['image_id'] ?? 0));
    if (!isset($_POST['image_id']) && $event_id) {
        $saved_image_id = $wpdb->get_var($wpdb->prepare(
            "SELECT image_id FROM " . calsys_table('events') . " WHERE id = %d",
            $event_id
        ));
        if ($saved_image_id === null || $saved_image_id === false) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $image_id = absint($saved_image_id);
    } elseif ($image_id && !wp_attachment_is_image($image_id)) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $flyer_image_id = isset($_POST['flyer_image_id']) ? absint(wp_unslash($_POST['flyer_image_id'])) : null;
    if ($flyer_image_id && !wp_attachment_is_image($flyer_image_id)) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    if ((isset($_POST['registration_enabled_present']) && $_POST['registration_enabled_present'] !== '1') ||
        (isset($_POST['registration_enabled']) && $_POST['registration_enabled'] !== '1')) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $registration_enabled = isset($_POST['registration_enabled']) && wp_unslash($_POST['registration_enabled']) === '1';
    $saved_registration = null;
    if ($event_id && (!$registration_enabled || !isset($_POST['registration_fields_present']) || !isset($_POST['registration_recipients']))) {
        $saved_registration = $wpdb->get_row($wpdb->prepare(
            "SELECT registration_fields, registration_recipients, registration_enabled FROM " . calsys_table('events') . " WHERE id = %d",
            $event_id
        ));
        if (!$saved_registration) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
    }
    if (isset($_POST['registration_fields_present']) && $registration_enabled) {
        $posted_registration_fields = isset($_POST['registration_fields']) ? wp_unslash($_POST['registration_fields']) : array();
        $registration_fields = calsys_sanitize_registration_fields($posted_registration_fields);
        if ($registration_fields === false) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
    } elseif ($saved_registration) {
        $registration_fields = calsys_decode_registration_fields($saved_registration->registration_fields);
    } else {
        $registration_fields = array();
    }
    if (isset($_POST['registration_recipients']) && $registration_enabled) {
        if (!is_string(wp_unslash($_POST['registration_recipients']))) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $registration_recipients = calsys_sanitize_registration_recipients(wp_unslash($_POST['registration_recipients']));
        if ($registration_recipients === false) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
    } elseif ($saved_registration) {
        $registration_recipients = calsys_decode_registration_recipients($saved_registration->registration_recipients);
    } else {
        $registration_recipients = array();
    }
    if ($saved_registration && !isset($_POST['registration_enabled_present']) && !isset($_POST['registration_enabled'])) {
        $registration_enabled = !empty($saved_registration->registration_enabled);
    }
    $room_id = absint($_POST['room_id'] ?? 0);
    $recurring = !$event_id && isset($_POST['recurring']);
    $series_choice = $_POST['series_id'] ?? null;
    if ($series_choice !== null && (!is_string($series_choice) || !preg_match('/^(?:0|new|[1-9][0-9]*)$/', $series_choice))) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $series_name = '';
    if ($series_choice === 'new') {
        if (!isset($_POST['series_name']) || !is_string($_POST['series_name'])) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $series_name = sanitize_text_field(wp_unslash($_POST['series_name']));
        if ($series_name === '' || strlen($series_name) > 200) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
    }
    if (isset($_POST['register_all_recurrences']) && $_POST['register_all_recurrences'] !== '1') {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $edit_scope = isset($_POST['event_scope']) && is_string($_POST['event_scope']) ? wp_unslash($_POST['event_scope']) : 'one';
    if (!in_array($edit_scope, array('one', 'future', 'all'), true) || (!$event_id && $edit_scope !== 'one')) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $frequency = $recurring ? sanitize_key(wp_unslash($_POST['recurrence_frequency'] ?? '')) : 'none';
    $end_type = $recurring ? sanitize_key(wp_unslash($_POST['recurrence_end_type'] ?? '')) : 'count';
    $occurrence_count = absint($_POST['recurrence_count'] ?? 0);
    $until = sanitize_text_field(wp_unslash($_POST['recurrence_until'] ?? ''));

    if ($title === '' || strlen($title) > 200 || !$starts_at || !$ends_at || $ends_at <= $starts_at ||
        !in_array($status, array('draft', 'published'), true) || !$valid_category ||
        ($event_id && isset($_POST['recurring']))) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    if ((!$event_id || $add_to_staff || ($create_room && $room_id)) && $starts_at <= current_time('mysql')) {
        calsys_action_redirect($frontend, 'calsys-events', 'past_time');
    }
    if ($room_id) {
        $active_room = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM " . calsys_table('rooms') . " WHERE id = %d AND active = 1",
            $room_id
        ));
        $existing_room_id = $event_id ? (int) $wpdb->get_var($wpdb->prepare(
            "SELECT room_id FROM " . calsys_table('events') . " WHERE id = %d",
            $event_id
        )) : 0;
        if (!$active_room && ($create_room || $existing_room_id !== $room_id)) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
    }
    $occurrences = calsys_event_occurrences(
        $starts_at,
        $ends_at,
        $recurring ? $frequency : 'none',
        $end_type,
        $occurrence_count,
        $until
    );
    if ($occurrences === false) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $recurrence_group = $recurring && count($occurrences) > 1 ? wp_generate_uuid4() : '';
    $allow_first_conflict = $room_form_booking && ($_POST['confirm_room_conflict'] ?? '') === '1';
    $data = array(
        'title' => $title,
        'description' => $description,
        'image_id' => $image_id,
        'starts_at' => $starts_at,
        'ends_at' => $ends_at,
        'capacity' => $capacity,
        'status' => $status,
        'category' => $category,
        'registration_fields' => wp_json_encode($registration_fields),
        'registration_enabled' => $registration_enabled ? 1 : 0,
        'registration_recipients' => wp_json_encode($registration_recipients),
        'recurrence_group' => $recurrence_group,
        'staff_initials' => $staff_initials,
    );
    $formats = array('%s', '%s', '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s');
    $data['room_id'] = $room_id;
    $formats[] = '%d';
    if (isset($_POST['room_buffer_minutes']) || !$event_id) {
        $data['room_buffer_minutes'] = $room_buffer;
        $formats[] = '%d';
    }
    if ($flyer_image_id !== null) {
        $data['flyer_image_id'] = $flyer_image_id;
        $formats[] = '%d';
    }
    if (isset($_POST['facebook_schedule_present'])) {
        if (!$frontend || !calsys_smm_facebook_ready() || $_POST['facebook_schedule_present'] !== '1' ||
            (isset($_POST['facebook_schedule']) && $_POST['facebook_schedule'] !== '1')) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $days = $_POST['facebook_days_before'] ?? null;
        if (isset($_POST['facebook_schedule']) &&
            (!is_string($days) || !preg_match('/^(?:0|[1-9][0-9]{0,2})$/D', $days) || (int) $days > 365)) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $data['facebook_days_before'] = isset($_POST['facebook_schedule']) ? (int) $days : null;
        $formats[] = '%d';
    }
    if (isset($_POST['show_registration_counts_present'])) {
        if ($_POST['show_registration_counts_present'] !== '1' ||
            (isset($_POST['show_registration_counts']) && $_POST['show_registration_counts'] !== '1')) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $data['show_registration_counts'] = isset($_POST['show_registration_counts']) ? 1 : 0;
        $formats[] = '%d';
    } elseif (!$event_id) {
        $data['show_registration_counts'] = 1;
        $formats[] = '%d';
    }
    if (isset($_POST['show_registration_capacity_present'])) {
        if ($_POST['show_registration_capacity_present'] !== '1' ||
            (isset($_POST['show_registration_capacity']) && $_POST['show_registration_capacity'] !== '1')) {
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $data['show_registration_capacity'] = isset($_POST['show_registration_capacity']) ? 1 : 0;
        $formats[] = '%d';
    } elseif (!$event_id) {
        $data['show_registration_capacity'] = 1;
        $formats[] = '%d';
    }
    if ($wpdb->query('START TRANSACTION') === false || !calsys_lock_linked_room_ids('event', $event_id, $room_id)) {
        $wpdb->query('ROLLBACK');
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $table = calsys_table('events');
    if ($series_choice !== null) {
        if ($series_choice === 'new') {
            if (!$wpdb->insert(calsys_table('series'), array('name' => $series_name), array('%s'))) {
                error_log('CommonCalendar: unable to create event series: ' . $wpdb->last_error);
                $wpdb->query('ROLLBACK');
                calsys_action_redirect($frontend, 'calsys-events', 'invalid');
            }
            $series_id = (int) $wpdb->insert_id;
        } else {
            $series_id = (int) $series_choice;
            if ($series_id && !$wpdb->get_var($wpdb->prepare(
                "SELECT id FROM " . calsys_table('series') . " WHERE id = %d FOR UPDATE",
                $series_id
            ))) {
                $wpdb->query('ROLLBACK');
                calsys_action_redirect($frontend, 'calsys-events', 'invalid');
            }
        }
        $data['series_id'] = $series_id;
        $formats[] = '%d';
        $register_all = isset($_POST['register_all_recurrences']);
        if ($register_all && !$recurring && (!$event_id || !$wpdb->get_var($wpdb->prepare(
            "SELECT recurrence_group FROM $table WHERE id = %d FOR UPDATE", $event_id
        )))) {
            $wpdb->query('ROLLBACK');
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $data['register_all_recurrences'] = $register_all ? 1 : 0;
        $formats[] = '%d';
    }
    $skipped = 0;
    $updated_ids = array();
    $equipment_before = calsys_get_settings()['notifications']['notify_equipment'] ? array() : null;
    $equipment_ids = array();
    if ($event_id && $edit_scope !== 'one') {
        $updated_ids = calsys_update_event_series($event_id, $edit_scope, $data, $room_id, $equipment, $equipment_before, $create_room, $add_to_staff);
        if (!is_array($updated_ids)) {
            $wpdb->query('ROLLBACK');
            calsys_action_redirect($frontend, 'calsys-events', is_string($updated_ids) ? $updated_ids : 'invalid');
        }
        $equipment_ids = $updated_ids;
    } elseif ($event_id) {
        if (is_array($equipment_before)) {
            $equipment_before[$event_id] = calsys_equipment_snapshot('event', $event_id);
            if ($equipment_before[$event_id] === false) {
                $wpdb->query('ROLLBACK');
                calsys_action_redirect($frontend, 'calsys-events', 'invalid');
            }
        }
        unset($data['recurrence_group']);
        array_splice($formats, 11, 1);
        $updated = $wpdb->update($table, $data, array('id' => $event_id), $formats, array('%d'));
        if ($updated === false || !$wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE id = %d", $event_id))) {
            $wpdb->query('ROLLBACK');
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $saved_room = $create_room
            ? calsys_sync_linked_room_reservations('event', $event_id, $room_id, $starts_at, $ends_at, false, $staff_initials, $room_buffer)
            : 0;
        if ($saved_room === false) {
            $wpdb->query('ROLLBACK');
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
        $skipped += $saved_room;
        $equipment_result = calsys_sync_equipment('event', $event_id, $equipment, $starts_at, $ends_at, 'approved');
        if ($equipment_result !== 'saved') {
            $wpdb->query('ROLLBACK');
            calsys_action_redirect($frontend, 'calsys-events', $equipment_result === 'conflict' ? 'equipment_conflict' : 'invalid');
        }
        $updated_ids[] = $event_id;
        $equipment_ids[] = $event_id;
    } else {
        foreach ($occurrences as $index => $occurrence) {
            $data['starts_at'] = $occurrence[0];
            $data['ends_at'] = $occurrence[1];
            $data['created_at'] = current_time('mysql');
            if (!$wpdb->insert($table, $data, array_merge($formats, array('%s')))) {
                $wpdb->query('ROLLBACK');
                calsys_action_redirect($frontend, 'calsys-events', 'invalid');
            }
            $new_event_id = (int) $wpdb->insert_id;
            $equipment_ids[] = $new_event_id;
            $saved_room = $create_room
                ? calsys_sync_linked_room_reservations('event', $new_event_id, $room_id, $occurrence[0], $occurrence[1], $index === 0 && $allow_first_conflict, $staff_initials, $room_buffer)
                : 0;
            if ($saved_room === false) {
                $wpdb->query('ROLLBACK');
                calsys_action_redirect($frontend, 'calsys-events', 'invalid');
            }
            if ($saved_room && $room_form_booking && $index === 0) {
                $wpdb->query('ROLLBACK');
                calsys_action_redirect($frontend, 'calsys-rooms', 'room_conflict');
            }
            $skipped += $saved_room;
            $equipment_result = calsys_sync_equipment('event', $new_event_id, $equipment, $occurrence[0], $occurrence[1], 'approved');
            if ($equipment_result !== 'saved') {
                $wpdb->query('ROLLBACK');
                calsys_action_redirect($frontend, 'calsys-events', $equipment_result === 'conflict' ? 'equipment_conflict' : 'invalid');
            }
        }
    }
    foreach ($equipment_ids as $id) {
        if ($add_to_staff && !calsys_copy_event_to_staff($id)) {
            $wpdb->query('ROLLBACK');
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
    }
    $equipment_changes = array();
    if (is_array($equipment_before)) {
        foreach ($equipment_ids as $id) {
            $after = calsys_equipment_snapshot('event', $id);
            if ($after === false) {
                $wpdb->query('ROLLBACK');
                calsys_action_redirect($frontend, 'calsys-events', 'invalid');
            }
            $before = $equipment_before[$id] ?? array();
            if ($before !== $after) {
                $room = calsys_equipment_event_rooms($id);
                if ($room === false) {
                    $wpdb->query('ROLLBACK');
                    calsys_action_redirect($frontend, 'calsys-events', 'invalid');
                }
                $equipment_changes[$id] = array('before' => $before, 'after' => $after, 'room' => $room);
            }
        }
    }
    foreach ($equipment_ids as $id) {
        if ($wpdb->query($wpdb->prepare(
            "UPDATE " . calsys_table('bookings') . " b
            INNER JOIN " . calsys_table('events') . " e ON e.id = b.source_id
            SET b.title = e.title, b.staff_initials = e.staff_initials, b.recurrence_group = e.recurrence_group,
            b.source_type = 'private', b.source_id = 0 WHERE b.source_type = 'event' AND e.id = %d",
            $id
        )) === false) {
            error_log('CommonCalendar: unable to make event room bookings independent: ' . $wpdb->last_error);
            $wpdb->query('ROLLBACK');
            calsys_action_redirect($frontend, 'calsys-events', 'invalid');
        }
    }
    if ($wpdb->query('COMMIT') === false) {
        $wpdb->query('ROLLBACK');
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $equipment_email_failed = !calsys_notify_equipment_changes(
        sprintf(__('Event: %s', 'community-calendar-study-rooms'), $title),
        $equipment_changes
    );
    $waitlist_email_failed = false;
    foreach ($updated_ids as $updated_id) {
        $waitlist_result = calsys_promote_event_waitlist($updated_id);
        if ($waitlist_result === 'error') {
            calsys_action_redirect($frontend, 'calsys-events', 'saved_waitlist_error');
        }
        $waitlist_email_failed = $waitlist_email_failed || $waitlist_result === 'email_failed';
    }
    if ($waitlist_email_failed) {
        calsys_action_redirect($frontend, 'calsys-events', 'saved_waitlist_email_failed');
    }
    if ($equipment_email_failed) {
        calsys_action_redirect($frontend, 'calsys-events', 'saved_equipment_email_failed', $skipped);
    }
    calsys_action_redirect($frontend, 'calsys-events', $skipped ? 'saved_room_conflicts' : 'saved', $skipped);
}

function calsys_front_save_event() {
    calsys_save_event(true);
}
add_action('admin_post_calsys_save_event', 'calsys_save_event');
add_action('admin_post_calsys_front_save_event', 'calsys_front_save_event');

/** Deletes an event without removing its independent calendar copies. */
function calsys_delete_event($frontend = false) {
    calsys_require_staff();
    check_admin_referer($frontend ? 'calsys_front_delete_event' : 'calsys_delete_event');
    $event_id = absint($_POST['event_id'] ?? 0);
    $comment = calsys_cancellation_comment($_POST['cancellation_comment'] ?? '');
    if (!$event_id || $comment === false) {
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }

    global $wpdb;
    if ($wpdb->query('START TRANSACTION') === false || !calsys_lock_linked_room_ids('event', $event_id)) {
        $wpdb->query('ROLLBACK');
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $event = $wpdb->get_row($wpdb->prepare("SELECT * FROM " . calsys_table('events') . " WHERE id = %d FOR UPDATE", $event_id));
    if (!$event) {
        $wpdb->query('ROLLBACK');
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $attendees = $wpdb->get_results($wpdb->prepare(
        "SELECT name, email FROM " . calsys_table('registrations') . " WHERE event_id = %d",
        $event_id
    ));
    if ($wpdb->last_error || !is_array($attendees)) {
        error_log('CommonCalendar: unable to load event attendees for cancellation: ' . $wpdb->last_error);
        $wpdb->query('ROLLBACK');
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $waiting = $wpdb->get_results($wpdb->prepare(
        "SELECT name, email FROM " . calsys_table('waitlist') . " WHERE event_id = %d",
        $event_id
    ));
    if ($wpdb->last_error || !is_array($waiting)) {
        error_log('CommonCalendar: unable to load event attendees for cancellation: ' . $wpdb->last_error);
        $wpdb->query('ROLLBACK');
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $registrations_deleted = $wpdb->delete(calsys_table('registrations'), array('event_id' => $event_id), array('%d'));
    $waitlist_deleted = $wpdb->delete(calsys_table('waitlist'), array('event_id' => $event_id), array('%d'));
    $bookings_deleted = $wpdb->delete(calsys_table('bookings'), array('source_type' => 'event', 'source_id' => $event_id), array('%s', '%d'));
    $equipment_deleted = $wpdb->delete(calsys_table('equipment_reservations'), array('source_type' => 'event', 'source_id' => $event_id), array('%s', '%d'));
    $event_deleted = $wpdb->delete(calsys_table('events'), array('id' => $event_id), array('%d'));
    if ($registrations_deleted === false || $waitlist_deleted === false || $bookings_deleted === false || $equipment_deleted === false || $event_deleted !== 1 || $wpdb->query('COMMIT') === false) {
        $wpdb->query('ROLLBACK');
        calsys_action_redirect($frontend, 'calsys-events', 'invalid');
    }
    $email_failed = false;
    if ($event->ends_at > current_time('mysql')) {
        foreach (array_merge($attendees, $waiting) as $person) {
            if (!is_email($person->email)) {
                error_log('CommonCalendar: an event cancellation recipient has no valid email address.');
                $email_failed = true;
                continue;
            }
            $message = sprintf(__('Hello %1$s, %2$s scheduled for %3$s has been cancelled.', 'community-calendar-study-rooms'),
                $person->name,
                $event->title,
                mysql2date(get_option('date_format') . ' g:i A', $event->starts_at));
            $sent = calsys_send_email(
                $person->email,
                sprintf(__('Event cancelled: %s', 'community-calendar-study-rooms'), $event->title),
                $message,
                 'event_cancelled',
                 array('name' => $person->name, 'event' => $event->title,
                    'datetime' => mysql2date(get_option('date_format') . ' g:i A', $event->starts_at),
                    'comment' => $comment)
            );
            $email_failed = !$sent || $email_failed;
        }
    }
    calsys_action_redirect($frontend, 'calsys-events', $email_failed ? 'event_deleted_email_failed' : 'event_deleted');
}

function calsys_front_delete_event() {
    calsys_delete_event(true);
}
add_action('admin_post_calsys_front_delete_event', 'calsys_front_delete_event');

function calsys_admin_delete_event() {
    calsys_delete_event(false);
}
add_action('admin_post_calsys_delete_event', 'calsys_admin_delete_event');
