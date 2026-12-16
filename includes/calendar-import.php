<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_enqueue_calendar_import() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-import.js';
    wp_enqueue_script('calsys-calendar-import', plugins_url('assets/calendar-import.js', CALSYS_PLUGIN_FILE), array(), file_exists($path) ? (string) filemtime($path) : CALSYS_VERSION, true);
    wp_localize_script('calsys-calendar-import', 'calsysImport', array(
        'url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('calsys_calendar_import'),
        'confirm' => __('Import this bundle? Existing exact matches and previously imported records may be updated. Back up the database first. On MyISAM, changes cannot be rolled back automatically. Avoid editing calendars until the import finishes.', 'community-calendar-study-rooms'),
        'working' => __('Importing calendar records…', 'community-calendar-study-rooms'),
        'complete' => __('Import complete. Reload this page before changing calendar settings.', 'community-calendar-study-rooms'),
        'failed' => __('Import stopped. Some records may already have been saved; select the same file to retry.', 'community-calendar-study-rooms'),
        'report' => __('Download review report', 'community-calendar-study-rooms'),
        'summary' => __('Imported: %1$d; updated: %2$d; needing review: %3$d.', 'community-calendar-study-rooms'),
        'public' => __('Public events', 'community-calendar-study-rooms'),
        'room' => __('Room bookings', 'community-calendar-study-rooms'),
        'staff' => __('Staff entries', 'community-calendar-study-rooms'),
        'reasons' => __('Review reasons', 'community-calendar-study-rooms'),
    ));
}

function calsys_calendar_import_settings_panel() {
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <section class="calsys-settings-card" id="calsys-settings-calendar-import">
        <h2><?php esc_html_e('Import calendars', 'community-calendar-study-rooms'); ?></h2>
        <p><?php esc_html_e('Import the CLM calendar migration ZIP. Back up the database first and avoid editing calendars during the import. MyISAM changes cannot be rolled back automatically. Room bookings are private; no notification emails are sent. Previous imports and unique exact matches may be updated. Ambiguous or incomplete records are listed in a review report.', 'community-calendar-study-rooms'); ?></p>
        <p><?php esc_html_e('Choose Events, Rooms, or Staff to import each separately. Events and rooms remains available for older combined bundles. Staff types are added when needed; their source colors are unavailable. Public events with category information keep their categories; older bundles use the first configured category. Previously imported occurrences whose source date or time changes may need manual cleanup.', 'community-calendar-study-rooms'); ?></p>
        <form id="calsys-calendar-import-form">
            <label for="calsys-calendar-import-group"><?php esc_html_e('Calendar to import', 'community-calendar-study-rooms'); ?></label>
            <select id="calsys-calendar-import-group" name="calendar_group" required>
                <option value=""><?php esc_html_e('Choose a calendar', 'community-calendar-study-rooms'); ?></option>
                <option value="events"><?php esc_html_e('Events', 'community-calendar-study-rooms'); ?></option>
                <option value="rooms"><?php esc_html_e('Rooms', 'community-calendar-study-rooms'); ?></option>
                <option value="events_rooms"><?php esc_html_e('Events and rooms', 'community-calendar-study-rooms'); ?></option>
                <option value="staff"><?php esc_html_e('Staff calendar', 'community-calendar-study-rooms'); ?></option>
            </select>
            <label for="calsys-calendar-import-file"><?php esc_html_e('Migration ZIP', 'community-calendar-study-rooms'); ?></label>
            <input id="calsys-calendar-import-file" name="bundle" type="file" accept=".zip,application/zip" required>
            <button type="submit" class="button button-primary"><?php esc_html_e('Import calendars', 'community-calendar-study-rooms'); ?></button>
            <p class="description"><?php esc_html_e('Keep this page open until the import finishes. Requires PHP ZipArchive and JavaScript.', 'community-calendar-study-rooms'); ?></p>
            <p id="calsys-calendar-import-status" role="status" aria-live="polite"></p>
            <div id="calsys-calendar-import-reasons"></div>
            <p><a id="calsys-calendar-import-report" hidden></a></p>
        </form>
    </section>
    <?php
}

function calsys_import_lock() {
    global $wpdb;
    $name = 'calsys_import_' . md5($wpdb->prefix);
    return (int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $name)) === 1;
}

function calsys_import_unlock() {
    global $wpdb;
    $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', 'calsys_import_' . md5($wpdb->prefix)));
}

function calsys_import_error($message) {
    global $wpdb;
    if ($wpdb->last_error) {
        error_log('CommonCalendar: a calendar import database operation failed.');
    }
    return new WP_Error('calsys_import_error', $message);
}

function calsys_import_json($zip, $name) {
    $content = $zip->getFromName($name);
    if (!is_string($content)) {
        return null;
    }
    if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
        $content = substr($content, 3);
    }
    return json_decode($content, true);
}

function calsys_import_open_bundle($path, $group) {
    if (!class_exists('ZipArchive')) {
        return calsys_import_error(__('PHP ZipArchive is required to import this bundle.', 'community-calendar-study-rooms'));
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return calsys_import_error(__('The migration ZIP could not be opened.', 'community-calendar-study-rooms'));
    }
    $expected = array('migration-staff_calendar.csv', 'migration-meetingroom.csv', 'public-calendar-source.json', 'migration-manifest.json');
    $found = array();
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entry = $zip->statIndex($i);
        if (!$entry || !in_array($entry['name'], $expected, true) || isset($found[$entry['name']]) ||
            $entry['size'] > 8388608 || $entry['size'] < 1) {
            $zip->close();
            return calsys_import_error(__('The migration ZIP contains unexpected or oversized files.', 'community-calendar-study-rooms'));
        }
        $found[$entry['name']] = true;
    }
    $required_by_group = array(
        'staff' => array('migration-manifest.json', 'migration-staff_calendar.csv'),
        'events' => array('migration-manifest.json', 'public-calendar-source.json'),
        'rooms' => array('migration-manifest.json', 'migration-meetingroom.csv'),
        'events_rooms' => array('migration-manifest.json', 'migration-meetingroom.csv', 'public-calendar-source.json'),
    );
    if (!isset($required_by_group[$group])) {
        $zip->close();
        return calsys_import_error(__('The selected calendar is invalid.', 'community-calendar-study-rooms'));
    }
    $required = $required_by_group[$group];
    if (array_diff($required, array_keys($found))) {
        $zip->close();
        return calsys_import_error(__('The migration ZIP is missing required files.', 'community-calendar-study-rooms'));
    }
    $manifest = calsys_import_json($zip, 'migration-manifest.json');
    if (!is_array($manifest) || ($manifest['format'] ?? '') !== 'CLM migration source bundle' ||
        ($manifest['version'] ?? null) !== 1 || ($group === 'staff' && !is_array($manifest['staff_types'] ?? null))) {
        $zip->close();
        return calsys_import_error(__('The migration manifest is invalid.', 'community-calendar-study-rooms'));
    }
    return array($zip, $manifest);
}

function calsys_import_staff_types($labels) {
    $settings = get_option('calsys_settings', array());
    if (!is_array($settings)) {
        return calsys_import_error(__('Calendar settings could not be read.', 'community-calendar-study-rooms'));
    }
    $current = calsys_get_settings();
    $types = $current['staff_types'];
    foreach ($labels as $label) {
        if (!is_string($label)) {
            return calsys_import_error(__('A staff type in the bundle is invalid.', 'community-calendar-study-rooms'));
        }
        $label = sanitize_text_field($label);
        if ($label === '' || strlen($label) > 60) {
            return calsys_import_error(__('A staff type in the bundle is invalid.', 'community-calendar-study-rooms'));
        }
        $exists = false;
        foreach ($types as $type) {
            if (strcasecmp($type['label'], $label) === 0) {
                $exists = true;
                break;
            }
        }
        if ($exists) {
            continue;
        }
        $base = substr(sanitize_key(str_replace('-', '_', sanitize_title($label))), 0, 20);
        if ($base === '') {
            return calsys_import_error(__('A staff type could not be assigned an identifier.', 'community-calendar-study-rooms'));
        }
        $key = $base;
        $suffix = 2;
        while (isset($types[$key])) {
            $tail = '_' . $suffix++;
            $key = substr($base, 0, 20 - strlen($tail)) . $tail;
        }
        $types[$key] = array('label' => $label, 'color' => $current['calendar_colors']['staff'], 'color_mode' => 'background');
    }
    if (count($types) > 50) {
        return calsys_import_error(__('The import would exceed the limit of 50 staff types.', 'community-calendar-study-rooms'));
    }
    $settings['staff_types'] = $types;
    update_option('calsys_settings', $settings);
    $saved = get_option('calsys_settings');
    if (!is_array($saved) || ($saved['staff_types'] ?? null) !== $types) {
        return calsys_import_error(__('Staff types could not be saved.', 'community-calendar-study-rooms'));
    }
    return $types;
}

function calsys_import_type_key($label, $types) {
    foreach ($types as $key => $type) {
        if (strcasecmp($type['label'], $label) === 0) {
            return $key;
        }
    }
    return '';
}

function calsys_import_event_categories($rows) {
    $settings = get_option('calsys_settings', array());
    if (!is_array($settings)) {
        return calsys_import_error(__('Calendar settings could not be read.', 'community-calendar-study-rooms'));
    }
    $categories = calsys_get_settings()['event_categories'];
    $changed = false;
    foreach ($rows as $row) {
        if (!is_array($row) || !is_string($row['category'] ?? null) || !is_string($row['source_color'] ?? null)) {
            continue;
        }
        $label = sanitize_text_field($row['category']);
        $color = sanitize_hex_color($row['source_color']);
        if ($label === '' || strlen($label) > 60 || !$color) {
            continue;
        }
        $exists = false;
        foreach ($categories as $category) {
            $existing_label = is_array($category) ? ($category['label'] ?? '') : $category;
            if (is_string($existing_label) && strcasecmp($existing_label, $label) === 0) {
                $exists = true;
                break;
            }
        }
        if ($exists) {
            continue;
        }
        $base = substr(sanitize_key(str_replace('-', '_', sanitize_title($label))), 0, 40);
        if ($base === '') {
            continue;
        }
        $key = $base;
        $suffix = 2;
        while (isset($categories[$key])) {
            $tail = '_' . $suffix++;
            $key = substr($base, 0, 40 - strlen($tail)) . $tail;
        }
        $categories[$key] = array('label' => $label, 'color' => $color, 'color_mode' => 'background');
        $changed = true;
    }
    if (count($categories) > 40) {
        return calsys_import_error(__('The import would exceed the limit of 40 event categories.', 'community-calendar-study-rooms'));
    }
    if ($changed) {
        $settings['event_categories'] = $categories;
        update_option('calsys_settings', $settings);
        $saved = get_option('calsys_settings');
        if (!is_array($saved) || ($saved['event_categories'] ?? null) !== $categories) {
            return calsys_import_error(__('Event categories could not be saved.', 'community-calendar-study-rooms'));
        }
    }
    return $categories;
}

function calsys_import_datetime($date, $time) {
    if (!is_string($date) || !is_string($time)) {
        return false;
    }
    $value = $date . ' ' . $time;
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $value, wp_timezone());
    $errors = DateTimeImmutable::getLastErrors();
    if (!$parsed || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $parsed->format('Y-m-d H:i') !== $value) {
        return false;
    }
    return $parsed;
}

function calsys_import_review($source, $row, $reason) {
    return array(
        'source' => $source,
        'id' => (string) ($row['ID'] ?? $row['url'] ?? ''),
        'date' => (string) ($row['Start Date'] ?? $row['displayed_date'] ?? ''),
        'title' => (string) ($row['Subject'] ?? $row['title'] ?? ''),
        'reason' => $reason,
    );
}

function calsys_import_image_exists($id) {
    $path = get_attached_file($id);
    return wp_attachment_is_image($id) && is_string($path) && is_file($path);
}

function calsys_import_event_image($url) {
    static $cache = array();
    $uploads = wp_upload_dir();
    $base = isset($uploads['baseurl']) ? trailingslashit($uploads['baseurl']) : '';
    $parts = wp_parse_url($url);
    if (!empty($uploads['error']) || !$base || esc_url_raw($url, array('https')) !== $url ||
        strpos($url, $base) !== 0 || !$parts || isset($parts['query']) || isset($parts['fragment']) ||
        preg_match('~(?:^|/)\.{1,2}(?:/|$)~', rawurldecode($parts['path'] ?? ''))) {
        return new WP_Error('calsys_import_review', __('The event image reference is invalid.', 'community-calendar-study-rooms'));
    }
    if (isset($cache[$url])) {
        return $cache[$url];
    }
    $id = attachment_url_to_postid($url);
    if ($id && calsys_import_image_exists($id)) {
        $cache[$url] = (int) $id;
        return $cache[$url];
    }
    global $wpdb;
    $existing = get_posts(array(
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'fields' => 'ids',
        'posts_per_page' => 1,
        'meta_key' => '_calsys_import_image_url',
        'meta_value' => $url,
    ));
    if ($wpdb->last_error) {
        return calsys_import_error(__('Could not check imported event images.', 'community-calendar-study-rooms'));
    }
    if ($existing && calsys_import_image_exists($existing[0])) {
        $cache[$url] = (int) $existing[0];
        return $cache[$url];
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $temp = download_url($url, 30);
    if (is_wp_error($temp)) {
        error_log('CommonCalendar: event image download failed: ' . $temp->get_error_message());
        return new WP_Error('calsys_import_review', __('Could not download the event image. Check the site error log.', 'community-calendar-study-rooms'));
    }
    $name = wp_basename($parts['path']);
    $type = wp_check_filetype_and_ext($temp, $name);
    if (filesize($temp) > 33554432 || empty($type['type']) ||
        !in_array($type['type'], array('image/jpeg', 'image/png', 'image/gif', 'image/webp'), true)) {
        unlink($temp);
        return new WP_Error('calsys_import_review', __('The event image is invalid or damaged.', 'community-calendar-study-rooms'));
    }
    $id = media_handle_sideload(array('name' => $name, 'tmp_name' => $temp), 0);
    if (is_wp_error($id)) {
        if (file_exists($temp)) {
            unlink($temp);
        }
        error_log('CommonCalendar: event image import failed: ' . $id->get_error_message());
        return new WP_Error('calsys_import_review', __('Could not add the event image to the media library. Check the site error log.', 'community-calendar-study-rooms'));
    }
    update_post_meta($id, '_calsys_import_image_url', $url);
    if (get_post_meta($id, '_calsys_import_image_url', true) !== $url) {
        return calsys_import_error(__('Could not save the imported image mapping. Check the media library before retrying.', 'community-calendar-study-rooms'));
    }
    $cache[$url] = (int) $id;
    return $cache[$url];
}

function calsys_import_upsert($source, $key, $table_name, $data, $match, $update, $transactional) {
    global $wpdb;
    if ($transactional && $wpdb->query('START TRANSACTION') === false) {
        return calsys_import_error(__('Could not start an import transaction.', 'community-calendar-study-rooms'));
    }
    $result = calsys_import_apply_record($source, $key, $table_name, $data, $match, $update, $transactional);
    if (!$transactional) {
        return $result;
    }
    if (is_wp_error($result)) {
        $wpdb->query('ROLLBACK');
        return $result;
    }
    if ($wpdb->query('COMMIT') === false) {
        $wpdb->query('ROLLBACK');
        return calsys_import_error(__('Could not finish an import transaction. The record may have been saved; retry with the same file.', 'community-calendar-study-rooms'));
    }
    return $result;
}

function calsys_import_apply_record($source, $key, $table_name, $data, $match, $update, $transactional) {
    global $wpdb;
    $map = calsys_table('import_map');
    $table = calsys_table($table_name);
    $lock = $transactional ? ' FOR UPDATE' : '';
    $mapping = $wpdb->get_row($wpdb->prepare("SELECT id, target_type, target_id FROM $map WHERE source_type = %s AND source_key = %s" . $lock, $source, $key), ARRAY_A);
    if ($wpdb->last_error) {
        return calsys_import_error(__('Could not read import mappings.', 'community-calendar-study-rooms'));
    }
    if ($mapping && $mapping['target_type'] !== $table_name) {
        return calsys_import_error(__('An import mapping points to the wrong calendar.', 'community-calendar-study-rooms'));
    }
    $pending = $mapping && (int) $mapping['target_id'] === 0;
    $id = $mapping ? (int) $mapping['target_id'] : 0;
    if ($id) {
        $existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE id = %d" . $lock, $id));
        if ($wpdb->last_error) {
            return calsys_import_error(__('Could not read an imported record.', 'community-calendar-study-rooms'));
        }
        if (!$existing) {
            if ($wpdb->delete($map, array('source_type' => $source, 'source_key' => $key)) === false) {
                return calsys_import_error(__('Could not repair an import mapping.', 'community-calendar-study-rooms'));
            }
            $mapping = null;
            $id = 0;
        }
    }
    if (!$id) {
        $where = array();
        $values = array();
        foreach ($match as $column => $value) {
            $where[] = in_array($column, array('title', 'requester_name'), true)
                ? "BINARY $column = BINARY %s" : "$column = %s";
            $values[] = (string) $value;
        }
        $matches = $wpdb->get_col($wpdb->prepare("SELECT id FROM $table WHERE " . implode(' AND ', $where) . ' LIMIT 2' . $lock, $values));
        if ($wpdb->last_error) {
            return calsys_import_error(__('Could not check existing calendar records.', 'community-calendar-study-rooms'));
        }
        if (count($matches) > 1) {
            return new WP_Error('calsys_import_review', __('More than one existing record matches.', 'community-calendar-study-rooms'));
        }
        if ($pending && !$matches) {
            return new WP_Error('calsys_import_review', __('A previous import stopped while saving this entry. Check the calendar before importing it manually.', 'community-calendar-study-rooms'));
        }
        if ($matches) {
            $id = (int) $matches[0];
            $linked = $wpdb->get_var($wpdb->prepare("SELECT id FROM $map WHERE target_type = %s AND target_id = %d LIMIT 1", $table_name, $id));
            if ($wpdb->last_error) {
                return calsys_import_error(__('Could not check an import mapping.', 'community-calendar-study-rooms'));
            }
            if ($linked) {
                return new WP_Error('calsys_import_review', __('The matching record belongs to another import entry.', 'community-calendar-study-rooms'));
            }
        }
    }
    if ($id && $table_name === 'bookings') {
        $source_type = $wpdb->get_var($wpdb->prepare("SELECT source_type FROM $table WHERE id = %d", $id));
        if ($wpdb->last_error) {
            return calsys_import_error(__('Could not inspect a matching room booking.', 'community-calendar-study-rooms'));
        }
        if (!in_array($source_type, array('', 'private'), true)) {
            return new WP_Error('calsys_import_review', __('The matching room booking is linked to another calendar entry.', 'community-calendar-study-rooms'));
        }
        $equipment = $wpdb->get_var($wpdb->prepare(
            'SELECT id FROM ' . calsys_table('equipment_reservations') . " WHERE source_type = 'room' AND source_id = %d LIMIT 1",
            $id
        ));
        if ($wpdb->last_error) {
            return calsys_import_error(__('Could not inspect linked equipment.', 'community-calendar-study-rooms'));
        }
        if ($equipment) {
            return new WP_Error('calsys_import_review', __('The matching room booking has linked equipment.', 'community-calendar-study-rooms'));
        }
    }
    if ($id && in_array($table_name, array('staff_calendar', 'events'), true)) {
        $linked_type = $table_name === 'events' ? 'event' : 'staff';
        foreach (array('bookings', 'equipment_reservations') as $linked_table) {
            $linked = $wpdb->get_var($wpdb->prepare(
                'SELECT id FROM ' . calsys_table($linked_table) . ' WHERE source_type = %s AND source_id = %d LIMIT 1',
                $linked_type,
                $id
            ));
            if ($wpdb->last_error) {
                return calsys_import_error(__('Could not inspect linked calendar records.', 'community-calendar-study-rooms'));
            }
            if ($linked) {
                return new WP_Error('calsys_import_review', __('The matching entry has linked room or equipment reservations.', 'community-calendar-study-rooms'));
            }
        }
    }
    $created = !$id;
    if ($created) {
        if (!$transactional) {
            if ($wpdb->insert($map, array('source_type' => $source, 'source_key' => $key, 'target_type' => $table_name, 'target_id' => 0)) === false) {
                return calsys_import_error(__('Could not reserve an import mapping.', 'community-calendar-study-rooms'));
            }
            $pending = true;
            $mapping = array('id' => (int) $wpdb->insert_id);
        }
        $data['created_at'] = current_time('mysql');
        if ($wpdb->insert($table, $data) === false) {
            return calsys_import_error(__('Could not insert a calendar record. The record may have been saved; retry with the same file.', 'community-calendar-study-rooms'));
        }
        $id = (int) $wpdb->insert_id;
    }
    if ($pending) {
        $mapped = $wpdb->update($map, array('target_id' => $id), array('id' => $mapping['id'], 'target_id' => 0));
        if ($mapped !== 1) {
            return calsys_import_error(__('Could not finish an import mapping. The calendar record may already have been saved; retry with the same file.', 'community-calendar-study-rooms'));
        }
    } elseif (!$mapping && $wpdb->insert($map, array('source_type' => $source, 'source_key' => $key, 'target_type' => $table_name, 'target_id' => $id)) === false) {
        return calsys_import_error(__('Could not save an import mapping. The calendar record may already have been saved; retry with the same file.', 'community-calendar-study-rooms'));
    }
    if (!$created) {
        $updated = $wpdb->update($table, $update, array('id' => $id));
        if ($updated === false) {
            return calsys_import_error(__('Could not update a calendar record. It may have been changed; retry with the same file.', 'community-calendar-study-rooms'));
        }
        if ($updated === 0 && !$wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE id = %d", $id))) {
            return calsys_import_error(__('The matching calendar record could not be found after updating. Retry with the same file.', 'community-calendar-study-rooms'));
        }
    }
    return $created ? 'inserted' : 'updated';
}

function calsys_import_staff_row($row, $types, $transactional) {
    $title = sanitize_text_field($row['Subject']);
    $start = calsys_import_datetime($row['Start Date'], $row['Start Time']);
    $end = calsys_import_datetime($row['End Date'], $row['End Time']);
    $categories = array_values(array_filter(array_map('trim', explode(';', $row['Categories'])), 'strlen'));
    $type = $categories ? calsys_import_type_key($categories[0], $types) : calsys_import_type_key('Other', $types);
    $all_day = $row['All day event'] === '1';
    if ($title === '' || strlen($title) > 200 || !$start || !$end || !$type || $row['ID'] === '') {
        return new WP_Error('calsys_import_review', __('Missing or invalid staff entry details.', 'community-calendar-study-rooms'));
    }
    if ($all_day) {
        $start = $start->setTime(0, 0);
        $end = $end->setTime(23, 59, 59);
    }
    if ($end <= $start) {
        return new WP_Error('calsys_import_review', __('The staff entry has no valid end time.', 'community-calendar-study-rooms'));
    }
    $notes = array_filter(array($row['Description'], $row['Location'] ? 'Location: ' . $row['Location'] : '', $row['Contact'] ? 'Contact: ' . $row['Contact'] : '', count($categories) > 1 ? 'Categories: ' . implode('; ', $categories) : ''), 'strlen');
    $notes = sanitize_textarea_field(implode("\n", $notes));
    if (strlen($notes) > 16000) {
        return new WP_Error('calsys_import_review', __('The staff entry notes are too long.', 'community-calendar-study-rooms'));
    }
    $data = array('title' => $title, 'entry_type' => $type, 'starts_at' => $start->format('Y-m-d H:i:s'), 'ends_at' => $end->format('Y-m-d H:i:s'), 'all_day' => $all_day ? 1 : 0, 'room_id' => 0, 'staff_initials' => '', 'notes' => $notes);
    $key = hash('sha256', $row['ID'] . '|' . $row['Start Date'] . '|' . $row['Start Time']);
    $match = array('title' => $title, 'starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at']);
    $update = array_intersect_key($data, array_flip(array('title', 'entry_type', 'starts_at', 'ends_at', 'all_day', 'notes')));
    return calsys_import_upsert('staff', $key, 'staff_calendar', $data, $match, $update, $transactional);
}

function calsys_import_rooms($row) {
    global $wpdb;
    $categories = array_values(array_filter(array_map('trim', explode(';', $row['Categories'])), 'strlen'));
    $names = array();
    foreach ($categories as $category) {
        if (strcasecmp($category, 'Walk in') === 0 || strcasecmp($category, 'Misc') === 0) {
            continue;
        }
        $names[] = strcasecmp($category, 'Library Program/Community Rm') === 0 ? 'Community Room' : $category;
    }
    if (!$names) {
        return new WP_Error('calsys_import_review', __('No room could be identified.', 'community-calendar-study-rooms'));
    }
    $ids = array();
    foreach (array_unique($names) as $name) {
        $matches = $wpdb->get_col($wpdb->prepare('SELECT id FROM ' . calsys_table('rooms') . ' WHERE name = %s LIMIT 2', $name));
        if ($wpdb->last_error) {
            return calsys_import_error(__('Could not look up rooms.', 'community-calendar-study-rooms'));
        }
        if (count($matches) !== 1) {
            return new WP_Error('calsys_import_review', sprintf(__('Room "%s" is missing or ambiguous in CLM.', 'community-calendar-study-rooms'), $name));
        }
        $ids[] = (int) $matches[0];
    }
    return array_unique($ids);
}

function calsys_import_room_recurrences($zip, $header) {
    $stream = $zip->getStream('migration-meetingroom.csv');
    if (!$stream) {
        return calsys_import_error(__('The room source CSV could not be opened.', 'community-calendar-study-rooms'));
    }
    fgetcsv($stream, 0, ',', '"', '');
    $sources = array();
    while (($values = fgetcsv($stream, 0, ',', '"', '')) !== false) {
        if (count($values) !== count($header)) {
            continue;
        }
        $row = array_combine($header, $values);
        $id = $row['ID'];
        if ($id === '') {
            continue;
        }
        $signature = array();
        foreach (array('Subject', 'Categories', 'Start Time', 'End Time', 'All day event', 'Status') as $field) {
            $signature[] = strtolower(trim($row[$field] ?? ''));
        }
        $start = $row['Start Date'] . '|' . $row['Start Time'];
        if (!isset($sources[$id])) {
            $sources[$id] = array('count' => 0, 'signature' => $signature, 'starts' => array(), 'ambiguous' => false);
        }
        $source = &$sources[$id];
        $source['count']++;
        if ($source['signature'] !== $signature || isset($source['starts'][$start]) || $row['Start Date'] !== $row['End Date']) {
            $source['ambiguous'] = true;
        }
        $source['starts'][$start] = true;
        unset($source);
    }
    fclose($stream);
    $groups = array();
    $ambiguous = array();
    foreach ($sources as $id => $source) {
        if ($source['count'] < 2) {
            continue;
        }
        if ($source['ambiguous']) {
            $ambiguous[$id] = true;
            continue;
        }
        $hash = hash('sha256', 'brown-bear-meetingroom|' . $id);
        $groups[$id] = substr($hash, 0, 8) . '-' . substr($hash, 8, 4) . '-5' . substr($hash, 13, 3) . '-8' . substr($hash, 17, 3) . '-' . substr($hash, 20, 12);
    }
    return array('groups' => $groups, 'ambiguous' => $ambiguous);
}

function calsys_import_room_row($row, $transactional) {
    if (isset($row['recurrence_group']) &&
        $row['recurrence_group'] !== '' &&
        !preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/', $row['recurrence_group'])) {
        return new WP_Error('calsys_import_review', __('The room recurrence group is invalid.', 'community-calendar-study-rooms'));
    }
    $rooms = calsys_import_rooms($row);
    if (is_wp_error($rooms)) {
        return $rooms;
    }
    $title = sanitize_text_field($row['Subject']);
    $start = calsys_import_datetime($row['Start Date'], $row['Start Time']);
    $end = calsys_import_datetime($row['End Date'], $row['End Time']);
    if (!$start || !$end) {
        $start = calsys_import_datetime($row['Start Date'], '00:00');
        $end = calsys_import_datetime($row['End Date'], '23:59');
        $missing_time = true;
    } else {
        $missing_time = false;
    }
    if ($title === '' || strlen($title) > 200 || !$start || !$end || $row['ID'] === '') {
        return new WP_Error('calsys_import_review', __('Missing or invalid room booking details.', 'community-calendar-study-rooms'));
    }
    $all_day = $missing_time || $row['All day event'] === '1' || $end <= $start;
    if ($all_day) {
        $start = $start->setTime(0, 0);
        $end = $end->setTime(23, 59, 59);
    }
    if ($end < $start || $start->diff($end)->days > 31) {
        return new WP_Error('calsys_import_review', __('The room booking has an invalid or unusually long date range.', 'community-calendar-study-rooms'));
    }
    $notes = array_filter(array(
        $row['Description'],
        $row['Location'] ? 'Location: ' . $row['Location'] : '',
        $row['Contact'] ? 'Contact: ' . $row['Contact'] : '',
        $row['Categories'] ? 'Categories: ' . $row['Categories'] : '',
        !empty($row['LibraryProgram']) ? 'Library program: ' . $row['LibraryProgram'] : '',
        !empty($row['PatronsServed']) ? 'Patrons served: ' . $row['PatronsServed'] : '',
        !empty($row['PatronDemographic']) ? 'Patron demographic: ' . $row['PatronDemographic'] : '',
        !empty($row['ProgramType']) ? 'Program type: ' . $row['ProgramType'] : '',
    ), 'strlen');
    $notes = sanitize_textarea_field(implode("\n", $notes));
    if (strlen($notes) > 16000) {
        return new WP_Error('calsys_import_review', __('The room booking notes are too long.', 'community-calendar-study-rooms'));
    }
    $results = array('inserted' => 0, 'updated' => 0, 'reviews' => array());
    $day = $start->setTime(0, 0);
    $last = $end->setTime(0, 0);
    while ($day <= $last) {
        $date = $day->format('Y-m-d');
        $day_start = $date === $start->format('Y-m-d') ? $start->format('H:i:s') : '00:00:00';
        $day_end = $date === $end->format('Y-m-d') ? $end->format('H:i:s') : '23:59:59';
        if ($day_start < $day_end) {
            foreach ($rooms as $room) {
                $data = array(
                    'room_id' => $room,
                    'requester_name' => $title,
                    'requester_email' => is_email($row['Contact']) ? sanitize_email($row['Contact']) : '',
                    'request_reason' => $notes,
                    'booking_date' => $date,
                    'starts_at' => $day_start,
                    'ends_at' => $day_end,
                    'status' => 'approved',
                    'source_type' => 'private',
                    'source_id' => 0,
                    'staff_initials' => '',
                );
                if (array_key_exists('recurrence_group', $row)) {
                    $group = $row['recurrence_group'];
                    if ($group !== '') {
                        $hash = hash('sha256', $group . '|' . $room . '|' . $start->setTime(0, 0)->diff($day)->days);
                        $group = substr($hash, 0, 8) . '-' . substr($hash, 8, 4) . '-5' . substr($hash, 13, 3) . '-8' . substr($hash, 17, 3) . '-' . substr($hash, 20, 12);
                    }
                    $data['recurrence_group'] = $group;
                }
                $key = hash('sha256', $row['ID'] . '|' . $row['Start Date'] . '|' . $row['Start Time'] . '|' . $room . '|' . $date);
                $match = array_intersect_key($data, array_flip(array('room_id', 'requester_name', 'booking_date', 'starts_at', 'ends_at')));
                $update = array_intersect_key($data, array_flip(array('requester_name', 'requester_email', 'request_reason', 'booking_date', 'starts_at', 'ends_at', 'status', 'source_type')));
                if (array_key_exists('recurrence_group', $data)) {
                    $update['recurrence_group'] = $data['recurrence_group'];
                }
                $result = calsys_import_upsert('room', $key, 'bookings', $data, $match, $update, $transactional);
                if (is_wp_error($result)) {
                    if ($result->get_error_code() !== 'calsys_import_review') {
                        return $result;
                    }
                    $results['reviews'][] = calsys_import_review('room', $row, $result->get_error_message() . ' (' . $date . ')');
                } else {
                    $results[$result]++;
                }
            }
        }
        $day = $day->modify('+1 day');
    }
    return $results;
}

function calsys_import_public_row($row, $transactional, $categories = null) {
    if (!is_array($row) || !isset($row['title'], $row['displayed_date'], $row['displayed_time'], $row['url'], $row['description'], $row['schema_start'], $row['schema_end'])) {
        return new WP_Error('calsys_import_review', __('The public event is missing source details.', 'community-calendar-study-rooms'));
    }
    foreach ($row as $value) {
        if (!is_string($value)) {
            return new WP_Error('calsys_import_review', __('The public event has invalid source details.', 'community-calendar-study-rooms'));
        }
    }
    $title = sanitize_text_field($row['title']);
    $url = esc_url_raw($row['url'], array('https'));
    if (preg_match('/\d\s*[-–]\s*\d/u', $row['displayed_date'])) {
        return new WP_Error('calsys_import_review', __('The public event may span multiple days.', 'community-calendar-study-rooms'));
    }
    $date = DateTimeImmutable::createFromFormat('!M j Y', $row['displayed_date'], wp_timezone());
    $date_errors = DateTimeImmutable::getLastErrors();
    if ($title === '' || strlen($title) > 200 || !$url || !$date || ($date_errors && ($date_errors['warning_count'] || $date_errors['error_count']))) {
        return new WP_Error('calsys_import_review', __('The public event has an invalid title, date, or URL.', 'community-calendar-study-rooms'));
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}/', $row['schema_start']) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}/', $row['schema_end'])) {
        return new WP_Error('calsys_import_review', __('The public event is missing its source start or end date.', 'community-calendar-study-rooms'));
    }
    if (!array_key_exists('displayed_end_date', $row) && substr($row['schema_start'], 0, 10) !== substr($row['schema_end'], 0, 10)) {
        return new WP_Error('calsys_import_review', __('The public event may span multiple days.', 'community-calendar-study-rooms'));
    }
    $end_date = $date;
    if (array_key_exists('displayed_end_date', $row)) {
        $end_date = DateTimeImmutable::createFromFormat('!Y-m-d', $row['displayed_end_date'], wp_timezone());
        $end_errors = DateTimeImmutable::getLastErrors();
        if (!$end_date || ($end_errors && ($end_errors['warning_count'] || $end_errors['error_count'])) ||
            $end_date->format('Y-m-d') !== $row['displayed_end_date'] || $end_date < $date) {
            return new WP_Error('calsys_import_review', __('The public event end date is invalid.', 'community-calendar-study-rooms'));
        }
    }
    if ($row['displayed_time'] === 'All Day') {
        $start = $date->setTime(0, 0);
        $end = $end_date->setTime(23, 59, 59);
    } elseif (preg_match('/^(\d{1,2}:\d{2} [ap]m) - (\d{1,2}:\d{2} [ap]m)$/i', $row['displayed_time'], $matches)) {
        $start_time = DateTimeImmutable::createFromFormat('!g:i a', strtolower($matches[1]), wp_timezone());
        $end_time = DateTimeImmutable::createFromFormat('!g:i a', strtolower($matches[2]), wp_timezone());
        $time_errors = DateTimeImmutable::getLastErrors();
        if (!$start_time || !$end_time || ($time_errors && ($time_errors['warning_count'] || $time_errors['error_count'])) ||
            $start_time->format('g:i a') !== strtolower($matches[1]) || $end_time->format('g:i a') !== strtolower($matches[2])) {
            return new WP_Error('calsys_import_review', __('The public event time could not be read.', 'community-calendar-study-rooms'));
        }
        $start = $date->setTime((int) $start_time->format('H'), (int) $start_time->format('i'));
        $end = $end_date->setTime((int) $end_time->format('H'), (int) $end_time->format('i'));
    } else {
        return new WP_Error('calsys_import_review', __('The public event time is ambiguous.', 'community-calendar-study-rooms'));
    }
    if ($end <= $start) {
        return new WP_Error('calsys_import_review', __('The public event ends before it starts.', 'community-calendar-study-rooms'));
    }
    $categories = $categories ?? calsys_get_settings()['event_categories'];
    if (!$categories) {
        return new WP_Error('calsys_import_review', __('Configure an event category before importing public events.', 'community-calendar-study-rooms'));
    }
    $category_key = (string) array_key_first($categories);
    if (array_key_exists('category', $row)) {
        $category_key = '';
        $label = sanitize_text_field($row['category']);
        foreach ($categories as $key => $category) {
            $existing_label = is_array($category) ? ($category['label'] ?? '') : $category;
            if ($label !== '' && is_string($existing_label) && strcasecmp($existing_label, $label) === 0) {
                if ($category_key !== '') {
                    return new WP_Error('calsys_import_review', __('More than one event category matches the source.', 'community-calendar-study-rooms'));
                }
                $category_key = (string) $key;
            }
        }
        if ($category_key === '') {
            return new WP_Error('calsys_import_review', __('The source event category could not be identified.', 'community-calendar-study-rooms'));
        }
    }
    $description = sanitize_textarea_field($row['description']) . "\n\n" . $url;
    if (strlen($description) > 16000) {
        return new WP_Error('calsys_import_review', __('The public event description is too long.', 'community-calendar-study-rooms'));
    }
    $data = array(
        'title' => $title,
        'description' => $description,
        'starts_at' => $start->format('Y-m-d H:i:s'),
        'ends_at' => $end->format('Y-m-d H:i:s'),
        'category' => $category_key,
        'registration_fields' => '[]',
        'registration_recipients' => '[]',
        'registration_enabled' => 0,
        'status' => 'published',
    );
    if (array_key_exists('recurrence_group', $row)) {
        if ($row['recurrence_group'] !== '' && !preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/', $row['recurrence_group'])) {
            return new WP_Error('calsys_import_review', __('The recurrence group is invalid.', 'community-calendar-study-rooms'));
        }
        $data['recurrence_group'] = $row['recurrence_group'];
    }
    if (!empty($row['image'])) {
        $image = calsys_import_event_image($row['image']);
        if (is_wp_error($image)) {
            return $image;
        }
        $data['image_id'] = $image;
    }
    $key = hash('sha256', $row['url']);
    $match = array_intersect_key($data, array_flip(array('title', 'starts_at', 'ends_at')));
    $update = array_intersect_key($data, array_flip(array('title', 'description', 'starts_at', 'ends_at')));
    if (array_key_exists('category', $row)) {
        $update['category'] = $category_key;
    }
    foreach (array('recurrence_group', 'image_id') as $field) {
        if (array_key_exists($field, $data)) {
            $update[$field] = $data[$field];
        }
    }
    return calsys_import_upsert('public', $key, 'events', $data, $match, $update, $transactional);
}

function calsys_import_batch($zip, $manifest, $phase, $offset, $transactional) {
    $result = array('phase' => $phase, 'offset' => $offset, 'inserted' => 0, 'updated' => 0, 'reviews' => array());
    if ($phase === 'public') {
        $rows = calsys_import_json($zip, 'public-calendar-source.json');
        if (!is_array($rows) || ($rows && array_keys($rows) !== range(0, count($rows) - 1))) {
            return calsys_import_error(__('The public event source is invalid.', 'community-calendar-study-rooms'));
        }
        $slice = array_slice($rows, $offset, 20);
        $categories = calsys_import_event_categories($slice);
        if (is_wp_error($categories)) {
            return $categories;
        }
        foreach ($slice as $row) {
            $saved = calsys_import_public_row($row, $transactional, $categories);
            if (is_wp_error($saved)) {
                if ($saved->get_error_code() !== 'calsys_import_review') {
                    return $saved;
                }
                $result['reviews'][] = calsys_import_review('public', is_array($row) ? $row : array(), $saved->get_error_message());
            } else {
                $result[$saved]++;
            }
        }
        $result['offset'] += count($slice);
        $result['done'] = $result['offset'] >= count($rows);
        return $result;
    }

    $types = array();
    if ($phase === 'staff') {
        $labels = $manifest['staff_types'];
        $labels[] = 'Other';
        $types = calsys_import_staff_types($labels);
        if (is_wp_error($types)) {
            return $types;
        }
    }
    $name = $phase === 'staff' ? 'migration-staff_calendar.csv' : 'migration-meetingroom.csv';
    $stream = $zip->getStream($name);
    if (!$stream) {
        return calsys_import_error(__('A source CSV could not be opened.', 'community-calendar-study-rooms'));
    }
    $header_line = fgets($stream);
    if (is_string($header_line) && substr($header_line, 0, 3) === "\xEF\xBB\xBF") {
        $header_line = substr($header_line, 3);
    }
    $header = is_string($header_line) ? str_getcsv(rtrim($header_line, "\r\n"), ',', '"', '') : false;
    $required = array('Start Date', 'Start Time', 'End Date', 'End Time', 'All day event', 'Subject', 'Description', 'Location', 'Contact', 'Categories', 'ID');
    if (!$header || count($header) !== count(array_unique($header)) || array_diff($required, $header)) {
        fclose($stream);
        return calsys_import_error(__('A source CSV has an invalid header.', 'community-calendar-study-rooms'));
    }
    $recurrences = array('groups' => array(), 'ambiguous' => array());
    if ($phase === 'room' && !in_array('recurrence_group', $header, true)) {
        $recurrences = calsys_import_room_recurrences($zip, $header);
        if (is_wp_error($recurrences)) {
            fclose($stream);
            return $recurrences;
        }
    }
    for ($i = 0; $i < $offset; $i++) {
        if (fgetcsv($stream, 0, ',', '"', '') === false) {
            fclose($stream);
            return calsys_import_error(__('The import position is outside the source file.', 'community-calendar-study-rooms'));
        }
    }
    for ($i = 0; $i < 100; $i++) {
        $values = fgetcsv($stream, 0, ',', '"', '');
        if ($values === false) {
            $result['done'] = true;
            break;
        }
        $result['offset']++;
        if (count($values) !== count($header)) {
            $result['reviews'][] = calsys_import_review($phase, array(), sprintf(__('Invalid CSV row at position %d.', 'community-calendar-study-rooms'), $result['offset']));
            continue;
        }
        $row = array_combine($header, $values);
        if ($phase === 'room' && isset($recurrences['groups'][$row['ID']])) {
            $row['recurrence_group'] = $recurrences['groups'][$row['ID']];
        } elseif ($phase === 'room' && isset($recurrences['ambiguous'][$row['ID']])) {
            $result['reviews'][] = calsys_import_review('room', $row, __('Repeated source ID could not be safely linked as a recurring booking.', 'community-calendar-study-rooms'));
        }
        $saved = $phase === 'staff' ? calsys_import_staff_row($row, $types, $transactional) : calsys_import_room_row($row, $transactional);
        if (is_wp_error($saved)) {
            if ($saved->get_error_code() !== 'calsys_import_review') {
                fclose($stream);
                return $saved;
            }
            $result['reviews'][] = calsys_import_review($phase, $row, $saved->get_error_message());
        } elseif (is_array($saved)) {
            $result['inserted'] += $saved['inserted'];
            $result['updated'] += $saved['updated'];
            $result['reviews'] = array_merge($result['reviews'], $saved['reviews']);
        } else {
            $result[$saved]++;
        }
    }
    fclose($stream);
    if (!isset($result['done'])) {
        $result['done'] = false;
    }
    return $result;
}

function calsys_import_ajax() {
    if (!current_user_can('manage_options') || !check_ajax_referer('calsys_calendar_import', 'nonce', false)) {
        wp_send_json_error(array('message' => __('You are not allowed to import calendars.', 'community-calendar-study-rooms')), 403);
    }
    $phase = isset($_POST['phase']) && is_string($_POST['phase']) ? wp_unslash($_POST['phase']) : '';
    $group = isset($_POST['calendar_group']) && is_string($_POST['calendar_group']) ? wp_unslash($_POST['calendar_group']) : '';
    $offset = isset($_POST['offset']) && is_string($_POST['offset']) ? wp_unslash($_POST['offset']) : '';
    $phases = array('staff' => array('staff'), 'events' => array('public'), 'rooms' => array('room'), 'events_rooms' => array('public', 'room'));
    if (!isset($phases[$group]) || !in_array($phase, $phases[$group], true) || !ctype_digit($offset) || strlen($offset) > 7 ||
        empty($_FILES['bundle']) || !is_array($_FILES['bundle']) || ($_FILES['bundle']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        ($_FILES['bundle']['size'] ?? 0) > 8388608 || !is_uploaded_file($_FILES['bundle']['tmp_name'] ?? '')) {
        wp_send_json_error(array('message' => __('The upload or import position is invalid. Check the server upload limit.', 'community-calendar-study-rooms')), 400);
    }
    if (!calsys_import_lock()) {
        wp_send_json_error(array('message' => __('Another calendar import or reset is running.', 'community-calendar-study-rooms')), 409);
    }
    global $wpdb;
    $error = null;
    $generation = get_option('calsys_import_generation', '');
    if (!$generation) {
        $generation = wp_generate_uuid4();
        update_option('calsys_import_generation', $generation, false);
        if (get_option('calsys_import_generation') !== $generation) {
            $error = calsys_import_error(__('Could not initialize the calendar import.', 'community-calendar-study-rooms'));
        }
    }
    $requested_generation = isset($_POST['generation']) && is_string($_POST['generation']) ? wp_unslash($_POST['generation']) : '';
    if ($requested_generation !== '' && !hash_equals($generation, $requested_generation)) {
        $error = calsys_import_error(__('The calendars were reset during this import. Start the import again.', 'community-calendar-study-rooms'));
    }
    $transactional = true;
    $target_table = array('staff' => 'staff_calendar', 'room' => 'bookings', 'public' => 'events')[$phase];
    foreach (array($target_table, 'import_map') as $name) {
        if ($error) {
            break;
        }
        $table = calsys_table($name);
        $status = $wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS WHERE Name = %s', $table), ARRAY_A);
        if ($wpdb->last_error) {
            $error = calsys_import_error(sprintf(
                __('Could not inspect database table %s. Check the site error log or ask your host about database permissions.', 'community-calendar-study-rooms'),
                $table
            ));
            break;
        }
        if (!$status) {
            $error = calsys_import_error(sprintf(
                __('Database table %s is missing. Check the site error log for a CLM database upgrade error.', 'community-calendar-study-rooms'),
                $table
            ));
            break;
        }
        $engine = $status['Engine'] ?? '';
        if (!is_string($engine) || $engine === '') {
            $error = calsys_import_error(sprintf(
                __('The storage engine for database table %s could not be determined.', 'community-calendar-study-rooms'),
                $table
            ));
            break;
        }
        if (strcasecmp($engine, 'MyISAM') === 0) {
            $transactional = false;
        } elseif (strcasecmp($engine, 'InnoDB') !== 0) {
            $error = calsys_import_error(sprintf(
                __('Database table %1$s uses %2$s. Calendar import supports InnoDB and MyISAM tables.', 'community-calendar-study-rooms'),
                $table,
                $engine
            ));
            break;
        }
    }
    if (!$error) {
        $bundle = calsys_import_open_bundle($_FILES['bundle']['tmp_name'], $group);
        if (is_wp_error($bundle)) {
            $error = $bundle;
        } else {
            list($zip, $manifest) = $bundle;
            $result = calsys_import_batch($zip, $manifest, $phase, (int) $offset, $transactional);
            $zip->close();
            if (is_wp_error($result)) {
                $error = $result;
            }
        }
    }
    calsys_import_unlock();
    if ($error) {
        wp_send_json_error(array('message' => $error->get_error_message()), 500);
    }
    $result['generation'] = $generation;
    wp_send_json_success($result);
}
add_action('wp_ajax_calsys_import_calendar_bundle', 'calsys_import_ajax');
