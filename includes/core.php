<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_table($name) {
    global $wpdb;
    return $wpdb->prefix . 'calsys_' . $name;
}

function calsys_grant_role_capabilities() {
    foreach (array('administrator', 'editor', 'contributor') as $role_name) {
        $role = get_role($role_name);
        if (!$role) {
            continue;
        }
        $caps = array('manage_calendar_system');
        if ($role_name !== 'contributor') {
            $caps[] = 'manage_calendar_settings';
        }
        foreach ($caps as $cap) {
            if (!$role->has_cap($cap)) {
                $role->add_cap($cap);
            }
        }
    }
}

/** Creates or upgrades plugin tables and initializes capabilities and scheduled jobs. */
function calsys_activate() {
    global $wpdb;

    $previous_db_version = absint(get_option('calsys_db_version', 0));
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $collate = $wpdb->get_charset_collate();

    dbDelta("CREATE TABLE " . calsys_table('events') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        title varchar(200) NOT NULL,
        description text NOT NULL,
        image_id bigint(20) unsigned NOT NULL DEFAULT 0,
        flyer_image_id bigint(20) unsigned NOT NULL DEFAULT 0,
        room_buffer_minutes smallint(5) unsigned NOT NULL DEFAULT 0,
        room_id bigint(20) unsigned NOT NULL DEFAULT 0,
        facebook_days_before smallint(5) unsigned NULL DEFAULT NULL,
        facebook_post_status varchar(20) NOT NULL DEFAULT '',
        facebook_post_message text NULL,
        starts_at datetime NOT NULL,
        ends_at datetime NOT NULL,
        capacity int(10) unsigned NOT NULL DEFAULT 0,
        show_registration_counts tinyint(1) NULL DEFAULT NULL,
        show_registration_capacity tinyint(1) NULL DEFAULT NULL,
        category varchar(40) NOT NULL DEFAULT 'adult',
        registration_fields longtext NOT NULL,
        registration_enabled tinyint(1) NOT NULL DEFAULT 0,
        registration_recipients longtext NOT NULL,
        recurrence_group varchar(36) NOT NULL DEFAULT '',
        series_id bigint(20) unsigned NOT NULL DEFAULT 0,
        register_all_recurrences tinyint(1) NOT NULL DEFAULT 0,
        staff_initials varchar(40) NOT NULL DEFAULT '',
        status varchar(20) NOT NULL DEFAULT 'draft',
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY status_starts_at (status, starts_at),
        KEY series_id (series_id),
        KEY recurrence_group (recurrence_group)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('series') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        name varchar(200) NOT NULL,
        PRIMARY KEY  (id)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('registrations') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        event_id bigint(20) unsigned NOT NULL,
        name varchar(200) NOT NULL,
        email varchar(200) NOT NULL,
        registration_fields longtext NOT NULL,
        reminder_opt_in tinyint(1) NOT NULL DEFAULT 0,
        reminder_sent_at datetime NULL,
        registered_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY event_id_email (event_id, email),
        KEY reminder_due (reminder_opt_in, reminder_sent_at)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('rooms') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        name varchar(200) NOT NULL,
        capacity int(10) unsigned NOT NULL DEFAULT 1,
        active tinyint(1) NOT NULL DEFAULT 1,
        hide_public_requests tinyint(1) NOT NULL DEFAULT 0,
        color varchar(7) NOT NULL DEFAULT '',
        color_mode varchar(10) NOT NULL DEFAULT 'background',
        PRIMARY KEY  (id),
        KEY active (active)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('waitlist') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        event_id bigint(20) unsigned NOT NULL,
        name varchar(200) NOT NULL,
        email varchar(200) NOT NULL,
        registration_fields longtext NOT NULL,
        reminder_opt_in tinyint(1) NOT NULL DEFAULT 0,
        joined_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY event_id (event_id)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('bookings') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        room_id bigint(20) unsigned NOT NULL,
        title varchar(200) NOT NULL DEFAULT '',
        requester_name varchar(200) NOT NULL,
        requester_email varchar(200) NOT NULL,
        request_reason text NOT NULL,
        public_program_title varchar(200) NOT NULL DEFAULT '',
        public_program_description text NULL,
        room_buffer_minutes smallint(5) unsigned NOT NULL DEFAULT 0,
        event_starts_at datetime NULL,
        event_ends_at datetime NULL,
        booking_date date NOT NULL,
        starts_at time NOT NULL,
        ends_at time NOT NULL,
        status varchar(20) NOT NULL DEFAULT 'pending',
        source_type varchar(20) NOT NULL DEFAULT '',
        source_id bigint(20) unsigned NOT NULL DEFAULT 0,
        staff_initials varchar(40) NOT NULL DEFAULT '',
        recurrence_group varchar(36) NOT NULL DEFAULT '',
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY room_schedule (room_id, booking_date, starts_at, ends_at, status),
        KEY calendar_date (booking_date, starts_at, status),
        KEY source_link (source_type, source_id),
        KEY recurrence_group (recurrence_group)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('staff_calendar') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        title varchar(200) NOT NULL,
        entry_type varchar(20) NOT NULL DEFAULT 'other',
        starts_at datetime NOT NULL,
        ends_at datetime NOT NULL,
        all_day tinyint(1) NOT NULL DEFAULT 0,
        room_id bigint(20) unsigned NOT NULL DEFAULT 0,
        staff_initials varchar(40) NOT NULL DEFAULT '',
        notes text NOT NULL,
        room_buffer_minutes smallint(5) unsigned NOT NULL DEFAULT 0,
        recurrence_group varchar(36) NOT NULL DEFAULT '',
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY starts_at_ends_at (starts_at, ends_at),
        KEY recurrence_group (recurrence_group)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('personal_calendars') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        name varchar(100) NOT NULL,
        sync_initials varchar(40) NOT NULL DEFAULT '',
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY user_id (user_id)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('personal_entries') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        calendar_id bigint(20) unsigned NOT NULL,
        user_id bigint(20) unsigned NOT NULL,
        task_id bigint(20) unsigned NOT NULL DEFAULT 0,
        title varchar(200) NOT NULL,
        entry_type varchar(20) NOT NULL DEFAULT 'other',
        starts_at datetime NOT NULL,
        ends_at datetime NOT NULL,
        all_day tinyint(1) NOT NULL DEFAULT 0,
        notes text NOT NULL,
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY calendar_time (calendar_id, starts_at)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('equipment') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        name varchar(200) NOT NULL,
        quantity int(10) unsigned NOT NULL DEFAULT 1,
        active tinyint(1) NOT NULL DEFAULT 1,
        PRIMARY KEY  (id)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('equipment_reservations') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        equipment_id bigint(20) unsigned NOT NULL,
        source_type varchar(20) NOT NULL,
        source_id bigint(20) unsigned NOT NULL,
        starts_at datetime NOT NULL,
        ends_at datetime NOT NULL,
        quantity int(10) unsigned NOT NULL,
        status varchar(20) NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY source_equipment (source_type, source_id, equipment_id),
        KEY availability (equipment_id, status, starts_at, ends_at)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('tasks') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        title varchar(200) NOT NULL,
        notes text NOT NULL,
        due_date date NULL,
        due_time time NULL,
        event_ids longtext NOT NULL,
        completed tinyint(1) NOT NULL DEFAULT 0,
        PRIMARY KEY  (id),
        KEY user_tasks (user_id, completed, due_date)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('import_map') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        source_type varchar(20) NOT NULL,
        source_key char(64) NOT NULL,
        target_type varchar(20) NOT NULL,
        target_id bigint(20) unsigned NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY source_record (source_type, source_key),
        KEY target_record (target_type, target_id)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('channels') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        name varchar(80) NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY name (name)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('messages') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        channel_id bigint(20) unsigned NOT NULL,
        user_id bigint(20) unsigned NOT NULL,
        body text NOT NULL,
        file_name varchar(200) NOT NULL DEFAULT '',
        file_type varchar(100) NOT NULL DEFAULT '',
        file_data longtext NOT NULL,
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY channel_messages (channel_id, id),
        KEY user_messages (user_id, id)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('wiki_files') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        post_id bigint(20) unsigned NOT NULL,
        user_id bigint(20) unsigned NOT NULL,
        file_name varchar(200) NOT NULL,
        file_type varchar(100) NOT NULL,
        file_data longtext NOT NULL,
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY page_files (post_id, id)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('career_applications') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        career_id bigint(20) unsigned NOT NULL,
        career_title text NOT NULL,
        applicant_name varchar(200) NOT NULL,
        applicant_email varchar(254) NOT NULL,
        message longtext NOT NULL,
        resume_name varchar(200) NOT NULL DEFAULT '',
        resume_data longtext NOT NULL,
        cover_name varchar(200) NOT NULL DEFAULT '',
        cover_data longtext NOT NULL,
        copy_requested tinyint(1) NOT NULL DEFAULT 0,
        notification_status varchar(20) NOT NULL DEFAULT 'pending',
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY applicant_email (applicant_email(191)),
        KEY career_id (career_id)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('push_subscriptions') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        endpoint_hash char(64) NOT NULL,
        subscription text NOT NULL,
        app_url text NOT NULL,
        preferences longtext NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY endpoint_hash (endpoint_hash),
        KEY user_id (user_id)
    ) $collate;");

    dbDelta("CREATE TABLE " . calsys_table('push_deliveries') . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        delivery_key char(64) NOT NULL,
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY delivery_key (delivery_key),
        KEY created_at (created_at)
    ) $collate;");

    foreach (array('equipment', 'equipment_reservations', 'waitlist', 'series', 'tasks', 'import_map', 'channels', 'messages', 'wiki_files', 'career_applications', 'personal_calendars', 'personal_entries', 'push_subscriptions', 'push_deliveries') as $table_name) {
        $table = calsys_table($table_name);
        $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
        if ($found !== $table || $wpdb->last_error) {
            error_log('CommonCalendar: unable to create plugin tables: ' . $wpdb->last_error);
            return;
        }
    }

    if ($previous_db_version < 40 && !$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('rooms') . " LIKE 'hide_public_requests'")) {
        error_log('CommonCalendar: unable to add public room request visibility: ' . $wpdb->last_error);
        return;
    }

    if ($previous_db_version < 39) {
        $index = $wpdb->get_var("SHOW INDEX FROM " . calsys_table('bookings') . " WHERE Key_name = 'calendar_date'");
        if (!$index || $wpdb->last_error) {
            error_log('CommonCalendar: unable to create booking calendar index: ' . $wpdb->last_error);
            return;
        }
    }

    if ($previous_db_version < 5) {
        $enabled_existing_events = $wpdb->query("UPDATE " . calsys_table('events') . " SET registration_enabled = 1");
        if ($enabled_existing_events === false) {
            error_log('CommonCalendar: unable to preserve event registration settings during database upgrade: ' . $wpdb->last_error);
            return;
        }
    }

    if ($previous_db_version < 9) {
        $show_counts = (int) calsys_get_settings()['calendar_display']['show_registration_counts'];
        $migrated = $wpdb->query($wpdb->prepare(
            "UPDATE " . calsys_table('events') . " SET show_registration_counts = %d WHERE show_registration_counts IS NULL",
            $show_counts
        ));
        if ($migrated === false) {
            error_log('CommonCalendar: unable to preserve event count visibility during database upgrade: ' . $wpdb->last_error);
            return;
        }
    }

    if ($previous_db_version < 36) {
        $migrated = $wpdb->query("UPDATE " . calsys_table('events') . " SET show_registration_capacity = show_registration_counts WHERE show_registration_capacity IS NULL");
        if ($migrated === false) {
            error_log('CommonCalendar: unable to preserve event capacity visibility during database upgrade: ' . $wpdb->last_error);
            return;
        }
    }

    if ($previous_db_version < 38) {
        foreach (array('event_starts_at', 'event_ends_at') as $column) {
            if (!$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('bookings') . " LIKE '$column'")) {
                error_log('CommonCalendar: unable to add room event time column ' . $column . ': ' . $wpdb->last_error);
                return;
            }
        }
    }

    if ($previous_db_version < 37) {
        foreach (array('public_program_title', 'public_program_description', 'room_buffer_minutes') as $column) {
            if (!$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('bookings') . " LIKE '$column'")) {
                error_log('CommonCalendar: unable to add room booking column ' . $column . ': ' . $wpdb->last_error);
                return;
            }
        }
        if (!$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('staff_calendar') . " LIKE 'room_buffer_minutes'")) {
            error_log('CommonCalendar: unable to add staff setup and cleanup details: ' . $wpdb->last_error);
            return;
        }
    }

    if ($previous_db_version < 10 && !$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('rooms') . " LIKE 'color'")) {
        error_log('CommonCalendar: unable to add room colors: ' . $wpdb->last_error);
        return;
    }
    if ($previous_db_version < 28 && !$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('rooms') . " LIKE 'color_mode'")) {
        error_log('CommonCalendar: unable to add room color mode: ' . $wpdb->last_error);
        return;
    }
    if ($previous_db_version < 29 && !$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('bookings') . " LIKE 'title'")) {
        error_log('CommonCalendar: unable to add room booking titles: ' . $wpdb->last_error);
        return;
    }
    if ($previous_db_version < 30 && !$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('staff_calendar') . " LIKE 'recurrence_group'")) {
        error_log('CommonCalendar: unable to add staff recurrence groups: ' . $wpdb->last_error);
        return;
    }
    if ($previous_db_version < 31 && !$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('bookings') . " LIKE 'recurrence_group'")) {
        error_log('CommonCalendar: unable to add room recurrence groups: ' . $wpdb->last_error);
        return;
    }
    if ($previous_db_version < 32 && !$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('events') . " LIKE 'flyer_image_id'")) {
        error_log('CommonCalendar: unable to add event flyer images: ' . $wpdb->last_error);
        return;
    }
    if ($previous_db_version < 33) {
        foreach (array('facebook_days_before', 'facebook_post_status', 'facebook_post_message') as $column) {
            if (!$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('events') . " LIKE '$column'")) {
                error_log('CommonCalendar: unable to add Facebook scheduling fields: ' . $wpdb->last_error);
                return;
            }
        }
    }
    if ($previous_db_version < 34 && !$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('events') . " LIKE 'room_buffer_minutes'")) {
        error_log('CommonCalendar: unable to add event setup and cleanup time: ' . $wpdb->last_error);
        return;
    }
    if ($previous_db_version < 35 && !$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('events') . " LIKE 'room_id'")) {
        error_log('CommonCalendar: unable to add event room locations: ' . $wpdb->last_error);
        return;
    }
    if ($previous_db_version < 12 && !$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('events') . " LIKE 'staff_initials'")) {
        error_log('CommonCalendar: unable to add event staff initials: ' . $wpdb->last_error);
        return;
    }
    if ($previous_db_version < 13) {
        foreach (array('series_id', 'register_all_recurrences') as $column) {
            if (!$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('events') . " LIKE '$column'")) {
                error_log('CommonCalendar: unable to add event series fields: ' . $wpdb->last_error);
                return;
            }
        }
    }
    if ($previous_db_version < 14) {
        foreach (array('bookings', 'staff_calendar') as $table_name) {
            if (!$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table($table_name) . " LIKE 'staff_initials'")) {
                error_log('CommonCalendar: unable to add staff initials to ' . $table_name . ': ' . $wpdb->last_error);
                return;
            }
        }
    }
    if ($previous_db_version < 15 && !$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('staff_calendar') . " LIKE 'notes'")) {
        error_log('CommonCalendar: unable to add staff calendar notes: ' . $wpdb->last_error);
        return;
    }
    if ($previous_db_version < 24 && !$wpdb->get_var("SHOW COLUMNS FROM " . calsys_table('tasks') . " LIKE 'due_time'")) {
        error_log('CommonCalendar: unable to add task due time: ' . $wpdb->last_error);
        return;
    }

    if ($previous_db_version < 22 && $wpdb->delete(calsys_table('equipment_reservations'), array('source_type' => 'staff'), array('%s')) === false) {
        error_log('CommonCalendar: unable to release staff entry equipment reservations: ' . $wpdb->last_error);
        return;
    }

    if ($previous_db_version < 35) {
        $events = calsys_table('events');
        $bookings = calsys_table('bookings');
        if ($wpdb->query('START TRANSACTION') === false ||
            $wpdb->query("UPDATE $events e SET e.room_id = COALESCE(
                (SELECT b.room_id FROM $bookings b WHERE b.source_type = 'event' AND b.source_id = e.id ORDER BY b.id ASC LIMIT 1), e.room_id)") === false ||
            $wpdb->query($wpdb->prepare(
                "UPDATE $bookings b LEFT JOIN $events e ON e.id = b.source_id
                SET b.title = COALESCE(e.title, NULLIF(b.title, ''), %s),
                b.staff_initials = COALESCE(NULLIF(b.staff_initials, ''), e.staff_initials, ''),
                b.recurrence_group = COALESCE(NULLIF(b.recurrence_group, ''), e.recurrence_group, ''),
                b.event_starts_at = e.starts_at, b.event_ends_at = e.ends_at,
                b.source_type = 'private', b.source_id = 0 WHERE b.source_type = 'event'",
                __('Event room booking', 'community-calendar-study-rooms')
            )) === false || $wpdb->query('COMMIT') === false) {
            $error = $wpdb->last_error;
            $wpdb->query('ROLLBACK');
            error_log('CommonCalendar: unable to make existing event room bookings independent: ' . $error);
            return;
        }
    }

    calsys_grant_role_capabilities();
    calsys_schedule_reminder_cron();

    update_option('calsys_db_version', CALSYS_DB_VERSION);
}
register_activation_hook(CALSYS_PLUGIN_FILE, 'calsys_activate');

/** Applies database upgrades and role capabilities when WordPress loads the plugin. */
function calsys_maybe_upgrade() {
    calsys_grant_role_capabilities();
    if (get_option('calsys_db_version') !== CALSYS_DB_VERSION) {
        calsys_activate();
    }
}
add_action('plugins_loaded', 'calsys_maybe_upgrade');

/** Clears scheduled reminders and removes plugin capabilities on deactivation. */
function calsys_deactivate() {
    wp_clear_scheduled_hook('calsys_smm_due_posts');
    wp_clear_scheduled_hook('calsys_send_due_event_reminders');
    wp_clear_scheduled_hook('calsys_privacy_cleanup');
    wp_clear_scheduled_hook('calsys_push_reminders');
    wp_unschedule_hook('calsys_push_message');
    foreach (array('administrator', 'editor', 'contributor') as $role_name) {
        $role = get_role($role_name);
        if ($role) {
            $role->remove_cap('manage_calendar_system');
            $role->remove_cap('manage_calendar_settings');
        }
    }
}
register_deactivation_hook(CALSYS_PLUGIN_FILE, 'calsys_deactivate');

function calsys_enqueue_styles() {
    $style_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-system.css';
    wp_enqueue_style(
        'calsys-public',
        plugins_url('assets/calendar-system.css', CALSYS_PLUGIN_FILE),
        array(),
        file_exists($style_path) ? (string) filemtime($style_path) : CALSYS_VERSION
    );
    calsys_add_calendar_color_styles('calsys-public');
}
add_action('wp_enqueue_scripts', 'calsys_enqueue_styles');

function calsys_calendar_listing_fonts() {
    return array(
        'system' => array(__('System default', 'community-calendar-study-rooms'), 'system-ui, -apple-system, "Segoe UI", sans-serif'),
        'arial' => array('Arial', 'Arial, sans-serif'),
        'verdana' => array('Verdana', 'Verdana, sans-serif'),
        'trebuchet' => array('Trebuchet MS', '"Trebuchet MS", sans-serif'),
        'georgia' => array('Georgia', 'Georgia, serif'),
        'times' => array('Times New Roman', '"Times New Roman", serif'),
    );
}

function calsys_valid_calendar_text_size($size) {
    return (is_int($size) || (is_string($size) && ctype_digit($size))) &&
        (int) $size >= 10 && (int) $size <= 20;
}

function calsys_valid_calendar_month_text_size($size) {
    return (is_int($size) || (is_string($size) && ctype_digit($size))) &&
        (int) $size >= 10 && (int) $size <= 48;
}

function calsys_calendar_time_steps() {
    return array(1, 5, 10, 15, 20, 30, 60);
}

function calsys_valid_calendar_time_step($value) {
    return (is_int($value) || (is_string($value) && ctype_digit($value))) &&
        in_array((int) $value, calsys_calendar_time_steps(), true);
}

function calsys_enqueue_typography() {
    $path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-typography.css';
    wp_enqueue_style(
        'calsys-typography',
        plugins_url('assets/calendar-typography.css', CALSYS_PLUGIN_FILE),
        array(),
        file_exists($path) ? (string) filemtime($path) : CALSYS_VERSION
    );
    $display = calsys_get_settings()['calendar_display'];
    $fonts = calsys_calendar_listing_fonts();
    $font = $display['listing_font'];
    $size_selectors = array(
        '.calsys-admin-settings',
        '.calsys-calendar-widget',
        '.calsys-events',
        '.calsys-modal',
        '.calsys-room-request',
    );
    wp_add_inline_style('calsys-typography', '@media screen {' . implode(',', $size_selectors) . '{--calsys-text-size:' . $display['text_size'] . 'px;}}');
    $time_size = $display['time_text_size'] === 'inherit' ? $display['text_size'] : $display['time_text_size'];
    wp_add_inline_style('calsys-typography', '@media screen {' . implode(',', $size_selectors) . '{--calsys-time-text-size:' . $time_size . 'px;}}');
    if ($display['month_text_size'] !== 'default') {
        wp_add_inline_style('calsys-typography', '@media screen {.calsys-public-calendar.calsys-view-month {--calsys-month-text-size:' . $display['month_text_size'] . 'px;}}');
    }
    $selectors = array(
        '.calsys-calendar .calsys-calendar-entry .calsys-calendar-entry-time',
        '.calsys-calendar .calsys-calendar-entry .calsys-calendar-entry-title',
        '.calsys-calendar .calsys-calendar-entry .calsys-calendar-entry-detail',
        '.calsys-calendar .calsys-calendar-entry .calsys-calendar-entry-category',
    );
    wp_add_inline_style('calsys-typography', '@media screen {' . implode(',', $selectors) . '{font-family:' . $fonts[$font][1] . ';}}');
}
add_action('wp_enqueue_scripts', 'calsys_enqueue_typography', 99);

function calsys_enqueue_admin_typography($hook_suffix) {
    if (strpos($hook_suffix, 'calsys-') !== false) {
        calsys_enqueue_typography();
    }
}
add_action('admin_enqueue_scripts', 'calsys_enqueue_admin_typography', 99);

function calsys_add_calendar_color_styles($handle) {
    $colors = calsys_get_settings()['calendar_colors'];
    $keys = array(
        'calendar_text', 'calendar_background', 'calendar_link',
        'form_text', 'form_background', 'form_border',
        'form_button_text', 'form_button_background',
    );
    $rules = '';
    foreach ($keys as $key) {
        if ($colors[$key] !== '') {
            $rules .= '--calsys-' . str_replace('_', '-', $key) . ':' . $colors[$key] . ';';
        }
    }
    if ($rules !== '') {
        wp_add_inline_style($handle, '.calsys-calendar-widget, .calsys-events, .calsys-modal, .calsys-room-request {' . $rules . '}');
    }
    foreach (array('events', 'rooms', 'staff') as $calendar) {
        $color = $colors['calendar_link_' . $calendar];
        if ($color !== '') {
            wp_add_inline_style($handle, '.calsys-calendar-widget-' . $calendar . ' {--calsys-calendar-link:' . $color . ';}');
        }
    }
    wp_add_inline_style($handle, calsys_room_button_css(calsys_get_settings()['room_button']));
}

/** Loads public calendar controls and supplies translated labels to JavaScript. */
function calsys_enqueue_public_script() {
    if (current_user_can('manage_calendar_system')) {
        wp_enqueue_media();
    }
    $script_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-system-public.js';
    wp_enqueue_script(
        'calsys-public',
        plugins_url('assets/calendar-system-public.js', CALSYS_PLUGIN_FILE),
        array(),
        file_exists($script_path) ? (string) filemtime($script_path) : CALSYS_VERSION,
        true
    );
    wp_localize_script('calsys-public', 'calsysPublic', array(
        'addEvent' => __('Add an event', 'community-calendar-study-rooms'),
        'editEvent' => __('Edit event', 'community-calendar-study-rooms'),
        'addStaffTime' => __('Add staff time', 'community-calendar-study-rooms'),
        'editStaffTime' => __('Edit staff time', 'community-calendar-study-rooms'),
        'addRoomBooking' => __('Add a booking', 'community-calendar-study-rooms'),
        'requestRoom' => __('Request a study room', 'community-calendar-study-rooms'),
        'editRoomBooking' => __('Edit room booking', 'community-calendar-study-rooms'),
        'confirmRoomBooking' => __('Send request', 'community-calendar-study-rooms'),
        'savePublicEvent' => __('Save public event', 'community-calendar-study-rooms'),
        'saveRoomBooking' => __('Save room booking', 'community-calendar-study-rooms'),
        'sendRequest' => __('Send request', 'community-calendar-study-rooms'),
        'saveEvent' => __('Save event', 'community-calendar-study-rooms'),
        'saveStaffEntry' => __('Save staff entry', 'community-calendar-study-rooms'),
        'saveChanges' => __('Save changes', 'community-calendar-study-rooms'),
        'lastSavedBy' => __('Last saved by: %s', 'community-calendar-study-rooms'),
        'roomBookedBy' => __('Booked or approved by: %s', 'community-calendar-study-rooms'),
        'confirmDeleteEvent' => __('Delete this event and its registrations? Separate room bookings and staff entries will remain. This cannot be undone.', 'community-calendar-study-rooms'),
        'confirmDeleteStaffEntry' => __('Delete this staff entry and its linked room reservation?', 'community-calendar-study-rooms'),
        'confirmDeleteRoomBooking' => __('Delete this room booking?', 'community-calendar-study-rooms'),
        'registrationFieldTypes' => calsys_registration_field_types(),
        'registrationFieldLabel' => __('Field label', 'community-calendar-study-rooms'),
        'registrationFieldOptions' => __('Dropdown options (one per line)', 'community-calendar-study-rooms'),
        'registrationFieldRequired' => __('Required', 'community-calendar-study-rooms'),
        'registrationFieldRemove' => __('Remove field', 'community-calendar-study-rooms'),
        'registrationFieldType' => __('Field type', 'community-calendar-study-rooms'),
        'chooseEventImage' => __('Choose event image', 'community-calendar-study-rooms'),
        'useEventImage' => __('Use this image', 'community-calendar-study-rooms'),
        'removeEventImage' => __('Remove image', 'community-calendar-study-rooms'),
        'invalidEventImage' => __('Please choose an image file.', 'community-calendar-study-rooms'),
        'mediaLibraryUnavailable' => __('The WordPress Media Library is not available on this page.', 'community-calendar-study-rooms'),
        'printUnavailable' => __('The printable view could not be loaded.', 'community-calendar-study-rooms'),
        'printBlocked' => __('Please allow pop-ups to print the calendar.', 'community-calendar-study-rooms'),
    ));
}
add_action('wp_enqueue_scripts', 'calsys_enqueue_public_script');
add_action('init', 'calsys_schedule_reminder_cron');

/** Renders the image selector and preview used in event editing forms. */
function calsys_event_image_field($image_id = 0, $flyer_image_id = 0) {
    $fields = array(
        'cover' => array(
            'name' => 'image_id',
            'id' => $image_id,
            'label' => __('Cover photo', 'community-calendar-study-rooms'),
            'help' => __('Shown with the event on the website, including upcoming event cards.', 'community-calendar-study-rooms'),
        ),
    );
    if (calsys_smm_settings()['flyer_enabled']) {
        $fields['flyer'] = array(
            'name' => 'flyer_image_id',
            'id' => $flyer_image_id,
            'label' => __('Flyer', 'community-calendar-study-rooms'),
            'help' => __('Used for social media posts instead of the cover photo when provided.', 'community-calendar-study-rooms'),
        );
    }
    ob_start();
    foreach ($fields as $kind => $field) :
        $id = absint($field['id']);
        $image = $id ? wp_get_attachment_image(
            $id,
            'medium',
            false,
            array('class' => 'calsys-event-image-preview-img', 'loading' => 'lazy')
        ) : '';
    ?>
    <fieldset class="calsys-event-image-field" data-calsys-event-image-field="<?php echo esc_attr($kind); ?>">
        <legend><?php echo esc_html($field['label']); ?></legend>
        <input type="hidden" name="<?php echo esc_attr($field['name']); ?>" value="<?php echo esc_attr($id); ?>" data-calsys-event-image-id>
        <div class="calsys-event-image-preview" data-calsys-event-image-preview><?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
        <button class="button" type="button" data-calsys-select-event-image><?php esc_html_e('Choose image', 'community-calendar-study-rooms'); ?></button>
        <button class="button" type="button" data-calsys-remove-event-image <?php if (!$image) : ?>hidden<?php endif; ?>><?php esc_html_e('Remove image', 'community-calendar-study-rooms'); ?></button>
        <p class="description"><?php echo esc_html($field['help']); ?></p>
    </fieldset>
    <?php
    endforeach;
    return ob_get_clean();
}

/** Schedules the hourly reminder and waitlist reconciliation job. */
function calsys_schedule_reminder_cron() {
    if (wp_next_scheduled('calsys_send_due_event_reminders')) {
        return;
    }
    $scheduled = wp_schedule_event(time() + 300, 'hourly', 'calsys_send_due_event_reminders', array(), true);
    if (is_wp_error($scheduled)) {
        error_log('CommonCalendar: unable to schedule event reminders: ' . $scheduled->get_error_message());
    } elseif (!$scheduled) {
        error_log('CommonCalendar: unable to schedule event reminders.');
    }
}

/** Lists notification types and the additional placeholders available in each. */
function calsys_email_template_types() {
    return array(
        'room_request_staff' => array(__('New room request for staff', 'community-calendar-study-rooms'), array('name', 'room', 'date', 'start', 'end')),
        'room_request_received' => array(__('Room request received', 'community-calendar-study-rooms'), array('name', 'room', 'date', 'start', 'end')),
        'room_booking_confirmed' => array(__('Room booking confirmed', 'community-calendar-study-rooms'), array('name', 'room', 'date', 'start', 'end')),
        'room_approved' => array(__('Room request approved', 'community-calendar-study-rooms'), array('name', 'room', 'date', 'start', 'end', 'comment')),
        'room_denied' => array(__('Room request denied', 'community-calendar-study-rooms'), array('name', 'room', 'date', 'start', 'end', 'comment')),
        'room_cancelled' => array(__('Room booking cancelled', 'community-calendar-study-rooms'), array('name', 'room', 'date', 'start', 'end', 'comment')),
        'event_registration' => array(__('Event registration confirmed', 'community-calendar-study-rooms'), array('name', 'event', 'datetime')),
        'event_registration_staff' => array(__('Event registration for staff', 'community-calendar-study-rooms'), array('name', 'email', 'event', 'datetime', 'answers')),
        'event_reminder' => array(__('Event reminder', 'community-calendar-study-rooms'), array('name', 'event', 'datetime')),
        'event_cancelled' => array(__('Event cancelled', 'community-calendar-study-rooms'), array('name', 'event', 'datetime', 'comment')),
        'waitlist_joined' => array(__('Waitlist joined', 'community-calendar-study-rooms'), array('name', 'event', 'datetime')),
        'waitlist_promoted' => array(__('Waitlist place confirmed', 'community-calendar-study-rooms'), array('name', 'event', 'datetime')),
        'registration_cancelled' => array(__('Event registration cancelled', 'community-calendar-study-rooms'), array('name', 'event', 'datetime')),
        'waitlist_cancelled' => array(__('Waitlist entry cancelled', 'community-calendar-study-rooms'), array('name', 'event', 'datetime')),
    );
}

/** Validates plain-text email template settings; returns false for invalid input. */
function calsys_validate_email_settings($input) {
    if (!is_array($input) || !is_string($input['from_email'] ?? null) ||
        !is_string($input['logo_placement'] ?? null) || !is_array($input['templates'] ?? null)) {
        return false;
    }
    $from_email = trim($input['from_email']);
    if ($from_email !== '' && (sanitize_email($from_email) !== $from_email || !is_email($from_email))) {
        return false;
    }
    if (!in_array($input['logo_placement'], array('none', 'top', 'bottom'), true)) {
        return false;
    }
    $templates = array();
    foreach (calsys_email_template_types() as $key => $type) {
        $template = $input['templates'][$key] ?? null;
        if (!is_array($template) || !is_string($template['subject'] ?? null) || !is_string($template['body'] ?? null) ||
            strlen($template['subject']) > 300 || strlen($template['body']) > 10000) {
            return false;
        }
        $subject = sanitize_text_field($template['subject']);
        $body = sanitize_textarea_field($template['body']);
        if ($subject === '' || $body === '') {
            return false;
        }
        preg_match_all('/\{([a-z_]+)\}/', $subject . "\n" . $body, $matches);
        if (array_diff($matches[1], array_merge(array('subject', 'message'), $type[1]))) {
            return false;
        }
        if (in_array($key, array('room_approved', 'room_denied'), true) &&
            strpos($body, '{message}') === false && strpos($body, '{comment}') === false) {
            return false;
        }
        $templates[$key] = array('subject' => $subject, 'body' => $body);
    }
    return array('from_email' => $from_email, 'logo_placement' => $input['logo_placement'], 'templates' => $templates);
}

function calsys_registration_field_types() {
    return array(
        'text' => __('Short text', 'community-calendar-study-rooms'),
        'textarea' => __('Paragraph text', 'community-calendar-study-rooms'),
        'email' => __('Email', 'community-calendar-study-rooms'),
        'phone' => __('Phone', 'community-calendar-study-rooms'),
        'select' => __('Dropdown', 'community-calendar-study-rooms'),
        'checkbox' => __('Checkbox', 'community-calendar-study-rooms'),
    );
}

function calsys_sanitize_registration_fields($raw_fields) {
    if (!is_array($raw_fields) || count($raw_fields) > 20) {
        return false;
    }
    $valid_types = calsys_registration_field_types();
    $fields = array();
    foreach ($raw_fields as $raw_field) {
        if (!is_array($raw_field) ||
            !is_string($raw_field['label'] ?? null) ||
            !is_string($raw_field['type'] ?? null) ||
            (isset($raw_field['required']) && !is_scalar($raw_field['required'])) ||
            (isset($raw_field['options']) && !is_string($raw_field['options']) && !is_array($raw_field['options']))) {
            return false;
        }
        $label = sanitize_text_field($raw_field['label']);
        $type = sanitize_key($raw_field['type']);
        if ($label === '' || strlen($label) > 100 || !isset($valid_types[$type])) {
            return false;
        }
        $options = array();
        if ($type === 'select') {
            $raw_options = $raw_field['options'] ?? '';
            if ((is_string($raw_options) && strlen($raw_options) > 3000) ||
                (is_array($raw_options) && count($raw_options) > 20)) {
                return false;
            }
            $option_values = is_string($raw_options) ? preg_split('/\r\n|\r|\n/', $raw_options) : $raw_options;
            foreach ($option_values as $raw_option) {
                if (!is_string($raw_option)) {
                    return false;
                }
                $option = sanitize_text_field($raw_option);
                if ($option !== '' && !in_array($option, $options, true)) {
                    $options[] = $option;
                }
            }
            if (!$options || count($options) > 20 || max(array_map('strlen', $options)) > 100) {
                return false;
            }
        }
        $fields[] = array(
            'label' => $label,
            'type' => $type,
            'required' => !empty($raw_field['required']) ? 1 : 0,
            'options' => $options,
        );
    }
    return $fields;
}

/** Decodes stored registration-field JSON into validated field definitions. */
function calsys_decode_registration_fields($json) {
    $fields = json_decode((string) $json, true);
    if (!is_array($fields)) {
        return array();
    }
    $sanitized = calsys_sanitize_registration_fields($fields);
    return $sanitized === false ? array() : $sanitized;
}

function calsys_registration_fields_editor($fields = array(), $name_prefix = 'registration_fields', $present_name = 'registration_fields_present') {
    ob_start();
    ?>
    <fieldset class="calsys-registration-fields-editor">
        <legend><?php esc_html_e('Registration form fields', 'community-calendar-study-rooms'); ?></legend>
        <p class="description"><?php esc_html_e('Add up to 20 custom fields. Attendee answers are visible only to staff.', 'community-calendar-study-rooms'); ?></p>
        <?php if ($present_name !== '') : ?><input type="hidden" name="<?php echo esc_attr($present_name); ?>" value="1"><?php endif; ?>
        <div data-calsys-registration-fields data-next-index="<?php echo esc_attr(count($fields)); ?>" data-name-prefix="<?php echo esc_attr($name_prefix); ?>" data-default-fields="<?php echo esc_attr(wp_json_encode(array_values($fields))); ?>">
            <?php foreach (array_values($fields) as $index => $field) : ?>
                <?php calsys_registration_field_editor_row($index, $field, $name_prefix); ?>
            <?php endforeach; ?>
        </div>
        <button class="button" type="button" data-calsys-add-registration-field><?php esc_html_e('Add registration field', 'community-calendar-study-rooms'); ?></button>
    </fieldset>
    <?php
    return ob_get_clean();
}

/** Renders the event registration toggle, custom fields, and email recipients. */
function calsys_event_registration_editor($enabled = false, $fields = array(), $recipients = array()) {
    ob_start();
    ?>
    <fieldset class="calsys-event-registration-settings">
        <legend><?php esc_html_e('Online registration', 'community-calendar-study-rooms'); ?></legend>
        <input type="hidden" name="registration_enabled_present" value="1">
        <label class="calsys-checkbox-label">
            <input name="registration_enabled" type="checkbox" value="1" data-calsys-toggle-registration <?php checked($enabled); ?>>
            <?php esc_html_e('Enable online registration', 'community-calendar-study-rooms'); ?>
        </label>
        <div data-calsys-registration-settings <?php if (!$enabled) : ?>hidden<?php endif; ?>>
            <?php echo calsys_registration_fields_editor($fields); ?>
            <p><label><?php esc_html_e('Email addresses for registration updates (one per line)', 'community-calendar-study-rooms'); ?>
                <textarea name="registration_recipients" rows="3" maxlength="2000"><?php echo esc_textarea(implode("\n", $recipients)); ?></textarea>
            </label></p>
            <p class="description"><?php esc_html_e('These addresses receive an email for each new registration. Leave blank for no event-specific email updates.', 'community-calendar-study-rooms'); ?></p>
        </div>
    </fieldset>
    <?php
    return ob_get_clean();
}

function calsys_sanitize_registration_recipients($raw_recipients) {
    if (!is_string($raw_recipients) || strlen($raw_recipients) > 2000) {
        return false;
    }
    $recipients = array();
    foreach (preg_split('/[\r\n,;]+/', $raw_recipients) as $raw_email) {
        $email = sanitize_email(trim($raw_email));
        if ($email === '') {
            continue;
        }
        if (!is_email($email)) {
            return false;
        }
        $email = strtolower($email);
        if (!in_array($email, $recipients, true)) {
            $recipients[] = $email;
        }
        if (count($recipients) > 10) {
            return false;
        }
    }
    return $recipients;
}

function calsys_decode_registration_recipients($raw_recipients) {
    $recipients = json_decode((string) $raw_recipients, true);
    if (!is_array($recipients)) {
        return array();
    }
    $sanitized = calsys_sanitize_registration_recipients(implode("\n", array_filter($recipients, 'is_string')));
    return $sanitized === false ? array() : $sanitized;
}

/** Validates room notification addresses without silently changing invalid input. */
function calsys_sanitize_room_request_recipients($raw_recipients) {
    if (!is_string($raw_recipients) || strlen($raw_recipients) > 2000) {
        return false;
    }
    foreach (preg_split('/[\r\n,;]+/', $raw_recipients) as $raw_email) {
        $email = trim($raw_email);
        if ($email !== '' && !is_email($email)) {
            return false;
        }
    }
    return calsys_sanitize_registration_recipients($raw_recipients);
}

/** Validates the duration in days; zero means no expiration. */
function calsys_validate_room_email_review_days($value) {
    if ((!is_string($value) && !is_int($value)) || !ctype_digit((string) $value)) {
        return false;
    }
    $value = ltrim((string) $value, '0');
    $value = $value === '' ? '0' : $value;
    $maximum = (string) intdiv(PHP_INT_MAX - time(), DAY_IN_SECONDS);
    if (strlen($value) > strlen($maximum) || (strlen($value) === strlen($maximum) && strcmp($value, $maximum) > 0)) {
        return false;
    }
    return (int) $value;
}

function calsys_registration_field_editor_row($index, $field = array(), $name_prefix = 'registration_fields') {
    $types = calsys_registration_field_types();
    $type = $field['type'] ?? 'text';
    $name = $name_prefix . '[' . $index . ']';
    ?>
    <div class="calsys-registration-field-row" data-calsys-registration-field-row>
        <label><?php esc_html_e('Field label', 'community-calendar-study-rooms'); ?>
            <input name="<?php echo esc_attr($name); ?>[label]" type="text" maxlength="100" value="<?php echo esc_attr($field['label'] ?? ''); ?>" required>
        </label>
        <label><?php esc_html_e('Field type', 'community-calendar-study-rooms'); ?>
            <select name="<?php echo esc_attr($name); ?>[type]" data-calsys-registration-field-type>
                <?php foreach ($types as $key => $label) : ?><option value="<?php echo esc_attr($key); ?>" <?php selected($type, $key); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
            </select>
        </label>
        <label data-calsys-registration-field-options <?php if ($type !== 'select') : ?>hidden<?php endif; ?>><?php esc_html_e('Dropdown options (one per line)', 'community-calendar-study-rooms'); ?>
                <textarea name="<?php echo esc_attr($name); ?>[options]" rows="2" <?php if ($type === 'select') : ?>required<?php endif; ?>><?php echo esc_textarea(implode("\n", $field['options'] ?? array())); ?></textarea>
        </label>
        <label class="calsys-registration-field-required"><input name="<?php echo esc_attr($name); ?>[required]" type="checkbox" value="1" <?php checked(!empty($field['required'])); ?>> <?php esc_html_e('Required', 'community-calendar-study-rooms'); ?></label>
        <button class="button" type="button" data-calsys-remove-registration-field><?php esc_html_e('Remove field', 'community-calendar-study-rooms'); ?></button>
    </div>
    <?php
}

// blank means "use the default look"
function calsys_room_button_settings($raw) {
    if (!is_array($raw)) {
        return false;
    }
    $btn = array('text' => '', 'background' => '', 'size' => '', 'width' => '');
    foreach (array('text', 'background') as $key) {
        $val = $raw[$key] ?? '';
        if ($val === '') {
            continue;
        }
        $color = is_string($val) ? sanitize_hex_color($val) : false;
        if (!$color) {
            return false;
        }
        $btn[$key] = $color;
    }
    foreach (array('size' => array(10, 48), 'width' => array(10, 100)) as $key => $range) {
        $val = $raw[$key] ?? '';
        if ($val === '') {
            continue;
        }
        if (!is_scalar($val) || !ctype_digit((string) $val) || $val < $range[0] || $val > $range[1]) {
            return false;
        }
        $btn[$key] = (int) $val;
    }
    return $btn;
}

function calsys_room_button_css($btn) {
    $bg = $btn['background'] ?: '#8a1538';
    $text = $btn['text'] ?: '#ffffff';
    $size = $btn['size'] !== '' ? $btn['size'] . 'px' : 'inherit';
    $width = $btn['width'] !== '' ? $btn['width'] : 100;

    $css = 'background:' . $bg . ';color:' . $text . ';border:2px solid ' . $bg . ';border-radius:0;';
    // inherit picks up the theme font
    $css .= 'font-family:inherit;font-size:' . $size . ';font-weight:700;line-height:1.3;';
    $css .= 'box-sizing:border-box;display:flex;justify-content:center;text-align:center;text-decoration:none;';
    $css .= 'width:' . $width . '%;padding:0.9em 1em;';

    // has to be this specific or the theme and toolbar styles win
    $sel = 'body .calsys-calendar-widget button.calsys-request-room[data-calsys-open-room]';
    return $sel . ',' . $sel . ':hover{' . $css . '}' . $sel . ':hover{filter:brightness(0.88);}';
}

function calsys_default_settings() {
    return array(
        'calendar_colors' => array(
            'events' => '#1d5f8a',
            'rooms' => '#99500b',
            'staff' => '#59458d',
            'button_text' => '#174b6d',
            'button_background' => '#ffffff',
            'calendar_text' => '',
            'calendar_background' => '',
            'calendar_link' => '',
            'calendar_link_events' => '',
            'calendar_link_rooms' => '',
            'calendar_link_staff' => '',
            'form_text' => '',
            'form_background' => '',
            'form_border' => '',
            'form_button_text' => '',
            'form_button_background' => '',
        ),
        'staff_types' => array(
            'meeting' => array('label' => __('Meeting', 'community-calendar-study-rooms'), 'color' => '#59458d', 'color_mode' => 'background'),
            'sick_time' => array('label' => __('Sick time', 'community-calendar-study-rooms'), 'color' => '#9c3434', 'color_mode' => 'background'),
            'comp_time' => array('label' => __('Comp time', 'community-calendar-study-rooms'), 'color' => '#287a58', 'color_mode' => 'background'),
            'time_off' => array('label' => __('Time off', 'community-calendar-study-rooms'), 'color' => '#a14d68', 'color_mode' => 'background'),
            'other' => array('label' => __('Other', 'community-calendar-study-rooms'), 'color' => '#59458d', 'color_mode' => 'background'),
        ),
        'event_staff_type' => 'other',
        'event_categories' => array(
            'teen' => array('label' => __('Teen', 'community-calendar-study-rooms'), 'color' => '#6366f1', 'color_mode' => 'background'),
            'adult' => array('label' => __('Adult', 'community-calendar-study-rooms'), 'color' => '#1d5f8a', 'color_mode' => 'background'),
            'children' => array('label' => __('Children', 'community-calendar-study-rooms'), 'color' => '#f43f5e', 'color_mode' => 'background'),
        ),
        'booking_rules' => array(
            'max_advance_days' => 0,
            'min_notice_hours' => 0,
            'max_duration_minutes' => 0,
            'time_increment' => 0,
            'opening_time' => '',
            'closing_time' => '',
            'max_advance_months' => 0,
        ),
        'room_approval_required' => 1,
        'room_equipment_enabled' => 1,
        'event_registration' => array(
            'enabled' => 1,
            'max_capacity' => 0,
            'cutoff_minutes' => 0,
            'enabled_by_default' => 0,
            'form_intro' => '',
            'name_label' => __('Your name', 'community-calendar-study-rooms'),
            'email_label' => __('Email address', 'community-calendar-study-rooms'),
            'submit_label' => __('Register', 'community-calendar-study-rooms'),
            'privacy_notice' => __('We use your contact details and registration answers to manage your event registration.', 'community-calendar-study-rooms'),
            'confirmation_message' => __('Your registration is complete.', 'community-calendar-study-rooms'),
            'reminder_label' => __('Email me a reminder 24 hours before this event.', 'community-calendar-study-rooms'),
            'closed_message' => __('Registration is closed.', 'community-calendar-study-rooms'),
            'full_message' => __('Registration is full.', 'community-calendar-study-rooms'),
            'disabled_message' => __('Online registration is not available for this event.', 'community-calendar-study-rooms'),
            'show_privacy_notice' => 1,
            'default_fields' => array(),
        ),
        'calendar_display' => array(
            'week_start_day' => 'site',
            'hide_sundays' => 0,
            'event_time_step' => 15,
            'room_time_step' => 15,
            'staff_time_step' => 15,
            'public_program_category' => 'adult',
            'initial_month' => 'current',
            'listing_font' => 'system',
            'text_size' => 14,
            'time_text_size' => 'inherit',
            'month_text_size' => 'default',
            'combined_title' => '',
            'show_registration_counts' => 1,
            'show_category_labels' => 1,
            'show_event_entry_categories' => 0,
            'show_staff_entry_types' => 0,
            'white_background' => 0,
            'rounded_entries' => 0,
            'show_filter_heading' => 0,
        ),
        'room_button' => array('text' => '', 'background' => '', 'size' => '', 'width' => ''),
        'room_requests' => array(
            'submitted_message' => __('We have received your room request. We will be in touch by email, please remember to check your junk folder.', 'community-calendar-study-rooms'),
            'already_booked_message' => __('That room is already booked for this time. Please choose another time or room.', 'community-calendar-study-rooms'),
            'advance_booking_message' => __('In order to meet the needs of library and city departments, we do not open up our meeting spaces to the public more than a month in advance. Please submit your request closer to the calendar month of your event. Exceptions may be made on a case-by-case basis by contacting meetingroom@mcarthurlibrary.org.', 'community-calendar-study-rooms'),
        ),
        'notifications' => array(
            'staff_email' => sanitize_email(get_option('admin_email')),
            'room_request_recipients' => array(),
            'equipment_recipients' => array(),
            'notify_equipment' => 0,
            'room_email_review_enabled' => 1,
            'room_email_review_days' => 7,
            'notify_staff_room_requests' => 0,
            'email_room_requester' => 0,
            'email_event_registrant' => 1,
            'notify_staff_event_registrations' => 0,
            'email_event_reminders' => 0,
        ),
        'email_settings' => array(
            'from_email' => '',
            'logo_placement' => 'none',
            'templates' => array_fill_keys(array_keys(calsys_email_template_types()), array('subject' => '{subject}', 'body' => '{message}')),
        ),
        'privacy' => array(
            'hide_guest_room_bookings' => 0,
            'show_room_names' => 1,
            'show_room_status' => 1,
            'retention_days' => 0,
        ),
    );
}

function calsys_registration_setting_text($registration, $key, $default, $max_length) {
    $value = $registration[$key] ?? $default;
    if (!is_string($value)) {
        return $default;
    }
    $value = sanitize_text_field($value);
    return $value !== '' && strlen($value) <= $max_length ? $value : $default;
}

/** Loads saved settings, merges defaults, and caches the result for this request. */
function calsys_get_settings() {
    static $settings_cache = null;
    if ($settings_cache !== null) {
        return $settings_cache;
    }

    $defaults = calsys_default_settings();
    $saved = get_option('calsys_settings', array());
    if (!is_array($saved)) {
        $saved = array();
    }

    $settings = array(
        'calendar_colors' => $defaults['calendar_colors'],
        'staff_types' => $defaults['staff_types'],
        'event_staff_type' => $defaults['event_staff_type'],
        'event_categories' => $defaults['event_categories'],
        'removed_event_categories' => array(),
        'booking_rules' => $defaults['booking_rules'],
        'room_approval_required' => $defaults['room_approval_required'],
        'room_equipment_enabled' => $defaults['room_equipment_enabled'],
        'event_registration' => $defaults['event_registration'],
        'calendar_display' => $defaults['calendar_display'],
        'notifications' => $defaults['notifications'],
        'email_settings' => $defaults['email_settings'],
        'privacy' => $defaults['privacy'],
    );
    if (!empty($saved['calendar_colors']) && is_array($saved['calendar_colors'])) {
        foreach ($defaults['calendar_colors'] as $key => $default_color) {
            $saved_color = $saved['calendar_colors'][$key] ?? '';
            $color = is_string($saved_color) ? sanitize_hex_color($saved_color) : false;
            if ($color) {
                $settings['calendar_colors'][$key] = $color;
            }
        }
    }
    if (!empty($saved['staff_types']) && is_array($saved['staff_types'])) {
        $settings['staff_types'] = array();
        foreach ($saved['staff_types'] as $key => $type) {
            $key = sanitize_key($key);
            if (!$key || !is_array($type)) {
                continue;
            }
            $raw_label = $type['label'] ?? '';
            $raw_color = $type['color'] ?? '';
            if (!is_string($raw_label) || !is_string($raw_color)) {
                continue;
            }
            $label = sanitize_text_field($raw_label);
            $color = sanitize_hex_color($raw_color);
            if ($label !== '' && $color) {
                $mode = $type['color_mode'] ?? 'background';
                if (!in_array($mode, array('background', 'text'), true)) {
                    error_log('CommonCalendar: invalid saved staff type color mode.');
                    $mode = 'background';
                }
                $settings['staff_types'][$key] = array('label' => $label, 'color' => $color, 'color_mode' => $mode);
            }
        }
        if (!$settings['staff_types']) {
            $settings['staff_types'] = $defaults['staff_types'];
        }
    }
    $event_staff_type = $saved['event_staff_type'] ?? null;
    if ($event_staff_type !== null && (!is_string($event_staff_type) || !isset($settings['staff_types'][$event_staff_type]))) {
        error_log('CommonCalendar: invalid saved staff type for event copies.');
        $event_staff_type = null;
    }
    $settings['event_staff_type'] = $event_staff_type ?? (isset($settings['staff_types']['other']) ? 'other' : array_key_first($settings['staff_types']));
    if (isset($saved['event_categories']) && is_array($saved['event_categories'])) {
        $settings['event_categories'] = array();
        foreach ($saved['event_categories'] as $key => $category) {
            $key = sanitize_key($key);
            $raw_label = is_array($category) ? ($category['label'] ?? '') : $category;
            if (!is_string($raw_label)) {
                continue;
            }
            $label = sanitize_text_field($raw_label);
            if ($key === '' || $label === '' || strlen($label) > 60) {
                continue;
            }
            if (!is_array($category)) {
                $settings['event_categories'][$key] = $label;
                continue;
            }
            $raw_color = $category['color'] ?? '';
            $color = is_string($raw_color) ? sanitize_hex_color($raw_color) : false;
            if (!$color) {
                error_log('CommonCalendar: invalid saved event category color.');
                $color = $settings['calendar_colors']['events'];
            }
            $mode = $category['color_mode'] ?? 'background';
            if (!in_array($mode, array('background', 'text'), true)) {
                error_log('CommonCalendar: invalid saved event category color mode.');
                $mode = 'background';
            }
            $hide_public_filter = $category['hide_public_filter'] ?? 0;
            if (!in_array($hide_public_filter, array(0, 1, '0', '1'), true)) {
                error_log('CommonCalendar: invalid saved event category filter visibility.');
                $hide_public_filter = 0;
            }
            $settings['event_categories'][$key] = array('label' => $label, 'color' => $color, 'color_mode' => $mode, 'hide_public_filter' => (int) $hide_public_filter);
        }
        if (!$settings['event_categories']) {
            $settings['event_categories'] = $defaults['event_categories'];
        }
    }
    if (isset($saved['removed_event_categories']) && is_array($saved['removed_event_categories'])) {
        foreach ($saved['removed_event_categories'] as $key => $label) {
            if (is_string($key) && sanitize_key($key) === $key && $key !== '' && is_string($label)) {
                $label = sanitize_text_field($label);
                if ($label !== '' && strlen($label) <= 60 && !isset($settings['event_categories'][$key])) {
                    $settings['removed_event_categories'][$key] = $label;
                }
            }
        }
    }

    $rules = is_array($saved['booking_rules'] ?? null) ? $saved['booking_rules'] : array();
    $opening_time = is_string($rules['opening_time'] ?? null) ? $rules['opening_time'] : '';
    $closing_time = is_string($rules['closing_time'] ?? null) ? $rules['closing_time'] : '';
    if (($opening_time === '') !== ($closing_time === '') ||
        ($opening_time !== '' && (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $opening_time) ||
            !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $closing_time) || $opening_time >= $closing_time))) {
        $opening_time = '';
        $closing_time = '';
    }
    $legacy_hours = $opening_time === ''
        ? array('mode' => 'unrestricted', 'open' => '', 'close' => '')
        : array('mode' => 'open', 'open' => $opening_time, 'close' => $closing_time);
    $legacy_week = array_fill(0, 7, $legacy_hours);
    $schedule = calsys_normalize_room_schedule(
        $rules['weekly_hours'] ?? $legacy_week,
        $rules['holiday_hours'] ?? array()
    );
    if ($schedule === false) {
        error_log('CommonCalendar: invalid saved room opening hours; public bookings are closed until corrected.');
        $schedule = array('weekly' => array_fill(0, 7, array('mode' => 'closed', 'open' => '', 'close' => '')), 'holidays' => array());
    }
    $settings['booking_rules'] = array(
        'max_advance_days' => min(730, max(0, absint($rules['max_advance_days'] ?? $defaults['booking_rules']['max_advance_days']))),
        'min_notice_hours' => min(8760, max(0, absint($rules['min_notice_hours'] ?? $defaults['booking_rules']['min_notice_hours']))),
        'max_duration_minutes' => min(1440, max(0, absint($rules['max_duration_minutes'] ?? $defaults['booking_rules']['max_duration_minutes']))),
        'time_increment' => in_array(absint($rules['time_increment'] ?? 0), array(0, 5, 10, 15, 20, 30, 60), true)
            ? absint($rules['time_increment'] ?? 0) : 0,
        'opening_time' => $opening_time,
        'closing_time' => $closing_time,
        'weekly_hours' => $schedule['weekly'],
        'holiday_hours' => $schedule['holidays'],
        'max_advance_months' => in_array(absint($rules['max_advance_months'] ?? 0), array(0, 1, 2, 3, 4, 5), true)
            ? absint($rules['max_advance_months'] ?? 0) : 0,
    );
    $settings['room_approval_required'] = isset($saved['room_approval_required'])
        ? (int) (bool) $saved['room_approval_required']
        : $defaults['room_approval_required'];
    $settings['room_equipment_enabled'] = isset($saved['room_equipment_enabled'])
        ? (int) (bool) $saved['room_equipment_enabled']
        : $defaults['room_equipment_enabled'];

    $registration = is_array($saved['event_registration'] ?? null) ? $saved['event_registration'] : array();
    $settings['event_registration'] = array(
        'enabled' => isset($registration['enabled']) ? (int) (bool) $registration['enabled'] : $defaults['event_registration']['enabled'],
        'max_capacity' => min(10000, max(0, absint($registration['max_capacity'] ?? $defaults['event_registration']['max_capacity']))),
        'cutoff_minutes' => min(525600, max(0, absint($registration['cutoff_minutes'] ?? $defaults['event_registration']['cutoff_minutes']))),
        'enabled_by_default' => isset($registration['enabled_by_default']) ? (int) (bool) $registration['enabled_by_default'] : $defaults['event_registration']['enabled_by_default'],
        'form_intro' => is_string($registration['form_intro'] ?? null) && strlen($registration['form_intro']) <= 1000
            ? sanitize_textarea_field($registration['form_intro'])
            : $defaults['event_registration']['form_intro'],
        'name_label' => calsys_registration_setting_text($registration, 'name_label', $defaults['event_registration']['name_label'], 100),
        'email_label' => calsys_registration_setting_text($registration, 'email_label', $defaults['event_registration']['email_label'], 100),
        'submit_label' => calsys_registration_setting_text($registration, 'submit_label', $defaults['event_registration']['submit_label'], 60),
        'privacy_notice' => calsys_registration_setting_text($registration, 'privacy_notice', $defaults['event_registration']['privacy_notice'], 500),
        'confirmation_message' => calsys_registration_setting_text($registration, 'confirmation_message', $defaults['event_registration']['confirmation_message'], 500),
        'reminder_label' => calsys_registration_setting_text($registration, 'reminder_label', $defaults['event_registration']['reminder_label'], 200),
        'closed_message' => calsys_registration_setting_text($registration, 'closed_message', $defaults['event_registration']['closed_message'], 300),
        'full_message' => calsys_registration_setting_text($registration, 'full_message', $defaults['event_registration']['full_message'], 300),
        'disabled_message' => calsys_registration_setting_text($registration, 'disabled_message', $defaults['event_registration']['disabled_message'], 300),
        'show_privacy_notice' => isset($registration['show_privacy_notice']) ? (int) (bool) $registration['show_privacy_notice'] : $defaults['event_registration']['show_privacy_notice'],
        'default_fields' => calsys_sanitize_registration_fields($registration['default_fields'] ?? array()) ?: array(),
    );

    $display = is_array($saved['calendar_display'] ?? null) ? $saved['calendar_display'] : array();
    $week_start_day = $display['week_start_day'] ?? $defaults['calendar_display']['week_start_day'];
    if ($week_start_day !== 'site' && (!is_numeric($week_start_day) || (int) $week_start_day < 0 || (int) $week_start_day > 6)) {
        $week_start_day = 'site';
    }
    $listing_font = $display['listing_font'] ?? $defaults['calendar_display']['listing_font'];
    $listing_fonts = calsys_calendar_listing_fonts();
    if (!is_string($listing_font) || !isset($listing_fonts[$listing_font])) {
        error_log('CommonCalendar: invalid saved calendar listing font.');
        $listing_font = $defaults['calendar_display']['listing_font'];
    }
    $text_size = $display['text_size'] ?? $defaults['calendar_display']['text_size'];
    if (!calsys_valid_calendar_text_size($text_size)) {
        error_log('CommonCalendar: invalid saved calendar text size.');
        $text_size = $defaults['calendar_display']['text_size'];
    }
    $time_text_size = $display['time_text_size'] ?? $defaults['calendar_display']['time_text_size'];
    if ($time_text_size !== 'inherit' && !calsys_valid_calendar_text_size($time_text_size)) {
        error_log('CommonCalendar: invalid saved calendar time text size.');
        $time_text_size = $defaults['calendar_display']['time_text_size'];
    }
    $month_text_size = $display['month_text_size'] ?? $defaults['calendar_display']['month_text_size'];
    if ($month_text_size !== 'default' && !calsys_valid_calendar_month_text_size($month_text_size)) {
        error_log('CommonCalendar: invalid saved calendar month text size.');
        $month_text_size = $defaults['calendar_display']['month_text_size'];
    }
    $time_steps = array();
    foreach (array('event_time_step', 'room_time_step', 'staff_time_step') as $key) {
        $value = $display[$key] ?? $defaults['calendar_display'][$key];
        if (!calsys_valid_calendar_time_step($value)) {
            error_log('CommonCalendar: invalid saved calendar time interval.');
            $value = $defaults['calendar_display'][$key];
        }
        $time_steps[$key] = (int) $value;
    }
    $settings['calendar_display'] = array(
        'week_start_day' => $week_start_day === 'site' ? 'site' : (int) $week_start_day,
        'hide_sundays' => isset($display['hide_sundays']) ? (int) (bool) $display['hide_sundays'] : $defaults['calendar_display']['hide_sundays'],
        'event_time_step' => $time_steps['event_time_step'],
        'room_time_step' => $time_steps['room_time_step'],
        'staff_time_step' => $time_steps['staff_time_step'],
        'public_program_category' => is_string($display['public_program_category'] ?? null) && isset($settings['event_categories'][$display['public_program_category']])
            ? $display['public_program_category'] : (isset($settings['event_categories']['adult']) ? 'adult' : array_key_first($settings['event_categories'])),
        'initial_month' => in_array($display['initial_month'] ?? '', array('current', 'next'), true)
            ? $display['initial_month'] : $defaults['calendar_display']['initial_month'],
        'listing_font' => $listing_font,
        'text_size' => (int) $text_size,
        'time_text_size' => $time_text_size === 'inherit' ? 'inherit' : (int) $time_text_size,
        'month_text_size' => $month_text_size === 'default' ? 'default' : (int) $month_text_size,
        'combined_title' => calsys_registration_setting_text($display, 'combined_title', '', 200),
        'show_registration_counts' => isset($display['show_registration_counts']) ? (int) (bool) $display['show_registration_counts'] : $defaults['calendar_display']['show_registration_counts'],
        'show_category_labels' => isset($display['show_category_labels']) ? (int) (bool) $display['show_category_labels'] : $defaults['calendar_display']['show_category_labels'],
        'show_event_entry_categories' => isset($display['show_event_entry_categories']) ? (int) (bool) $display['show_event_entry_categories'] : $defaults['calendar_display']['show_event_entry_categories'],
        'show_staff_entry_types' => isset($display['show_staff_entry_types']) ? (int) (bool) $display['show_staff_entry_types'] : $defaults['calendar_display']['show_staff_entry_types'],
        'white_background' => isset($display['white_background']) ? (int) (bool) $display['white_background'] : $defaults['calendar_display']['white_background'],
        'rounded_entries' => isset($display['rounded_entries']) ? (int) (bool) $display['rounded_entries'] : $defaults['calendar_display']['rounded_entries'],
        'show_filter_heading' => isset($display['show_filter_heading']) ? (int) (bool) $display['show_filter_heading'] : $defaults['calendar_display']['show_filter_heading'],
    );

    $btn = $saved['room_button'] ?? array();
    // width used to be in pixels, don't lose the colors over it
    if (is_array($btn) && (int) ($btn['width'] ?? 0) > 100) {
        $btn['width'] = '';
    }
    $settings['room_button'] = calsys_room_button_settings($btn) ?: $defaults['room_button'];

    $room_requests = is_array($saved['room_requests'] ?? null) ? $saved['room_requests'] : array();
    $settings['room_requests'] = array(
        'submitted_message' => calsys_registration_setting_text($room_requests, 'submitted_message', $defaults['room_requests']['submitted_message'], 500),
        'already_booked_message' => calsys_registration_setting_text($room_requests, 'already_booked_message', $defaults['room_requests']['already_booked_message'], 500),
        'advance_booking_message' => calsys_registration_setting_text($room_requests, 'advance_booking_message', $defaults['room_requests']['advance_booking_message'], 500),
    );

    $notifications = is_array($saved['notifications'] ?? null) ? $saved['notifications'] : array();
    $raw_notification_email = $notifications['staff_email'] ?? $defaults['notifications']['staff_email'];
    $notification_email = is_string($raw_notification_email) ? sanitize_email($raw_notification_email) : '';
    $room_recipients = array_key_exists('room_request_recipients', $notifications) ? $notifications['room_request_recipients'] : array();
    if (!is_array($room_recipients) || count(array_filter($room_recipients, 'is_string')) !== count($room_recipients)) {
        $room_recipients = false;
    } else {
        $room_recipients = calsys_sanitize_room_request_recipients(implode("\n", $room_recipients));
    }
    if ($room_recipients === false) {
        error_log('CommonCalendar: invalid saved room request notification addresses.');
    }
    $equipment_recipients = $notifications['equipment_recipients'] ?? array();
    if (!is_array($equipment_recipients) || count(array_filter($equipment_recipients, 'is_string')) !== count($equipment_recipients)) {
        $equipment_recipients = false;
    } else {
        $equipment_recipients = calsys_sanitize_room_request_recipients(implode("\n", $equipment_recipients));
    }
    if ($equipment_recipients === false || (!empty($notifications['notify_equipment']) && !$equipment_recipients)) {
        error_log('CommonCalendar: invalid or missing equipment notification addresses.');
        $equipment_recipients = false;
    }
    $review_enabled = array_key_exists('room_email_review_enabled', $notifications) ? $notifications['room_email_review_enabled'] : 1;
    if (!in_array($review_enabled, array(0, 1, '0', '1', false, true), true)) {
        error_log('CommonCalendar: invalid saved room email review setting; links are disabled.');
        $review_enabled = 0;
    }
    $review_days = array_key_exists('room_email_review_days', $notifications)
        ? calsys_validate_room_email_review_days($notifications['room_email_review_days']) : 7;
    if ($review_days === false) {
        error_log('CommonCalendar: invalid saved room email review duration.');
    }
    $settings['notifications'] = array(
        'staff_email' => is_email($notification_email) ? $notification_email : $defaults['notifications']['staff_email'],
        'room_request_recipients' => $room_recipients,
        'equipment_recipients' => $equipment_recipients,
        'notify_equipment' => !empty($notifications['notify_equipment']) ? 1 : 0,
        'room_email_review_enabled' => (int) (bool) $review_enabled,
        'room_email_review_days' => $review_days,
        'notify_staff_room_requests' => isset($notifications['notify_staff_room_requests']) ? (int) (bool) $notifications['notify_staff_room_requests'] : $defaults['notifications']['notify_staff_room_requests'],
        'email_room_requester' => isset($notifications['email_room_requester']) ? (int) (bool) $notifications['email_room_requester'] : $defaults['notifications']['email_room_requester'],
        'email_event_registrant' => isset($notifications['email_event_registrant']) ? (int) (bool) $notifications['email_event_registrant'] : $defaults['notifications']['email_event_registrant'],
        'notify_staff_event_registrations' => isset($notifications['notify_staff_event_registrations']) ? (int) (bool) $notifications['notify_staff_event_registrations'] : $defaults['notifications']['notify_staff_event_registrations'],
        'email_event_reminders' => isset($notifications['email_event_reminders']) ? (int) (bool) $notifications['email_event_reminders'] : $defaults['notifications']['email_event_reminders'],
    );
    if (isset($saved['email_settings'])) {
        $email_settings = calsys_validate_email_settings($saved['email_settings']);
        if ($email_settings !== false) {
            $settings['email_settings'] = $email_settings;
        } else {
            error_log('CommonCalendar: invalid saved email settings; using default email settings.');
        }
    }

    $privacy = is_array($saved['privacy'] ?? null) ? $saved['privacy'] : array();
    $settings['privacy'] = array(
        'hide_guest_room_bookings' => isset($privacy['hide_guest_room_bookings']) ? (int) (bool) $privacy['hide_guest_room_bookings'] : $defaults['privacy']['hide_guest_room_bookings'],
        'show_room_names' => isset($privacy['show_room_names']) ? (int) (bool) $privacy['show_room_names'] : $defaults['privacy']['show_room_names'],
        'show_room_status' => isset($privacy['show_room_status']) ? (int) (bool) $privacy['show_room_status'] : $defaults['privacy']['show_room_status'],
        'retention_days' => min(3650, absint($privacy['retention_days'] ?? $defaults['privacy']['retention_days'])),
    );
    $settings_cache = $settings;
    return $settings_cache;
}

function calsys_staff_types() {
    $settings = calsys_get_settings();
    $types = array();
    foreach ($settings['staff_types'] as $key => $type) {
        $types[$key] = $type['label'];
    }
    // personal calendars can add per-user categories on top of the company types
    return apply_filters('calsys_staff_types', $types);
}

function calsys_event_categories() {
    $settings = calsys_get_settings();
    return $settings['event_categories'];
}

function calsys_active_rooms() {
    global $wpdb;
    return $wpdb->get_results(
        "SELECT id, name, capacity FROM " . calsys_table('rooms') . " WHERE active = 1 ORDER BY name ASC"
    );
}

/** Retrieves all rooms, including those unavailable for new bookings. */
function calsys_all_rooms() {
    global $wpdb;
    return $wpdb->get_results(
        "SELECT id, name, capacity, active FROM " . calsys_table('rooms') . " ORDER BY active DESC, name ASC"
    );
}

function calsys_room_option_label($room) {
    return $room->name . (empty($room->active) ? ' (' . __('inactive', 'community-calendar-study-rooms') . ')' : '');
}

function calsys_week_start_day() {
    $display = calsys_get_settings()['calendar_display'];
    return $display['week_start_day'] === 'site'
        ? (int) get_option('start_of_week')
        : (int) $display['week_start_day'];
}

/** Resolves an event's capacity against the site-wide registration limit. */
function calsys_event_capacity($event_capacity) {
    $global_capacity = (int) calsys_get_settings()['event_registration']['max_capacity'];
    $event_capacity = (int) $event_capacity;
    if ($global_capacity > 0 && ($event_capacity === 0 || $global_capacity < $event_capacity)) {
        return $global_capacity;
    }
    return $event_capacity;
}

function calsys_event_registration_is_open($starts_at) {
    $registration = calsys_get_settings()['event_registration'];
    if (!$registration['enabled']) {
        return false;
    }
    $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $starts_at, wp_timezone());
    if (!$start || $start->getTimestamp() <= time()) {
        return false;
    }
    return $start->getTimestamp() - ((int) $registration['cutoff_minutes'] * 60) > time();
}

function calsys_show_public_registration_counts($event) {
    return !empty($event->registration_enabled) &&
        (current_user_can('manage_calendar_system') || !empty($event->show_registration_counts));
}

function calsys_show_public_registration_capacity($event) {
    return !empty($event->registration_enabled) &&
        (current_user_can('manage_calendar_system') || !empty($event->show_registration_capacity));
}

function calsys_show_public_category_labels() {
    return current_user_can('manage_calendar_system') ||
        (bool) calsys_get_settings()['calendar_display']['show_category_labels'];
}

/** Validates an optional staff message for a cancellation. */
function calsys_cancellation_comment($raw_comment) {
    if (!is_string($raw_comment)) {
        return false;
    }
    $comment = sanitize_textarea_field(wp_unslash($raw_comment));
    return strlen($comment) <= 16000 ? $comment : false;
}

function calsys_validate_staff_initials($raw_initials) {
    if (!is_string($raw_initials)) {
        return false;
    }
    $initials = sanitize_text_field(wp_unslash($raw_initials));
    return $initials !== '' && strlen($initials) <= 40 ? $initials : false;
}

/** Sends a plugin notification using its configured template and sender. */
function calsys_send_email($recipient, $subject, $message, $type = '', $context = array(), $room_review = array()) {
    $settings = calsys_get_settings()['email_settings'];
    $is_cancellation = in_array($type, array('event_cancelled', 'room_cancelled'), true);
    $comment = $is_cancellation && isset($context['comment']) ? $context['comment'] : '';
    $base_message = $message;
    if ($comment !== '') {
        $message .= "\n\n" . __('Staff comment:', 'community-calendar-study-rooms') . "\n" . $comment;
    }
    if ($type !== '' && isset($settings['templates'][$type])) {
        $template_body = $settings['templates'][$type]['body'];
        $template_message = $is_cancellation && strpos($template_body, '{comment}') !== false ? $base_message : $message;
        $replacements = array('{subject}' => $subject, '{message}' => $template_message);
        foreach ($context as $key => $value) {
            $replacements['{' . $key . '}'] = (string) $value;
        }
        $subject = sanitize_text_field(strtr($settings['templates'][$type]['subject'], $replacements));
        $message = strtr($template_body, $replacements);
        if ($is_cancellation && strpos($template_body, '{message}') === false) {
            $message .= "\n\n" . $base_message;
            if ($comment !== '' && strpos($template_body, '{comment}') === false) {
                $message .= "\n\n" . __('Staff comment:', 'community-calendar-study-rooms') . "\n" . $comment;
            }
        }
    }
    $headers = array();
    if ($settings['from_email'] !== '') {
        $headers[] = 'From: ' . $settings['from_email'];
    }
    $logo = '';
    if ($settings['logo_placement'] !== 'none') {
        $logo_id = get_theme_mod('custom_logo');
        $logo_url = $logo_id ? wp_get_attachment_image_url($logo_id, 'medium') : false;
        if ($logo_id && !$logo_url) {
            error_log('CommonCalendar: the configured site logo could not be loaded for email.');
        }
        if ($logo_url) {
            $logo = '<div style="padding:0 0 24px;"><img src="' . esc_url($logo_url) . '" alt="" style="display:block;max-width:200px;height:auto;border:0;"></div>';
        }
    }
    $lines = preg_split('/\r\n|\r|\n/', $message);
    $rendered_lines = array();
    foreach ($lines as $line) {
        if (preg_match('/^([^:\r\n]{1,60}):([ \t]+)(\S.*)$/u', $line, $matches)) {
            $rendered_lines[] = '<span style="display:inline-block;box-sizing:border-box;width:100%;background-color:#f3f6f9;border:1px solid #e2e8ef;border-radius:6px;padding:8px 12px;margin:2px 0;">'
                . '<strong style="color:#334b5f;">' . esc_html($matches[1]) . ':</strong>' . esc_html($matches[2] . $matches[3]) . '</span>';
        } else {
            $rendered_lines[] = esc_html($line);
        }
    }
    $body = implode("<br>\n", $rendered_lines);
    $review_html = '';
    if (isset($room_review['approve'], $room_review['deny'])) {
        $review_expiry = $room_review['days'] === 0
            ? __('These links do not expire.', 'community-calendar-study-rooms')
            : sprintf(
                /* translators: %s: number of days the links remain valid */
                _n('These links expire after %s day.', 'These links expire after %s days.', $room_review['days'], 'community-calendar-study-rooms'),
                (string) $room_review['days']
            );
        $review_html = '<div style="padding-top:24px;">'
            . '<a href="' . esc_url($room_review['approve']) . '" style="display:inline-block;background-color:#17674b;color:#ffffff;text-decoration:none;padding:10px 16px;border-radius:6px;margin:0 8px 8px 0;">' . esc_html__('Approve request', 'community-calendar-study-rooms') . '</a>'
            . '<a href="' . esc_url($room_review['deny']) . '" style="display:inline-block;background-color:#923b3b;color:#ffffff;text-decoration:none;padding:10px 16px;border-radius:6px;margin:0 8px 8px 0;">' . esc_html__('Deny request', 'community-calendar-study-rooms') . '</a>'
            . '<p style="font-size:13px;color:#526675;line-height:1.5;">' . esc_html($review_expiry . ' ' . __('Anyone with a link can review this request; a confirmation is required.', 'community-calendar-study-rooms')) . '</p></div>';
    } elseif (!empty($room_review['unavailable'])) {
        $review_html = '<p style="padding-top:24px;font-size:13px;color:#923b3b;">'
            . esc_html__('Email approval links could not be created. Please review this request in WordPress Room Approvals.', 'community-calendar-study-rooms') . '</p>';
    }
    $top_logo = $settings['logo_placement'] === 'top' ? $logo : '';
    $bottom_logo = $settings['logo_placement'] === 'bottom' ? $logo : '';
    $html = '<!DOCTYPE html><html><body style="margin:0;padding:0;background-color:#f2f5f7;">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f2f5f7;"><tr><td align="center" style="padding:24px 12px;">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;background-color:#ffffff;border:1px solid #dfe6eb;border-radius:10px;">'
        . '<tr><td style="padding:28px;font-family:Arial,Helvetica,sans-serif;color:#243746;">'
        . $top_logo
        . '<h1 style="margin:0 0 20px;font-size:22px;line-height:1.3;color:#193e50;">' . esc_html($subject) . '</h1>'
        . '<div style="font-size:15px;line-height:1.6;overflow-wrap:break-word;">' . $body . '</div>'
        . $review_html
        . ($bottom_logo ? '<div style="padding-top:24px;">' . $bottom_logo . '</div>' : '')
        . '</td></tr></table></td></tr></table></body></html>';
    $headers[] = 'Content-Type: text/html; charset=UTF-8';
    $site_name = sanitize_text_field(get_bloginfo('name'));
    $from_name = $site_name !== '' ? $site_name : 'CLS';
    $sender_name = function () use ($from_name) { return $from_name; };
    add_filter('wp_mail_from_name', $sender_name, 999);
    try {
        $sent = wp_mail($recipient, $subject, $html, $headers);
    } finally {
        remove_filter('wp_mail_from_name', $sender_name, 999);
    }
    if (!$sent) {
        error_log('CommonCalendar: email delivery failed.');
    }
    return $sent;
}

/** Returns the configured display color for an event, room, or staff entry. */
function calsys_calendar_entry_color($calendar_type, $entry_type = '', $room_color = '', $category_color = '') {
    $settings = calsys_get_settings();
    if ($calendar_type === 'sync') {
        // read-only entries mirrored into a personal calendar keep their source color
        return is_string($room_color) && sanitize_hex_color($room_color)
            ? sanitize_hex_color($room_color) : $settings['calendar_colors']['staff'];
    }
    if ($calendar_type === 'staff') {
        if (isset($settings['staff_types'][$entry_type]['color'])) {
            return $settings['staff_types'][$entry_type]['color'];
        }
        $custom = apply_filters('calsys_staff_entry_color', '', $entry_type);
        if (is_string($custom) && sanitize_hex_color($custom)) {
            return sanitize_hex_color($custom);
        }
        return $settings['calendar_colors']['staff'];
    }
    if ($calendar_type === 'room') {
        return is_string($room_color) && sanitize_hex_color($room_color)
            ? sanitize_hex_color($room_color) : $settings['calendar_colors']['rooms'];
    }
    if ($calendar_type === 'event') {
        if ($category_color && is_string($category_color) && sanitize_hex_color($category_color)) {
            return sanitize_hex_color($category_color);
        }
        if ($room_color && is_string($room_color) && sanitize_hex_color($room_color)) {
            return sanitize_hex_color($room_color);
        }
    }
    return $settings['calendar_colors']['events'];
}

function calsys_calendar_color_luminance($color) {
    $hex = ltrim($color, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $channels = array();
    foreach (array(0, 2, 4) as $offset) {
        $channel = hexdec(substr($hex, $offset, 2)) / 255;
        $channels[] = $channel <= 0.04045 ? $channel / 12.92 : pow(($channel + 0.055) / 1.055, 2.4);
    }
    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

function calsys_calendar_entry_text_color($color) {
    $luminance = calsys_calendar_color_luminance($color);
    return ($luminance + 0.05) / 0.05 >= 1.05 / ($luminance + 0.05) ? '#000000' : '#ffffff';
}

function calsys_calendar_readable_color($color, $contrast) {
    static $adjusted = array();
    $key = $color . ':' . $contrast;
    if (isset($adjusted[$key])) {
        return $adjusted[$key];
    }
    $luminance = calsys_calendar_color_luminance($color);
    $ratio = $contrast === '#000000' ? ($luminance + 0.05) / 0.05 : 1.05 / ($luminance + 0.05);
    if ($ratio >= 7) {
        return $adjusted[$key] = $color;
    }

    $hex = ltrim($color, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $channels = array(hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)));
    $target = $contrast === '#000000' ? 255 : 0;
    $low = 0;
    $high = 255;
    while ($low < $high) {
        $step = intdiv($low + $high, 2);
        $rgb = array();
        foreach ($channels as $channel) {
            $rgb[] = (int) round($channel + ($target - $channel) * $step / 255);
        }
        $candidate = sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
        $luminance = calsys_calendar_color_luminance($candidate);
        $ratio = $contrast === '#000000' ? ($luminance + 0.05) / 0.05 : 1.05 / ($luminance + 0.05);
        if ($ratio >= 7) {
            $high = $step;
        } else {
            $low = $step + 1;
        }
    }
    foreach ($channels as &$channel) {
        $channel = (int) round($channel + ($target - $channel) * $low / 255);
    }
    unset($channel);
    return $adjusted[$key] = sprintf('#%02x%02x%02x', $channels[0], $channels[1], $channels[2]);
}

/** Prevents caching calendar pages whose content depends on staff permissions. */
function calsys_disable_calendar_page_cache() {
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    if (!headers_sent()) {
        nocache_headers();
    }
}
