<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_admin_enqueue($hook_suffix) {
    if (strpos($hook_suffix, 'calsys-') !== false) {
        $style_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-system-admin.css';
        wp_enqueue_style(
            'calsys-admin',
            plugins_url('assets/calendar-system-admin.css', CALSYS_PLUGIN_FILE),
            array(),
            file_exists($style_path) ? (string) filemtime($style_path) : CALSYS_VERSION
        );
    }
    if (strpos($hook_suffix, 'calsys-smm') !== false) {
        calsys_smm_enqueue();
    }
    if (strpos($hook_suffix, 'calsys-settings') !== false) {
        $script_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-system-admin.js';
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script(
            'calsys-admin',
            plugins_url('assets/calendar-system-admin.js', CALSYS_PLUGIN_FILE),
            array('jquery', 'wp-color-picker', 'wp-util'),
            file_exists($script_path) ? (string) filemtime($script_path) : CALSYS_VERSION,
            true
        );
        wp_localize_script('calsys-admin', 'calsysSettings', array(
            'typeLabel' => __('Booking type name', 'community-calendar-study-rooms'),
            'typeColor' => __('Booking type color', 'community-calendar-study-rooms'),
            'removeType' => __('Remove', 'community-calendar-study-rooms'),
            'confirmRemoveType' => __('Remove this booking type?', 'community-calendar-study-rooms'),
        ));
        calsys_enqueue_calendar_import();
        $public_script_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-system-public.js';
        wp_enqueue_script(
            'calsys-registration-fields',
            plugins_url('assets/calendar-system-public.js', CALSYS_PLUGIN_FILE),
            array(),
            file_exists($public_script_path) ? (string) filemtime($public_script_path) : CALSYS_VERSION,
            true
        );
        wp_localize_script('calsys-registration-fields', 'calsysPublic', array(
            'registrationFieldTypes' => calsys_registration_field_types(),
            'registrationFieldLabel' => __('Field label', 'community-calendar-study-rooms'),
            'registrationFieldOptions' => __('Dropdown options (one per line)', 'community-calendar-study-rooms'),
            'registrationFieldRequired' => __('Required', 'community-calendar-study-rooms'),
            'registrationFieldRemove' => __('Remove field', 'community-calendar-study-rooms'),
            'registrationFieldType' => __('Field type', 'community-calendar-study-rooms'),
        ));
        return;
    }
    if (strpos($hook_suffix, 'calsys-staff-calendar') !== false || strpos($hook_suffix, 'calsys-rooms') !== false || strpos($hook_suffix, 'calsys-event-calendar') !== false) {
        if ((strpos($hook_suffix, 'calsys-rooms') !== false || strpos($hook_suffix, 'calsys-event-calendar') !== false) && current_user_can('manage_calendar_system')) {
            wp_enqueue_media();
        }
        $style_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-system.css';
        wp_enqueue_style(
            'calsys-public-calendar',
            plugins_url('assets/calendar-system.css', CALSYS_PLUGIN_FILE),
            array(),
            file_exists($style_path) ? (string) filemtime($style_path) : CALSYS_VERSION
        );
        calsys_add_calendar_color_styles('calsys-public-calendar');
        $script_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-system-public.js';
        wp_enqueue_script(
            'calsys-staff-calendar-controls',
            plugins_url('assets/calendar-system-public.js', CALSYS_PLUGIN_FILE),
            array(),
            file_exists($script_path) ? (string) filemtime($script_path) : CALSYS_VERSION,
            true
        );
        wp_localize_script('calsys-staff-calendar-controls', 'calsysPublic', array(
            'addStaffTime' => __('Add staff time', 'community-calendar-study-rooms'),
            'editStaffTime' => __('Edit staff time', 'community-calendar-study-rooms'),
            'saveStaffEntry' => __('Save staff entry', 'community-calendar-study-rooms'),
            'saveChanges' => __('Save changes', 'community-calendar-study-rooms'),
            'lastSavedBy' => __('Last saved by: %s', 'community-calendar-study-rooms'),
            'confirmDeleteStaffEntry' => __('Delete this staff entry and its linked room reservation?', 'community-calendar-study-rooms'),
            'editRoomBooking' => __('Edit room booking', 'community-calendar-study-rooms'),
            'confirmDeleteRoomBooking' => __('Delete this room booking?', 'community-calendar-study-rooms'),
            'confirmRoomBooking' => __('Send request', 'community-calendar-study-rooms'),
            'requestRoom' => __('Request a study room', 'community-calendar-study-rooms'),
            'savePublicEvent' => __('Save public event', 'community-calendar-study-rooms'),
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
        return;
    }
    if (strpos($hook_suffix, 'calsys-events') !== false) {
        wp_enqueue_media();
        $script_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-system-public.js';
        wp_enqueue_script(
            'calsys-event-controls',
            plugins_url('assets/calendar-system-public.js', CALSYS_PLUGIN_FILE),
            array(),
            file_exists($script_path) ? (string) filemtime($script_path) : CALSYS_VERSION,
            true
        );
        wp_localize_script('calsys-event-controls', 'calsysPublic', array(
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
        ));
    }
}
add_action('admin_enqueue_scripts', 'calsys_admin_enqueue');

function calsys_admin_menu() {
    add_menu_page(
        __('CLS', 'community-calendar-study-rooms'),
        __('CLS', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-home',
        'calsys_admin_home_page',
        'dashicons-calendar-alt'
    );
    add_submenu_page(
        'calsys-home',
        __('Home', 'community-calendar-study-rooms'),
        __('Home', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-home',
        'calsys_admin_home_page'
    );
    add_submenu_page(
        null,
        __('Events', 'community-calendar-study-rooms'),
        __('Events', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-events',
        'calsys_admin_events_page'
    );
    add_submenu_page(
        'calsys-home',
        __('Event calendar', 'community-calendar-study-rooms'),
        __('Event calendar', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-event-calendar',
        'calsys_admin_event_calendar_page'
    );
    add_submenu_page(
        'calsys-home',
        __('Room calendar', 'community-calendar-study-rooms'),
        __('Room calendar', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-rooms',
        'calsys_admin_rooms_page'
    );
    add_submenu_page(
        'calsys-home',
        __('Room Approvals', 'community-calendar-study-rooms'),
        __('Room Approvals', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-room-approvals',
        'calsys_admin_room_approvals_page'
    );
    add_submenu_page(
        'calsys-home',
        __('Event Registrations', 'community-calendar-study-rooms'),
        __('Event Registrations', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-event-registrations',
        'calsys_admin_event_registrations_page'
    );
    add_submenu_page(
        'calsys-home',
        __('Reports', 'community-calendar-study-rooms'),
        __('Reports', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-reports',
        'calsys_admin_reports_page'
    );
    add_submenu_page(
        'calsys-home',
        __('Social media management', 'community-calendar-study-rooms'),
        __('SMM', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-smm',
        'calsys_smm_page'
    );
    add_submenu_page(
        'calsys-home',
        __('Staff calendar', 'community-calendar-study-rooms'),
        __('Staff calendar', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-staff-calendar',
        'calsys_admin_staff_calendar_page'
    );
    add_submenu_page(
        'calsys-home',
        __('Desk schedule', 'community-calendar-study-rooms'),
        __('Desk schedule', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-desk',
        'calsys_admin_desk_page'
    );
    add_submenu_page(
        'calsys-home',
        __('Personal calendars', 'community-calendar-study-rooms'),
        __('Personal calendars', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-personal',
        'calsys_admin_personal_page'
    );
    add_submenu_page(
        calsys_tasks_enabled() ? 'calsys-home' : null,
        __('My tasks', 'community-calendar-study-rooms'),
        __('My tasks', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-tasks',
        'calsys_admin_tasks_page'
    );
    add_submenu_page(
        calsys_communication_allowed() ? 'calsys-home' : null,
        __('Communication', 'community-calendar-study-rooms'),
        __('Communication', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-communication',
        'calsys_admin_communication_page'
    );
    add_submenu_page(
        calsys_wiki_enabled() ? 'calsys-home' : null,
        __('Wiki', 'community-calendar-study-rooms'),
        __('Wiki', 'community-calendar-study-rooms'),
        'calsys_manage_wiki',
        'calsys-wiki',
        'calsys_admin_wiki_page'
    );
    add_submenu_page(
        'calsys-home',
        __('Alert banner', 'community-calendar-study-rooms'),
        __('Alert banner', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-alert',
        'calsys_admin_alert_page'
    );
    add_submenu_page(
        'calsys-home',
        __('Careers', 'community-calendar-study-rooms'),
        __('Careers', 'community-calendar-study-rooms'),
        'manage_options',
        'edit.php?post_type=calsys_career'
    );
    add_submenu_page(
        null,
        __('Saved applications', 'community-calendar-study-rooms'),
        __('Saved applications', 'community-calendar-study-rooms'),
        'manage_options',
        'calsys-career-applications',
        'calsys_career_applications_panel'
    );
    add_submenu_page(
        'calsys-home',
        __('Settings', 'community-calendar-study-rooms'),
        __('Settings', 'community-calendar-study-rooms'),
        'manage_calendar_settings',
        'calsys-settings',
        'calsys_admin_settings_page'
    );
    add_submenu_page(
        'calsys-home',
        __('About', 'community-calendar-study-rooms'),
        __('About', 'community-calendar-study-rooms'),
        'manage_calendar_system',
        'calsys-about',
        'calsys_admin_about_page'
    );
}
add_action('admin_menu', 'calsys_admin_menu');

function calsys_dashboard_menu_items() {
    return array(
        'calsys-home' => __('Home', 'community-calendar-study-rooms'),
        'calsys-event-calendar' => __('Event calendar', 'community-calendar-study-rooms'),
        'calsys-rooms' => __('Room calendar', 'community-calendar-study-rooms'),
        'calsys-staff-calendar' => __('Staff calendar', 'community-calendar-study-rooms'),
        'calsys-room-approvals' => __('Room Approvals', 'community-calendar-study-rooms'),
        'calsys-event-registrations' => __('Event Registrations', 'community-calendar-study-rooms'),
        'calsys-reports' => __('Reports', 'community-calendar-study-rooms'),
        'calsys-smm' => __('SMM', 'community-calendar-study-rooms'),
        'calsys-desk' => __('Desk schedule', 'community-calendar-study-rooms'),
        'calsys-personal' => __('Personal calendars', 'community-calendar-study-rooms'),
        'calsys-tasks' => __('My tasks', 'community-calendar-study-rooms'),
        'calsys-communication' => __('Communication', 'community-calendar-study-rooms'),
        'calsys-wiki' => __('Wiki', 'community-calendar-study-rooms'),
        'calsys-alert' => __('Alert banner', 'community-calendar-study-rooms'),
        'edit.php?post_type=calsys_career' => __('Careers', 'community-calendar-study-rooms'),
        'calsys-about' => __('About', 'community-calendar-study-rooms'),
    );
}

function calsys_dashboard_menu_preferences() {
    $items = calsys_dashboard_menu_items();
    $saved = get_option('calsys_dashboard_menu', array());
    $order = array();
    $visible = array(
        'calsys-event-calendar',
        'calsys-rooms',
        'calsys-room-approvals',
        'calsys-event-registrations',
        'calsys-reports',
        'calsys-smm',
        'calsys-staff-calendar',
        'edit.php?post_type=calsys_career',
        'calsys-about',
    );
    $hidden = array_values(array_diff(array_keys($items), $visible));
    if (is_array($saved)) {
        if (isset($saved['order']) && is_array($saved['order'])) {
            foreach ($saved['order'] as $slug) {
                if (is_string($slug) && isset($items[$slug]) && !in_array($slug, $order, true)) {
                    $order[] = $slug;
                }
            }
        }
        if (isset($saved['hidden']) && is_array($saved['hidden'])) {
            $hidden = array_values(array_filter($saved['hidden'], function ($slug) use ($items) {
                return is_string($slug) && isset($items[$slug]);
            }));
        }
    }
    if (!in_array('calsys-event-calendar', $order, true)) {
        $room_index = array_search('calsys-rooms', $order, true);
        if ($room_index !== false) {
            array_splice($order, $room_index, 0, array('calsys-event-calendar'));
        }
    }
    $order = array_merge($order, array_values(array_diff(array_keys($items), $order)));
    return array('order' => $order, 'hidden' => $hidden);
}

function calsys_apply_dashboard_menu_preferences() {
    global $submenu;
    if (empty($submenu['calsys-home'])) {
        return;
    }

    $preferences = calsys_dashboard_menu_preferences();
    $known_items = calsys_dashboard_menu_items();
    $menu_items = array();
    $other_items = array();
    $settings = null;
    foreach ($submenu['calsys-home'] as $item) {
        $slug = $item[2] ?? '';
        if ($slug === 'calsys-settings') {
            $settings = $item;
        } elseif (isset($known_items[$slug])) {
            $menu_items[$slug] = $item;
        } else {
            $other_items[] = $item;
        }
    }

    $ordered = array();
    foreach ($preferences['order'] as $slug) {
        if (!in_array($slug, $preferences['hidden'], true) && isset($menu_items[$slug])) {
            $ordered[] = $menu_items[$slug];
        }
    }
    $ordered = array_merge($ordered, $other_items);
    if ($settings) {
        $ordered[] = $settings;
    }
    $submenu['calsys-home'] = $ordered;
}
add_action('admin_menu', 'calsys_apply_dashboard_menu_preferences', 999);

function calsys_dashboard_menu_redirect($notice) {
    $url = add_query_arg(
        array('page' => 'calsys-settings', 'calsys_dashboard_menu_notice' => $notice),
        admin_url('admin.php')
    );
    wp_safe_redirect($url . '#calsys-settings-dashboard-menu');
    exit;
}

function calsys_save_dashboard_menu() {
    calsys_require_staff();
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Only administrators can change dashboard menu settings.', 'community-calendar-study-rooms'), '', array('response' => 403));
    }
    check_admin_referer('calsys_save_dashboard_menu');

    $items = calsys_dashboard_menu_items();
    $order = isset($_POST['dashboard_menu_order']) && is_array($_POST['dashboard_menu_order'])
        ? wp_unslash($_POST['dashboard_menu_order'])
        : array();
    $visible = isset($_POST['dashboard_menu_visible']) && is_array($_POST['dashboard_menu_visible'])
        ? wp_unslash($_POST['dashboard_menu_visible'])
        : array();
    $clean_order = array();
    foreach ($order as $slug) {
        if (!is_string($slug) || !isset($items[$slug]) || in_array($slug, $clean_order, true)) {
            calsys_dashboard_menu_redirect('error');
        }
        $clean_order[] = $slug;
    }
    if (count($clean_order) !== count($items) || array_diff(array_keys($visible), array_keys($items))) {
        calsys_dashboard_menu_redirect('error');
    }
    foreach ($visible as $slug => $value) {
        if ($value !== '1') {
            calsys_dashboard_menu_redirect('error');
        }
    }
    $preferences = array(
        'order' => $clean_order,
        'hidden' => array_values(array_diff(array_keys($items), array_keys($visible))),
    );
    update_option('calsys_dashboard_menu', $preferences);
    if (get_option('calsys_dashboard_menu') !== $preferences) {
        error_log('CommonCalendar: unable to save dashboard menu settings.');
        calsys_dashboard_menu_redirect('error');
    }
    calsys_dashboard_menu_redirect('saved');
}
add_action('admin_post_calsys_save_dashboard_menu', 'calsys_save_dashboard_menu');

function calsys_dashboard_menu_settings_panel() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $items = calsys_dashboard_menu_items();
    $preferences = calsys_dashboard_menu_preferences();
    $notice = sanitize_key(wp_unslash($_GET['calsys_dashboard_menu_notice'] ?? ''));
    ?>
    <section class="calsys-settings-card" id="calsys-settings-dashboard-menu">
        <h2><?php esc_html_e('Dashboard menu', 'community-calendar-study-rooms'); ?></h2>
        <p><?php esc_html_e('Choose which CLS links appear in the dashboard menu and arrange their order. Settings always stays available. Hiding a link does not disable its module.', 'community-calendar-study-rooms'); ?></p>
        <?php if ($notice === 'saved') : ?>
            <p role="status"><?php esc_html_e('Dashboard menu settings saved.', 'community-calendar-study-rooms'); ?></p>
        <?php elseif ($notice === 'error') : ?>
            <p role="alert"><?php esc_html_e('Dashboard menu settings could not be saved. Please try again or contact the site administrator.', 'community-calendar-study-rooms'); ?></p>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('calsys_save_dashboard_menu'); ?>
            <input type="hidden" name="action" value="calsys_save_dashboard_menu">
            <ul class="calsys-dashboard-menu-list" id="calsys-dashboard-menu-list">
                <?php foreach ($preferences['order'] as $slug) : ?>
                    <li data-menu-slug="<?php echo esc_attr($slug); ?>">
                        <input type="hidden" name="dashboard_menu_order[]" value="<?php echo esc_attr($slug); ?>">
                        <label>
                            <input type="checkbox" name="dashboard_menu_visible[<?php echo esc_attr($slug); ?>]" value="1" <?php checked(!in_array($slug, $preferences['hidden'], true)); ?>>
                            <?php echo esc_html($items[$slug]); ?>
                        </label>
                        <span class="calsys-dashboard-menu-controls">
                            <button type="button" class="button" data-menu-move="up" aria-label="<?php echo esc_attr(sprintf(__('Move %s up', 'community-calendar-study-rooms'), $items[$slug])); ?>"><?php esc_html_e('Move up', 'community-calendar-study-rooms'); ?></button>
                            <button type="button" class="button" data-menu-move="down" aria-label="<?php echo esc_attr(sprintf(__('Move %s down', 'community-calendar-study-rooms'), $items[$slug])); ?>"><?php esc_html_e('Move down', 'community-calendar-study-rooms'); ?></button>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p><button type="submit" class="button button-primary"><?php esc_html_e('Save dashboard menu', 'community-calendar-study-rooms'); ?></button></p>
        </form>
    </section>
    <?php
}

/** Renders an optional opening-hours input using 12-hour time. */
function calsys_hours_input($name, $value, $label) {
    return '<input type="text" name="' . esc_attr($name) . '" value="' . esc_attr(calsys_hours_input_value($value)) .
        '" aria-label="' . esc_attr($label) . '" placeholder="9:00 AM" maxlength="8" ' .
        'pattern="(0?[1-9]|1[0-2]):[0-5][0-9] ?[aApP][mM]" data-calsys-hours-input>';
}

function calsys_holiday_hours_row($index, $holiday) {
    ?>
    <tr class="calsys-holiday-row">
        <td><input type="date" name="holiday_hours[<?php echo esc_attr($index); ?>][date]" value="<?php echo esc_attr($holiday['date']); ?>" aria-label="<?php esc_attr_e('Holiday date', 'community-calendar-study-rooms'); ?>" required></td>
        <td><label><input type="checkbox" name="holiday_hours[<?php echo esc_attr($index); ?>][annual]" value="1" <?php checked($holiday['annual']); ?>> <?php esc_html_e('Every year', 'community-calendar-study-rooms'); ?></label></td>
        <td><select name="holiday_hours[<?php echo esc_attr($index); ?>][mode]" aria-label="<?php esc_attr_e('Holiday availability', 'community-calendar-study-rooms'); ?>"><option value="closed" <?php selected($holiday['mode'], 'closed'); ?>><?php esc_html_e('Closed', 'community-calendar-study-rooms'); ?></option><option value="open" <?php selected($holiday['mode'], 'open'); ?>><?php esc_html_e('Custom hours', 'community-calendar-study-rooms'); ?></option></select></td>
        <td><?php echo calsys_hours_input('holiday_hours[' . $index . '][open]', $holiday['open'], __('Holiday opens', 'community-calendar-study-rooms')); ?> &ndash; <?php echo calsys_hours_input('holiday_hours[' . $index . '][close]', $holiday['close'], __('Holiday closes', 'community-calendar-study-rooms')); ?></td>
        <td><button class="button calsys-remove-holiday" type="button"><?php esc_html_e('Remove', 'community-calendar-study-rooms'); ?></button></td>
    </tr>
    <?php
}

function calsys_settings_save_button() {
    ?>
    <p class="submit">
        <button type="submit" class="button button-primary"><?php esc_html_e('Save settings', 'community-calendar-study-rooms'); ?></button>
    </p>
    <?php
}

function calsys_calendar_reset_settings_panel() {
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <section class="calsys-settings-card" id="calsys-settings-calendar-reset">
        <h2><?php esc_html_e('Reset calendars', 'community-calendar-study-rooms'); ?></h2>
        <p><?php esc_html_e('Back up the database first and avoid editing calendars during a reset. No cancellation emails are sent. MyISAM changes cannot be rolled back; a failed reset may leave some records removed.', 'community-calendar-study-rooms'); ?></p>
        <h3><?php esc_html_e('Events and rooms', 'community-calendar-study-rooms'); ?></h3>
        <p><?php esc_html_e('Permanently removes events, room bookings, series, registrations, waitlists, and related equipment reservations. Event links are removed from tasks. Staff entries and their linked room bookings are kept.', 'community-calendar-study-rooms'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('calsys_reset_calendars'); ?>
            <input type="hidden" name="action" value="calsys_reset_calendars">
            <input type="hidden" name="calendar_group" value="events_rooms">
            <p><label for="calsys-reset-events-confirm"><?php esc_html_e('Type RESET EVENTS AND ROOMS to confirm:', 'community-calendar-study-rooms'); ?></label>
                <input id="calsys-reset-events-confirm" name="confirmation" type="text" required autocomplete="off"></p>
            <p><button type="submit" class="button"><?php esc_html_e('Reset events and rooms', 'community-calendar-study-rooms'); ?></button></p>
        </form>
        <h3><?php esc_html_e('Staff calendar', 'community-calendar-study-rooms'); ?></h3>
        <p><?php esc_html_e('Permanently removes staff entries and their linked room and equipment reservations. Events and other room bookings are kept. Personal calendars, tasks, room definitions, and settings are kept by both resets.', 'community-calendar-study-rooms'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('calsys_reset_calendars'); ?>
            <input type="hidden" name="action" value="calsys_reset_calendars">
            <input type="hidden" name="calendar_group" value="staff">
            <p><label for="calsys-reset-staff-confirm"><?php esc_html_e('Type RESET STAFF to confirm:', 'community-calendar-study-rooms'); ?></label>
                <input id="calsys-reset-staff-confirm" name="confirmation" type="text" required autocomplete="off"></p>
            <p><button type="submit" class="button"><?php esc_html_e('Reset staff calendar', 'community-calendar-study-rooms'); ?></button></p>
        </form>
    </section>
    <?php
}

function calsys_reset_calendars() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to reset calendars.', 'community-calendar-study-rooms'), '', array('response' => 403));
    }
    check_admin_referer('calsys_reset_calendars');
    $group = isset($_POST['calendar_group']) && is_string($_POST['calendar_group'])
        ? wp_unslash($_POST['calendar_group']) : '';
    $confirmation = isset($_POST['confirmation']) && is_string($_POST['confirmation'])
        ? wp_unslash($_POST['confirmation']) : '';
    $confirmations = array('staff' => 'RESET STAFF', 'events_rooms' => 'RESET EVENTS AND ROOMS');
    if (!isset($confirmations[$group]) || $confirmation !== $confirmations[$group]) {
        calsys_admin_redirect('calsys-settings', 'calendar_reset_confirmation');
    }

    global $wpdb;
    $tables = $group === 'staff'
        ? array('staff_calendar', 'bookings', 'equipment_reservations', 'import_map')
        : array('events', 'series', 'registrations', 'waitlist', 'bookings', 'equipment_reservations', 'tasks', 'import_map');
    $transactional = true;
    foreach ($tables as $name) {
        $table = calsys_table($name);
        $status = $wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS WHERE Name = %s', $table), ARRAY_A);
        $engine = $status['Engine'] ?? '';
        if (!$status || !is_string($engine) || !in_array(strtolower($engine), array('innodb', 'myisam'), true)) {
            error_log('CommonCalendar: calendar reset cannot use database table: ' . $table . ' ' . $wpdb->last_error);
            calsys_admin_redirect('calsys-settings', 'calendar_reset_failed');
        }
        if (strcasecmp($engine, 'MyISAM') === 0) {
            $transactional = false;
        }
    }
    if (!calsys_import_lock()) {
        error_log('CommonCalendar: calendar reset blocked by an import or reset.');
        calsys_admin_redirect('calsys-settings', 'calendar_reset_failed');
    }
    $generation = wp_generate_uuid4();
    update_option('calsys_import_generation', $generation, false);
    if (get_option('calsys_import_generation') !== $generation) {
        error_log('CommonCalendar: could not invalidate active calendar imports.');
        calsys_import_unlock();
        calsys_admin_redirect('calsys-settings', 'calendar_reset_failed');
    }
    if ($transactional && ($wpdb->query('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE') === false ||
        $wpdb->query('START TRANSACTION') === false)) {
        error_log('CommonCalendar: could not start calendar reset: ' . $wpdb->last_error);
        calsys_import_unlock();
        calsys_admin_redirect('calsys-settings', 'calendar_reset_failed');
    }

    $bookings = calsys_table('bookings');
    $equipment = calsys_table('equipment_reservations');
    if ($group === 'staff') {
        $queries = array(
            "DELETE FROM $equipment WHERE source_type = 'staff' OR (source_type = 'room' AND source_id IN (SELECT id FROM $bookings WHERE source_type = 'staff'))",
            "DELETE FROM $bookings WHERE source_type = 'staff'",
            "DELETE FROM " . calsys_table('staff_calendar'),
            "DELETE FROM " . calsys_table('import_map') . " WHERE target_type = 'staff_calendar'",
        );
    } else {
        $queries = array(
            "DELETE FROM " . calsys_table('registrations'),
            "DELETE FROM " . calsys_table('waitlist'),
            "DELETE FROM $equipment WHERE source_type = 'event' OR (source_type = 'room' AND source_id IN (SELECT id FROM $bookings WHERE source_type <> 'staff'))",
            "DELETE FROM $bookings WHERE source_type <> 'staff'",
            "DELETE FROM " . calsys_table('events'),
            "DELETE FROM " . calsys_table('series'),
            "DELETE FROM " . calsys_table('import_map') . " WHERE target_type IN ('events', 'bookings')",
            "UPDATE " . calsys_table('tasks') . " SET event_ids = '[]'",
        );
    }
    foreach ($queries as $query) {
        if ($wpdb->query($query) === false) {
            $error = $wpdb->last_error;
            if ($transactional) {
                $wpdb->query('ROLLBACK');
            }
            error_log('CommonCalendar: calendar reset failed: ' . $error);
            calsys_import_unlock();
            calsys_admin_redirect('calsys-settings', $transactional ? 'calendar_reset_failed' : 'calendar_reset_partial');
        }
    }
    if ($transactional && $wpdb->query('COMMIT') === false) {
        $error = $wpdb->last_error;
        $wpdb->query('ROLLBACK');
        error_log('CommonCalendar: calendar reset commit failed: ' . $error);
        calsys_import_unlock();
        calsys_admin_redirect('calsys-settings', 'calendar_reset_failed');
    }
    calsys_import_unlock();
    calsys_admin_redirect('calsys-settings', $group === 'staff' ? 'calendar_reset_staff_done' : 'calendar_reset_events_done');
}
add_action('admin_post_calsys_reset_calendars', 'calsys_reset_calendars');

function calsys_admin_settings_page() {
    calsys_require_calendar_settings();
    calsys_admin_notice();
    $settings = calsys_get_settings();
    ?>
    <div class="wrap calsys-admin-page calsys-admin-settings">
        <h1><?php esc_html_e('Settings', 'community-calendar-study-rooms'); ?></h1>
        <p class="calsys-admin-intro"><?php esc_html_e('Expand a category below or use a section link to find its settings. Changes take effect when you save.', 'community-calendar-study-rooms'); ?></p>
        <nav class="calsys-settings-nav" aria-label="<?php esc_attr_e('Settings sections', 'community-calendar-study-rooms'); ?>">
            <a href="#calsys-settings-my-tasks"><?php esc_html_e('My tasks', 'community-calendar-study-rooms'); ?></a>
            <?php if (current_user_can('manage_options')) : ?>
                <a href="#calsys-settings-dashboard-menu"><?php esc_html_e('Dashboard menu', 'community-calendar-study-rooms'); ?></a>
                <a href="#calsys-settings-smm"><?php esc_html_e('Social media', 'community-calendar-study-rooms'); ?></a>
                <a href="#calsys-settings-communication"><?php esc_html_e('Communication', 'community-calendar-study-rooms'); ?></a>
                <a href="#calsys-settings-wiki"><?php esc_html_e('Wiki', 'community-calendar-study-rooms'); ?></a>
                <a href="#calsys-settings-careers"><?php esc_html_e('Careers', 'community-calendar-study-rooms'); ?></a>
                <a href="#calsys-settings-calendar-reset"><?php esc_html_e('Reset calendars', 'community-calendar-study-rooms'); ?></a>
                <a href="#calsys-settings-calendar-import"><?php esc_html_e('Import calendars', 'community-calendar-study-rooms'); ?></a>
                <?php if (calsys_site_export_allowed()) : ?>
                    <a href="#calsys-settings-site-export"><?php esc_html_e('Export site', 'community-calendar-study-rooms'); ?></a>
                <?php endif; ?>
            <?php endif; ?>
            <a href="#calsys-settings-event-emails"><?php esc_html_e('Event emails', 'community-calendar-study-rooms'); ?></a>
            <a href="#calsys-settings-calendars"><?php esc_html_e('Calendars', 'community-calendar-study-rooms'); ?></a>
            <a href="#calsys-settings-bookings"><?php esc_html_e('Bookings', 'community-calendar-study-rooms'); ?></a>
            <a href="#calsys-settings-registrations"><?php esc_html_e('Registrations', 'community-calendar-study-rooms'); ?></a>
            <a href="#calsys-settings-display"><?php esc_html_e('Display', 'community-calendar-study-rooms'); ?></a>
            <a href="#calsys-settings-notifications"><?php esc_html_e('Notifications', 'community-calendar-study-rooms'); ?></a>
            <a href="#calsys-settings-email-templates"><?php esc_html_e('Email templates', 'community-calendar-study-rooms'); ?></a>
            <a href="#calsys-settings-privacy"><?php esc_html_e('Privacy', 'community-calendar-study-rooms'); ?></a>
            <a href="#calsys-settings-shortcodes"><?php esc_html_e('Shortcodes', 'community-calendar-study-rooms'); ?></a>
            <a href="#calsys-settings-newsletter"><?php esc_html_e('Newsletter', 'community-calendar-study-rooms'); ?></a>
            <a href="#calsys-settings-rooms"><?php esc_html_e('Rooms', 'community-calendar-study-rooms'); ?></a>
            <a href="#calsys-settings-equipment"><?php esc_html_e('Equipment', 'community-calendar-study-rooms'); ?></a>
        </nav>
        <?php calsys_task_settings_panel(); ?>
        <?php calsys_dashboard_menu_settings_panel(); ?>
        <?php calsys_smm_settings_panel(); ?>
        <?php calsys_communication_settings_panel(); ?>
        <?php calsys_wiki_settings_panel(); ?>
        <?php calsys_careers_settings_panel(); ?>
        <?php calsys_calendar_reset_settings_panel(); ?>
        <?php calsys_calendar_import_settings_panel(); ?>
        <?php calsys_site_export_settings_panel(); ?>
        <form id="calsys-settings-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('calsys_save_settings'); ?>
            <input type="hidden" name="action" value="calsys_save_settings">

            <section class="calsys-settings-card" id="calsys-settings-event-emails">
            <h2><?php esc_html_e('Event confirmations and reminders', 'community-calendar-study-rooms'); ?></h2>
            <p><?php esc_html_e('Choose which emails event registrants can receive. These settings apply to all events.', 'community-calendar-study-rooms'); ?></p>
            <table class="form-table" role="presentation"><tbody>
                <tr><th scope="row"><?php esc_html_e('Instant registration confirmation', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="notifications[email_event_registrant]" type="checkbox" value="1" <?php checked($settings['notifications']['email_event_registrant']); ?>> <?php esc_html_e('Send a confirmation email immediately after registration', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('Each successful event registration receives a confirmation, including registrations for series and recurring events.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><?php esc_html_e('24-hour event reminder', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="notifications[email_event_reminders]" type="checkbox" value="1" <?php checked($settings['notifications']['email_event_reminders']); ?>> <?php esc_html_e('Enable reminder emails within 24 hours before events', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('Registrants must opt in on the registration form. When disabled, the opt-in is hidden and no reminders are sent, including for previous opt-ins. Delivery depends on WordPress scheduled tasks and your mail configuration; failures are logged and retried before the event.', 'community-calendar-study-rooms'); ?></p></td></tr>
            </tbody></table>
            <?php calsys_settings_save_button(); ?>
            </section>

            <section class="calsys-settings-card" id="calsys-settings-calendars">
            <h2><?php esc_html_e('Calendar colors', 'community-calendar-study-rooms'); ?></h2>
            <p><?php esc_html_e('Set entry colors for each event category and staff booking type below, and for each room in room settings.', 'community-calendar-study-rooms'); ?></p>

            <h2><?php esc_html_e('Calendar button colors', 'community-calendar-study-rooms'); ?></h2>
            <p><?php esc_html_e('Choose readable text and background colors for calendar action buttons, including Add, Edit, Apply filters, and Print.', 'community-calendar-study-rooms'); ?></p>
            <table class="form-table" role="presentation">
                <tbody>
                <?php
                $button_labels = array(
                    'button_text' => __('Button text', 'community-calendar-study-rooms'),
                    'button_background' => __('Button background', 'community-calendar-study-rooms'),
                );
                foreach ($button_labels as $key => $label) :
                    ?>
                    <tr>
                        <th scope="row"><label for="calsys-color-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
                        <td><input id="calsys-color-<?php echo esc_attr($key); ?>" class="calsys-color-picker" name="calendar_colors[<?php echo esc_attr($key); ?>]" type="text" value="<?php echo esc_attr($settings['calendar_colors'][$key]); ?>" data-default-color="<?php echo esc_attr(calsys_default_settings()['calendar_colors'][$key]); ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <h2><?php esc_html_e('Calendar and form colors', 'community-calendar-study-rooms'); ?></h2>
            <p><?php esc_html_e('Leave a color blank to use the usual default. Calendar-specific link colors override the shared calendar link color; leave them blank to use the shared color. Entry colors may be lightened or darkened for readable text. Choose other text and background colors with enough contrast to read.', 'community-calendar-study-rooms'); ?></p>
            <table class="form-table" role="presentation">
                <tbody>
                <?php
                $surface_labels = array(
                    'calendar_text' => __('Calendar text', 'community-calendar-study-rooms'),
                    'calendar_background' => __('Calendar background', 'community-calendar-study-rooms'),
                    'calendar_link' => __('Shared calendar links', 'community-calendar-study-rooms'),
                    'calendar_link_events' => __('Event calendar links', 'community-calendar-study-rooms'),
                    'calendar_link_rooms' => __('Room calendar links', 'community-calendar-study-rooms'),
                    'calendar_link_staff' => __('Staff calendar links', 'community-calendar-study-rooms'),
                    'form_text' => __('Form text', 'community-calendar-study-rooms'),
                    'form_background' => __('Form background', 'community-calendar-study-rooms'),
                    'form_border' => __('Form field borders', 'community-calendar-study-rooms'),
                    'form_button_text' => __('Form button text', 'community-calendar-study-rooms'),
                    'form_button_background' => __('Form button background', 'community-calendar-study-rooms'),
                );
                foreach ($surface_labels as $key => $label) :
                    ?>
                    <tr>
                        <th scope="row"><label for="calsys-color-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
                        <td><input id="calsys-color-<?php echo esc_attr($key); ?>" class="calsys-color-picker" name="calendar_colors[<?php echo esc_attr($key); ?>]" type="text" value="<?php echo esc_attr($settings['calendar_colors'][$key]); ?>" placeholder="<?php esc_attr_e('Default', 'community-calendar-study-rooms'); ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <h2><?php esc_html_e('Staff booking types', 'community-calendar-study-rooms'); ?></h2>
            <p><?php esc_html_e('Add or rename categories such as meetings, sick time, comp time, and time off. Choose whether each color applies to the entry background or text. The other color is chosen automatically for contrast.', 'community-calendar-study-rooms'); ?></p>
            <table class="widefat striped calsys-types-table">
                <thead><tr><th><?php esc_html_e('Type', 'community-calendar-study-rooms'); ?></th><th><?php esc_html_e('Calendar color', 'community-calendar-study-rooms'); ?></th><th><?php esc_html_e('Apply color to', 'community-calendar-study-rooms'); ?></th><th><?php esc_html_e('Identifier', 'community-calendar-study-rooms'); ?></th><th></th></tr></thead>
                <tbody id="calsys-staff-types">
                <?php $index = 0; foreach ($settings['staff_types'] as $key => $type) : ?>
                    <tr class="calsys-type-row">
                        <td>
                            <input type="hidden" name="staff_types[<?php echo esc_attr($index); ?>][key]" value="<?php echo esc_attr($key); ?>">
                            <input class="regular-text" name="staff_types[<?php echo esc_attr($index); ?>][label]" type="text" maxlength="60" required value="<?php echo esc_attr($type['label']); ?>" aria-label="<?php esc_attr_e('Booking type name', 'community-calendar-study-rooms'); ?>">
                        </td>
                        <td><input class="calsys-color-picker" name="staff_types[<?php echo esc_attr($index); ?>][color]" type="text" value="<?php echo esc_attr($type['color']); ?>" data-default-color="#59458d" aria-label="<?php esc_attr_e('Booking type color', 'community-calendar-study-rooms'); ?>"></td>
                        <td><select name="staff_types[<?php echo esc_attr($index); ?>][color_mode]" aria-label="<?php esc_attr_e('Apply booking type color to', 'community-calendar-study-rooms'); ?>">
                            <option value="background" <?php selected($type['color_mode'], 'background'); ?>><?php esc_html_e('Background', 'community-calendar-study-rooms'); ?></option>
                            <option value="text" <?php selected($type['color_mode'], 'text'); ?>><?php esc_html_e('Text', 'community-calendar-study-rooms'); ?></option>
                        </select></td>
                        <td><code><?php echo esc_html($key); ?></code></td>
                        <td><button class="button calsys-remove-type" type="button"><?php esc_html_e('Remove', 'community-calendar-study-rooms'); ?></button></td>
                    </tr>
                    <?php $index++; endforeach; ?>
                </tbody>
            </table>
            <p><button class="button" id="calsys-add-type" type="button"><?php esc_html_e('Add booking type', 'community-calendar-study-rooms'); ?></button></p>
            <p class="description"><?php esc_html_e('A type already used by a staff calendar entry cannot be removed. Its existing entries keep their category.', 'community-calendar-study-rooms'); ?></p>
            <p><label for="calsys-event-staff-type"><?php esc_html_e('Staff type for event copies', 'community-calendar-study-rooms'); ?></label><br>
                <select id="calsys-event-staff-type" name="event_staff_type">
                    <?php foreach ($settings['staff_types'] as $key => $type) : ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($settings['event_staff_type'], $key); ?>><?php echo esc_html($type['label']); ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="description"><?php esc_html_e('Used when adding an event to the staff calendar, including events created from the room form. Save new booking types before choosing them here.', 'community-calendar-study-rooms'); ?></span>
            </p>
            <?php calsys_settings_save_button(); ?>
            </section>

            <section class="calsys-settings-card">
            <h2><?php esc_html_e('Event categories', 'community-calendar-study-rooms'); ?></h2>
            <p><?php esc_html_e('Choose categories and whether their colors apply to the background or text. The other color is chosen for contrast. Public calendars and the dashboard event calendar use category colors; other staff views use room colors for events when available. Hide a category from the public filter without hiding its events when no category filter is selected. Removing a category hides its events from calendars but keeps them in Manage events. Add the category again with the same name to restore them. Keep at least one category.', 'community-calendar-study-rooms'); ?></p>
            <table class="widefat striped calsys-categories-table">
                <thead><tr><th><?php esc_html_e('Category name', 'community-calendar-study-rooms'); ?></th><th><?php esc_html_e('Color', 'community-calendar-study-rooms'); ?></th><th><?php esc_html_e('Apply color to', 'community-calendar-study-rooms'); ?></th><th><?php esc_html_e('Hide from public filter', 'community-calendar-study-rooms'); ?></th><th><?php esc_html_e('Identifier', 'community-calendar-study-rooms'); ?></th><th></th></tr></thead>
                <tbody id="calsys-event-categories">
                <?php $category_index = 0; foreach ($settings['event_categories'] as $key => $category_data) : 
                    $label = is_array($category_data) ? ($category_data['label'] ?? '') : $category_data;
                    $color = is_array($category_data) ? ($category_data['color'] ?? '#1d5f8a') : '#1d5f8a';
                    $mode = is_array($category_data) ? ($category_data['color_mode'] ?? 'background') : 'background';
                    ?>
                    <tr class="calsys-category-row">
                        <td>
                            <input type="hidden" name="event_categories[<?php echo esc_attr($category_index); ?>][key]" value="<?php echo esc_attr($key); ?>">
                            <input class="regular-text" name="event_categories[<?php echo esc_attr($category_index); ?>][label]" type="text" maxlength="60" required value="<?php echo esc_attr($label); ?>" aria-label="<?php esc_attr_e('Event category name', 'community-calendar-study-rooms'); ?>">
                        </td>
                        <td>
                            <input class="calsys-color-picker" name="event_categories[<?php echo esc_attr($category_index); ?>][color]" type="text" data-hex="true" value="<?php echo esc_attr($color); ?>" aria-label="<?php esc_attr_e('Category color', 'community-calendar-study-rooms'); ?>">
                        </td>
                        <td><select name="event_categories[<?php echo esc_attr($category_index); ?>][color_mode]" aria-label="<?php esc_attr_e('Apply category color to', 'community-calendar-study-rooms'); ?>">
                            <option value="background" <?php selected($mode, 'background'); ?>><?php esc_html_e('Background', 'community-calendar-study-rooms'); ?></option>
                            <option value="text" <?php selected($mode, 'text'); ?>><?php esc_html_e('Text', 'community-calendar-study-rooms'); ?></option>
                        </select></td>
                        <td><input type="checkbox" name="event_categories[<?php echo esc_attr($category_index); ?>][hide_public_filter]" value="1" <?php checked(is_array($category_data) && !empty($category_data['hide_public_filter'])); ?> aria-label="<?php echo esc_attr(sprintf(__('Hide %s from public filter', 'community-calendar-study-rooms'), $label)); ?>"></td>
                        <td><code><?php echo esc_html($key); ?></code></td>
                        <td><button class="button calsys-remove-category" type="button"><?php esc_html_e('Remove', 'community-calendar-study-rooms'); ?></button></td>
                    </tr>
                <?php $category_index++; endforeach; ?>
                </tbody>
            </table>
            <p><button class="button" id="calsys-add-category" type="button"><?php esc_html_e('Add event category', 'community-calendar-study-rooms'); ?></button></p>
            <?php calsys_settings_save_button(); ?>
            </section>

            <section class="calsys-settings-card" id="calsys-settings-bookings">
            <h2><?php esc_html_e('Room booking rules', 'community-calendar-study-rooms'); ?></h2>
            <p><?php esc_html_e('These limits apply to public room requests. Staff may book outside opening hours, but will see a warning.', 'community-calendar-study-rooms'); ?></p>
            <table class="form-table" role="presentation"><tbody>
                <tr><th scope="row"><label for="calsys-max-advance"><?php esc_html_e('Booking window', 'community-calendar-study-rooms'); ?></label></th>
                    <td><input id="calsys-max-advance" name="booking_rules[max_advance_days]" type="number" min="0" max="730" value="<?php echo esc_attr($settings['booking_rules']['max_advance_days']); ?>"> <?php esc_html_e('days ahead (0 = no limit)', 'community-calendar-study-rooms'); ?></td></tr>
                <tr><th scope="row"><label for="calsys-max-advance-months"><?php esc_html_e('Maximum advance booking (public only)', 'community-calendar-study-rooms'); ?></label></th>
                    <td><select id="calsys-max-advance-months" name="booking_rules[max_advance_months]">
                        <?php foreach (array(0 => __('Unlimited', 'community-calendar-study-rooms'), 1 => __('1 month', 'community-calendar-study-rooms'), 2 => __('2 months', 'community-calendar-study-rooms'), 3 => __('3 months', 'community-calendar-study-rooms'), 4 => __('4 months', 'community-calendar-study-rooms'), 5 => __('5 months', 'community-calendar-study-rooms')) as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($settings['booking_rules']['max_advance_months'], $value); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select><p class="description"><?php esc_html_e('From the start of the current month. Example: if set to 2 months and today is Nov 17, users can book through end of Dec.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-min-notice"><?php esc_html_e('Minimum notice', 'community-calendar-study-rooms'); ?></label></th>
                    <td><input id="calsys-min-notice" name="booking_rules[min_notice_hours]" type="number" min="0" max="8760" value="<?php echo esc_attr($settings['booking_rules']['min_notice_hours']); ?>"> <?php esc_html_e('hours before a booking (0 = no limit)', 'community-calendar-study-rooms'); ?></td></tr>
                <tr><th scope="row"><label for="calsys-max-duration"><?php esc_html_e('Maximum booking duration', 'community-calendar-study-rooms'); ?></label></th>
                    <td><input id="calsys-max-duration" name="booking_rules[max_duration_minutes]" type="number" min="0" max="1440" step="1" value="<?php echo esc_attr($settings['booking_rules']['max_duration_minutes']); ?>"> <?php esc_html_e('minutes per public booking (0 = no limit)', 'community-calendar-study-rooms'); ?></td></tr>
                <tr><th scope="row"><label for="calsys-time-increment"><?php esc_html_e('Time increments', 'community-calendar-study-rooms'); ?></label></th>
                    <td><select id="calsys-time-increment" name="booking_rules[time_increment]">
                        <?php foreach (array(0 => __('Any time', 'community-calendar-study-rooms'), 5 => __('5 minutes', 'community-calendar-study-rooms'), 10 => __('10 minutes', 'community-calendar-study-rooms'), 15 => __('15 minutes', 'community-calendar-study-rooms'), 20 => __('20 minutes', 'community-calendar-study-rooms'), 30 => __('30 minutes', 'community-calendar-study-rooms'), 60 => __('1 hour', 'community-calendar-study-rooms')) as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($settings['booking_rules']['time_increment'], $value); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select><p class="description"><?php esc_html_e('Both start and end times must align to this increment.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><?php esc_html_e('Request approval', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="room_approval_required" type="checkbox" value="1" <?php checked($settings['room_approval_required']); ?>> <?php esc_html_e('Require staff approval for public room requests', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('When unchecked, valid public room requests are confirmed immediately.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><?php esc_html_e('Room equipment', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="room_equipment_enabled" type="checkbox" value="1" <?php checked($settings['room_equipment_enabled']); ?>> <?php esc_html_e('Allow equipment requests on public and staff room booking forms', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('Existing room equipment reservations are kept. Event editors are not affected.', 'community-calendar-study-rooms'); ?></p></td></tr>
            </tbody></table>
            <h3><?php esc_html_e('Weekly opening hours', 'community-calendar-study-rooms'); ?></h3>
            <p class="description"><?php esc_html_e('Choose Open and enter both times using AM or PM, such as 9:00 AM. Choose Unrestricted or Closed for days without specific hours. Public room requests must fit within these hours.', 'community-calendar-study-rooms'); ?></p>
            <table class="widefat striped" id="calsys-weekly-hours">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Day', 'community-calendar-study-rooms'); ?></th>
                        <th><?php esc_html_e('Availability', 'community-calendar-study-rooms'); ?></th>
                        <th><?php esc_html_e('Opening and closing times', 'community-calendar-study-rooms'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (array(__('Sunday', 'community-calendar-study-rooms'), __('Monday', 'community-calendar-study-rooms'), __('Tuesday', 'community-calendar-study-rooms'), __('Wednesday', 'community-calendar-study-rooms'), __('Thursday', 'community-calendar-study-rooms'), __('Friday', 'community-calendar-study-rooms'), __('Saturday', 'community-calendar-study-rooms')) as $day => $day_label) : $hours = $settings['booking_rules']['weekly_hours'][$day]; ?>
                <tr><th scope="row"><?php echo esc_html($day_label); ?></th><td><select name="weekly_hours[<?php echo esc_attr($day); ?>][mode]" aria-label="<?php echo esc_attr(sprintf(__('%s availability', 'community-calendar-study-rooms'), $day_label)); ?>">
                    <option value="unrestricted" <?php selected($hours['mode'], 'unrestricted'); ?>><?php esc_html_e('Unrestricted', 'community-calendar-study-rooms'); ?></option>
                    <option value="open" <?php selected($hours['mode'], 'open'); ?>><?php esc_html_e('Open', 'community-calendar-study-rooms'); ?></option>
                    <option value="closed" <?php selected($hours['mode'], 'closed'); ?>><?php esc_html_e('Closed', 'community-calendar-study-rooms'); ?></option>
                </select></td><td><?php echo calsys_hours_input('weekly_hours[' . $day . '][open]', $hours['open'], sprintf(__('%s opens', 'community-calendar-study-rooms'), $day_label)); ?> &ndash; <?php echo calsys_hours_input('weekly_hours[' . $day . '][close]', $hours['close'], sprintf(__('%s closes', 'community-calendar-study-rooms'), $day_label)); ?></td></tr>
                <?php endforeach; ?>
            </tbody></table>
            <h3><?php esc_html_e('Holiday and special hours', 'community-calendar-study-rooms'); ?></h3>
            <p class="description"><?php esc_html_e('Special dates override weekly hours. A specific date takes precedence over a yearly exception. Overnight hours are not supported.', 'community-calendar-study-rooms'); ?></p>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Date', 'community-calendar-study-rooms'); ?></th>
                        <th><?php esc_html_e('Repeat', 'community-calendar-study-rooms'); ?></th>
                        <th><?php esc_html_e('Availability', 'community-calendar-study-rooms'); ?></th>
                        <th><?php esc_html_e('Opening and closing times', 'community-calendar-study-rooms'); ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="calsys-holiday-hours"><?php foreach ($settings['booking_rules']['holiday_hours'] as $index => $holiday) { calsys_holiday_hours_row($index, $holiday); } ?></tbody>
            </table>
            <p><button type="button" class="button" id="calsys-add-holiday"><?php esc_html_e('Add holiday or special date', 'community-calendar-study-rooms'); ?></button></p>
            <input type="hidden" name="room_schedule_present" value="1">
            <?php calsys_settings_save_button(); ?>
            </section>

            <section class="calsys-settings-card" id="calsys-settings-registrations">
            <h2><?php esc_html_e('Event registration', 'community-calendar-study-rooms'); ?></h2>
            <table class="form-table" role="presentation"><tbody>
                <tr><th scope="row"><?php esc_html_e('Registration', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="event_registration[enabled]" type="checkbox" value="1" <?php checked($settings['event_registration']['enabled']); ?>> <?php esc_html_e('Allow public event registrations', 'community-calendar-study-rooms'); ?></label></td></tr>
                <tr><th scope="row"><?php esc_html_e('New events', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="event_registration[enabled_by_default]" type="checkbox" value="1" <?php checked($settings['event_registration']['enabled_by_default']); ?>> <?php esc_html_e('Enable registration by default when creating an event', 'community-calendar-study-rooms'); ?></label></td></tr>
                <tr><th scope="row"><label for="calsys-max-event-capacity"><?php esc_html_e('Maximum attendees', 'community-calendar-study-rooms'); ?></label></th>
                    <td><input id="calsys-max-event-capacity" name="event_registration[max_capacity]" type="number" min="0" max="10000" value="<?php echo esc_attr($settings['event_registration']['max_capacity']); ?>"> <?php esc_html_e('per event (0 = no global limit)', 'community-calendar-study-rooms'); ?>
                        <p class="description"><?php esc_html_e('This works alongside an event-specific capacity. The lower limit is used.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-registration-cutoff"><?php esc_html_e('Registration cutoff', 'community-calendar-study-rooms'); ?></label></th>
                    <td><input id="calsys-registration-cutoff" name="event_registration[cutoff_minutes]" type="number" min="0" max="525600" value="<?php echo esc_attr($settings['event_registration']['cutoff_minutes']); ?>"> <?php esc_html_e('minutes before event starts (0 = until it starts)', 'community-calendar-study-rooms'); ?></td></tr>
                <tr><th scope="row"><label for="calsys-registration-intro"><?php esc_html_e('Form instructions', 'community-calendar-study-rooms'); ?></label></th>
                    <td><textarea id="calsys-registration-intro" name="event_registration[form_intro]" rows="3" maxlength="1000" class="large-text"><?php echo esc_textarea($settings['event_registration']['form_intro']); ?></textarea><p class="description"><?php esc_html_e('Optional text shown above registration fields for every event.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <?php foreach (array(
                    'name_label' => array(__('Name field label', 'community-calendar-study-rooms'), 100),
                    'email_label' => array(__('Email field label', 'community-calendar-study-rooms'), 100),
                    'submit_label' => array(__('Submit button text', 'community-calendar-study-rooms'), 60),
                    'privacy_notice' => array(__('Privacy notice', 'community-calendar-study-rooms'), 500),
                    'confirmation_message' => array(__('Success message', 'community-calendar-study-rooms'), 500),
                    'reminder_label' => array(__('Reminder opt-in label', 'community-calendar-study-rooms'), 200),
                    'closed_message' => array(__('Registration-closed message', 'community-calendar-study-rooms'), 300),
                    'full_message' => array(__('Registration-full message', 'community-calendar-study-rooms'), 300),
                    'disabled_message' => array(__('Registration-unavailable message', 'community-calendar-study-rooms'), 300),
                ) as $registration_key => $registration_field) : ?>
                    <tr><th scope="row"><label for="calsys-<?php echo esc_attr($registration_key); ?>"><?php echo esc_html($registration_field[0]); ?></label></th>
                        <td><input id="calsys-<?php echo esc_attr($registration_key); ?>" class="large-text" name="event_registration[<?php echo esc_attr($registration_key); ?>]" type="text" maxlength="<?php echo esc_attr($registration_field[1]); ?>" value="<?php echo esc_attr($settings['event_registration'][$registration_key] ?? ''); ?>"></td></tr>
                <?php endforeach; ?>
                <tr><th scope="row"><?php esc_html_e('Optional form content', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="event_registration[show_privacy_notice]" type="checkbox" value="1" <?php checked($settings['event_registration']['show_privacy_notice']); ?>> <?php esc_html_e('Show the privacy notice on registration forms', 'community-calendar-study-rooms'); ?></label></td></tr>
            </tbody></table>
            <h3><?php esc_html_e('Default custom fields for new events', 'community-calendar-study-rooms'); ?></h3>
            <p class="description"><?php esc_html_e('These fields are copied into new event forms. You can customize the fields for each event afterward. Existing events are not changed.', 'community-calendar-study-rooms'); ?></p>
            <?php echo calsys_registration_fields_editor(
                $settings['event_registration']['default_fields'],
                'event_registration[default_fields]',
                'event_registration[default_fields_present]'
            ); ?>
            <?php calsys_settings_save_button(); ?>
            </section>

            <section class="calsys-settings-card" id="calsys-settings-room-requests">
            <h2><?php esc_html_e('Room requests', 'community-calendar-study-rooms'); ?></h2>
            <table class="form-table" role="presentation"><tbody>
                <tr><th scope="row"><label for="calsys-room-request-message"><?php esc_html_e('Submission message', 'community-calendar-study-rooms'); ?></label></th>
                    <td><textarea id="calsys-room-request-message" name="room_requests[submitted_message]" rows="3" maxlength="500" class="large-text"><?php echo esc_textarea($settings['room_requests']['submitted_message']); ?></textarea><p class="description"><?php esc_html_e('Message shown to users after they submit a room request.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-room-already-booked-message"><?php esc_html_e('Room already booked message', 'community-calendar-study-rooms'); ?></label></th>
                    <td><textarea id="calsys-room-already-booked-message" name="room_requests[already_booked_message]" rows="3" maxlength="500" class="large-text"><?php echo esc_textarea($settings['room_requests']['already_booked_message']); ?></textarea><p class="description"><?php esc_html_e('Popup message shown when a room is already booked for the requested time (confirmed bookings only). Requests overlapping with other pending requests are still allowed.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-room-advance-booking-message"><?php esc_html_e('Advance booking limit message', 'community-calendar-study-rooms'); ?></label></th>
                    <td><textarea id="calsys-room-advance-booking-message" name="room_requests[advance_booking_message]" rows="4" maxlength="500" class="large-text"><?php echo esc_textarea($settings['room_requests']['advance_booking_message']); ?></textarea><p class="description"><?php esc_html_e('Informational popup shown when a user clicks Request and the advance booking limit is set. Explain the limitation and provide contact information for exceptions.', 'community-calendar-study-rooms'); ?></p></td></tr>
                                    <?php calsys_room_button_fields($settings['room_button']); ?>
            </tbody></table>
                                <p class="description"><?php esc_html_e('Button options apply to the Request Room button, including the [calendar_room_request] shortcode. Blank options use a maroon button with white bold text, full width, and your website font.', 'community-calendar-study-rooms'); ?></p>
            <?php calsys_settings_save_button(); ?>
            </section>

            <section class="calsys-settings-card" id="calsys-settings-display">
            <h2><?php esc_html_e('Calendar display', 'community-calendar-study-rooms'); ?></h2>
            <table class="form-table" role="presentation"><tbody>
                <?php foreach (array(
                    'event_time_step' => __('Event time choices', 'community-calendar-study-rooms'),
                    'room_time_step' => __('Room time choices', 'community-calendar-study-rooms'),
                    'staff_time_step' => __('Staff and personal time choices', 'community-calendar-study-rooms'),
                ) as $key => $label) : ?>
                    <tr><th scope="row"><label for="calsys-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
                        <td><select id="calsys-<?php echo esc_attr($key); ?>" name="calendar_display[<?php echo esc_attr($key); ?>]">
                            <?php foreach (calsys_calendar_time_steps() as $minutes) : ?>
                                <option value="<?php echo esc_attr($minutes); ?>" <?php selected($settings['calendar_display'][$key], $minutes); ?>><?php echo esc_html(sprintf(_n('%d minute', '%d minutes', $minutes, 'community-calendar-study-rooms'), $minutes)); ?></option>
                            <?php endforeach; ?>
                        </select></td></tr>
                <?php endforeach; ?>
                <tr><td colspan="2"><p class="description"><?php esc_html_e('Controls the time choices in entry forms. Events created in the room form use room choices. Public room requests must also follow the separate room booking time increment rule.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-combined-title"><?php esc_html_e('Combined calendar title', 'community-calendar-study-rooms'); ?></label></th>
                    <td><input id="calsys-combined-title" class="regular-text" name="calendar_display[combined_title]" type="text" maxlength="200" value="<?php echo esc_attr($settings['calendar_display']['combined_title']); ?>">
                        <p class="description"><?php esc_html_e('Changes the heading on the combined events and room bookings calendar. Leave blank to use the default heading.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-week-start"><?php esc_html_e('Week starts on', 'community-calendar-study-rooms'); ?></label></th>
                    <td><select id="calsys-week-start" name="calendar_display[week_start_day]">
                        <option value="site" <?php selected($settings['calendar_display']['week_start_day'], 'site'); ?>><?php esc_html_e('WordPress site setting', 'community-calendar-study-rooms'); ?></option>
                        <?php foreach (array(__('Sunday', 'community-calendar-study-rooms'), __('Monday', 'community-calendar-study-rooms'), __('Tuesday', 'community-calendar-study-rooms'), __('Wednesday', 'community-calendar-study-rooms'), __('Thursday', 'community-calendar-study-rooms'), __('Friday', 'community-calendar-study-rooms'), __('Saturday', 'community-calendar-study-rooms')) as $day => $label) : ?>
                            <option value="<?php echo esc_attr($day); ?>" <?php selected($settings['calendar_display']['week_start_day'], $day); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select></td></tr>
                <tr><th scope="row"><?php esc_html_e('Sundays', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="calendar_display[hide_sundays]" type="checkbox" value="1" <?php checked($settings['calendar_display']['hide_sundays']); ?>> <?php esc_html_e('Hide Sundays on calendars', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('Sunday entries remain saved but are not shown in calendar views.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-public-program-category"><?php esc_html_e('Non-library program category', 'community-calendar-study-rooms'); ?></label></th>
                    <td><select id="calsys-public-program-category" name="calendar_display[public_program_category]">
                        <?php foreach ($settings['event_categories'] as $key => $category) : ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($settings['calendar_display']['public_program_category'], $key); ?>><?php echo esc_html(is_array($category) ? $category['label'] : $category); ?></option>
                        <?php endforeach; ?>
                    </select><p class="description"><?php esc_html_e('Used for public non-library programs created from room bookings. Save new event categories before selecting one here.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-initial-month"><?php esc_html_e('Initial calendar month', 'community-calendar-study-rooms'); ?></label></th>
                    <td><select id="calsys-initial-month" name="calendar_display[initial_month]">
                        <option value="current" <?php selected($settings['calendar_display']['initial_month'], 'current'); ?>><?php esc_html_e('Current month', 'community-calendar-study-rooms'); ?></option>
                        <option value="next" <?php selected($settings['calendar_display']['initial_month'], 'next'); ?>><?php esc_html_e('Next month', 'community-calendar-study-rooms'); ?></option>
                    </select></td></tr>
                <tr><th scope="row"><label for="calsys-listing-font"><?php esc_html_e('Calendar listing font', 'community-calendar-study-rooms'); ?></label></th>
                    <td><select id="calsys-listing-font" name="calendar_display[listing_font]">
                        <?php foreach (calsys_calendar_listing_fonts() as $font_key => $font) : ?>
                            <option value="<?php echo esc_attr($font_key); ?>" <?php selected($settings['calendar_display']['listing_font'], $font_key); ?>><?php echo esc_html($font[0]); ?></option>
                        <?php endforeach; ?>
                    </select><p class="description"><?php esc_html_e('Changes the font for entry titles, times, categories, and details inside the calendars. Available fonts depend on the visitor’s device.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-text-size"><?php esc_html_e('Calendar and settings text size', 'community-calendar-study-rooms'); ?></label></th>
                    <td><select id="calsys-text-size" name="calendar_display[text_size]">
                        <?php foreach (range(10, 20) as $size) : ?>
                            <option value="<?php echo esc_attr($size); ?>" <?php selected($settings['calendar_display']['text_size'], $size); ?>><?php echo esc_html(sprintf(__('%d px', 'community-calendar-study-rooms'), $size)); ?></option>
                        <?php endforeach; ?>
                    </select><p class="description"><?php esc_html_e('Changes the text size in calendars, calendar forms, and CLM settings. The default is 14 px.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-time-text-size"><?php esc_html_e('Calendar entry time text size', 'community-calendar-study-rooms'); ?></label></th>
                    <td><select id="calsys-time-text-size" name="calendar_display[time_text_size]">
                        <option value="inherit" <?php selected($settings['calendar_display']['time_text_size'], 'inherit'); ?>><?php esc_html_e('Use calendar text size', 'community-calendar-study-rooms'); ?></option>
                        <?php foreach (range(10, 20) as $size) : ?>
                            <option value="<?php echo esc_attr($size); ?>" <?php selected($settings['calendar_display']['time_text_size'], $size); ?>><?php echo esc_html(sprintf(__('%d px', 'community-calendar-study-rooms'), $size)); ?></option>
                        <?php endforeach; ?>
                    </select><p class="description"><?php esc_html_e('Changes the size of the time shown on calendar entries without changing their titles.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-month-text-size"><?php esc_html_e('Public calendar month text size', 'community-calendar-study-rooms'); ?></label></th>
                    <td><select id="calsys-month-text-size" name="calendar_display[month_text_size]">
                        <option value="default" <?php selected($settings['calendar_display']['month_text_size'], 'default'); ?>><?php esc_html_e('Default', 'community-calendar-study-rooms'); ?></option>
                        <?php foreach (range(10, 48) as $size) : ?>
                            <option value="<?php echo esc_attr($size); ?>" <?php selected($settings['calendar_display']['month_text_size'], $size); ?>><?php echo esc_html(sprintf(__('%d px', 'community-calendar-study-rooms'), $size)); ?></option>
                        <?php endforeach; ?>
                    </select><p class="description"><?php esc_html_e('Changes the month and year heading in public calendar month view.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><?php esc_html_e('Public event details', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="calendar_display[show_category_labels]" type="checkbox" value="1" <?php checked($settings['calendar_display']['show_category_labels']); ?>> <?php esc_html_e('Show event category labels', 'community-calendar-study-rooms'); ?></label></td></tr>
                <tr><th scope="row"><?php esc_html_e('Event calendar entries', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="calendar_display[show_event_entry_categories]" type="checkbox" value="1" <?php checked($settings['calendar_display']['show_event_entry_categories']); ?>> <?php esc_html_e('Show event categories on calendar entries', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('Off by default. This does not change public event details.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><?php esc_html_e('Staff entry details', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="calendar_display[show_staff_entry_types]" type="checkbox" value="1" <?php checked($settings['calendar_display']['show_staff_entry_types']); ?>> <?php esc_html_e('Show staff entry types on the calendar', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('Entry types remain visible in the details popup when hidden on the calendar. Off by default.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><?php esc_html_e('Calendar background', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="calendar_display[white_background]" type="checkbox" value="1" <?php checked($settings['calendar_display']['white_background']); ?>> <?php esc_html_e('Use a white calendar background', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('Makes the calendar grid and background white, overriding the calendar background color. Entry colors are unchanged.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><?php esc_html_e('Calendar entry shape', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="calendar_display[rounded_entries]" type="checkbox" value="1" <?php checked($settings['calendar_display']['rounded_entries']); ?>> <?php esc_html_e('Round calendar entry corners', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('When unchecked, entries have rectangular corners.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><?php esc_html_e('Calendar filters', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="calendar_display[show_filter_heading]" type="checkbox" value="1" <?php checked($settings['calendar_display']['show_filter_heading']); ?>> <?php esc_html_e('Show the “Filter by category” heading', 'community-calendar-study-rooms'); ?></label></td></tr>
            </tbody></table>
            <?php calsys_settings_save_button(); ?>
            </section>

            <section class="calsys-settings-card" id="calsys-settings-notifications">
            <h2><?php esc_html_e('Email notifications', 'community-calendar-study-rooms'); ?></h2>
            <table class="form-table" role="presentation"><tbody>
                <tr><th scope="row"><label for="calsys-staff-email"><?php esc_html_e('Staff notification address', 'community-calendar-study-rooms'); ?></label></th>
                    <td><input id="calsys-staff-email" class="regular-text" name="notifications[staff_email]" type="email" required value="<?php echo esc_attr($settings['notifications']['staff_email']); ?>"></td></tr>
                <tr><th scope="row"><label for="calsys-room-request-recipients"><?php esc_html_e('Room request notification addresses', 'community-calendar-study-rooms'); ?></label></th>
                    <td><textarea id="calsys-room-request-recipients" class="large-text" name="notifications[room_request_recipients]" rows="3" maxlength="2000"><?php echo esc_textarea(is_array($settings['notifications']['room_request_recipients']) ? implode("\n", $settings['notifications']['room_request_recipients']) : ''); ?></textarea>
                        <p class="description"><?php esc_html_e('Enter up to 10 addresses, one per line or separated by commas. Room request alerts go only to these addresses; leave blank to use the staff notification address above. Event registration alerts and the test email still use the staff notification address.', 'community-calendar-study-rooms'); ?></p>
                        <?php if ($settings['notifications']['room_request_recipients'] === false) : ?>
                            <p><?php esc_html_e('The saved room request addresses are invalid. Enter valid addresses and save these settings to restore room request alerts.', 'community-calendar-study-rooms'); ?></p>
                        <?php endif; ?></td></tr>
                <tr><th scope="row"><label for="calsys-equipment-recipients"><?php esc_html_e('Equipment request notifications', 'community-calendar-study-rooms'); ?></label></th>
                    <td>
                        <input type="hidden" name="notifications[equipment_present]" value="1">
                        <label><input name="notifications[notify_equipment]" type="checkbox" value="1" <?php checked($settings['notifications']['notify_equipment']); ?>> <?php esc_html_e('Email contacts when room or event equipment is requested or changed', 'community-calendar-study-rooms'); ?></label>
                        <p><textarea id="calsys-equipment-recipients" class="large-text" name="notifications[equipment_recipients]" rows="3" maxlength="2000"><?php echo esc_textarea(is_array($settings['notifications']['equipment_recipients']) ? implode("\n", $settings['notifications']['equipment_recipients']) : ''); ?></textarea></p>
                        <p class="description"><?php esc_html_e('Enter up to 10 addresses, one per line or separated by commas. At least one address is required when notifications are enabled. Changes to equipment or its date and time also send an email.', 'community-calendar-study-rooms'); ?></p>
                        <?php if ($settings['notifications']['equipment_recipients'] === false) : ?>
                            <p><?php esc_html_e('The saved equipment notification addresses are invalid. Enter valid addresses and save these settings.', 'community-calendar-study-rooms'); ?></p>
                        <?php endif; ?>
                    </td></tr>
                <tr><th scope="row"><?php esc_html_e('Send email when', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="notifications[notify_staff_room_requests]" type="checkbox" value="1" <?php checked($settings['notifications']['notify_staff_room_requests']); ?>> <?php esc_html_e('A public room request is received', 'community-calendar-study-rooms'); ?></label><br>
                        <label><input name="notifications[email_room_requester]" type="checkbox" value="1" <?php checked($settings['notifications']['email_room_requester']); ?>> <?php esc_html_e('A room requester receives a submission confirmation', 'community-calendar-study-rooms'); ?></label><br>
                        <label><input name="notifications[notify_staff_event_registrations]" type="checkbox" value="1" <?php checked($settings['notifications']['notify_staff_event_registrations']); ?>> <?php esc_html_e('Staff receives an email for each new event registration', 'community-calendar-study-rooms'); ?></label></td></tr>
                <tr><th scope="row"><?php esc_html_e('Room request email approval links', 'community-calendar-study-rooms'); ?></th>
                    <td><input type="hidden" name="notifications[room_email_review_present]" value="1">
                        <label><input name="notifications[room_email_review_enabled]" type="checkbox" value="1" <?php checked($settings['notifications']['room_email_review_enabled']); ?>> <?php esc_html_e('Include approve and deny links in pending room request emails', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('Links require HTTPS but not a login. Anyone with a link can confirm a decision; send alerts only to trusted recipients. Turning this off pauses previously sent links, which work again if re-enabled before they expire.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-room-review-duration"><?php esc_html_e('Email approval link validity', 'community-calendar-study-rooms'); ?></label></th>
                    <td><select id="calsys-room-review-duration" name="notifications[room_email_review_duration]">
                        <option value="days" <?php selected($settings['notifications']['room_email_review_days'] !== 0, true); ?>><?php esc_html_e('Expire after a number of days', 'community-calendar-study-rooms'); ?></option>
                        <option value="never" <?php selected($settings['notifications']['room_email_review_days'] === 0, true); ?>><?php esc_html_e('Never expires', 'community-calendar-study-rooms'); ?></option>
                    </select>
                        <label for="calsys-room-review-days"><?php esc_html_e('Days', 'community-calendar-study-rooms'); ?></label>
                        <input id="calsys-room-review-days" name="notifications[room_email_review_days]" type="number" min="1" step="1" value="<?php echo esc_attr(is_int($settings['notifications']['room_email_review_days']) && $settings['notifications']['room_email_review_days'] > 0 ? $settings['notifications']['room_email_review_days'] : 7); ?>">
                        <p class="description"><?php esc_html_e('The number of days applies only when expiration is selected. Duration changes apply only to new links. Never-expiring links remain usable until the request is decided or deleted.', 'community-calendar-study-rooms'); ?></p>
                        <?php if ($settings['notifications']['room_email_review_days'] === false) : ?>
                            <p><?php esc_html_e('The saved link validity is invalid. Choose a valid duration and save these settings.', 'community-calendar-study-rooms'); ?></p>
                        <?php endif; ?></td></tr>
            </tbody></table>
            <?php calsys_settings_save_button(); ?>
            </section>

            <section class="calsys-settings-card" id="calsys-settings-email-templates">
            <h2><?php esc_html_e('Email templates and sender', 'community-calendar-study-rooms'); ?></h2>
            <p><?php esc_html_e('CLS emails show the WordPress site title as the sender name (or CLS if the title is empty). Leave the address blank to use the WordPress default address. Your mail service must allow the chosen sender address.', 'community-calendar-study-rooms'); ?></p>
            <table class="form-table" role="presentation"><tbody>
                <tr><th scope="row"><label for="calsys-from-email"><?php esc_html_e('From email address', 'community-calendar-study-rooms'); ?></label></th>
                    <td><input id="calsys-from-email" class="regular-text" type="email" name="email_settings[from_email]" value="<?php echo esc_attr($settings['email_settings']['from_email']); ?>"></td></tr>
                <tr><th scope="row"><label for="calsys-email-logo"><?php esc_html_e('Site logo placement', 'community-calendar-study-rooms'); ?></label></th>
                    <td><select id="calsys-email-logo" name="email_settings[logo_placement]">
                        <option value="none" <?php selected($settings['email_settings']['logo_placement'], 'none'); ?>><?php esc_html_e('No logo', 'community-calendar-study-rooms'); ?></option>
                        <option value="top" <?php selected($settings['email_settings']['logo_placement'], 'top'); ?>><?php esc_html_e('Top', 'community-calendar-study-rooms'); ?></option>
                        <option value="bottom" <?php selected($settings['email_settings']['logo_placement'], 'bottom'); ?>><?php esc_html_e('Bottom', 'community-calendar-study-rooms'); ?></option>
                    </select><p class="description"><?php esc_html_e('Uses the WordPress site logo when one is set. Email clients may block remote images.', 'community-calendar-study-rooms'); ?></p></td></tr>
            </tbody></table>
            <p><?php esc_html_e('Edit each subject and plain-text message. Emails are sent in a styled HTML layout; labeled lines such as "Room: Blue room" appear as form-style details. {subject} and {message} insert the original notification. Other available placeholders are listed for each email. Approval and denial messages must include {message} or {comment} so staff comments are delivered.', 'community-calendar-study-rooms'); ?></p>
            <?php foreach (calsys_email_template_types() as $key => $type) :
                $template = $settings['email_settings']['templates'][$key]; ?>
                <details>
                    <summary><?php echo esc_html($type[0]); ?></summary>
                    <p class="description"><?php echo esc_html(implode(' ', array_map(function ($placeholder) { return '{' . $placeholder . '}'; }, array_merge(array('subject', 'message'), $type[1])))); ?></p>
                    <p><label for="calsys-email-subject-<?php echo esc_attr($key); ?>"><?php esc_html_e('Subject', 'community-calendar-study-rooms'); ?></label><br>
                        <input id="calsys-email-subject-<?php echo esc_attr($key); ?>" class="large-text" name="email_settings[templates][<?php echo esc_attr($key); ?>][subject]" maxlength="300" required value="<?php echo esc_attr($template['subject']); ?>"></p>
                    <p><label for="calsys-email-body-<?php echo esc_attr($key); ?>"><?php esc_html_e('Message', 'community-calendar-study-rooms'); ?></label><br>
                        <textarea id="calsys-email-body-<?php echo esc_attr($key); ?>" class="large-text" name="email_settings[templates][<?php echo esc_attr($key); ?>][body]" rows="4" maxlength="10000" required><?php echo esc_textarea($template['body']); ?></textarea></p>
                </details>
            <?php endforeach; ?>
            <?php calsys_settings_save_button(); ?>
            </section>

            <section class="calsys-settings-card" id="calsys-settings-privacy">
            <h2><?php esc_html_e('Public booking privacy', 'community-calendar-study-rooms'); ?></h2>
            <table class="form-table" role="presentation"><tbody>
                <tr><th scope="row"><?php esc_html_e('Room calendar details', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input name="privacy[hide_guest_room_bookings]" type="checkbox" value="1" <?php checked($settings['privacy']['hide_guest_room_bookings']); ?>> <?php esc_html_e('Hide room bookings from logged-out visitors', 'community-calendar-study-rooms'); ?></label><br>
                        <label><input name="privacy[show_room_names]" type="checkbox" value="1" <?php checked($settings['privacy']['show_room_names']); ?>> <?php esc_html_e('Show room names to visitors', 'community-calendar-study-rooms'); ?></label><br>
                        <label><input name="privacy[show_room_status]" type="checkbox" value="1" <?php checked($settings['privacy']['show_room_status']); ?>> <?php esc_html_e('Show pending status to visitors', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('When bookings are hidden, logged-out visitors still see published events and can request rooms. Signed-in users continue to see public bookings. Requester names, emails, and event registrant contact details remain private to staff.', 'community-calendar-study-rooms'); ?></p></td></tr>
                <tr><th scope="row"><label for="calsys-retention-days"><?php esc_html_e('Personal data retention', 'community-calendar-study-rooms'); ?></label></th>
                    <td><input id="calsys-retention-days" name="privacy[retention_days]" type="number" min="0" max="3650" step="1" value="<?php echo esc_attr($settings['privacy']['retention_days']); ?>"> <?php esc_html_e('days after a booking or event ends (0 = disabled)', 'community-calendar-study-rooms'); ?>
                    <p class="description"><?php esc_html_e('When enabled, past booking and registration contact details and answers are permanently anonymized; past waitlist entries are removed. Totals and room usage are retained. Cleanup runs through WordPress scheduled tasks.', 'community-calendar-study-rooms'); ?></p></td></tr>
            </tbody></table>
            <?php calsys_settings_save_button(); ?>
            </section>

            <section class="calsys-settings-card" id="calsys-settings-shortcodes">
            <h2><?php esc_html_e('Shortcodes', 'community-calendar-study-rooms'); ?></h2>
            <p><?php esc_html_e('Public event calendar subscription URL:', 'community-calendar-study-rooms'); ?> <a href="<?php echo esc_url(add_query_arg('calsys_ical', 'events', home_url('/'))); ?>"><?php echo esc_html(add_query_arg('calsys_ical', 'events', home_url('/'))); ?></a></p>
            <p class="description"><?php esc_html_e('Subscribe in a calendar app to receive published events. Room bookings, registrations, and staff entries are not included.', 'community-calendar-study-rooms'); ?></p>
            <p><?php esc_html_e('Copy a shortcode to display a calendar, event cards, or job listings on a page. The room calendar is available only to staff; the combined calendar can show public room bookings to visitors.', 'community-calendar-study-rooms'); ?></p>
            <div class="calsys-shortcode-options">
                <div><strong><?php esc_html_e('Events only', 'community-calendar-study-rooms'); ?></strong><code>[calendar_events]</code></div>
                <div><strong><?php esc_html_e('Room calendar (staff only)', 'community-calendar-study-rooms'); ?></strong><code>[calendar_rooms]</code></div>
                <div><strong><?php esc_html_e('Events and room bookings', 'community-calendar-study-rooms'); ?></strong><code>[calendar_combined]</code></div>
                <div><strong><?php esc_html_e('Upcoming event cards', 'community-calendar-study-rooms'); ?></strong><code>[calendar_upcoming_events]</code><span class="description"><?php esc_html_e('Use count="4" or count="5" for more cards.', 'community-calendar-study-rooms'); ?></span></div>
                <div><strong><?php esc_html_e('Career listings', 'community-calendar-study-rooms'); ?></strong><code>[calsys_careers]</code></div>
            </div>
            <?php calsys_settings_save_button(); ?>
            </section>

        </form>
        <section class="calsys-settings-card">
            <h2><?php esc_html_e('Test email delivery', 'community-calendar-study-rooms'); ?></h2>
            <p><?php esc_html_e('Save settings first. Send a test to the saved staff notification address; WordPress accepting it does not guarantee inbox delivery.', 'community-calendar-study-rooms'); ?></p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('calsys_test_email'); ?>
                <input type="hidden" name="action" value="calsys_test_email">
                <button type="submit" class="button"><?php esc_html_e('Send test email', 'community-calendar-study-rooms'); ?></button>
            </form>
        </section>
        <section class="calsys-settings-card" id="calsys-settings-newsletter">
            <h2><?php esc_html_e('PDF newsletter', 'community-calendar-study-rooms'); ?></h2>
            <p><?php esc_html_e('Download published events for a month with the site logo, event images, dates, times, and descriptions.', 'community-calendar-study-rooms'); ?></p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="calsys-report-filter">
                <?php wp_nonce_field('calsys_export_newsletter'); ?>
                <input type="hidden" name="action" value="calsys_export_newsletter">
                <label for="calsys-newsletter-month"><?php esc_html_e('Month', 'community-calendar-study-rooms'); ?>
                    <input id="calsys-newsletter-month" name="month" type="month" value="<?php echo esc_attr(current_time('Y-m')); ?>" required>
                </label>
                <button type="submit" class="button button-primary"><?php esc_html_e('Download PDF newsletter', 'community-calendar-study-rooms'); ?></button>
            </form>
        </section>
        <?php calsys_admin_rooms_settings_panel(); ?>
        <?php calsys_admin_equipment_settings(); ?>
        <script type="text/html" id="tmpl-calsys-staff-type">
            <tr class="calsys-type-row">
                <td>
                    <input type="hidden" name="staff_types[<%= data.index %>][key]" value="">
                    <input class="regular-text" name="staff_types[<%= data.index %>][label]" type="text" maxlength="60" required value="" aria-label="<?php esc_attr_e('Booking type name', 'community-calendar-study-rooms'); ?>">
                </td>
                <td><input class="calsys-color-picker" name="staff_types[<%= data.index %>][color]" type="text" value="#59458d" data-default-color="#59458d" aria-label="<?php esc_attr_e('Booking type color', 'community-calendar-study-rooms'); ?>"></td>
                <td><select name="staff_types[<%= data.index %>][color_mode]" aria-label="<?php esc_attr_e('Apply booking type color to', 'community-calendar-study-rooms'); ?>">
                    <option value="background"><?php esc_html_e('Background', 'community-calendar-study-rooms'); ?></option>
                    <option value="text"><?php esc_html_e('Text', 'community-calendar-study-rooms'); ?></option>
                </select></td>
                <td><?php esc_html_e('Created when saved', 'community-calendar-study-rooms'); ?></td>
                <td><button class="button calsys-remove-type" type="button"><?php esc_html_e('Remove', 'community-calendar-study-rooms'); ?></button></td>
            </tr>
        </script>
        <script type="text/html" id="tmpl-calsys-event-category">
            <tr class="calsys-category-row">
                <td>
                    <input type="hidden" name="event_categories[<%= data.index %>][key]" value="">
                    <input class="regular-text" name="event_categories[<%= data.index %>][label]" type="text" maxlength="60" required value="" aria-label="<?php esc_attr_e('Event category name', 'community-calendar-study-rooms'); ?>">
                </td>
                <td>
                    <input class="calsys-color-picker" name="event_categories[<%= data.index %>][color]" type="text" value="#1d5f8a" data-default-color="#1d5f8a" aria-label="<?php esc_attr_e('Category color', 'community-calendar-study-rooms'); ?>">
                </td>
                <td><select name="event_categories[<%= data.index %>][color_mode]" aria-label="<?php esc_attr_e('Apply category color to', 'community-calendar-study-rooms'); ?>">
                    <option value="background"><?php esc_html_e('Background', 'community-calendar-study-rooms'); ?></option>
                    <option value="text"><?php esc_html_e('Text', 'community-calendar-study-rooms'); ?></option>
                </select></td>
                <td><input type="checkbox" name="event_categories[<%= data.index %>][hide_public_filter]" value="1" aria-label="<?php esc_attr_e('Hide category from public filter', 'community-calendar-study-rooms'); ?>"></td>
                <td><?php esc_html_e('Created when saved', 'community-calendar-study-rooms'); ?></td>
                <td><button class="button calsys-remove-category" type="button"><?php esc_html_e('Remove', 'community-calendar-study-rooms'); ?></button></td>
            </tr>
        </script>
        <template id="calsys-holiday-template"><?php calsys_holiday_hours_row('INDEX', array('date' => '', 'annual' => 0, 'mode' => 'closed', 'open' => '', 'close' => '')); ?></template>
    </div>
    <?php
}

function calsys_room_button_fields($btn) {
    $colors = array(
        'text' => __('Request button text color', 'community-calendar-study-rooms'),
        'background' => __('Request button background', 'community-calendar-study-rooms'),
    );
    $sizes = array(
        'size' => array(__('Request button font size (px)', 'community-calendar-study-rooms'), 10, 48),
        'width' => array(__('Request button width (%)', 'community-calendar-study-rooms'), 10, 100),
    );
    foreach ($colors as $key => $label) : ?>
        <tr>
            <th scope="row"><label for="calsys-room-button-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
            <td><input id="calsys-room-button-<?php echo esc_attr($key); ?>" class="calsys-color-picker" name="room_button[<?php echo esc_attr($key); ?>]" type="text" value="<?php echo esc_attr($btn[$key]); ?>"></td>
        </tr>
    <?php endforeach;
    foreach ($sizes as $key => list($label, $min, $max)) : ?>
        <tr>
            <th scope="row"><label for="calsys-room-button-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
            <td><input id="calsys-room-button-<?php echo esc_attr($key); ?>" name="room_button[<?php echo esc_attr($key); ?>]" type="number" min="<?php echo esc_attr($min); ?>" max="<?php echo esc_attr($max); ?>" value="<?php echo esc_attr($btn[$key]); ?>"></td>
        </tr>
    <?php endforeach;
}

function calsys_room_request_messages($posted) {
    $messages = array();
    foreach (array('submitted_message', 'already_booked_message', 'advance_booking_message') as $key) {
        $text = $posted[$key] ?? '';
        if (!is_string($text) || strlen($text) > 500) {
            return false;
        }
        $text = sanitize_text_field($text);
        if ($text === '') {
            return false;
        }
        $messages[$key] = $text;
    }
    return $messages;
}

function calsys_settings_staff_types($posted_types, $old_types = array()) {
    if (count($posted_types) > 50) {
        return false;
    }
    $types = array();
    foreach ($posted_types as $row) {
        if (!is_array($row)) {
            return false;
        }
        $raw_label = $row['label'] ?? '';
        $raw_color = $row['color'] ?? '';
        $raw_key = $row['key'] ?? '';
        if (!is_string($raw_label) || !is_string($raw_color) || !is_string($raw_key)) {
            return false;
        }
        $label = sanitize_text_field($raw_label);
        $color = sanitize_hex_color($raw_color);
        $key = sanitize_key($raw_key);
        if ($key === '') {
            $key = substr(sanitize_key(str_replace('-', '_', sanitize_title($label))), 0, 20);
        }
        if ($label === '' || strlen($label) > 60 || !$color || $key === '') {
            return false;
        }
        if (strlen($key) > 20) {
            return false;
        }
        $mode = $row['color_mode'] ?? ($old_types[$key]['color_mode'] ?? 'background');
        if (!in_array($mode, array('background', 'text'), true)) {
            return false;
        }
        $base_key = $key;
        $suffix = 2;
        while (isset($types[$key])) {
            $suffix_text = '_' . $suffix;
            $key = substr($base_key, 0, 20 - strlen($suffix_text)) . $suffix_text;
            $suffix++;
        }
        $types[$key] = array('label' => $label, 'color' => $color, 'color_mode' => $mode);
    }

    return $types ?: false;
}

function calsys_settings_categories($posted_categories, $removed_categories = array()) {
    if (count($posted_categories) > 40) {
        return false;
    }
    $categories = array();
    foreach ($posted_categories as $row) {
        if (!is_array($row) || !is_string($row['label'] ?? null) || !is_string($row['key'] ?? null)) {
            return false;
        }
        $label = sanitize_text_field($row['label']);
        $raw_color = array_key_exists('color', $row) ? $row['color'] : '#1d5f8a';
        if (!is_string($raw_color)) {
            return false;
        }
        $color = sanitize_hex_color($raw_color);
        $mode = $row['color_mode'] ?? 'background';
        $hide_public_filter = $row['hide_public_filter'] ?? '0';
        $key = sanitize_key($row['key']);
        if ($key === '') {
            $key = substr(sanitize_key(str_replace('-', '_', sanitize_title($label))), 0, 40);
            foreach ($removed_categories as $removed_key => $removed_label) {
                if (sanitize_title($removed_label) === sanitize_title($label) && !isset($categories[$removed_key])) {
                    $key = $removed_key;
                    break;
                }
            }
        }
        if ($label === '' || strlen($label) > 60 || !$color || $key === '' || !in_array($mode, array('background', 'text'), true) || !in_array($hide_public_filter, array('0', '1'), true)) {
            return false;
        }
        $base_key = $key;
        $suffix = 2;
        while (isset($categories[$key]) ||
            (isset($removed_categories[$key]) && sanitize_title($removed_categories[$key]) !== sanitize_title($label))) {
            $suffix_text = '_' . $suffix;
            $key = substr($base_key, 0, 40 - strlen($suffix_text)) . $suffix_text;
            $suffix++;
        }
        $categories[$key] = array('label' => $label, 'color' => $color, 'color_mode' => $mode, 'hide_public_filter' => (int) $hide_public_filter);
    }
    return $categories ?: false;
}

function calsys_save_settings() {
    calsys_require_calendar_settings();
    check_admin_referer('calsys_save_settings');

    $defaults = calsys_default_settings();
    $posted_colors = isset($_POST['calendar_colors']) && is_array($_POST['calendar_colors'])
        ? wp_unslash($_POST['calendar_colors'])
        : array();
    $colors = array();
    $current_colors = calsys_get_settings()['calendar_colors'];
    foreach ($defaults['calendar_colors'] as $key => $default_color) {
        $keep_current = $default_color === '' || in_array($key, array('events', 'rooms', 'staff'), true);
        $posted_color = $posted_colors[$key] ?? ($keep_current ? $current_colors[$key] : '');
        if ($default_color === '' && $posted_color === '') {
            $colors[$key] = '';
            continue;
        }
        $color = is_string($posted_color) ? sanitize_hex_color($posted_color) : false;
        if (!$color) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid');
        }
        $colors[$key] = $color;
    }

    $posted_types = isset($_POST['staff_types']) && is_array($_POST['staff_types'])
        ? wp_unslash($_POST['staff_types'])
        : array();
    $types = calsys_settings_staff_types($posted_types, calsys_get_settings()['staff_types']);
    if ($types === false) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }

    $old_settings = calsys_get_settings();
    $posted_categories = isset($_POST['event_categories']) && is_array($_POST['event_categories'])
        ? wp_unslash($_POST['event_categories'])
        : array();
    $removed_categories = $old_settings['removed_event_categories'];
    $posted_keys = array();
    foreach ($posted_categories as $row) {
        if (is_array($row) && isset($row['key']) && is_string($row['key'])) {
            $posted_keys[] = sanitize_key($row['key']);
        }
    }
    foreach ($old_settings['event_categories'] as $key => $category) {
        if (!in_array($key, $posted_keys, true)) {
            $removed_categories[$key] = is_array($category) ? $category['label'] : $category;
        }
    }
    $categories = calsys_settings_categories($posted_categories, $removed_categories);
    if ($categories === false) {
        calsys_admin_redirect('calsys-settings', $posted_categories ? 'settings_invalid' : 'settings_no_event_categories');
    }
    foreach ($categories as $key => $category) {
        unset($removed_categories[$key]);
    }

    $posted_rules = isset($_POST['booking_rules']) && is_array($_POST['booking_rules'])
        ? wp_unslash($_POST['booking_rules'])
        : array();
    foreach (array('max_advance_days', 'min_notice_hours', 'max_duration_minutes', 'time_increment', 'opening_time', 'closing_time', 'max_advance_months') as $rule_key) {
        if (isset($posted_rules[$rule_key]) && !is_scalar($posted_rules[$rule_key])) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid');
        }
    }
    $max_advance_days = absint($posted_rules['max_advance_days'] ?? 0);
    $min_notice_hours = absint($posted_rules['min_notice_hours'] ?? 0);
    $time_increment = absint($posted_rules['time_increment'] ?? 0);
    $max_advance_months = absint($posted_rules['max_advance_months'] ?? 0);
    $raw_max_duration = $posted_rules['max_duration_minutes'] ?? $old_settings['booking_rules']['max_duration_minutes'];
    if (!is_scalar($raw_max_duration) || !preg_match('/^\d+$/', (string) $raw_max_duration) || (int) $raw_max_duration > 1440) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $max_duration_minutes = (int) $raw_max_duration;
    $opening_time = sanitize_text_field($posted_rules['opening_time'] ?? $old_settings['booking_rules']['opening_time']);
    $closing_time = sanitize_text_field($posted_rules['closing_time'] ?? $old_settings['booking_rules']['closing_time']);
    $valid_increments = array(0, 5, 10, 15, 20, 30, 60);
    if (!in_array($max_advance_months, array(0, 1, 2, 3, 4, 5), true)) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    if ($max_advance_days > 730 || $min_notice_hours > 8760 ||
        !in_array($time_increment, $valid_increments, true) ||
        (($opening_time === '') !== ($closing_time === '')) ||
        ($opening_time !== '' && (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $opening_time) ||
            !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $closing_time) || $opening_time >= $closing_time))) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    if (isset($_POST['room_schedule_present'])) {
        $schedule = calsys_normalize_room_schedule(
            wp_unslash($_POST['weekly_hours'] ?? null),
            wp_unslash($_POST['holiday_hours'] ?? array()),
            true
        );
        if ($_POST['room_schedule_present'] !== '1' || $schedule === false) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid_hours');
        }
    } else {
        $schedule = array('weekly' => $old_settings['booking_rules']['weekly_hours'], 'holidays' => $old_settings['booking_rules']['holiday_hours']);
    }

    $posted_registration = isset($_POST['event_registration']) && is_array($_POST['event_registration'])
        ? wp_unslash($_POST['event_registration'])
        : array();
    foreach (array(
        'max_capacity', 'cutoff_minutes', 'enabled', 'enabled_by_default', 'form_intro',
        'name_label', 'email_label', 'submit_label', 'privacy_notice', 'confirmation_message',
        'reminder_label', 'closed_message', 'full_message', 'disabled_message',
        'show_privacy_notice', 'default_fields_present'
    ) as $registration_key) {
        if (isset($posted_registration[$registration_key]) && !is_scalar($posted_registration[$registration_key])) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid');
        }
    }
    if (!isset($posted_registration['default_fields_present'])) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $registration_text_limits = array(
        'form_intro' => 1000,
        'name_label' => 100,
        'email_label' => 100,
        'submit_label' => 60,
        'privacy_notice' => 500,
        'confirmation_message' => 500,
        'reminder_label' => 200,
        'closed_message' => 300,
        'full_message' => 300,
        'disabled_message' => 300,
    );
    $registration_form_text = array();
    foreach ($registration_text_limits as $key => $limit) {
        $raw_value = $posted_registration[$key] ?? '';
        if (!is_string($raw_value) || strlen($raw_value) > $limit) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid');
        }
        $sanitized_value = $key === 'form_intro'
            ? sanitize_textarea_field($raw_value)
            : sanitize_text_field($raw_value);
        if ($key !== 'form_intro' && $sanitized_value === '') {
            calsys_admin_redirect('calsys-settings', 'settings_invalid');
        }
        $registration_form_text[$key] = $sanitized_value;
    }
    $posted_default_fields = $posted_registration['default_fields'] ?? array();
    if (!is_array($posted_default_fields)) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $default_registration_fields = calsys_sanitize_registration_fields($posted_default_fields);
    if ($default_registration_fields === false) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $max_capacity = absint($posted_registration['max_capacity'] ?? 0);
    $cutoff_minutes = absint($posted_registration['cutoff_minutes'] ?? 0);
    if ($max_capacity > 10000 || $cutoff_minutes > 525600) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }

    $posted_room_requests = isset($_POST['room_requests']) && is_array($_POST['room_requests'])
        ? wp_unslash($_POST['room_requests'])
        : array();
    $room_messages = calsys_room_request_messages($posted_room_requests);
    if ($room_messages === false) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }

    $room_button = calsys_room_button_settings(
        isset($_POST['room_button']) ? wp_unslash($_POST['room_button']) : $old_settings['room_button']
    );
    if ($room_button === false) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid_room_button');
    }

    $posted_display = isset($_POST['calendar_display']) && is_array($_POST['calendar_display'])
        ? wp_unslash($_POST['calendar_display'])
        : array();
    $time_steps = array();
    foreach (array('event_time_step', 'room_time_step', 'staff_time_step') as $key) {
        $value = $posted_display[$key] ?? $old_settings['calendar_display'][$key];
        if (!calsys_valid_calendar_time_step($value)) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid');
        }
        $time_steps[$key] = (int) $value;
    }
    $combined_title = $posted_display['combined_title'] ?? $old_settings['calendar_display']['combined_title'];
    if (!is_string($combined_title)) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $combined_title = sanitize_text_field($combined_title);
    if (strlen($combined_title) > 200) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    foreach (array('week_start_day', 'initial_month', 'hide_sundays', 'show_category_labels', 'show_event_entry_categories', 'show_staff_entry_types', 'white_background', 'rounded_entries', 'show_filter_heading') as $display_key) {
        if (isset($posted_display[$display_key]) && !is_scalar($posted_display[$display_key])) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid');
        }
    }
    $week_start_day = $posted_display['week_start_day'] ?? 'site';
    if (!is_string($week_start_day) ||
        ($week_start_day !== 'site' && (!ctype_digit($week_start_day) || (int) $week_start_day > 6))) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $initial_month = sanitize_key($posted_display['initial_month'] ?? 'current');
    if (!in_array($initial_month, array('current', 'next'), true)) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $program_category = $posted_display['public_program_category'] ?? $old_settings['calendar_display']['public_program_category'];
    if (!is_string($program_category)) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $listing_font = $posted_display['listing_font'] ?? $old_settings['calendar_display']['listing_font'];
    $listing_fonts = calsys_calendar_listing_fonts();
    if (!is_string($listing_font) || !isset($listing_fonts[$listing_font])) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $text_size = $posted_display['text_size'] ?? $old_settings['calendar_display']['text_size'];
    if (!calsys_valid_calendar_text_size($text_size)) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $time_text_size = $posted_display['time_text_size'] ?? $old_settings['calendar_display']['time_text_size'];
    if ($time_text_size !== 'inherit' && !calsys_valid_calendar_text_size($time_text_size)) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $month_text_size = $posted_display['month_text_size'] ?? $old_settings['calendar_display']['month_text_size'];
    if ($month_text_size !== 'default' && !calsys_valid_calendar_month_text_size($month_text_size)) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }

    $posted_notifications = isset($_POST['notifications']) && is_array($_POST['notifications'])
        ? wp_unslash($_POST['notifications'])
        : array();
    foreach (array('staff_email', 'notify_staff_room_requests', 'email_room_requester', 'email_event_registrant', 'notify_staff_event_registrations', 'email_event_reminders') as $notification_key) {
        if (isset($posted_notifications[$notification_key]) && !is_scalar($posted_notifications[$notification_key])) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid');
        }
    }
    $staff_email = sanitize_email($posted_notifications['staff_email'] ?? '');
    if (!is_email($staff_email)) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $raw_room_recipients = $posted_notifications['room_request_recipients'] ?? (
        is_array($old_settings['notifications']['room_request_recipients'])
            ? implode("\n", $old_settings['notifications']['room_request_recipients']) : false
    );
    $room_recipients = calsys_sanitize_room_request_recipients($raw_room_recipients);
    if ($room_recipients === false) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid_room_recipients');
    }
    $equipment_recipients = $old_settings['notifications']['equipment_recipients'];
    $notify_equipment = $old_settings['notifications']['notify_equipment'];
    if (isset($posted_notifications['equipment_present'])) {
        if ($posted_notifications['equipment_present'] !== '1' || !isset($posted_notifications['equipment_recipients']) ||
            (isset($posted_notifications['notify_equipment']) && $posted_notifications['notify_equipment'] !== '1')) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid_equipment_recipients');
        }
        $notify_equipment = isset($posted_notifications['notify_equipment']) ? 1 : 0;
        $equipment_recipients = calsys_sanitize_room_request_recipients($posted_notifications['equipment_recipients'] ?? '');
        if ($equipment_recipients === false || ($notify_equipment && !$equipment_recipients)) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid_equipment_recipients');
        }
    }
    if ($equipment_recipients === false) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid_equipment_recipients');
    }
    $review_enabled = $old_settings['notifications']['room_email_review_enabled'];
    $review_days = $old_settings['notifications']['room_email_review_days'];
    if (isset($posted_notifications['room_email_review_present'])) {
        if ($posted_notifications['room_email_review_present'] !== '1' ||
            (isset($posted_notifications['room_email_review_enabled']) && $posted_notifications['room_email_review_enabled'] !== '1')) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid_room_review');
        }
        $review_enabled = isset($posted_notifications['room_email_review_enabled']) ? 1 : 0;
        $duration = $posted_notifications['room_email_review_duration'] ?? '';
        if ($duration === 'never') {
            $review_days = 0;
        } elseif ($duration === 'days') {
            $review_days = calsys_validate_room_email_review_days($posted_notifications['room_email_review_days'] ?? '');
            if ($review_days === false || $review_days === 0) {
                calsys_admin_redirect('calsys-settings', 'settings_invalid_room_review');
            }
        } else {
            calsys_admin_redirect('calsys-settings', 'settings_invalid_room_review');
        }
    }
    $email_settings = $old_settings['email_settings'];
    if (isset($_POST['email_settings'])) {
        $email_settings = calsys_validate_email_settings(wp_unslash($_POST['email_settings']));
        if ($email_settings === false) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid_email_templates');
        }
    }
    $posted_privacy = isset($_POST['privacy']) && is_array($_POST['privacy'])
        ? wp_unslash($_POST['privacy'])
        : array();
    foreach (array('hide_guest_room_bookings', 'show_room_names', 'show_room_status', 'retention_days') as $privacy_key) {
        if (isset($posted_privacy[$privacy_key]) && !is_scalar($posted_privacy[$privacy_key])) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid');
        }
        $raw_retention_days = $posted_privacy['retention_days'] ?? $old_settings['privacy']['retention_days'];
        if (!is_scalar($raw_retention_days) || !preg_match('/^\d+$/', (string) $raw_retention_days) || (int) $raw_retention_days > 3650) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid');
        }
    }

    $settings = array(
        'calendar_colors' => $colors,
        'staff_types' => $types,
        'event_categories' => $categories,
        'booking_rules' => array(
            'max_advance_days' => $max_advance_days,
            'min_notice_hours' => $min_notice_hours,
            'max_duration_minutes' => $max_duration_minutes,
            'time_increment' => $time_increment,
            'opening_time' => $opening_time,
            'closing_time' => $closing_time,
            'weekly_hours' => $schedule['weekly'],
            'holiday_hours' => $schedule['holidays'],
            'max_advance_months' => $max_advance_months,
        ),
        'room_approval_required' => isset($_POST['room_approval_required']) ? 1 : 0,
        'room_equipment_enabled' => isset($_POST['room_equipment_enabled']) ? 1 : 0,
        'event_registration' => array(
            'enabled' => isset($posted_registration['enabled']) ? 1 : 0,
            'max_capacity' => $max_capacity,
            'cutoff_minutes' => $cutoff_minutes,
            'enabled_by_default' => isset($posted_registration['enabled_by_default']) ? 1 : 0,
            'form_intro' => $registration_form_text['form_intro'],
            'name_label' => $registration_form_text['name_label'],
            'email_label' => $registration_form_text['email_label'],
            'submit_label' => $registration_form_text['submit_label'],
            'privacy_notice' => $registration_form_text['privacy_notice'],
            'confirmation_message' => $registration_form_text['confirmation_message'],
            'reminder_label' => $registration_form_text['reminder_label'],
            'closed_message' => $registration_form_text['closed_message'],
            'full_message' => $registration_form_text['full_message'],
            'disabled_message' => $registration_form_text['disabled_message'],
            'show_privacy_notice' => isset($posted_registration['show_privacy_notice']) ? 1 : 0,
            'default_fields' => $default_registration_fields,
        ),
        'calendar_display' => array(
            'week_start_day' => $week_start_day === 'site' ? 'site' : (int) $week_start_day,
            'hide_sundays' => isset($posted_display['hide_sundays']) ? 1 : 0,
            'event_time_step' => $time_steps['event_time_step'],
            'room_time_step' => $time_steps['room_time_step'],
            'staff_time_step' => $time_steps['staff_time_step'],
            'public_program_category' => $program_category,
            'initial_month' => $initial_month,
            'listing_font' => $listing_font,
            'text_size' => (int) $text_size,
            'time_text_size' => $time_text_size === 'inherit' ? 'inherit' : (int) $time_text_size,
            'month_text_size' => $month_text_size === 'default' ? 'default' : (int) $month_text_size,
            'combined_title' => $combined_title,
            'show_registration_counts' => $old_settings['calendar_display']['show_registration_counts'],
            'show_category_labels' => isset($posted_display['show_category_labels']) ? 1 : 0,
            'show_event_entry_categories' => isset($posted_display['show_event_entry_categories']) ? 1 : 0,
            'show_staff_entry_types' => isset($posted_display['show_staff_entry_types']) ? 1 : 0,
            'white_background' => isset($posted_display['white_background']) ? 1 : 0,
            'rounded_entries' => isset($posted_display['rounded_entries']) ? 1 : 0,
            'show_filter_heading' => isset($posted_display['show_filter_heading']) ? 1 : 0,
        ),
        'room_button' => $room_button,
        'room_requests' => $room_messages,
        'notifications' => array(
            'staff_email' => $staff_email,
            'room_request_recipients' => $room_recipients,
            'equipment_recipients' => $equipment_recipients,
            'notify_equipment' => $notify_equipment,
            'room_email_review_enabled' => $review_enabled,
            'room_email_review_days' => $review_days,
            'notify_staff_room_requests' => isset($posted_notifications['notify_staff_room_requests']) ? 1 : 0,
            'email_room_requester' => isset($posted_notifications['email_room_requester']) ? 1 : 0,
            'email_event_registrant' => isset($posted_notifications['email_event_registrant']) ? 1 : 0,
            'notify_staff_event_registrations' => isset($posted_notifications['notify_staff_event_registrations']) ? 1 : 0,
            'email_event_reminders' => isset($posted_notifications['email_event_reminders']) ? 1 : 0,
        ),
        'email_settings' => $email_settings,
        'privacy' => array(
            'hide_guest_room_bookings' => isset($posted_privacy['hide_guest_room_bookings']) ? 1 : 0,
            'show_room_names' => isset($posted_privacy['show_room_names']) ? 1 : 0,
            'show_room_status' => isset($posted_privacy['show_room_status']) ? 1 : 0,
            'retention_days' => (int) $raw_retention_days,
        ),
    );
    global $wpdb;
    $kept_in_use_type = false;
    foreach ($old_settings['staff_types'] as $key => $type) {
        if (isset($types[$key])) {
            continue;
        }
        $usage_result = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM " . calsys_table('staff_calendar') . " WHERE entry_type = %s",
            $key
        ));
        if ($usage_result === null || $usage_result === false) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid');
        }
        if ((int) $usage_result > 0) {
            $types[$key] = $type;
            $kept_in_use_type = true;
        }
    }
    $settings['staff_types'] = $types;
    $event_staff_type = isset($_POST['event_staff_type']) ? wp_unslash($_POST['event_staff_type']) : $old_settings['event_staff_type'];
    if (!is_string($event_staff_type) || !isset($types[$event_staff_type])) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid_event_staff_type');
    }
    $settings['event_staff_type'] = $event_staff_type;
    $settings['event_categories'] = $categories;
    $settings['removed_event_categories'] = $removed_categories;
    $changed_program_category = false;
    if (!isset($categories[$program_category])) {
        if ($program_category !== $old_settings['calendar_display']['public_program_category'] ||
            !isset($old_settings['event_categories'][$program_category])) {
            calsys_admin_redirect('calsys-settings', 'settings_invalid');
        }
        $settings['calendar_display']['public_program_category'] = array_key_first($categories);
        $changed_program_category = true;
    }
    update_option('calsys_settings', $settings);
    if (get_option('calsys_settings') !== $settings) {
        calsys_admin_redirect('calsys-settings', 'settings_invalid');
    }
    $notice = 'settings_saved';
    if ($kept_in_use_type && $changed_program_category) {
        $notice = 'settings_saved_types_and_program_category';
    } elseif ($kept_in_use_type) {
        $notice = 'settings_saved_types_in_use';
    } elseif ($changed_program_category) {
        $notice = 'settings_saved_program_category_changed';
    }
    calsys_admin_redirect('calsys-settings', $notice);
}
add_action('admin_post_calsys_save_settings', 'calsys_save_settings');

/** Sends a test using the saved sender and logo settings. */
function calsys_test_email() {
    calsys_require_calendar_settings();
    check_admin_referer('calsys_test_email');
    $sent = calsys_send_email(
        calsys_get_settings()['notifications']['staff_email'],
        __('CLS test email', 'community-calendar-study-rooms'),
        __('This is a test of your CLS email settings.', 'community-calendar-study-rooms')
    );
    calsys_admin_redirect('calsys-settings', $sent ? 'test_email_sent' : 'test_email_failed');
}
add_action('admin_post_calsys_test_email', 'calsys_test_email');

function calsys_admin_notice() {
    if (empty($_GET['calsys_notice'])) {
        return;
    }

    $notices = array(
        'saved' => __('Changes saved.', 'community-calendar-study-rooms'),
        'approved' => __('Room request approved.', 'community-calendar-study-rooms'),
        'denied' => __('Room request denied.', 'community-calendar-study-rooms'),
        'room_status_email_failed' => __('The room request was updated, but the requester email failed. Check the site error log.', 'community-calendar-study-rooms'),
        'booking_saved' => __('Staff booking confirmed.', 'community-calendar-study-rooms'),
        'conflict' => __('That room and time conflict with another pending or approved booking.', 'community-calendar-study-rooms'),
        'room_conflict' => __('That room and time are already requested or booked. Please choose another time.', 'community-calendar-study-rooms'),
        'room_series_conflicts' => '',
        'room_series_saved' => __('Recurring room bookings saved.', 'community-calendar-study-rooms'),
        'room_series_all_conflicts' => __('No bookings were changed because all selected times conflict with existing bookings.', 'community-calendar-study-rooms'),
        'room_series_transaction_required' => __('Recurring room bookings require InnoDB database tables. Contact the site administrator.', 'community-calendar-study-rooms'),
        'room_series_email_failed' => __('Bookings were saved, but an equipment notification failed. Check the site error log.', 'community-calendar-study-rooms'),
        'transaction_failed' => __('A system error occurred while processing your booking. Please try again.', 'community-calendar-study-rooms'),
        'room_lock_failed' => __('The room is not available for booking. Please try again or choose another room.', 'community-calendar-study-rooms'),
        'conflict_check_failed' => __('A system error occurred while checking availability. Please try again.', 'community-calendar-study-rooms'),
        'outside_hours' => __('The requested time is outside opening hours or on a closed day.', 'community-calendar-study-rooms'),
        'duration_limit' => __('That request exceeds the maximum room booking duration. Please choose a shorter time.', 'community-calendar-study-rooms'),
        'room_buffer_day' => __('Setup and cleanup time must stay within the selected day.', 'community-calendar-study-rooms'),
        'past_time' => __('Please choose a time in the future.', 'community-calendar-study-rooms'),
        'attendee_cancelled' => __('The attendee was cancelled. Any available places were filled from the waitlist.', 'community-calendar-study-rooms'),
        'attendee_cancelled_email_failed' => __('The attendee was cancelled, but one or more cancellation or waitlist emails failed. Check the site error log.', 'community-calendar-study-rooms'),
        'saved_waitlist_error' => __('The event was saved, but its waitlist could not be updated. Check the site error log.', 'community-calendar-study-rooms'),
        'saved_waitlist_email_failed' => __('The event was saved and waitlist places were assigned, but one or more notification emails failed. Check the site error log.', 'community-calendar-study-rooms'),
        'saved_equipment_email_failed' => __('The request was saved, but an equipment notification failed. Check the site error log.', 'community-calendar-study-rooms'),
        'room_outside_hours_equipment_email_failed' => __('The room booking was saved outside opening hours, but an equipment notification failed. Check the site error log.', 'community-calendar-study-rooms'),
        'room_booking_saved_outside_hours' => __('Staff booking confirmed, but it is outside opening hours.', 'community-calendar-study-rooms'),
        'invalid' => __('Please check the submitted information and try again.', 'community-calendar-study-rooms'),
        'invalid_room_request' => __('Please check the room request details and try again.', 'community-calendar-study-rooms'),
        'staff_event_saved' => __('Staff calendar entry saved.', 'community-calendar-study-rooms'),
        'staff_entries_saved' => __('Staff calendar entries saved.', 'community-calendar-study-rooms'),
        'staff_series_transaction_required' => __('Editing multiple staff entries requires InnoDB database tables. Contact the site administrator.', 'community-calendar-study-rooms'),
        'staff_recurring_double_bookings' => __('Double bookings were found, please review the calendar', 'community-calendar-study-rooms'),
        'staff_event_saved_room_conflicts' => __('Staff time saved, but one or more room reservation periods overlapped existing bookings.', 'community-calendar-study-rooms'),
        'saved_room_conflicts' => '',
        'staff_event_deleted' => __('Staff calendar entry deleted.', 'community-calendar-study-rooms'),
        'personal_calendar_created' => __('Personal calendar created.', 'community-calendar-study-rooms'),
        'personal_calendar_deleted' => __('Personal calendar deleted.', 'community-calendar-study-rooms'),
        'personal_saved' => __('Entry saved.', 'community-calendar-study-rooms'),
        'personal_deleted' => __('Entry deleted.', 'community-calendar-study-rooms'),
        'personal_category_saved' => __('Personal category saved.', 'community-calendar-study-rooms'),
        'personal_category_deleted' => __('Personal category removed.', 'community-calendar-study-rooms'),
        'personal_sync_saved' => __('Sync setting saved.', 'community-calendar-study-rooms'),
        'event_deleted' => __('Event deleted.', 'community-calendar-study-rooms'),
        'event_deleted_email_failed' => __('The event was deleted, but one or more cancellation emails failed. Check the site error log.', 'community-calendar-study-rooms'),
        'room_deleted' => __('Room deleted.', 'community-calendar-study-rooms'),
        'room_in_use' => __('This room cannot be deleted because it is used by existing events, bookings, or staff calendar entries. Mark it unavailable instead.', 'community-calendar-study-rooms'),
        'equipment_conflict' => __('An equipment item is no longer accepting new requests. Remove that item or contact staff.', 'community-calendar-study-rooms'),
        'equipment_disabled' => __('Equipment requests are disabled for room bookings. Please reload the form and try again.', 'community-calendar-study-rooms'),
        'settings_saved' => __('Calendar settings saved.', 'community-calendar-study-rooms'),
        'settings_saved_types_in_use' => __('Settings saved. Booking types used by existing entries were kept.', 'community-calendar-study-rooms'),
        'settings_saved_program_category_changed' => __('Settings saved. Choose a new non-library program category under Calendar display; it was changed because the previous category was removed.', 'community-calendar-study-rooms'),
        'settings_saved_types_and_program_category' => __('Settings saved. Booking types used by existing entries were kept. The non-library program category was changed because its previous category was removed; review it under Calendar display.', 'community-calendar-study-rooms'),
        'settings_no_event_categories' => __('Settings were not saved. Keep at least one event category.', 'community-calendar-study-rooms'),
        'settings_invalid_event_staff_type' => __('Settings were not saved. Choose an available staff type for event copies before removing the selected type.', 'community-calendar-study-rooms'),
        'settings_invalid_hours' => __('Settings were not saved. Choose Open or Custom hours and enter valid opening and closing times, or clear the times for closed and unrestricted days. Check special dates for duplicates.', 'community-calendar-study-rooms'),
        'settings_invalid_email_templates' => __('Settings were not saved. Check the sender address, logo placement, template lengths and placeholders. Approval and denial messages must include {message} or {comment}.', 'community-calendar-study-rooms'),
        'settings_invalid_room_recipients' => __('Settings were not saved. Enter no more than 10 valid room request notification addresses, separated by commas or new lines.', 'community-calendar-study-rooms'),
        'settings_invalid_equipment_recipients' => __('Settings were not saved. Enter up to 10 valid equipment notification addresses, including at least one when notifications are enabled.', 'community-calendar-study-rooms'),
        'settings_invalid_room_button' => __('Settings were not saved. Request button colors must be hex colors, font size 10-48, and width 10-100 percent.', 'community-calendar-study-rooms'),
        'settings_invalid_room_review' => __('Settings were not saved. Choose a valid email approval link duration and enter a positive number of days within the supported date range.', 'community-calendar-study-rooms'),
        'test_email_sent' => __('WordPress accepted the test email. Check the staff notification inbox and spam folder.', 'community-calendar-study-rooms'),
        'test_email_failed' => __('The test email could not be sent. Check the site error log and mail configuration.', 'community-calendar-study-rooms'),
        'settings_invalid' => __('Settings were not saved. Check the calendar title, booking limits and hours, registration capacity and cutoff, email address, colors, booking types, and event categories.', 'community-calendar-study-rooms'),
        'calendar_reset_confirmation' => __('The calendar was not reset. Type the confirmation phrase shown for the selected calendar.', 'community-calendar-study-rooms'),
        'calendar_reset_failed' => __('The calendar could not be reset. Check the site error log.', 'community-calendar-study-rooms'),
        'calendar_reset_partial' => __('The reset stopped. Some records may already have been removed because MyISAM cannot roll back changes. Check the site error log and restore the backup if needed.', 'community-calendar-study-rooms'),
        'calendar_reset_staff_done' => __('Staff calendar entries and their linked reservations were removed.', 'community-calendar-study-rooms'),
        'calendar_reset_events_done' => __('Events, room bookings, and related records were removed. Staff entries and their linked room bookings were kept.', 'community-calendar-study-rooms'),
    );
    $key = sanitize_key(wp_unslash($_GET['calsys_notice']));
    if (isset($notices[$key])) {
        $message = $notices[$key];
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
        $class = $key === 'staff_recurring_double_bookings' ? 'notice-warning' : 'notice-info';
        printf('<div class="notice %s is-dismissible"><p>%s</p></div>', esc_attr($class), esc_html($message));
    }
}