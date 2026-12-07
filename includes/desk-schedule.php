<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_desk_error($message) {
    return new WP_Error('calsys_desk', $message);
}

function calsys_desk_date($value) {
    if (!is_string($value) || !preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/', $value) || substr($value, 0, 4) === '9999') {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, wp_timezone());
    return $date && $date->format('Y-m-d') === $value ? $date : false;
}

function calsys_desk_validate_setup($desks, $roster) {
    if (!is_array($desks) || count($desks) !== 3 || !is_array($roster) || !$roster) {
        return calsys_desk_error(__('Enter three desk names and at least one staff initials entry.', 'community-calendar-study-rooms'));
    }
    $names = array();
    foreach ($desks as $name) {
        if (!is_string($name)) {
            return calsys_desk_error(__('Enter a name for each desk.', 'community-calendar-study-rooms'));
        }
        $name = sanitize_text_field($name);
        if (!preg_match('/^.{1,60}$/us', $name) || in_array($name, $names, true)) {
            return calsys_desk_error(__('Desk names must be distinct and no longer than 60 characters.', 'community-calendar-study-rooms'));
        }
        $names[] = $name;
    }
    $initials = array();
    foreach ($roster as $entry) {
        $entry = calsys_validate_staff_initials($entry);
        $entry = $entry === false ? '' : strtoupper($entry);
        if (!preg_match('/^[A-Z0-9]{1,10}$/', $entry) || in_array($entry, $initials, true)) {
            return calsys_desk_error(__('Use unique initials, one per line, with 1-10 letters or numbers each.', 'community-calendar-study-rooms'));
        }
        $initials[] = $entry;
    }
    return array('desks' => $names, 'roster' => $initials);
}

function calsys_desk_setup() {
    $saved = get_option('calsys_desk_setup', false);
    if ($saved === false) {
        return array('desks' => array("Children's Room", 'Adult Room', 'Circulation Desk'), 'roster' => array());
    }
    $setup = is_array($saved) ? calsys_desk_validate_setup($saved['desks'] ?? null, $saved['roster'] ?? null) : calsys_desk_error(__('The desk setup is damaged.', 'community-calendar-study-rooms'));
    if (is_wp_error($setup)) {
        error_log('CLM: invalid saved desk setup.');
    }
    return $setup;
}

function calsys_desk_time($minutes) {
    return sprintf('%02d:%02d', (int) floor($minutes / 60), $minutes % 60);
}

function calsys_desk_minutes($time) {
    return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
}

function calsys_desk_grid($days, $breaks = array()) {
    $boundaries = array_map('calsys_desk_minutes', $breaks);
    foreach ($days as $hours) {
        if ($hours['mode'] !== 'open') {
            continue;
        }
        $start = calsys_desk_minutes($hours['open']);
        $end = calsys_desk_minutes($hours['close']);
        $boundaries[] = $start;
        $boundaries[] = $end;
        for ($minute = (int) (ceil($start / 30) * 30); $minute < $end; $minute += 30) {
            $boundaries[] = $minute;
        }
    }
    $boundaries = array_values(array_unique($boundaries));
    sort($boundaries, SORT_NUMERIC);
    $rows = array();
    for ($i = 0; $i < count($boundaries) - 1; $i++) {
        $start = calsys_desk_time($boundaries[$i]);
        $end = calsys_desk_time($boundaries[$i + 1]);
        $dates = array();
        foreach ($days as $date => $hours) {
            if ($hours['mode'] === 'open' && $start >= $hours['open'] && $end <= $hours['close']) {
                $dates[] = $date;
            }
        }
        if ($dates) {
            $rows[$start] = array('end' => $end, 'dates' => $dates);
        }
    }
    return $rows;
}

function calsys_desk_hours($week, $rules) {
    $start = calsys_desk_date($week);
    if (!$start || !calsys_desk_date($start->modify('+6 days')->format('Y-m-d'))) {
        return calsys_desk_error(__('Choose a valid week beginning date.', 'community-calendar-study-rooms'));
    }
    $days = array();
    for ($i = 0; $i < 7; $i++) {
        $date = $start->modify('+' . $i . ' days')->format('Y-m-d');
        $hours = calsys_room_hours_for_date($date, $rules);
        if ($hours === false || $hours['mode'] === 'unrestricted') {
            return calsys_desk_error(sprintf(__('Set opening and closing times, or mark the day closed, for %s in Settings > Room booking rules.', 'community-calendar-study-rooms'), $date));
        }
        $days[$date] = array('mode' => $hours['mode'], 'open' => $hours['open'], 'close' => $hours['close']);
    }
    return $days;
}

function calsys_desk_new_week($week, $setup, $rules) {
    $setup = calsys_desk_validate_setup($setup['desks'], $setup['roster']);
    if (is_wp_error($setup)) {
        return $setup;
    }
    $days = calsys_desk_hours($week, $rules);
    if (is_wp_error($days)) {
        return $days;
    }
    return array_merge($setup, array('week' => $week, 'days' => $days, 'entries' => array(), 'version' => wp_generate_uuid4()));
}

function calsys_desk_validate_entry($entry, $roster) {
    if (!is_array($entry) || !isset($entry['staff'], $entry['note']) || !is_array($entry['staff']) || !is_string($entry['note'])) {
        return calsys_desk_error(__('The assignment could not be read.', 'community-calendar-study-rooms'));
    }
    $staff = array();
    foreach ($entry['staff'] as $initials) {
        if (!is_string($initials) || !in_array($initials, $roster, true) || in_array($initials, $staff, true)) {
            return calsys_desk_error(__('Choose staff initials from this week\'s roster without duplicates.', 'community-calendar-study-rooms'));
        }
        $staff[] = $initials;
    }
    $note = sanitize_text_field($entry['note']);
    if (!preg_match('/^.{0,60}$/us', $note)) {
        return calsys_desk_error(__('Cell notes must be no longer than 60 characters.', 'community-calendar-study-rooms'));
    }
    return array('staff' => $staff, 'note' => $note);
}

function calsys_desk_validate_programs($programs) {
    if (!is_string($programs) || !preg_match('/^.{0,2000}$/us', $programs)) {
        return calsys_desk_error(__('Programs must be plain text, no longer than 2,000 characters.', 'community-calendar-study-rooms'));
    }
    return sanitize_textarea_field($programs);
}

function calsys_desk_validate_entries($entries, $schedule) {
    if (!is_array($entries)) {
        return calsys_desk_error(__('The assignments could not be read. Reload the schedule and try again.', 'community-calendar-study-rooms'));
    }
    $grid = calsys_desk_grid($schedule['days'], $schedule['breaks'] ?? array());
    $allowed = array();
    foreach ($grid as $time => $row) {
        foreach ($row['dates'] as $date) {
            foreach (array_keys($schedule['desks']) as $desk) {
                $allowed[$desk . '|' . $date . '|' . $time] = true;
            }
        }
    }
    $clean = array();
    foreach ($entries as $key => $entry) {
        if (!isset($allowed[$key])) {
            return calsys_desk_error(__('Assignments must use this week\'s open times and desks.', 'community-calendar-study-rooms'));
        }
        $entry = calsys_desk_validate_entry($entry, $schedule['roster']);
        if (is_wp_error($entry)) {
            return $entry;
        }
        if ($entry['staff'] || $entry['note'] !== '') {
            $clean[$key] = $entry;
        }
    }
    return $clean;
}

function calsys_desk_load_week($week) {
    $saved = get_option('calsys_desk_week_' . $week, false);
    if ($saved === false) {
        return false;
    }
    $start = calsys_desk_date($week);
    if (!$start || !calsys_desk_date($start->modify('+6 days')->format('Y-m-d')) || !is_array($saved) || ($saved['week'] ?? '') !== $week ||
        !is_array($saved['days'] ?? null) || count($saved['days']) !== 7 ||
        !is_string($saved['version'] ?? null) || $saved['version'] === '') {
        return calsys_desk_error(__('This saved week is damaged. Contact the site administrator.', 'community-calendar-study-rooms'));
    }
    $setup = calsys_desk_validate_setup($saved['desks'] ?? null, $saved['roster'] ?? null);
    if (is_wp_error($setup)) {
        return $setup;
    }
    $days = array();
    for ($i = 0; $i < 7; $i++) {
        $date = $start->modify('+' . $i . ' days')->format('Y-m-d');
        $hours = calsys_normalize_hours($saved['days'][$date] ?? null, false);
        if ($hours === false) {
            return calsys_desk_error(__('This saved week has invalid opening hours. Contact the site administrator.', 'community-calendar-study-rooms'));
        }
        $days[$date] = $hours;
    }
    $saved = array_merge($saved, $setup, array('days' => $days));
    $programs = calsys_desk_validate_programs($saved['programs'] ?? '');
    if (is_wp_error($programs)) {
        return $programs;
    }
    $extra = calsys_desk_validate_retained($saved);
    if (is_wp_error($extra)) {
        return $extra;
    }
    $entries = calsys_desk_validate_entries($saved['entries'] ?? null, $saved);
    return is_wp_error($entries) ? $entries : array_merge($saved, array('entries' => $entries));
}

function calsys_desk_validate_retained($schedule) {
    $breaks = $schedule['breaks'] ?? array();
    $outside = $schedule['outside_hours'] ?? array();
    if (!is_array($breaks) || !is_array($outside)) {
        return calsys_desk_error(__('The saved assignment boundaries are damaged. Contact the site administrator.', 'community-calendar-study-rooms'));
    }
    foreach ($breaks as $time) {
        if (!is_string($time) || calsys_normalize_hours_time($time) !== $time) {
            return calsys_desk_error(__('The saved assignment boundaries are damaged. Contact the site administrator.', 'community-calendar-study-rooms'));
        }
    }
    foreach ($outside as $record) {
        if (!is_array($record) || !is_int($record['desk'] ?? null) || !isset($schedule['desks'][$record['desk']]) ||
            !is_string($record['date'] ?? null) || !isset($schedule['days'][$record['date']]) ||
            !is_string($record['start'] ?? null) || !is_string($record['end'] ?? null) ||
            calsys_normalize_hours_time($record['start']) !== $record['start'] ||
            calsys_normalize_hours_time($record['end']) !== $record['end'] || $record['start'] >= $record['end']) {
            return calsys_desk_error(__('A retained assignment is damaged. Contact the site administrator.', 'community-calendar-study-rooms'));
        }
        $entry = calsys_desk_validate_entry($record, $schedule['roster']);
        if (is_wp_error($entry)) {
            return $entry;
        }
        $hours = $schedule['days'][$record['date']];
        if ($hours['mode'] === 'open' && $record['start'] < $hours['close'] && $record['end'] > $hours['open']) {
            return calsys_desk_error(__('A retained assignment overlaps the saved grid. Contact the site administrator.', 'community-calendar-study-rooms'));
        }
    }
    return true;
}

function calsys_desk_records($schedule) {
    $grid = calsys_desk_grid($schedule['days'], $schedule['breaks'] ?? array());
    $records = $schedule['outside_hours'] ?? array();
    foreach ($schedule['entries'] as $key => $entry) {
        list($desk, $date, $time) = explode('|', $key);
        $records[] = array_merge(array('desk' => (int) $desk, 'date' => $date, 'start' => $time, 'end' => $grid[$time]['end']), $entry);
    }
    return $records;
}

function calsys_desk_outside_parts($record, $hours) {
    if ($hours['mode'] === 'closed') {
        return array($record);
    }
    $parts = array();
    foreach (array(
        array('start' => $record['start'], 'end' => min($record['end'], $hours['open'])),
        array('start' => max($record['start'], $hours['close']), 'end' => $record['end']),
    ) as $part) {
        if ($part['start'] < $part['end']) {
            $parts[] = array_merge($record, $part);
        }
    }
    return $parts;
}

function calsys_desk_rebase_hours($schedule, $rules) {
    $days = calsys_desk_hours($schedule['week'], $rules);
    if (is_wp_error($days) || $days === $schedule['days']) {
        return is_wp_error($days) ? $days : $schedule;
    }
    $records = calsys_desk_records($schedule);
    $breaks = array();
    foreach ($records as $record) {
        $breaks[] = $record['start'];
        $breaks[] = $record['end'];
    }
    $breaks = array_values(array_unique($breaks));
    sort($breaks, SORT_STRING);
    $grid = calsys_desk_grid($days, $breaks);
    $entries = array();
    $outside = array();
    foreach ($records as $record) {
        $outside = array_merge($outside, calsys_desk_outside_parts($record, $days[$record['date']]));
        foreach ($grid as $time => $row) {
            if ($time < $record['start'] || $row['end'] > $record['end'] || !in_array($record['date'], $row['dates'], true)) {
                continue;
            }
            $key = $record['desk'] . '|' . $record['date'] . '|' . $time;
            if (isset($entries[$key])) {
                return calsys_desk_error(__('Assignments overlap, so the hours could not be updated safely. Contact the site administrator.', 'community-calendar-study-rooms'));
            }
            $entries[$key] = array('staff' => $record['staff'], 'note' => $record['note']);
        }
    }
    return array_merge($schedule, array('days' => $days, 'breaks' => $breaks, 'entries' => $entries, 'outside_hours' => $outside));
}

function calsys_desk_sync_week($schedule, $rules) {
    $next = calsys_desk_rebase_hours($schedule, $rules);
    if (is_wp_error($next) || $next === $schedule) {
        return $next;
    }
    return calsys_desk_commit($schedule, $next['entries'], $schedule['version'], array(
        'days' => $next['days'], 'breaks' => $next['breaks'], 'outside_hours' => $next['outside_hours'],
    ));
}

function calsys_desk_commit($old, $entries, $version, $changes = array()) {
    if (!is_string($version) || $version !== $old['version']) {
        return new WP_Error('desk_conflict', __('Someone else saved this week. Reload it before making more changes.', 'community-calendar-study-rooms'));
    }
    $next = array_merge($old, $changes, array('entries' => $entries, 'version' => wp_generate_uuid4()));
    global $wpdb;
    // Compare the stored revision too, so two simultaneous saves cannot overwrite each other.
    $changed = $wpdb->query($wpdb->prepare(
        "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s",
        maybe_serialize($next), 'calsys_desk_week_' . $old['week'], maybe_serialize($old)
    ));
    if ($changed === false) {
        error_log('CLM: unable to save desk schedule: ' . $wpdb->last_error);
        return new WP_Error('desk_storage', __('The schedule could not be saved. Check the site error log.', 'community-calendar-study-rooms'));
    }
    if ($changed !== 1) {
        return new WP_Error('desk_conflict', __('Someone else saved this week. Reload it before making more changes.', 'community-calendar-study-rooms'));
    }
    wp_cache_delete('calsys_desk_week_' . $old['week'], 'options');
    return $next;
}

function calsys_desk_redirect($week, $notice) {
    wp_safe_redirect(add_query_arg(array('page' => 'calsys-desk', 'week' => $week, 'desk_notice' => $notice), admin_url('admin.php')));
    exit;
}

function calsys_desk_stop($error) {
    $statuses = array('desk_conflict' => 409, 'desk_hours_changed' => 409, 'desk_storage' => 500, 'desk_pdf' => 500);
    $status = $statuses[$error->get_error_code()] ?? 400;
    wp_die(esc_html($error->get_error_message()), '', array('response' => $status, 'back_link' => true));
}

function calsys_desk_save_setup() {
    calsys_require_staff();
    check_admin_referer('calsys_desk_setup');
    $week = is_string($_POST['week'] ?? null) ? wp_unslash($_POST['week']) : '';
    if (!calsys_desk_date($week)) {
        calsys_desk_stop(calsys_desk_error(__('Choose a valid week beginning date.', 'community-calendar-study-rooms')));
    }
    $raw = $_POST['roster'] ?? null;
    if (!is_string($raw) || strlen($raw) > 32768) {
        calsys_desk_stop(calsys_desk_error(__('Enter staff initials, one per line.', 'community-calendar-study-rooms')));
    }
    $roster = preg_split('/\r\n|\r|\n/', trim(wp_unslash($raw)));
    $desks = isset($_POST['desks']) && is_array($_POST['desks']) ? wp_unslash($_POST['desks']) : null;
    $setup = calsys_desk_validate_setup($desks, $roster);
    if (is_wp_error($setup)) {
        calsys_desk_stop($setup);
    }
    update_option('calsys_desk_setup', $setup, false);
    if (get_option('calsys_desk_setup') !== $setup) {
        error_log('CLM: unable to save desk setup.');
        calsys_desk_stop(new WP_Error('desk_storage', __('The desk setup could not be saved. Please try again.', 'community-calendar-study-rooms')));
    }
    calsys_desk_redirect($week, 'setup');
}
add_action('admin_post_calsys_desk_setup', 'calsys_desk_save_setup');

function calsys_desk_create_week() {
    calsys_require_staff();
    check_admin_referer('calsys_desk_create');
    $week = is_string($_POST['week'] ?? null) ? wp_unslash($_POST['week']) : '';
    $setup = calsys_desk_setup();
    if (is_wp_error($setup)) {
        calsys_desk_stop($setup);
    }
    $schedule = calsys_desk_new_week($week, $setup, calsys_get_settings()['booking_rules']);
    if (is_wp_error($schedule)) {
        calsys_desk_stop($schedule);
    }
    if (!add_option('calsys_desk_week_' . $week, $schedule, '', false)) {
        wp_cache_delete('calsys_desk_week_' . $week, 'options');
        wp_cache_delete('notoptions', 'options');
        $existing = calsys_desk_load_week($week);
        if (!$existing || is_wp_error($existing)) {
            error_log('CLM: unable to create desk schedule.');
            calsys_desk_stop(new WP_Error('desk_storage', __('The week could not be created. Please check the site error log.', 'community-calendar-study-rooms')));
        }
        calsys_desk_redirect($week, 'existing');
    }
    calsys_desk_redirect($week, 'created');
}
add_action('admin_post_calsys_desk_create', 'calsys_desk_create_week');

function calsys_desk_save_week() {
    calsys_require_staff();
    check_admin_referer('calsys_desk_save');
    $week = is_string($_POST['week'] ?? null) ? wp_unslash($_POST['week']) : '';
    if (!calsys_desk_date($week)) {
        calsys_desk_stop(calsys_desk_error(__('Choose a valid week beginning date.', 'community-calendar-study-rooms')));
    }
    $schedule = calsys_desk_load_week($week);
    if (!$schedule || is_wp_error($schedule)) {
        calsys_desk_stop(is_wp_error($schedule) ? $schedule : calsys_desk_error(__('Create this week before saving assignments.', 'community-calendar-study-rooms')));
    }
    $hours = calsys_desk_hours($week, calsys_get_settings()['booking_rules']);
    if (is_wp_error($hours)) {
        calsys_desk_stop($hours);
    }
    if ($hours !== $schedule['days']) {
        calsys_desk_stop(new WP_Error('desk_hours_changed', __('Opening hours changed while this week was open. Reload the week to update its grid before saving or downloading.', 'community-calendar-study-rooms')));
    }
    $raw = $_POST['entries'] ?? null;
    if (!is_string($raw) || strlen($raw) > 512000) {
        calsys_desk_stop(calsys_desk_error(__('The submitted assignments are too large or incomplete.', 'community-calendar-study-rooms')));
    }
    $entries = calsys_desk_validate_entries(json_decode(wp_unslash($raw), true), $schedule);
    if (is_wp_error($entries)) {
        calsys_desk_stop($entries);
    }
    $programs = calsys_desk_validate_programs(isset($_POST['programs']) && is_string($_POST['programs']) ? wp_unslash($_POST['programs']) : null);
    if (is_wp_error($programs)) {
        calsys_desk_stop($programs);
    }
    $intent = $_POST['intent'] ?? '';
    if (!in_array($intent, array('save', 'pdf'), true)) {
        calsys_desk_stop(calsys_desk_error(__('Choose Save week or Save and download PDF.', 'community-calendar-study-rooms')));
    }
    $next = calsys_desk_commit($schedule, $entries, $_POST['version'] ?? null, array('programs' => $programs));
    if (is_wp_error($next)) {
        calsys_desk_stop($next);
    }
    if ($intent === 'pdf') {
        calsys_desk_download($next);
    }
    calsys_desk_redirect($week, 'saved');
}
add_action('admin_post_calsys_desk_save', 'calsys_desk_save_week');

function calsys_desk_assets($hook) {
    if (strpos($hook, 'calsys-desk') === false) {
        return;
    }
    wp_enqueue_style('calsys-desk', plugins_url('assets/calendar-desk.css', CALSYS_PLUGIN_FILE), array('calsys-admin'), CALSYS_VERSION);
    wp_enqueue_script('calsys-desk', plugins_url('assets/calendar-desk.js', CALSYS_PLUGIN_FILE), array(), CALSYS_VERSION, true);
    wp_localize_script('calsys-desk', 'calsysDesk', array(
        'empty' => __('Click to assign', 'community-calendar-study-rooms'),
        'noteOnly' => __('Note', 'community-calendar-study-rooms'),
        'selectStaff' => __('Select staff initials or enter a note, then click a time slot.', 'community-calendar-study-rooms'),
        'unsaved' => __('Unsaved changes.', 'community-calendar-study-rooms'),
        'generating' => __('Saving the week and generating the PDF...', 'community-calendar-study-rooms'),
        'downloaded' => __('Week saved. PDF downloaded.', 'community-calendar-study-rooms'),
        'pdfError' => __('The PDF could not be downloaded. Please try again.', 'community-calendar-study-rooms'),
    ));
}
add_action('admin_enqueue_scripts', 'calsys_desk_assets');

function calsys_desk_setup_form($setup, $week) {
    ?>
    <details class="calsys-settings-card" <?php echo !$setup['roster'] ? 'open' : ''; ?>>
        <summary><?php esc_html_e('Desk names and staff roster', 'community-calendar-study-rooms'); ?></summary>
        <p><?php esc_html_e('Use one initials entry per person. Changes here apply to new weeks; saved weeks keep their own desk names and roster.', 'community-calendar-study-rooms'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('calsys_desk_setup'); ?>
            <input type="hidden" name="action" value="calsys_desk_setup">
            <input type="hidden" name="week" value="<?php echo esc_attr($week); ?>">
            <div class="calsys-desk-fields">
                <?php foreach ($setup['desks'] as $i => $name) : ?>
                    <label>
                        <?php echo esc_html(sprintf(__('Desk %d', 'community-calendar-study-rooms'), $i + 1)); ?>
                        <input type="text" name="desks[]" value="<?php echo esc_attr($name); ?>" maxlength="60" required>
                    </label>
                <?php endforeach; ?>
            </div>
            <p>
                <label for="calsys-desk-roster"><?php esc_html_e('Staff initials, one per line (for example CL, JH, KLC)', 'community-calendar-study-rooms'); ?></label>
                <textarea id="calsys-desk-roster" name="roster" rows="7" required><?php echo esc_textarea(implode("\n", $setup['roster'])); ?></textarea>
            </p>
            <button type="submit" class="button"><?php esc_html_e('Save desk setup', 'community-calendar-study-rooms'); ?></button>
        </form>
    </details>
    <?php
}

function calsys_desk_week_picker($week, $schedule, $setup) {
    ?>
    <section class="calsys-settings-card">
        <form method="get" class="calsys-desk-toolbar">
            <input type="hidden" name="page" value="calsys-desk">
            <label for="calsys-desk-week"><?php esc_html_e('Week beginning', 'community-calendar-study-rooms'); ?></label>
            <input id="calsys-desk-week" type="date" name="week" value="<?php echo esc_attr($week); ?>" required>
            <button class="button" type="submit"><?php esc_html_e('Open week', 'community-calendar-study-rooms'); ?></button>
        </form>
        <?php if (!$schedule && $setup['roster']) : ?>
            <p><?php esc_html_e('No schedule saved for this week. Create one using the opening hours and holiday exceptions in Settings.', 'community-calendar-study-rooms'); ?></p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('calsys_desk_create'); ?>
                <input type="hidden" name="action" value="calsys_desk_create">
                <input type="hidden" name="week" value="<?php echo esc_attr($week); ?>">
                <button class="button button-primary" type="submit"><?php esc_html_e('Create this week', 'community-calendar-study-rooms'); ?></button>
            </form>
        <?php elseif (!$setup['roster']) : ?>
            <p><?php esc_html_e('Save your staff roster below, then create a week.', 'community-calendar-study-rooms'); ?></p>
        <?php endif; ?>
        <p><a href="<?php echo esc_url(admin_url('admin.php?page=calsys-settings#calsys-settings-bookings')); ?>"><?php esc_html_e('Manage opening hours', 'community-calendar-study-rooms'); ?></a></p>
    </section>
    <?php
}

function calsys_desk_assignment_controls($schedule) {
    ?>
    <section class="calsys-settings-card calsys-desk-assignment">
        <h2><?php esc_html_e('Select staff, then click time slots', 'community-calendar-study-rooms'); ?></h2>
        <p><?php esc_html_e('Select one or more initials and an optional note. Click an empty time slot to apply them. Click an assigned slot again to clear it. Your selections stay ready for the next slot.', 'community-calendar-study-rooms'); ?></p>
        <div class="calsys-desk-fields">
            <label><?php esc_html_e('Desk', 'community-calendar-study-rooms'); ?>
                <select id="calsys-desk-desk">
                    <?php foreach ($schedule['desks'] as $i => $name) : ?>
                        <option value="<?php echo esc_attr($i); ?>"><?php echo esc_html($name); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <fieldset class="calsys-desk-staff">
            <legend><?php esc_html_e('Staff initials (select more than one if needed)', 'community-calendar-study-rooms'); ?></legend>
            <?php foreach ($schedule['roster'] as $initials) : ?>
                <label><input type="checkbox" data-desk-initials value="<?php echo esc_attr($initials); ?>"><?php echo esc_html($initials); ?></label>
            <?php endforeach; ?>
        </fieldset>
        <label><?php esc_html_e('Short note (optional, for example Staff meeting)', 'community-calendar-study-rooms'); ?>
            <input type="text" id="calsys-desk-note" maxlength="60" class="regular-text">
        </label>
    </section>
    <?php
}

function calsys_desk_table($schedule, $desk, $grid) {
    ?>
    <section class="calsys-settings-card calsys-desk-grid" data-desk-panel="<?php echo esc_attr($desk); ?>">
        <h2><?php echo esc_html($schedule['desks'][$desk]); ?></h2>
        <div class="calsys-desk-scroll">
            <table class="calsys-desk-table">
                <thead><tr>
                    <th scope="col"><?php esc_html_e('Time', 'community-calendar-study-rooms'); ?></th>
                    <?php foreach ($schedule['days'] as $date => $hours) : ?>
                        <th scope="col">
                            <?php echo esc_html(wp_date('D, M j', calsys_desk_date($date)->getTimestamp(), wp_timezone())); ?>
                            <small><?php echo esc_html($hours['mode'] === 'closed' ? __('Closed', 'community-calendar-study-rooms') : calsys_hours_input_value($hours['open']) . ' - ' . calsys_hours_input_value($hours['close'])); ?></small>
                        </th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                    <?php foreach ($grid as $time => $row) : ?>
                        <tr>
                            <th scope="row"><?php echo esc_html(calsys_hours_input_value($time)); ?><small><?php echo esc_html(calsys_hours_input_value($row['end'])); ?></small></th>
                            <?php foreach ($schedule['days'] as $date => $hours) : ?>
                                <?php if (!in_array($date, $row['dates'], true)) : ?>
                                    <td class="calsys-desk-closed"><span aria-label="<?php esc_attr_e('Outside opening hours', 'community-calendar-study-rooms'); ?>">-</span></td>
                                <?php else :
                                    $key = $desk . '|' . $date . '|' . $time;
                                    $entry = $schedule['entries'][$key] ?? array('staff' => array(), 'note' => '');
                                    $label = implode(' ', $entry['staff']);
                                    ?>
                                    <td><button type="button" class="calsys-desk-cell" data-desk-cell="<?php echo esc_attr($key); ?>">
                                        <strong><?php echo esc_html($label ?: __('Click to assign', 'community-calendar-study-rooms')); ?></strong>
                                        <small><?php echo esc_html($entry['note']); ?></small>
                                        <span class="screen-reader-text"><?php echo esc_html($schedule['desks'][$desk] . ', ' . $date . ', ' . calsys_hours_input_value($time)); ?></span>
                                    </button></td>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$grid) : ?><tr><td colspan="8"><?php esc_html_e('The library is closed all week.', 'community-calendar-study-rooms'); ?></td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php
}

function calsys_desk_retained_notice($schedule) {
    $records = $schedule['outside_hours'] ?? array();
    if (!$records) {
        return;
    }
    ?>
    <div class="notice notice-warning"><p><?php esc_html_e('Some assignments fall outside the updated opening hours. They are retained below, not deleted, and are excluded from the grid and PDF.', 'community-calendar-study-rooms'); ?></p></div>
    <details class="calsys-settings-card">
        <summary><?php echo esc_html(sprintf(__('Retained assignments (%d)', 'community-calendar-study-rooms'), count($records))); ?></summary>
        <p><?php esc_html_e('These assignments return automatically if the opening hours cover their times again.', 'community-calendar-study-rooms'); ?></p>
        <div class="calsys-desk-scroll">
            <table class="widefat striped">
                <thead><tr>
                    <th scope="col"><?php esc_html_e('Desk', 'community-calendar-study-rooms'); ?></th>
                    <th scope="col"><?php esc_html_e('Date', 'community-calendar-study-rooms'); ?></th>
                    <th scope="col"><?php esc_html_e('Time', 'community-calendar-study-rooms'); ?></th>
                    <th scope="col"><?php esc_html_e('Initials', 'community-calendar-study-rooms'); ?></th>
                    <th scope="col"><?php esc_html_e('Note', 'community-calendar-study-rooms'); ?></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($records as $record) : ?>
                        <tr>
                            <td><?php echo esc_html($schedule['desks'][$record['desk']]); ?></td>
                            <td><?php echo esc_html(wp_date('D, M j', calsys_desk_date($record['date'])->getTimestamp(), wp_timezone())); ?></td>
                            <td><?php echo esc_html(calsys_hours_input_value($record['start']) . ' - ' . calsys_hours_input_value($record['end'])); ?></td>
                            <td><?php echo esc_html(implode(' ', $record['staff'])); ?></td>
                            <td><?php echo esc_html($record['note']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
    <?php
}

function calsys_desk_editor($schedule) {
    $grid = calsys_desk_grid($schedule['days'], $schedule['breaks'] ?? array());
    $data = wp_json_encode(array('entries' => $schedule['entries']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    ?>
    <noscript><div class="notice notice-error"><p><?php esc_html_e('Enable JavaScript to edit and save desk assignments.', 'community-calendar-study-rooms'); ?></p></div></noscript>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="calsys-desk-editor">
        <?php wp_nonce_field('calsys_desk_save'); ?>
        <input type="hidden" name="action" value="calsys_desk_save">
        <input type="hidden" name="week" value="<?php echo esc_attr($schedule['week']); ?>">
        <input type="hidden" name="version" value="<?php echo esc_attr($schedule['version']); ?>">
        <input type="hidden" name="entries" id="calsys-desk-entries" value="<?php echo esc_attr(wp_json_encode($schedule['entries'])); ?>">
        <script type="application/json" id="calsys-desk-data"><?php echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>
        <?php if ($grid) { calsys_desk_assignment_controls($schedule); } ?>
        <div class="calsys-desk-toolbar calsys-desk-actions">
            <button type="submit" name="intent" value="save" class="button button-primary" disabled><?php esc_html_e('Save week', 'community-calendar-study-rooms'); ?></button>
            <button type="submit" name="intent" value="pdf" class="button" disabled><?php esc_html_e('Save and download PDF', 'community-calendar-study-rooms'); ?></button>
            <span id="calsys-desk-save-status" role="status" aria-live="polite"><?php esc_html_e('No unsaved changes.', 'community-calendar-study-rooms'); ?></span>
        </div>
        <?php foreach (array_keys($schedule['desks']) as $desk) { calsys_desk_table($schedule, $desk, $grid); } ?>
        <section class="calsys-settings-card">
            <h2><label for="calsys-desk-programs"><?php esc_html_e('Programs this week', 'community-calendar-study-rooms'); ?></label></h2>
            <p id="calsys-desk-programs-help"><?php esc_html_e('Enter program names, dates, times, or other reminders, one per line. These print below the desk grid on this week\'s PDF. Maximum 2,000 characters; leave blank to omit.', 'community-calendar-study-rooms'); ?></p>
            <textarea id="calsys-desk-programs" name="programs" rows="5" maxlength="2000" aria-describedby="calsys-desk-programs-help"><?php echo esc_textarea($schedule['programs'] ?? ''); ?></textarea>
            <p><button type="submit" name="intent" value="save" class="button button-primary" disabled><?php esc_html_e('Save week', 'community-calendar-study-rooms'); ?></button></p>
        </section>
    </form>
    <?php
}

function calsys_admin_desk_page() {
    calsys_require_staff();
    $today = calsys_desk_date(current_time('Y-m-d'));
    $default = $today->modify('-' . (((int) $today->format('w') - calsys_week_start_day() + 7) % 7) . ' days')->format('Y-m-d');
    $raw_week = $_GET['week'] ?? $default;
    $week = is_string($raw_week) ? wp_unslash($raw_week) : '';
    if (!calsys_desk_date($week)) {
        calsys_desk_stop(calsys_desk_error(__('Choose a valid week beginning date.', 'community-calendar-study-rooms')));
    }
    $setup = calsys_desk_setup();
    $schedule = calsys_desk_load_week($week);
    if (is_wp_error($setup) || is_wp_error($schedule)) {
        error_log('CLM: unable to load desk schedule.');
        calsys_desk_stop(is_wp_error($setup) ? $setup : $schedule);
    }
    if ($schedule) {
        $schedule = calsys_desk_sync_week($schedule, calsys_get_settings()['booking_rules']);
        if (is_wp_error($schedule)) {
            calsys_desk_stop($schedule);
        }
    }
    $notices = array(
        'setup' => __('Desk names and roster saved for new weeks.', 'community-calendar-study-rooms'),
        'created' => __('Week created. Choose staff and start assigning desk time.', 'community-calendar-study-rooms'),
        'existing' => __('This week already exists. Its saved assignments have been kept.', 'community-calendar-study-rooms'),
        'saved' => __('Desk schedule saved.', 'community-calendar-study-rooms'),
    );
    $notice = is_string($_GET['desk_notice'] ?? null) ? sanitize_key($_GET['desk_notice']) : '';
    ?>
    <div class="wrap calsys-admin-page calsys-desk-page">
        <h1><?php esc_html_e('Desk schedule', 'community-calendar-study-rooms'); ?></h1>
        <p class="calsys-admin-intro"><?php esc_html_e('Select staff initials, click time slots to assign or clear them, then save the week or download its PDF. Opening hours update automatically when you open a week.', 'community-calendar-study-rooms'); ?></p>
        <?php if (isset($notices[$notice])) : ?><div class="notice notice-success"><p><?php echo esc_html($notices[$notice]); ?></p></div><?php endif; ?>
        <?php calsys_desk_week_picker($week, $schedule, $setup); ?>
        <?php if ($schedule) : ?>
            <p><?php esc_html_e('Opening hours follow the current settings. This week keeps its own desk names and roster. Save your changes before leaving; there are no leave-page prompts.', 'community-calendar-study-rooms'); ?></p>
            <?php calsys_desk_retained_notice($schedule); ?>
            <?php calsys_desk_editor($schedule); ?>
        <?php endif; ?>
        <?php calsys_desk_setup_form($setup, $week); ?>
    </div>
    <?php
}
