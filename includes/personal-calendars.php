<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_personal_calendar_owned($calendar_id) {
    global $wpdb;
    if (!$calendar_id) {
        return null;
    }
    return $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM " . calsys_table('personal_calendars') . " WHERE id = %d AND user_id = %d",
        $calendar_id,
        get_current_user_id()
    ));
}

function calsys_personal_types() {
    global $wpdb;
    $saved = get_user_meta(get_current_user_id(), $wpdb->prefix . 'calsys_personal_types', true);
    return is_array($saved) ? $saved : array();
}

function calsys_personal_merge_types($types) {
    foreach (calsys_personal_types() as $key => $category) {
        $types[$key] = $category['label'];
    }
    return $types;
}

function calsys_personal_type_color($color, $entry_type) {
    $categories = calsys_personal_types();
    return isset($categories[$entry_type]['color']) ? $categories[$entry_type]['color'] : $color;
}

/** Mixes the user's own categories into the type list, filters, and colors. */
function calsys_personal_enable_types() {
    add_filter('calsys_staff_types', 'calsys_personal_merge_types');
    add_filter('calsys_staff_entry_color', 'calsys_personal_type_color', 10, 2);
}

/** Resolves an entry color without touching the global type filters. */
function calsys_personal_entry_display_color($entry_type) {
    $categories = calsys_personal_types();
    if (isset($categories[$entry_type]['color'])) {
        return $categories[$entry_type]['color'];
    }
    $settings = calsys_get_settings();
    return $settings['staff_types'][$entry_type]['color'] ?? $settings['calendar_colors']['staff'];
}

function calsys_personal_upcoming_entries($limit = 10) {
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT e.id, e.title, e.entry_type, e.starts_at, e.all_day, c.id AS calendar_id, c.name AS calendar_name
        FROM " . calsys_table('personal_entries') . " e
        JOIN " . calsys_table('personal_calendars') . " c ON c.id = e.calendar_id
        WHERE e.user_id = %d AND e.ends_at >= %s
        ORDER BY e.starts_at ASC LIMIT %d",
        get_current_user_id(),
        current_time('mysql'),
        $limit
    ));
    return is_array($rows) ? $rows : array();
}

function calsys_personal_user_calendars() {
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT id, name FROM " . calsys_table('personal_calendars') . " WHERE user_id = %d ORDER BY name ASC",
        get_current_user_id()
    ));
    return is_array($rows) ? $rows : array();
}

function calsys_personal_task_calendar_ids($task_id) {
    global $wpdb;
    if (!$task_id) {
        return array();
    }
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT DISTINCT calendar_id FROM " . calsys_table('personal_entries') . " WHERE task_id = %d AND user_id = %d",
        $task_id,
        get_current_user_id()
    ));
    return array_map('intval', (array) $ids);
}

/** Prefills the task form with the category its calendar entries already use. */
function calsys_personal_task_entry_type($task_id) {
    global $wpdb;
    if (!$task_id) {
        return '';
    }
    $type = $wpdb->get_var($wpdb->prepare(
        "SELECT entry_type FROM " . calsys_table('personal_entries') . " WHERE task_id = %d AND user_id = %d LIMIT 1",
        $task_id,
        get_current_user_id()
    ));
    return is_string($type) ? $type : '';
}

/** Replaces a task's calendar entries with all-day entries on its due date. */
function calsys_personal_sync_task($task_id, $calendar_ids, $title, $due, $notes, $entry_type = 'other') {
    global $wpdb;
    $user_id = get_current_user_id();
    $table = calsys_table('personal_entries');
    if ($wpdb->delete($table, array('task_id' => $task_id, 'user_id' => $user_id), array('%d', '%d')) === false) {
        return false;
    }
    if (!$calendar_ids || $due === '') {
        return true;
    }
    $placeholders = implode(', ', array_fill(0, count($calendar_ids), '%d'));
    $owned = $wpdb->get_col($wpdb->prepare(
        "SELECT id FROM " . calsys_table('personal_calendars') . " WHERE id IN ($placeholders) AND user_id = %d",
        array_merge($calendar_ids, array($user_id))
    ));
    foreach ((array) $owned as $calendar_id) {
        $inserted = $wpdb->insert($table, array(
            'calendar_id' => (int) $calendar_id,
            'user_id' => $user_id,
            'task_id' => $task_id,
            'title' => $title,
            'entry_type' => $entry_type,
            'starts_at' => $due . ' 00:00:00',
            'ends_at' => $due . ' 23:59:59',
            'all_day' => 1,
            'notes' => $notes,
            'created_at' => current_time('mysql'),
        ), array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s'));
        if (!$inserted) {
            return false;
        }
    }
    return true;
}

function calsys_personal_assets($hook_suffix) {
    if (strpos($hook_suffix, 'calsys-personal') === false) {
        return;
    }
    $style_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-system.css';
    wp_enqueue_style(
        'calsys-public-calendar',
        plugins_url('assets/calendar-system.css', CALSYS_PLUGIN_FILE),
        array(),
        file_exists($style_path) ? (string) filemtime($style_path) : CALSYS_VERSION
    );
    calsys_add_calendar_color_styles('calsys-public-calendar');
    wp_add_inline_style('calsys-public-calendar', '
        .calsys-personal-layout { display: grid; grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr); gap: 16px; align-items: start; max-width: 1200px; }
        @media (max-width: 960px) { .calsys-personal-layout { grid-template-columns: 1fr; } }
        .calsys-personal-upcoming-list { list-style: none; margin: 0; padding: 0; }
        .calsys-personal-upcoming { background: #fff; border: 1px solid #e1e8ec; border-left: 5px solid var(--calsys-chip, #175c66); border-radius: 6px; margin: 8px 0; padding: 8px 10px; }
        .calsys-personal-upcoming a { text-decoration: none; }
        .calsys-personal-upcoming a:hover { text-decoration: underline; }
        .calsys-personal-upcoming-when { color: #5c6b75; display: block; font-size: 12px; margin-top: 2px; }
        .calsys-personal-upcoming-badge { background: #eef3f5; border-radius: 10px; color: #33424d; display: inline-block; font-size: 11px; margin-top: 5px; padding: 2px 8px; }
    ');
    $script_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-system-public.js';
    wp_enqueue_script(
        'calsys-personal-controls',
        plugins_url('assets/calendar-system-public.js', CALSYS_PLUGIN_FILE),
        array(),
        file_exists($script_path) ? (string) filemtime($script_path) : CALSYS_VERSION,
        true
    );
    wp_localize_script('calsys-personal-controls', 'calsysPublic', array(
        'addStaffTime' => __('Add entry', 'community-calendar-study-rooms'),
        'editStaffTime' => __('Edit entry', 'community-calendar-study-rooms'),
        'saveStaffEntry' => __('Save entry', 'community-calendar-study-rooms'),
        'saveChanges' => __('Save changes', 'community-calendar-study-rooms'),
        'confirmDeleteStaffEntry' => __('Delete this entry?', 'community-calendar-study-rooms'),
    ));
}
add_action('admin_enqueue_scripts', 'calsys_personal_assets');

function calsys_admin_personal_page() {
    calsys_require_staff();
    calsys_personal_enable_types();
    calsys_admin_notice();
    $calendar = calsys_personal_calendar_owned(absint($_GET['calendar'] ?? 0));
    if ($calendar) {
        calsys_personal_view_page($calendar);
        return;
    }
    calsys_personal_list_page();
}

function calsys_personal_list_page() {
    global $wpdb;
    $calendars = $wpdb->get_results($wpdb->prepare(
        "SELECT c.*, (SELECT COUNT(*) FROM " . calsys_table('personal_entries') . " e WHERE e.calendar_id = c.id) AS entry_count
        FROM " . calsys_table('personal_calendars') . " c WHERE c.user_id = %d ORDER BY c.name ASC",
        get_current_user_id()
    ));
    if (!is_array($calendars)) {
        error_log('CommonCalendar: unable to load personal calendars: ' . $wpdb->last_error);
        echo '<div class="wrap"><h1>' . esc_html__('Personal calendars', 'community-calendar-study-rooms') . '</h1><div class="notice notice-error"><p>' .
            esc_html__('Your personal calendars could not be loaded. Please check the site error log.', 'community-calendar-study-rooms') .
            '</p></div></div>';
        return;
    }
    ?>
    <div class="wrap calsys-admin-page">
        <h1><?php esc_html_e('Personal calendars', 'community-calendar-study-rooms'); ?></h1>
        <p class="calsys-admin-intro"><?php esc_html_e('Private calendars that only you can see. They use the same booking types, colors, and filters as the staff calendar, but entries stay yours alone. Set "Sync with initials" on a calendar to also show staff calendar entries and room bookings saved with those initials.', 'community-calendar-study-rooms'); ?></p>
        <div class="calsys-personal-layout">
        <div class="calsys-personal-main">
        <section class="calsys-admin-card">
            <h2><?php esc_html_e('New calendar', 'community-calendar-study-rooms'); ?></h2>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('calsys_create_personal_calendar'); ?>
                <input type="hidden" name="action" value="calsys_create_personal_calendar">
                <input type="text" name="calendar_name" maxlength="100" placeholder="<?php esc_attr_e('Calendar name', 'community-calendar-study-rooms'); ?>" required>
                <button type="submit" class="button button-primary"><?php esc_html_e('Create calendar', 'community-calendar-study-rooms'); ?></button>
            </form>
        </section>
        <section class="calsys-admin-card">
            <h2><?php esc_html_e('Your calendars', 'community-calendar-study-rooms'); ?></h2>
            <?php if (!$calendars) : ?>
                <p><?php esc_html_e('No personal calendars yet. Create one above to get started.', 'community-calendar-study-rooms'); ?></p>
            <?php else : ?>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Name', 'community-calendar-study-rooms'); ?></th>
                            <th><?php esc_html_e('Entries', 'community-calendar-study-rooms'); ?></th>
                            <th><?php esc_html_e('Sync with initials', 'community-calendar-study-rooms'); ?></th>
                            <th><?php esc_html_e('Created', 'community-calendar-study-rooms'); ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($calendars as $calendar) : ?>
                        <tr>
                            <td><a href="<?php echo esc_url(add_query_arg(array('page' => 'calsys-personal', 'calendar' => (int) $calendar->id), admin_url('admin.php'))); ?>"><strong><?php echo esc_html($calendar->name); ?></strong></a></td>
                            <td><?php echo esc_html($calendar->entry_count); ?></td>
                            <td>
                                <form class="calsys-inline-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                    <?php wp_nonce_field('calsys_personal_sync_' . $calendar->id); ?>
                                    <input type="hidden" name="action" value="calsys_personal_sync">
                                    <input type="hidden" name="calendar_id" value="<?php echo esc_attr($calendar->id); ?>">
                                    <input type="text" name="sync_initials" maxlength="10" size="6" value="<?php echo esc_attr($calendar->sync_initials ?? ''); ?>" aria-label="<?php esc_attr_e('Initials to sync', 'community-calendar-study-rooms'); ?>">
                                    <button type="submit" class="button button-small"><?php esc_html_e('Save', 'community-calendar-study-rooms'); ?></button>
                                </form>
                            </td>
                            <td><?php echo esc_html(mysql2date(get_option('date_format'), $calendar->created_at)); ?></td>
                            <td>
                                <a class="button button-small" href="<?php echo esc_url(add_query_arg(array('page' => 'calsys-personal', 'calendar' => (int) $calendar->id), admin_url('admin.php'))); ?>"><?php esc_html_e('View', 'community-calendar-study-rooms'); ?></a>
                                <form class="calsys-inline-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('<?php echo esc_js(__('Delete this calendar and all of its entries? This cannot be undone.', 'community-calendar-study-rooms')); ?>');">
                                    <?php wp_nonce_field('calsys_delete_personal_calendar_' . $calendar->id); ?>
                                    <input type="hidden" name="action" value="calsys_delete_personal_calendar">
                                    <input type="hidden" name="calendar_id" value="<?php echo esc_attr($calendar->id); ?>">
                                    <?php submit_button(__('Delete', 'community-calendar-study-rooms'), 'delete small', 'submit', false); ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
        <?php calsys_personal_categories_panel(); ?>
        </div>
        <aside class="calsys-personal-side">
            <?php calsys_personal_upcoming_panel(); ?>
        </aside>
        </div>
    </div>
    <?php
}

function calsys_personal_upcoming_panel() {
    $entries = calsys_personal_upcoming_entries(15);
    $types = calsys_staff_types();
    ?>
    <section class="calsys-admin-card">
        <h2><?php esc_html_e('Upcoming personal events', 'community-calendar-study-rooms'); ?></h2>
        <?php if (!$entries) : ?>
            <p><?php esc_html_e('Nothing coming up. Open a calendar and add an entry.', 'community-calendar-study-rooms'); ?></p>
        <?php else : ?>
            <ul class="calsys-personal-upcoming-list">
                <?php foreach ($entries as $entry) : ?>
                    <li class="calsys-personal-upcoming" style="<?php echo esc_attr('--calsys-chip: ' . calsys_personal_entry_display_color($entry->entry_type)); ?>">
                        <a href="<?php echo esc_url(add_query_arg(array('page' => 'calsys-personal', 'calendar' => (int) $entry->calendar_id), admin_url('admin.php'))); ?>"><strong><?php echo esc_html($entry->title); ?></strong></a>
                        <span class="calsys-personal-upcoming-when">
                            <?php if ($entry->all_day) : ?>
                                <?php echo esc_html(mysql2date(get_option('date_format'), $entry->starts_at)); ?>
                            <?php else : ?>
                                <?php echo esc_html(mysql2date(get_option('date_format') . ' g:i A', $entry->starts_at)); ?>
                            <?php endif; ?>
                            <?php if (isset($types[$entry->entry_type])) : ?>
                                &middot; <?php echo esc_html($types[$entry->entry_type]); ?>
                            <?php endif; ?>
                        </span>
                        <span class="calsys-personal-upcoming-badge"><?php echo esc_html($entry->calendar_name); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <?php
}

function calsys_personal_view_page($calendar) {
    global $wpdb;
    $user_id = get_current_user_id();
    $entries = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM " . calsys_table('personal_entries') . "
        WHERE calendar_id = %d AND user_id = %d AND ends_at >= %s " . calsys_staff_type_sql() . "
        ORDER BY starts_at ASC LIMIT 200",
        $calendar->id,
        $user_id,
        current_time('mysql')
    ));
    $month = calsys_calendar_month();
    $grid_start = $month->modify('-' . (((int) $month->format('w') - calsys_week_start_day() + 7) % 7) . ' days');
    $grid_end = $grid_start->modify('+42 days');
    $calendar_entries = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM " . calsys_table('personal_entries') . "
        WHERE calendar_id = %d AND user_id = %d AND starts_at < %s AND ends_at >= %s " . calsys_staff_type_sql() . "
        ORDER BY starts_at ASC",
        $calendar->id,
        $user_id,
        $grid_end->format('Y-m-d H:i:s'),
        $grid_start->format('Y-m-d H:i:s')
    ));
    if (!is_array($entries) || !is_array($calendar_entries)) {
        error_log('CommonCalendar: unable to load personal calendar: ' . $wpdb->last_error);
        echo '<div class="wrap"><h1>' . esc_html($calendar->name) . '</h1><div class="notice notice-error"><p>' .
            esc_html__('This calendar could not be loaded. Please check the site error log.', 'community-calendar-study-rooms') .
            '</p></div></div>';
        return;
    }
    $types = calsys_staff_types();
    foreach ($calendar_entries as $entry) {
        $entry->calendar_type = 'staff';
        $entry->calendar_detail = $types[$entry->entry_type] ?? __('Other', 'community-calendar-study-rooms');
        $entry->is_personal = true;
        $entry->staff_initials = '';
        $entry->room_id = 0;
    }
    $sync_initials = $calendar->sync_initials ?? '';
    if ($sync_initials !== '') {
        $calendar_entries = array_merge(
            $calendar_entries,
            calsys_personal_synced_entries($sync_initials, $grid_start, $grid_end)
        );
        usort($calendar_entries, function ($a, $b) {
            return strcmp($a->starts_at, $b->starts_at);
        });
    }
    ?>
    <div class="wrap calsys-admin-page calsys-admin-staff">
        <h1><?php echo esc_html($calendar->name); ?></h1>
        <p class="calsys-admin-intro">
            <a href="<?php echo esc_url(add_query_arg('page', 'calsys-personal', admin_url('admin.php'))); ?>">&larr; <?php esc_html_e('All personal calendars', 'community-calendar-study-rooms'); ?></a>
        </p>
        <section class="calsys-admin-card calsys-admin-calendar-card">
            <div class="calsys-calendar-widget calsys-calendar-widget-staff">
                <div class="calsys-admin-calendar-toolbar">
                    <span>
                        <?php esc_html_e('This calendar is private. Only you can see it.', 'community-calendar-study-rooms'); ?>
                        <?php if ($sync_initials !== '') : ?>
                            <?php echo esc_html(sprintf(
                                /* translators: %s: staff initials */
                                __('Showing staff and room entries for initials "%s".', 'community-calendar-study-rooms'),
                                $sync_initials
                            )); ?>
                        <?php endif; ?>
                    </span>
                    <button type="button" class="button button-primary" data-calsys-open-staff><?php esc_html_e('Add entry', 'community-calendar-study-rooms'); ?></button>
                </div>
                <?php echo calsys_render_calendar($calendar->name, $calendar_entries, $month, 'staff'); ?>
                <?php echo calsys_personal_entry_form($calendar->id); ?>
            </div>
        </section>
        <section class="calsys-admin-card">
            <div class="calsys-admin-card-heading"><div><h2><?php esc_html_e('Upcoming entries', 'community-calendar-study-rooms'); ?></h2><p><?php esc_html_e('Entries matching the selected types, ordered by start time.', 'community-calendar-study-rooms'); ?></p></div></div>
            <?php calsys_personal_upcoming_table($entries, $types, $calendar->id); ?>
        </section>
    </div>
    <?php
}

function calsys_personal_upcoming_table($entries, $types, $calendar_id) {
    ?>
    <table class="widefat striped">
        <thead>
            <tr>
                <th><?php esc_html_e('Entry', 'community-calendar-study-rooms'); ?></th>
                <th><?php esc_html_e('Type', 'community-calendar-study-rooms'); ?></th>
                <th><?php esc_html_e('When', 'community-calendar-study-rooms'); ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php if ($entries) : foreach ($entries as $entry) : ?>
            <tr>
                <td><?php echo esc_html($entry->title); ?></td>
                <td><?php echo esc_html($types[$entry->entry_type] ?? $types['other']); ?></td>
                <td>
                    <?php if ($entry->all_day) : ?>
                        <?php echo esc_html(mysql2date(get_option('date_format'), $entry->starts_at)); ?>
                        <?php if (substr($entry->starts_at, 0, 10) !== substr($entry->ends_at, 0, 10)) : ?>
                            - <?php echo esc_html(mysql2date(get_option('date_format'), $entry->ends_at)); ?>
                        <?php endif; ?>
                        (<?php esc_html_e('All day', 'community-calendar-study-rooms'); ?>)
                    <?php else : ?>
                        <?php echo esc_html(mysql2date(get_option('date_format') . ' g:i A', $entry->starts_at)); ?>
                        - <?php echo esc_html(mysql2date(get_option('date_format') . ' g:i A', $entry->ends_at)); ?>
                    <?php endif; ?>
                </td>
                <td>
                    <form class="calsys-inline-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('<?php echo esc_js(__('Delete this entry?', 'community-calendar-study-rooms')); ?>');">
                        <?php wp_nonce_field('calsys_delete_personal_entry'); ?>
                        <input type="hidden" name="action" value="calsys_delete_personal_entry">
                        <input type="hidden" name="entry_id" value="<?php echo esc_attr($entry->id); ?>">
                        <input type="hidden" name="calendar_id" value="<?php echo esc_attr($calendar_id); ?>">
                        <?php submit_button(__('Delete', 'community-calendar-study-rooms'), 'delete small', 'submit', false); ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; else : ?>
            <tr><td colspan="4"><?php esc_html_e('No upcoming entries. Select a day on the calendar or use Add entry.', 'community-calendar-study-rooms'); ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?php
}

/** Mirrors the staff entry dialog so the shared calendar JavaScript drives it. */
function calsys_personal_entry_form($calendar_id) {
    $types = calsys_staff_types();
    ob_start();
    ?>
    <dialog class="calsys-modal calsys-staff-dialog" aria-label="<?php esc_attr_e('Personal entry editor', 'community-calendar-study-rooms'); ?>">
        <section class="calsys-action-card calsys-staff-editor">
            <div class="calsys-action-card-heading">
                <span class="calsys-action-kicker"><?php esc_html_e('Personal calendar', 'community-calendar-study-rooms'); ?></span>
                <div class="calsys-dialog-title-row">
                    <h2><?php esc_html_e('Add entry', 'community-calendar-study-rooms'); ?></h2>
                    <button class="calsys-dialog-close" type="button" data-calsys-close-staff aria-label="<?php esc_attr_e('Close entry editor', 'community-calendar-study-rooms'); ?>">&times;</button>
                </div>
                <p><?php esc_html_e('Add an appointment, reminder, or anything else. Entries are only visible to you.', 'community-calendar-study-rooms'); ?></p>
            </div>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="calsys-form calsys-action-form">
                <?php wp_nonce_field('calsys_save_personal_entry'); ?>
                <input type="hidden" name="action" value="calsys_save_personal_entry">
                <input type="hidden" name="entry_id" value="0">
                <input type="hidden" name="calendar_id" value="<?php echo esc_attr($calendar_id); ?>">
                <div class="calsys-form-grid">
                    <p><label><?php esc_html_e('Title', 'community-calendar-study-rooms'); ?><input name="title" type="text" maxlength="200" required></label></p>
                    <p><label><?php esc_html_e('Type', 'community-calendar-study-rooms'); ?><select name="entry_type"><?php foreach ($types as $key => $label) : ?><option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label></p>
                    <?php echo calsys_datetime_fields('starts_at', __('Starts', 'community-calendar-study-rooms'), '', calsys_get_settings()['calendar_display']['staff_time_step']); ?>
                    <?php echo calsys_datetime_fields('ends_at', __('Ends', 'community-calendar-study-rooms'), '', calsys_get_settings()['calendar_display']['staff_time_step']); ?>
                    <p class="calsys-form-wide"><label class="calsys-checkbox-label"><input name="all_day" type="checkbox" value="1"> <?php esc_html_e('All day (uses the start and end dates)', 'community-calendar-study-rooms'); ?></label></p>
                    <p class="calsys-form-wide"><label><?php esc_html_e('Notes (optional)', 'community-calendar-study-rooms'); ?><textarea name="notes" rows="3" maxlength="4000"></textarea></label></p>
                </div>
                <div class="calsys-action-buttons">
                    <button type="submit" data-calsys-save-staff><?php esc_html_e('Save entry', 'community-calendar-study-rooms'); ?></button>
                    <button class="calsys-button-secondary" data-calsys-reset-staff type="button"><?php esc_html_e('Clear form', 'community-calendar-study-rooms'); ?></button>
                </div>
            </form>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="calsys-delete-form" data-calsys-delete-staff-form hidden>
                <?php wp_nonce_field('calsys_delete_personal_entry'); ?>
                <input type="hidden" name="action" value="calsys_delete_personal_entry">
                <input type="hidden" name="entry_id" value="0">
                <input type="hidden" name="calendar_id" value="<?php echo esc_attr($calendar_id); ?>">
                <button class="calsys-delete-button" type="submit"><?php esc_html_e('Delete entry', 'community-calendar-study-rooms'); ?></button>
            </form>
        </section>
    </dialog>
    <?php
    return ob_get_clean();
}

function calsys_personal_categories_panel() {
    $categories = calsys_personal_types();
    ?>
    <section class="calsys-admin-card" id="calsys-personal-categories">
        <h2><?php esc_html_e('Personal categories', 'community-calendar-study-rooms'); ?></h2>
        <p><?php esc_html_e('Your own entry types, available in your personal calendars on top of the company booking types. Only you see these.', 'community-calendar-study-rooms'); ?></p>
        <?php foreach ($categories as $key => $category) : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-bottom:8px;">
                <?php wp_nonce_field('calsys_personal_category'); ?>
                <input type="hidden" name="action" value="calsys_save_personal_category">
                <input type="hidden" name="category_key" value="<?php echo esc_attr($key); ?>">
                <input type="text" name="category_label" maxlength="50" value="<?php echo esc_attr($category['label']); ?>" required>
                <input type="color" name="category_color" value="<?php echo esc_attr($category['color']); ?>">
                <button type="submit" class="button button-small"><?php esc_html_e('Update', 'community-calendar-study-rooms'); ?></button>
                <button type="submit" class="button button-small" name="delete_category" value="<?php echo esc_attr($key); ?>" onclick="return confirm('<?php echo esc_js(__('Remove this category? Entries using it keep their dates but show the default type.', 'community-calendar-study-rooms')); ?>');"><?php esc_html_e('Remove', 'community-calendar-study-rooms'); ?></button>
            </form>
        <?php endforeach; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top:12px;">
            <?php wp_nonce_field('calsys_personal_category'); ?>
            <input type="hidden" name="action" value="calsys_save_personal_category">
            <input type="text" name="category_label" maxlength="50" placeholder="<?php esc_attr_e('Category name', 'community-calendar-study-rooms'); ?>" required>
            <input type="color" name="category_color" value="#1d5f8a">
            <button type="submit" class="button"><?php esc_html_e('Add category', 'community-calendar-study-rooms'); ?></button>
        </form>
    </section>
    <?php
}

function calsys_save_personal_category() {
    calsys_require_staff();
    check_admin_referer('calsys_personal_category');
    global $wpdb;
    $meta_key = $wpdb->prefix . 'calsys_personal_types';
    $categories = calsys_personal_types();

    if (!empty($_POST['delete_category'])) {
        $key = sanitize_key(wp_unslash($_POST['delete_category']));
        if (!isset($categories[$key])) {
            calsys_admin_redirect('calsys-personal', 'invalid');
        }
        unset($categories[$key]);
        update_user_meta(get_current_user_id(), $meta_key, $categories);
        calsys_admin_redirect('calsys-personal', 'personal_category_deleted');
    }

    $label = sanitize_text_field(wp_unslash($_POST['category_label'] ?? ''));
    $color = sanitize_hex_color(wp_unslash($_POST['category_color'] ?? ''));
    $key = sanitize_key(wp_unslash($_POST['category_key'] ?? ''));
    if ($label === '' || strlen($label) > 50 || !$color) {
        calsys_admin_redirect('calsys-personal', 'invalid');
    }
    if ($key === '') {
        $key = sanitize_key($label);
        calsys_personal_enable_types();
        if ($key === '' || isset(calsys_staff_types()[$key]) || count($categories) >= 20) {
            calsys_admin_redirect('calsys-personal', 'invalid');
        }
    } elseif (!isset($categories[$key])) {
        calsys_admin_redirect('calsys-personal', 'invalid');
    }
    $categories[$key] = array('label' => $label, 'color' => $color);
    update_user_meta(get_current_user_id(), $meta_key, $categories);
    calsys_admin_redirect('calsys-personal', 'personal_category_saved');
}
add_action('admin_post_calsys_save_personal_category', 'calsys_save_personal_category');

function calsys_personal_sync() {
    calsys_require_staff();
    $calendar_id = absint($_POST['calendar_id'] ?? 0);
    check_admin_referer('calsys_personal_sync_' . $calendar_id);
    if (!calsys_personal_calendar_owned($calendar_id)) {
        calsys_admin_redirect('calsys-personal', 'invalid');
    }
    $initials = sanitize_text_field(wp_unslash($_POST['sync_initials'] ?? ''));
    if (strlen($initials) > 10) {
        calsys_admin_redirect('calsys-personal', 'invalid');
    }
    global $wpdb;
    $updated = $wpdb->update(
        calsys_table('personal_calendars'),
        array('sync_initials' => $initials),
        array('id' => $calendar_id, 'user_id' => get_current_user_id()),
        array('%s'),
        array('%d', '%d')
    );
    if ($updated === false) {
        calsys_admin_redirect('calsys-personal', 'invalid');
    }
    calsys_admin_redirect('calsys-personal', 'personal_sync_saved');
}
add_action('admin_post_calsys_personal_sync', 'calsys_personal_sync');

/** Pulls staff calendar entries and room bookings matching the synced initials. */
function calsys_personal_synced_entries($initials, $grid_start, $grid_end) {
    global $wpdb;
    $types = calsys_staff_types();
    $settings = calsys_get_settings();
    $entries = array();

    $staff_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT id, title, entry_type, starts_at, ends_at, all_day FROM " . calsys_table('staff_calendar') . "
        WHERE staff_initials = %s AND starts_at < %s AND ends_at >= %s" . calsys_staff_type_sql(),
        $initials,
        $grid_end->format('Y-m-d H:i:s'),
        $grid_start->format('Y-m-d H:i:s')
    ));
    foreach ((array) $staff_rows as $row) {
        $row->calendar_type = 'sync';
        $row->calendar_detail = sprintf(
            /* translators: %s: staff booking type label */
            __('Staff: %s', 'community-calendar-study-rooms'),
            $types[$row->entry_type] ?? __('Other', 'community-calendar-study-rooms')
        );
        $row->room_color = $settings['staff_types'][$row->entry_type]['color'] ?? '';
        $entries[] = $row;
    }

    $room_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT b.id, b.title AS booking_title, b.requester_name, b.booking_date, b.starts_at AS start_time, b.ends_at AS end_time, b.status,
        e.title AS event_title, s.title AS staff_title, r.color AS room_color, r.color_mode AS room_color_mode
        FROM " . calsys_table('bookings') . " b
        LEFT JOIN " . calsys_table('rooms') . " r ON r.id = b.room_id
        LEFT JOIN " . calsys_table('events') . " e ON b.source_type = 'event' AND b.source_id = e.id
        LEFT JOIN " . calsys_table('staff_calendar') . " s ON b.source_type = 'staff' AND b.source_id = s.id
        WHERE b.staff_initials = %s AND b.status IN ('pending', 'approved') AND b.booking_date BETWEEN %s AND %s",
        $initials,
        $grid_start->format('Y-m-d'),
        $grid_end->format('Y-m-d')
    ));
    foreach ((array) $room_rows as $row) {
        $title = __('Room booking', 'community-calendar-study-rooms');
        foreach (array($row->booking_title, $row->event_title, $row->staff_title, $row->requester_name) as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                $title = $candidate;
                break;
            }
        }
        $entries[] = (object) array(
            'id' => $row->id,
            'title' => $title,
            'entry_type' => '',
            'starts_at' => $row->booking_date . ' ' . $row->start_time,
            'ends_at' => $row->booking_date . ' ' . $row->end_time,
            'all_day' => 0,
            'calendar_type' => 'sync',
            'calendar_detail' => $row->status === 'pending'
                ? __('Room booking (pending)', 'community-calendar-study-rooms')
                : __('Room booking', 'community-calendar-study-rooms'),
            'room_color' => $row->room_color ?: $settings['calendar_colors']['rooms'],
            'room_color_mode' => $row->room_color_mode,
        );
    }
    return $entries;
}

function calsys_create_personal_calendar() {
    calsys_require_staff();
    check_admin_referer('calsys_create_personal_calendar');
    $name = sanitize_text_field(wp_unslash($_POST['calendar_name'] ?? ''));
    if ($name === '' || strlen($name) > 100) {
        calsys_admin_redirect('calsys-personal', 'invalid');
    }
    global $wpdb;
    $inserted = $wpdb->insert(calsys_table('personal_calendars'), array(
        'user_id' => get_current_user_id(),
        'name' => $name,
        'created_at' => current_time('mysql'),
    ), array('%d', '%s', '%s'));
    if (!$inserted) {
        calsys_admin_redirect('calsys-personal', 'invalid');
    }
    calsys_admin_redirect('calsys-personal', 'personal_calendar_created', array('calendar' => (int) $wpdb->insert_id));
}
add_action('admin_post_calsys_create_personal_calendar', 'calsys_create_personal_calendar');

function calsys_delete_personal_calendar() {
    calsys_require_staff();
    $calendar_id = absint($_POST['calendar_id'] ?? 0);
    check_admin_referer('calsys_delete_personal_calendar_' . $calendar_id);
    if (!calsys_personal_calendar_owned($calendar_id)) {
        calsys_admin_redirect('calsys-personal', 'invalid');
    }
    global $wpdb;
    $entries_deleted = $wpdb->delete(calsys_table('personal_entries'), array('calendar_id' => $calendar_id), array('%d'));
    $deleted = $wpdb->delete(calsys_table('personal_calendars'), array('id' => $calendar_id, 'user_id' => get_current_user_id()), array('%d', '%d'));
    if ($entries_deleted === false || !$deleted) {
        calsys_admin_redirect('calsys-personal', 'invalid');
    }
    calsys_admin_redirect('calsys-personal', 'personal_calendar_deleted');
}
add_action('admin_post_calsys_delete_personal_calendar', 'calsys_delete_personal_calendar');

function calsys_save_personal_entry() {
    calsys_require_staff();
    calsys_personal_enable_types();
    check_admin_referer('calsys_save_personal_entry');
    $calendar_id = absint($_POST['calendar_id'] ?? 0);
    if (!calsys_personal_calendar_owned($calendar_id)) {
        calsys_admin_redirect('calsys-personal', 'invalid');
    }
    $back = array('calendar' => $calendar_id);

    $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
    $raw_notes = wp_unslash($_POST['notes'] ?? '');
    if (!is_string($raw_notes)) {
        calsys_admin_redirect('calsys-personal', 'invalid', $back);
    }
    $notes = sanitize_textarea_field($raw_notes);
    $entry_type = sanitize_key(wp_unslash($_POST['entry_type'] ?? 'other'));
    $starts_at = calsys_parse_datetime($_POST['starts_at'] ?? array($_POST['starts_at_date'] ?? null, $_POST['starts_at_time'] ?? null));
    $ends_at = calsys_parse_datetime($_POST['ends_at'] ?? array($_POST['ends_at_date'] ?? null, $_POST['ends_at_time'] ?? null));
    $all_day = isset($_POST['all_day']);
    $entry_id = absint($_POST['entry_id'] ?? 0);
    if ($title === '' || strlen($title) > 200 || strlen($notes) > 16000 || !$starts_at || !$ends_at ||
        !in_array($entry_type, array_keys(calsys_staff_types()), true)) {
        calsys_admin_redirect('calsys-personal', 'invalid', $back);
    }
    if ($all_day) {
        $start_date = substr($starts_at, 0, 10);
        $end_date = substr($ends_at, 0, 10);
        if ($end_date < $start_date) {
            calsys_admin_redirect('calsys-personal', 'invalid', $back);
        }
        $starts_at = $start_date . ' 00:00:00';
        $ends_at = $end_date . ' 23:59:59';
    } elseif ($ends_at <= $starts_at) {
        calsys_admin_redirect('calsys-personal', 'invalid', $back);
    }
    if (!$entry_id && ($all_day ? substr($starts_at, 0, 10) < current_time('Y-m-d') : $starts_at <= current_time('mysql'))) {
        calsys_admin_redirect('calsys-personal', 'past_time', $back);
    }

    global $wpdb;
    $data = array(
        'title' => $title,
        'entry_type' => $entry_type,
        'starts_at' => $starts_at,
        'ends_at' => $ends_at,
        'all_day' => $all_day ? 1 : 0,
        'notes' => $notes,
    );
    $table = calsys_table('personal_entries');
    if ($entry_id) {
        $updated = $wpdb->update(
            $table,
            $data,
            array('id' => $entry_id, 'calendar_id' => $calendar_id, 'user_id' => get_current_user_id()),
            array('%s', '%s', '%s', '%s', '%d', '%s'),
            array('%d', '%d', '%d')
        );
        if ($updated === false) {
            calsys_admin_redirect('calsys-personal', 'invalid', $back);
        }
    } else {
        $data['calendar_id'] = $calendar_id;
        $data['user_id'] = get_current_user_id();
        $data['created_at'] = current_time('mysql');
        if (!$wpdb->insert($table, $data, array('%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s'))) {
            calsys_admin_redirect('calsys-personal', 'invalid', $back);
        }
    }
    calsys_admin_redirect('calsys-personal', 'personal_saved', $back);
}
add_action('admin_post_calsys_save_personal_entry', 'calsys_save_personal_entry');

function calsys_delete_personal_entry() {
    calsys_require_staff();
    check_admin_referer('calsys_delete_personal_entry');
    $entry_id = absint($_POST['entry_id'] ?? 0);
    $calendar_id = absint($_POST['calendar_id'] ?? 0);
    $back = $calendar_id ? array('calendar' => $calendar_id) : array();
    if (!$entry_id) {
        calsys_admin_redirect('calsys-personal', 'invalid', $back);
    }
    global $wpdb;
    $deleted = $wpdb->delete(
        calsys_table('personal_entries'),
        array('id' => $entry_id, 'user_id' => get_current_user_id()),
        array('%d', '%d')
    );
    if (!$deleted) {
        calsys_admin_redirect('calsys-personal', 'invalid', $back);
    }
    calsys_admin_redirect('calsys-personal', 'personal_deleted', $back);
}
add_action('admin_post_calsys_delete_personal_entry', 'calsys_delete_personal_entry');
