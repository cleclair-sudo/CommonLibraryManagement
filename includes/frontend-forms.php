<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_calendar_icon($name) {
    $paths = array(
        'print' => '<path d="M6 9V3h12v6M6 18H3v-9h18v9h-3M6 14h12v7H6z"/><path d="M17 12h1"/>',
        'newsletter' => '<path d="M14 3H5v18h14V8zM14 3v5h5M8 12h8M8 16h8"/>',
        'subscribe' => '<circle cx="5" cy="19" r="1"/><path d="M4 11a9 9 0 0 1 9 9M4 4a16 16 0 0 1 16 16"/>',
        'login' => '<path d="M14 3h6v18h-6M3 12h12M10 7l5 5-5 5"/>',
        'logout' => '<path d="M10 3H4v18h6M9 12h12M16 7l5 5-5 5"/>',
    );
    return '<svg class="calsys-toolbar-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}

function calsys_calendar_return_url() {
    $return_url = get_permalink(get_queried_object_id());
    if (!$return_url) {
        $return_url = home_url('/');
    }
    $month = sanitize_text_field(wp_unslash($_GET['calsys_month'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}$/', $month)) {
        $return_url = add_query_arg('calsys_month', $month, $return_url);
    }
    if (isset($_GET['calsys_view']) || isset($_GET['calsys_date'])) {
        list($view, $date) = calsys_calendar_view_state(calsys_calendar_month());
        $return_url = add_query_arg(array('calsys_view' => $view, 'calsys_date' => $date->format('Y-m-d'), 'calsys_month' => $date->format('Y-m')), $return_url);
    }
    $categories = calsys_selected_event_categories();
    if ($categories) {
        $return_url = add_query_arg('calsys_category', $categories, $return_url);
    }
    $staff_types = calsys_selected_staff_types();
    if ($staff_types) {
        $return_url = add_query_arg('calsys_staff_type', $staff_types, $return_url);
    }
    foreach (array('calsys_recurring', 'calsys_series') as $filter) {
        $value = calsys_event_group_filter($filter);
        if ($value !== 'all') {
            $return_url = add_query_arg($filter, $value, $return_url);
        }
    }

    return $return_url;
}

/** Renders staff sign-in status and a login link that returns to the calendar. */
function calsys_staff_access_link($action = 'room', $icon_only = false) {
    calsys_disable_calendar_page_cache();
    $return_url = calsys_calendar_return_url();
    $logged_in = is_user_logged_in();
    $staff = current_user_can('manage_calendar_system');
    $label = $logged_in ? __('Log out', 'community-calendar-study-rooms') : __('Staff login', 'community-calendar-study-rooms');
    if ($logged_in && $staff) {
        $label = __('Staff log out', 'community-calendar-study-rooms');
    }
    $url = $logged_in ? wp_logout_url($return_url) : wp_login_url($return_url);
    $attributes = '';
    if ($icon_only) {
        $attributes = ' class="calsys-access-icon" aria-label="' . esc_attr($label) .
            '" title="' . esc_attr($label) . '"';
    }
    $content = $icon_only ? calsys_calendar_icon($logged_in ? 'logout' : 'login') : esc_html($label);
    $link = '<a href="' . esc_url($url) . '"' . $attributes . '>' . $content . '</a>';

    if (!$logged_in) {
        return '<nav class="calsys-access-links" aria-label="' . esc_attr__('Staff access', 'community-calendar-study-rooms') . '">' .
            $link .
            '</nav>';
    }

    if (!$staff) {
        return '<nav class="calsys-access-links" aria-label="' . esc_attr__('Staff access', 'community-calendar-study-rooms') . '">' .
            '<span class="calsys-access-status">' . esc_html__('You are signed in, but this account does not have calendar staff access.', 'community-calendar-study-rooms') . '</span>' .
            $link .
            '</nav>';
    }

    $output = '<nav class="calsys-access-links" aria-label="' . esc_attr__('Staff access', 'community-calendar-study-rooms') . '">';
    if ($action === 'staff') {
        $output .= '<button class="calsys-day-action" type="button" data-calsys-open-staff>' . esc_html__('Add staff time', 'community-calendar-study-rooms') . '</button>';
    }
    $output .= $link;
    return $output . '</nav>';
}

function calsys_event_count_visibility_field($show = true, $show_capacity = true) {
    ob_start();
    ?>
    <p class="calsys-form-wide"><label class="calsys-checkbox-label"><input name="show_registration_counts" type="checkbox" value="1" <?php checked($show); ?>> <?php esc_html_e('Show attendee count publicly', 'community-calendar-study-rooms'); ?></label><input type="hidden" name="show_registration_counts_present" value="1"></p>
    <p class="calsys-form-wide"><label class="calsys-checkbox-label"><input name="show_registration_capacity" type="checkbox" value="1" <?php checked($show_capacity); ?>> <?php esc_html_e('Show registration capacity publicly', 'community-calendar-study-rooms'); ?></label><input type="hidden" name="show_registration_capacity_present" value="1"></p>
    <?php
    return ob_get_clean();
}

function calsys_event_series_field($selected_id = 0) {
    global $wpdb;
    $series = $wpdb->get_results("SELECT id, name FROM " . calsys_table('series') . " ORDER BY name ASC, id ASC");
    if (!is_array($series)) {
        error_log('CommonCalendar: unable to load event series: ' . $wpdb->last_error);
        wp_die(esc_html__('Event series could not be loaded. Please check the site error log.', 'community-calendar-study-rooms'));
    }
    ob_start();
    ?>
    <p class="calsys-form-wide"><label><?php esc_html_e('Event series', 'community-calendar-study-rooms'); ?>
        <select name="series_id">
            <option value="0"><?php esc_html_e('No series', 'community-calendar-study-rooms'); ?></option>
            <option value="new"><?php esc_html_e('Create a new series', 'community-calendar-study-rooms'); ?></option>
            <?php foreach ($series as $item) : ?><option value="<?php echo esc_attr($item->id); ?>" <?php selected((int) $item->id, (int) $selected_id); ?>><?php echo esc_html($item->name); ?></option><?php endforeach; ?>
        </select></label></p>
    <p class="calsys-form-wide" data-calsys-series-name><label><?php esc_html_e('New series name (only when creating a series)', 'community-calendar-study-rooms'); ?><input name="series_name" type="text" maxlength="200"></label></p>
    <?php
    return ob_get_clean();
}

function calsys_recurrence_fields($frequency = 'daily') {
    ob_start();
    ?>
    <p data-calsys-recurrence-field hidden>
        <label>
            <?php esc_html_e('Repeat', 'community-calendar-study-rooms'); ?>
            <select name="recurrence_frequency">
                <option value="daily" <?php selected($frequency, 'daily'); ?>><?php esc_html_e('Daily', 'community-calendar-study-rooms'); ?></option>
                <option value="weekly" <?php selected($frequency, 'weekly'); ?>><?php esc_html_e('Weekly', 'community-calendar-study-rooms'); ?></option>
                <option value="biweekly" <?php selected($frequency, 'biweekly'); ?>><?php esc_html_e('Every two weeks', 'community-calendar-study-rooms'); ?></option>
                <option value="monthly" <?php selected($frequency, 'monthly'); ?>><?php esc_html_e('Monthly', 'community-calendar-study-rooms'); ?></option>
            </select>
        </label>
    </p>
    <p data-calsys-recurrence-field hidden>
        <label>
            <?php esc_html_e('Stop repeating by', 'community-calendar-study-rooms'); ?>
            <select name="recurrence_end_type" data-calsys-recurrence-end>
                <option value="count"><?php esc_html_e('Number of occurrences', 'community-calendar-study-rooms'); ?></option>
                <option value="date"><?php esc_html_e('End date', 'community-calendar-study-rooms'); ?></option>
            </select>
        </label>
    </p>
    <p data-calsys-recurrence-field hidden data-calsys-occurrences>
        <label>
            <?php esc_html_e('Occurrences (maximum 100)', 'community-calendar-study-rooms'); ?>
            <input name="recurrence_count" type="number" min="2" max="100" value="10">
        </label>
    </p>
    <p data-calsys-recurrence-field hidden data-calsys-end-date>
        <label>
            <?php esc_html_e('Repeat through', 'community-calendar-study-rooms'); ?>
            <input name="recurrence_until" type="date">
        </label>
    </p>
    <?php
    return ob_get_clean();
}

function calsys_event_room_buffer_field($minutes = 0) {
    ob_start();
    ?>
    <p class="calsys-form-wide"><label>
        <?php esc_html_e('Setup / cleanup time', 'community-calendar-study-rooms'); ?>
        <select name="room_buffer_minutes">
            <option value="0" <?php selected((int) $minutes, 0); ?>><?php esc_html_e('No additional time', 'community-calendar-study-rooms'); ?></option>
            <option value="30" <?php selected((int) $minutes, 30); ?>><?php esc_html_e('Add 30 minutes before and after', 'community-calendar-study-rooms'); ?></option>
            <option value="60" <?php selected((int) $minutes, 60); ?>><?php esc_html_e('Add 1 hour before and after', 'community-calendar-study-rooms'); ?></option>
        </select>
    </label><span class="description"><?php esc_html_e('Adds room time before and after the event. Staff see the extended times on calendars; visitors see only the original event times. Applies only when a room is selected.', 'community-calendar-study-rooms'); ?></span></p>
    <?php
    return ob_get_clean();
}

function calsys_event_staff_field() {
    ob_start();
    ?>
    <p class="calsys-form-wide">
        <input type="hidden" name="add_to_staff_calendar_present" value="1">
        <label class="calsys-checkbox-label"><input type="checkbox" name="add_to_staff_calendar" value="1"> <?php esc_html_e('Add to staff calendar', 'community-calendar-study-rooms'); ?></label>
        <span class="description"><?php esc_html_e('Creates a separate staff entry with the event title, times, description, and initials. Room information is added to its notes without reserving the room twice. Later changes are independent; selecting this again creates another copy.', 'community-calendar-study-rooms'); ?></span>
    </p>
    <?php
    return ob_get_clean();
}

function calsys_event_room_booking_field($create = true) {
    ob_start();
    ?>
    <p class="calsys-form-wide">
        <input type="hidden" name="create_room_booking_present" value="1">
        <label class="calsys-checkbox-label"><input type="checkbox" name="create_room_booking" value="1" <?php checked($create); ?>> <?php esc_html_e('Create a separate room booking', 'community-calendar-study-rooms'); ?></label>
        <span class="description"><?php esc_html_e('The selected room remains the event location. This option also creates a room booking with the event initials and any setup/cleanup time. Room bookings are edited or cancelled separately; selecting this again creates new bookings.', 'community-calendar-study-rooms'); ?></span>
    </p>
    <?php
    return ob_get_clean();
}

function calsys_front_event_form() {
    if (!current_user_can('manage_calendar_system')) {
        return '';
    }

    $categories = calsys_event_categories();
    $rooms = calsys_all_rooms();
    $registration_defaults = calsys_get_settings()['event_registration'];
    ob_start();
    ?>
    <dialog class="calsys-modal calsys-event-dialog" aria-label="<?php esc_attr_e('Event editor', 'community-calendar-study-rooms'); ?>">
        <section class="calsys-action-card calsys-event-editor">
            <div class="calsys-action-card-heading">
                <span class="calsys-action-kicker"><?php esc_html_e('Staff tools', 'community-calendar-study-rooms'); ?></span>
                <div class="calsys-dialog-title-row">
                    <h2><?php esc_html_e('Add an event', 'community-calendar-study-rooms'); ?></h2>
                    <button class="calsys-dialog-close" type="button" data-calsys-close-event aria-label="<?php esc_attr_e('Close event editor', 'community-calendar-study-rooms'); ?>">&times;</button>
                </div>
                <p><?php esc_html_e('Start with the basics below. Expand a section only when you need more options.', 'community-calendar-study-rooms'); ?></p>
            </div>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="calsys-form calsys-action-form calsys-event-form"<?php echo calsys_calendar_room_conflict_attributes(); ?>>
                <?php wp_nonce_field('calsys_front_save_event'); ?>
                <input type="hidden" name="action" value="calsys_front_save_event">
                <input type="hidden" name="event_id" value="0">
                <section class="calsys-form-section">
                    <h3><?php esc_html_e('Event basics', 'community-calendar-study-rooms'); ?></h3>
                    <div class="calsys-form-grid">
                    <p class="calsys-form-wide"><label><?php esc_html_e('Event title', 'community-calendar-study-rooms'); ?><input name="title" type="text" maxlength="200" required></label></p>
                    <p><label><?php esc_html_e('Your initials', 'community-calendar-study-rooms'); ?><input name="staff_initials" type="text" maxlength="10" required></label><span data-calsys-saved-initials></span></p>
                    <p><label><?php esc_html_e('Category', 'community-calendar-study-rooms'); ?><select name="category"><?php foreach ($categories as $key => $category_data) : 
                        $label = is_array($category_data) ? ($category_data['label'] ?? '') : $category_data;
                        ?><option value="<?php echo esc_attr($key); ?>" <?php selected($key, 'adult'); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label></p>
                    <p><label><?php esc_html_e('Visibility', 'community-calendar-study-rooms'); ?><select name="status"><option value="published"><?php esc_html_e('Published', 'community-calendar-study-rooms'); ?></option><option value="draft"><?php esc_html_e('Draft', 'community-calendar-study-rooms'); ?></option></select></label></p>
                    <?php echo calsys_datetime_fields('starts_at', __('Starts', 'community-calendar-study-rooms'), '', calsys_get_settings()['calendar_display']['event_time_step']); ?>
                    <?php echo calsys_datetime_fields('ends_at', __('Ends', 'community-calendar-study-rooms'), '', calsys_get_settings()['calendar_display']['event_time_step']); ?>
                    <p class="calsys-form-wide" data-calsys-series-scope hidden><label><?php esc_html_e('Apply changes to', 'community-calendar-study-rooms'); ?>
                        <select name="event_scope"><option value="one"><?php esc_html_e('This event only', 'community-calendar-study-rooms'); ?></option><option value="future"><?php esc_html_e('This and future recurring events', 'community-calendar-study-rooms'); ?></option><option value="all"><?php esc_html_e('All recurring events', 'community-calendar-study-rooms'); ?></option></select></label>
                        <span class="description"><?php esc_html_e('All shown fields, including room and equipment, replace the values for selected events. Dates shift by the same amount; registrations stay with each event.', 'community-calendar-study-rooms'); ?></span></p>
                    </div>
                </section>
                <h3><?php esc_html_e('Optional settings', 'community-calendar-study-rooms'); ?></h3>
                <p><?php esc_html_e('The sections below are optional. Open only what you need.', 'community-calendar-study-rooms'); ?></p>
                <details class="calsys-form-section calsys-event-options">
                    <summary><?php esc_html_e('Description and images', 'community-calendar-study-rooms'); ?></summary>
                    <div class="calsys-form-grid">
                        <p class="calsys-form-wide"><label><?php esc_html_e('Description', 'community-calendar-study-rooms'); ?><textarea name="description" rows="3"></textarea></label></p>
                        <div class="calsys-form-wide"><?php echo calsys_event_image_field(); ?></div>
                    </div>
                </details>
                <details class="calsys-form-section calsys-event-options">
                    <summary><?php esc_html_e('Repeat and series', 'community-calendar-study-rooms'); ?></summary>
                    <div class="calsys-form-grid">
                    <p class="calsys-form-wide" data-calsys-recurrence-toggle-row><label class="calsys-checkbox-label"><input name="recurring" type="checkbox" value="1" data-calsys-toggle-recurrence> <?php esc_html_e('Repeat this event', 'community-calendar-study-rooms'); ?></label></p>
                    <p class="calsys-form-wide" data-calsys-register-recurrences hidden><label class="calsys-checkbox-label"><input name="register_all_recurrences" type="checkbox" value="1"> <?php esc_html_e('Let attendees register for all recurring events', 'community-calendar-study-rooms'); ?></label></p>
                    <?php echo calsys_recurrence_fields(); ?>
                    <?php echo calsys_event_series_field(); ?>
                    </div>
                </details>
                <details class="calsys-form-section calsys-event-options">
                    <summary><?php esc_html_e('Room, Staff & Equipment', 'community-calendar-study-rooms'); ?></summary>
                    <div class="calsys-form-grid">
                    <?php echo calsys_event_staff_field(); ?>
                    <p class="calsys-form-wide"><label><?php esc_html_e('Room (optional)', 'community-calendar-study-rooms'); ?>
                        <select name="room_id" data-calsys-room-select>
                            <option value=""><?php esc_html_e('No room selected', 'community-calendar-study-rooms'); ?></option>
                            <?php foreach ($rooms as $room) : ?><option value="<?php echo esc_attr($room->id); ?>"><?php echo esc_html(calsys_room_option_label($room)); ?></option><?php endforeach; ?>
                        </select>
                    </label></p>
                    <?php if (!$rooms) : ?><p class="calsys-form-wide description"><?php esc_html_e('Add a room in Settings before reserving one for an event.', 'community-calendar-study-rooms'); ?></p><?php endif; ?>
                    <?php echo calsys_event_room_booking_field(); ?>
                    <?php echo calsys_event_room_buffer_field(); ?>
                    <div class="calsys-form-wide"><?php echo calsys_equipment_fields(); ?></div>
                    </div>
                </details>
                <details class="calsys-form-section calsys-event-options">
                    <summary><?php esc_html_e('Registration and capacity', 'community-calendar-study-rooms'); ?></summary>
                    <div class="calsys-form-grid">
                    <p><label><?php esc_html_e('Registration limit (0 means unlimited)', 'community-calendar-study-rooms'); ?><input name="capacity" type="number" min="0" step="1" value="0"></label></p>
                    <?php echo calsys_event_count_visibility_field(); ?>
                    <div class="calsys-form-wide"><?php echo calsys_event_registration_editor(
                        !empty($registration_defaults['enabled_by_default']),
                        $registration_defaults['default_fields']
                    ); ?></div>
                    </div>
                </details>
                <?php if (calsys_smm_facebook_ready()) : ?>
                    <details class="calsys-form-section calsys-event-options">
                        <summary><?php esc_html_e('Publish to Facebook', 'community-calendar-study-rooms'); ?></summary>
                        <input type="hidden" name="facebook_schedule_present" value="1">
                        <p><label class="calsys-checkbox-label"><input type="checkbox" name="facebook_schedule" value="1"> <?php esc_html_e('Post to Facebook before each event', 'community-calendar-study-rooms'); ?></label></p>
                        <p><label><?php esc_html_e('Days before the event', 'community-calendar-study-rooms'); ?>
                            <input type="number" name="facebook_days_before" min="0" max="365" step="1" value="7">
                        </label></p>
                        <p><?php echo esc_html(sprintf(__('Posts are scheduled at %s in the site timezone when you save. Recurring events schedule one post per occurrence; a single event schedules one post. Only published events post. Overdue posts are sent on the next WordPress check, before the event starts.', 'community-calendar-study-rooms'), calsys_smm_settings()['post_time'])); ?></p>
                        <p><?php esc_html_e('These are Page posts, not Facebook Events. Uncheck to cancel pending posts. Editing never reposts an occurrence already attempted; review results in SMM before posting manually.', 'community-calendar-study-rooms'); ?></p>
                        <p data-calsys-facebook-status role="status"></p>
                        <button type="submit"><?php esc_html_e('Save event and Facebook settings', 'community-calendar-study-rooms'); ?></button>
                    </details>
                <?php endif; ?>
                <div class="calsys-action-buttons">
                    <button type="submit" data-calsys-save-event><?php esc_html_e('Save event', 'community-calendar-study-rooms'); ?></button>
                    <button class="calsys-button-secondary" data-calsys-reset-event type="button"><?php esc_html_e('Clear form', 'community-calendar-study-rooms'); ?></button>
                </div>
            </form>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="calsys-delete-form" data-calsys-delete-event-form hidden>
                <?php wp_nonce_field('calsys_front_delete_event'); ?>
                <input type="hidden" name="action" value="calsys_front_delete_event">
                <input type="hidden" name="event_id" value="0">
                <details class="calsys-event-options">
                    <summary><?php esc_html_e('Message to attendees (optional)', 'community-calendar-study-rooms'); ?></summary>
                    <label><?php esc_html_e('Message to registered and waitlisted attendees (optional)', 'community-calendar-study-rooms'); ?><textarea name="cancellation_comment" rows="3" maxlength="4000"></textarea></label>
                </details>
                <button class="calsys-delete-button" type="submit"><?php esc_html_e('Delete event', 'community-calendar-study-rooms'); ?></button>
                <p><?php esc_html_e('Deleting this event deletes its registrations. Separate room bookings and staff entries remain and must be cancelled separately. Attendees are emailed if the event has not ended.', 'community-calendar-study-rooms'); ?></p>
            </form>
        </section>
    </dialog>
    <?php
    return ob_get_clean();
}

function calsys_front_staff_form() {
    if (!current_user_can('manage_calendar_system')) {
        return '';
    }
    $types = calsys_staff_types();
    $rooms = calsys_all_rooms();
    ob_start();
    ?>
    <dialog class="calsys-modal calsys-staff-dialog" aria-label="<?php esc_attr_e('Staff time editor', 'community-calendar-study-rooms'); ?>">
        <section class="calsys-action-card calsys-staff-editor" id="calsys-staff-editor">
            <div class="calsys-action-card-heading">
                <span class="calsys-action-kicker"><?php esc_html_e('Staff tools', 'community-calendar-study-rooms'); ?></span>
                <div class="calsys-dialog-title-row">
                    <h2><?php esc_html_e('Add staff time', 'community-calendar-study-rooms'); ?></h2>
                    <button class="calsys-dialog-close" type="button" data-calsys-close-staff aria-label="<?php esc_attr_e('Close staff time editor', 'community-calendar-study-rooms'); ?>">&times;</button>
                </div>
                <p><?php esc_html_e('Schedule a meeting, sick time, comp time, or another staff booking.', 'community-calendar-study-rooms'); ?></p>
            </div>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="calsys-form calsys-action-form"<?php echo calsys_calendar_room_conflict_attributes(); ?>>
                <?php wp_nonce_field('calsys_front_save_staff_entry'); ?>
                <input type="hidden" name="action" value="calsys_front_save_staff_entry">
                <input type="hidden" name="entry_id" value="0">
                <div class="calsys-form-grid">
                    <p><label><?php esc_html_e('Title', 'community-calendar-study-rooms'); ?><input name="title" type="text" maxlength="200" required></label></p>
                    <p><label><?php esc_html_e('Your initials', 'community-calendar-study-rooms'); ?><input name="staff_initials" type="text" maxlength="10" required></label><span data-calsys-saved-initials></span></p>
                    <p><label><?php esc_html_e('Type', 'community-calendar-study-rooms'); ?><select name="entry_type"><?php foreach ($types as $key => $label) : ?><option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label></p>
                    <?php echo calsys_datetime_fields('starts_at', __('Starts', 'community-calendar-study-rooms'), '', calsys_get_settings()['calendar_display']['staff_time_step']); ?>
                    <?php echo calsys_datetime_fields('ends_at', __('Ends', 'community-calendar-study-rooms'), '', calsys_get_settings()['calendar_display']['staff_time_step']); ?>
                    <p class="calsys-form-wide"><label class="calsys-checkbox-label"><input name="all_day" type="checkbox" value="1"> <?php esc_html_e('All day (uses the start and end dates)', 'community-calendar-study-rooms'); ?></label></p>
                    <p class="calsys-form-wide" data-calsys-staff-scope hidden><label><?php esc_html_e('Apply changes to', 'community-calendar-study-rooms'); ?>
                        <select name="staff_scope">
                            <option value="one"><?php esc_html_e('This entry only', 'community-calendar-study-rooms'); ?></option>
                            <option value="future"><?php esc_html_e('This and future entries', 'community-calendar-study-rooms'); ?></option>
                            <option value="all"><?php esc_html_e('All recurring entries', 'community-calendar-study-rooms'); ?></option>
                        </select></label>
                        <span class="description"><?php esc_html_e('All shown fields apply to the selected entries. Dates shift by the same amount; room conflicts prevent the group edit.', 'community-calendar-study-rooms'); ?></span></p>
                    <p class="calsys-form-wide"><label><?php esc_html_e('Additional notes (optional)', 'community-calendar-study-rooms'); ?><textarea name="notes" rows="3" maxlength="4000"></textarea></label></p>
                    <div class="calsys-form-wide" data-calsys-staff-repeat>
                        <p><label class="calsys-checkbox-label"><input name="recurring" type="checkbox" value="1" data-calsys-toggle-recurrence> <?php esc_html_e('Recurring entry', 'community-calendar-study-rooms'); ?></label></p>
                        <?php echo calsys_recurrence_fields('weekly'); ?>
                        <p class="description" data-calsys-recurrence-field hidden><?php esc_html_e('Repeats keep the same local time, up to 100 entries or an end date within two years. Selected rooms are booked for every entry, even if there are double bookings.', 'community-calendar-study-rooms'); ?></p>
                    </div>
                    <p class="calsys-form-wide"><label><?php esc_html_e('Room (optional)', 'community-calendar-study-rooms'); ?>
                        <select name="room_id" data-calsys-room-select>
                            <option value=""><?php esc_html_e('No room reservation', 'community-calendar-study-rooms'); ?></option>
                            <?php foreach ($rooms as $room) : ?><option value="<?php echo esc_attr($room->id); ?>"><?php echo esc_html(calsys_room_option_label($room)); ?></option><?php endforeach; ?>
                        </select>
                    </label></p>
                    <?php if (!$rooms) : ?><p class="calsys-form-wide description"><?php esc_html_e('Add a room in Settings before reserving one for staff time.', 'community-calendar-study-rooms'); ?></p><?php endif; ?>
                </div>
                <div class="calsys-action-buttons">
                    <button type="submit" data-calsys-save-staff><?php esc_html_e('Save staff entry', 'community-calendar-study-rooms'); ?></button>
                    <button class="calsys-button-secondary" data-calsys-reset-staff type="button"><?php esc_html_e('Clear form', 'community-calendar-study-rooms'); ?></button>
                </div>
            </form>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="calsys-delete-form" data-calsys-delete-staff-form hidden>
                <?php wp_nonce_field('calsys_front_delete_staff_entry'); ?>
                <input type="hidden" name="action" value="calsys_front_delete_staff_entry">
                <input type="hidden" name="entry_id" value="0">
                <input type="hidden" name="calsys_frontend" value="1">
                <button class="calsys-delete-button" type="submit"><?php esc_html_e('Delete staff entry', 'community-calendar-study-rooms'); ?></button>
            </form>
        </section>
    </dialog>
    <?php
    return ob_get_clean();
}

/** Builds time options with 12-hour labels and machine-readable 24-hour values. */
function calsys_room_time_options($increment = 0, $step = 15, $selected_time = '') {
    static $cache = array();
    $cache_key = $increment . ':' . $step . ':' . $selected_time;
    if (isset($cache[$cache_key])) {
        return $cache[$cache_key];
    }
    $html = '<option value="">' . esc_html__('Choose a time', 'community-calendar-study-rooms') . '</option>';
    $times = array();
    for ($minutes = 0; $minutes < 1440; $minutes += $step) {
        if ($increment > 0 && $minutes % $increment !== 0) {
            continue;
        }
        $times[] = sprintf('%02d:%02d', (int) floor($minutes / 60), $minutes % 60);
    }
    if (preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $selected_time) && !in_array($selected_time, $times, true)) {
        $times[] = $selected_time;
        sort($times);
    }
    foreach ($times as $time) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i', '2000-01-01 ' . $time, wp_timezone());
        $html .= '<option value="' . esc_attr($time) . '"' . ($time === $selected_time ? ' selected' : '') . '>' . esc_html(wp_date('g:i A', $date->getTimestamp(), wp_timezone())) . '</option>';
    }
    $cache[$cache_key] = $html;
    return $html;
}

/** Renders separate date and 12-hour time controls for an event or staff entry. */
function calsys_datetime_fields($name, $label, $value = '', $step = 1) {
    $date = $value !== '' ? substr($value, 0, 10) : '';
    $time = $value !== '' ? substr($value, 11, 5) : '';
    return '<fieldset class="calsys-datetime-fields"><legend>' . esc_html($label) . '</legend>' .
        '<label>' . esc_html__('Date', 'community-calendar-study-rooms') . '<input type="date" name="' . esc_attr($name) . '_date" value="' . esc_attr($date) . '" required></label>' .
        '<label>' . esc_html__('Time', 'community-calendar-study-rooms') . '<select name="' . esc_attr($name) . '_time"' . ($step > 1 ? ' data-calsys-existing-time-select' : '') . ' required>' .
        calsys_room_time_options(0, $step, $time) . '</select></label></fieldset>';
}

/** Adds the configuration needed for live room-availability checks. */
function calsys_room_availability_attributes($staff) {
    return ' data-calsys-room-availability data-ajax-url="' . esc_url(admin_url('admin-ajax.php')) .
        '" data-availability-nonce="' . esc_attr(wp_create_nonce('calsys_room_availability')) .
        '" data-staff-booking="' . ($staff ? '1' : '0') . '"';
}

function calsys_calendar_room_conflict_attributes() {
    return ' data-calsys-calendar-room-conflict data-ajax-url="' . esc_url(admin_url('admin-ajax.php')) .
        '" data-conflict-nonce="' . esc_attr(wp_create_nonce('calsys_calendar_room_conflict')) .
        '" data-conflict-message="' . esc_attr__('Selected room not available for that time.', 'community-calendar-study-rooms') .
        '" data-conflict-error="' . esc_attr__('Room availability could not be checked. Please try again.', 'community-calendar-study-rooms') . '"';
}

function calsys_public_room_program_fields() {
    ob_start();
    ?>
    <details class="calsys-form-section" data-calsys-non-library-program>
        <summary><?php esc_html_e('Public non-library program', 'community-calendar-study-rooms'); ?></summary>
        <input type="hidden" name="public_program_present" value="1">
        <p><label class="calsys-checkbox-label"><input type="checkbox" name="public_program" value="1" data-calsys-toggle-program> <?php esc_html_e('Create public non-library program', 'community-calendar-study-rooms'); ?></label></p>
        <div data-calsys-program-fields>
            <p><label><?php esc_html_e('Public title', 'community-calendar-study-rooms'); ?><input type="text" name="public_program_title" maxlength="200"></label></p>
            <p><label><?php esc_html_e('Public description', 'community-calendar-study-rooms'); ?><textarea name="public_program_description" rows="3"></textarea></label></p>
        </div>
        <p class="description"><?php esc_html_e('The public program follows this booking and is excluded from upcoming event cards.', 'community-calendar-study-rooms'); ?></p>
    </details>
    <?php
    return ob_get_clean();
}

function calsys_public_request_program_fields() {
    ob_start();
    ?>
    <details class="calsys-form-section" data-calsys-non-library-program>
        <summary><?php esc_html_e('Add to our public calendar?', 'community-calendar-study-rooms'); ?></summary>
        <input type="hidden" name="public_program_present" value="1">
        <p><label class="calsys-checkbox-label"><input type="checkbox" name="public_program" value="1" data-calsys-toggle-program> <?php esc_html_e('Request a public calendar listing', 'community-calendar-study-rooms'); ?></label></p>
        <div data-calsys-program-fields>
            <p><label><?php esc_html_e('Title', 'community-calendar-study-rooms'); ?><input type="text" name="public_program_title" maxlength="200"></label></p>
            <p><label><?php esc_html_e('Description', 'community-calendar-study-rooms'); ?><textarea name="public_program_description" rows="3"></textarea></label></p>
        </div>
        <p class="description"><?php esc_html_e('Staff will review the listing before it appears on the public calendar.', 'community-calendar-study-rooms'); ?></p>
    </details>
    <?php
    return ob_get_clean();
}

function calsys_room_availability_messages($staff = false) {
    $html = '<div class="calsys-room-availability calsys-form-wide" aria-live="polite" data-calsys-availability ' .
        'data-closed="' . esc_attr__('The room is closed on this date.', 'community-calendar-study-rooms') . '" ' .
        'data-outside="' . esc_attr__('This booking is outside opening hours. Staff can still book it.', 'community-calendar-study-rooms') . '" ' .
        'data-buffer-outside="' . esc_attr__('Setup and cleanup time must fit within opening hours.', 'community-calendar-study-rooms') . '" ' .
        'data-conflict="' . esc_attr($staff
            ? __('This room is already requested or booked for that time. Choose another time or acknowledge the double booking below.', 'community-calendar-study-rooms')
            : __('This room is already requested or booked for that time. Choose another time or room.', 'community-calendar-study-rooms')) . '" ' .
        'data-series-conflict="' . esc_attr__('This occurrence conflicts with another booking and will be skipped.', 'community-calendar-study-rooms') . '" ' .
        'data-buffer-day="' . esc_attr__('Setup and cleanup time must stay within the selected day.', 'community-calendar-study-rooms') . '" ' .
        'data-error="' . esc_attr__('Room availability could not be checked. Please try again; the final check happens when you save.', 'community-calendar-study-rooms') . '"></div>';
    if ($staff) {
        $html .= '<p class="calsys-form-wide" data-calsys-conflict-ack hidden><label class="calsys-checkbox-label">' .
            '<input type="checkbox" name="confirm_room_conflict" value="1" disabled> ' .
            esc_html__('I understand this is double booking something already on this calendar.', 'community-calendar-study-rooms') .
            '</label></p>';
    }
    return $html;
}

/** Renders the room-request form, with staff booking and edit controls when authorized. */
function calsys_front_room_form($standalone = false) {
    global $wpdb;
    // the request page is always the public form, even if you're logged in as staff
    $staff_booking = !$standalone && current_user_can('manage_calendar_system');
    $room_visibility = $staff_booking ? '' : ' AND hide_public_requests = 0';
    $rooms = $wpdb->get_results("SELECT id, name, capacity FROM " . calsys_table('rooms') . " WHERE active = 1" . $room_visibility . " ORDER BY name ASC");
    if (!is_array($rooms)) {
        error_log('CommonCalendar: unable to load rooms for booking: ' . $wpdb->last_error);
        return '<section class="calsys-action-card"><p>' . esc_html__('Rooms could not be loaded. Please try again later.', 'community-calendar-study-rooms') . '</p></section>';
    }
    if (!$rooms) {
        return '<section class="calsys-action-card"><p>' . esc_html__('Room requests are not available right now.', 'community-calendar-study-rooms') . '</p></section>';
    }
    $booking_rules = calsys_get_settings()['booking_rules'];
    $room_requests_settings = calsys_get_settings()['room_requests'];
    $approval_required = (bool) calsys_get_settings()['room_approval_required'];
    $time_options = calsys_room_time_options($staff_booking ? 0 : (int) $booking_rules['time_increment'], calsys_get_settings()['calendar_display']['room_time_step']);
    
    $latest_booking_date = !$staff_booking && $booking_rules['max_advance_days'] > 0
        ? DateTimeImmutable::createFromFormat('!Y-m-d', current_time('Y-m-d'), wp_timezone())
            ->modify('+' . (int) $booking_rules['max_advance_days'] . ' days')->format('Y-m-d')
        : '';
    $latest_month_date = !$staff_booking ? calsys_advance_booking_last_date($booking_rules['max_advance_months']) : '';
    if ($latest_month_date !== '' && ($latest_booking_date === '' || $latest_month_date < $latest_booking_date)) {
        $latest_booking_date = $latest_month_date;
    }
    
    ob_start();
    ?>
    <?php if ($standalone) : ?>
        <button class="calsys-day-action calsys-request-room" type="button" data-calsys-open-room><?php esc_html_e('Request a room', 'community-calendar-study-rooms'); ?></button>
    <?php endif; ?>
    <dialog class="calsys-modal calsys-room-dialog" aria-label="<?php esc_attr_e('Room booking form', 'community-calendar-study-rooms'); ?>">
    <section class="calsys-action-card calsys-room-request" id="calsys-room-request">
        <div class="calsys-action-card-heading">
            <span class="calsys-action-kicker"><?php echo $staff_booking ? esc_html__('Staff tools', 'community-calendar-study-rooms') : esc_html__('Room booking', 'community-calendar-study-rooms'); ?></span>
            <div class="calsys-dialog-title-row">
                <h2><?php echo $staff_booking ? esc_html__('Add a booking', 'community-calendar-study-rooms') : esc_html__('Request a study room', 'community-calendar-study-rooms'); ?></h2>
                <button class="calsys-dialog-close" type="button" data-calsys-close-room aria-label="<?php esc_attr_e('Close room booking form', 'community-calendar-study-rooms'); ?>">&times;</button>
            </div>
            <p><?php
                if ($staff_booking) {
                    esc_html_e('Bookings are private by default. Check Public event to publish this booking on the calendar.', 'community-calendar-study-rooms');
                } elseif ($approval_required) {
                    esc_html_e('Choose a room and time. Your request will be sent to staff for approval.', 'community-calendar-study-rooms');
                } else {
                    esc_html_e('Choose a room and time. Valid requests are confirmed immediately unless you request a public calendar listing.', 'community-calendar-study-rooms');
                }
            ?></p>
        </div>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="calsys-form calsys-action-form"<?php echo calsys_room_availability_attributes($staff_booking); ?> data-advance-booking-message="<?php echo esc_attr($room_requests_settings['advance_booking_message']); ?>" data-max-advance-months="<?php echo esc_attr((int) ($booking_rules['max_advance_months'] ?? 0)); ?>">
            <?php if ($staff_booking) : ?>
                <?php wp_nonce_field('calsys_front_staff_booking', '_wpnonce_booking'); ?>
            <?php else : ?>
                <?php wp_nonce_field('calsys_request_room'); ?>
            <?php endif; ?>
            <?php if ($staff_booking) : wp_nonce_field('calsys_front_save_event'); endif; ?>
            <input type="hidden" name="action" value="calsys_request_room">
            <input type="hidden" name="calsys_frontend" value="1">
            <?php if ($staff_booking) : ?><input type="hidden" name="booking_id" value="0"><?php endif; ?>
            <?php if ($staff_booking) : ?><input type="hidden" name="staff_booking" value="1"><?php endif; ?>
            <section class="calsys-form-section">
                <h3><?php esc_html_e('Room and time', 'community-calendar-study-rooms'); ?></h3>
                <?php if (!$staff_booking) : ?>
                    <p class="calsys-request-notice"><?php esc_html_e('This is only a room booking request. Filling this form out does not mean you have booked this room, only requested it. You will hear from us through email regarding this request. Please be sure to check your spam folder.', 'community-calendar-study-rooms'); ?></p>
                <?php endif; ?>
                <div class="calsys-form-grid">
                <?php if ($staff_booking) : ?>
                    <p class="calsys-form-wide"><label><?php esc_html_e('Title', 'community-calendar-study-rooms'); ?><input name="title" type="text" maxlength="200" required></label></p>
                    <p class="calsys-form-wide" data-calsys-public-event-toggle-row><label class="calsys-checkbox-label"><input name="public_event" type="checkbox" value="1" data-calsys-toggle-public-event> <?php esc_html_e('Public event (visible on the public calendar)', 'community-calendar-study-rooms'); ?></label></p>
                    <p><label data-calsys-room-initials><?php esc_html_e('Your initials', 'community-calendar-study-rooms'); ?><input name="staff_initials" type="text" maxlength="10" required></label><span data-calsys-saved-initials></span></p>
                <?php endif; ?>
                <p class="calsys-form-wide">
                    <label>
                        <?php esc_html_e('Room', 'community-calendar-study-rooms'); ?>
                        <select name="room_id" required>
                            <option value=""><?php esc_html_e('Choose a room', 'community-calendar-study-rooms'); ?></option>
                            <?php foreach ($rooms as $room) :
                                $capacity = sprintf(
                                    _n('%d person', '%d people', (int) $room->capacity, 'community-calendar-study-rooms'),
                                    (int) $room->capacity
                                );
                                $room_label = $room->name . ' (' . $capacity . ')';
                                ?>
                                <option value="<?php echo esc_attr($room->id); ?>"><?php echo esc_html($room_label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </p>
                <p><label><?php esc_html_e('Date', 'community-calendar-study-rooms'); ?><input name="booking_date" type="date" <?php if (!$staff_booking) : ?>min="<?php echo esc_attr(current_time('Y-m-d')); ?>" <?php endif; ?><?php if ($latest_booking_date !== '') : ?>max="<?php echo esc_attr($latest_booking_date); ?>"<?php endif; ?> required></label></p>
                <p><label><?php esc_html_e('Start time', 'community-calendar-study-rooms'); ?><select name="starts_at" data-calsys-room-time required><?php echo $time_options; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></label></p>
                <p><label><?php esc_html_e('End time', 'community-calendar-study-rooms'); ?><select name="ends_at" data-calsys-room-time required><?php echo $time_options; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></label></p>
                <?php if (!$staff_booking) : ?>
                    <p class="calsys-form-wide"><label><?php esc_html_e('Setup / cleanup time', 'community-calendar-study-rooms'); ?>
                        <select name="room_buffer_minutes">
                            <option value="0"><?php esc_html_e('No additional time', 'community-calendar-study-rooms'); ?></option>
                            <option value="30"><?php esc_html_e('Add 30 minutes before and after', 'community-calendar-study-rooms'); ?></option>
                            <option value="60"><?php esc_html_e('Add 1 hour before and after', 'community-calendar-study-rooms'); ?></option>
                        </select></label>
                        <span class="description"><?php esc_html_e('The extra room time must stay within the selected day and opening hours.', 'community-calendar-study-rooms'); ?></span></p>
                <?php endif; ?>
                <?php if ($staff_booking) : ?>
                    <p class="calsys-form-wide" data-calsys-room-scope hidden><label><?php esc_html_e('Apply changes to', 'community-calendar-study-rooms'); ?>
                        <select name="room_scope">
                            <option value="one"><?php esc_html_e('This booking only', 'community-calendar-study-rooms'); ?></option>
                            <option value="future"><?php esc_html_e('This and future bookings', 'community-calendar-study-rooms'); ?></option>
                            <option value="all"><?php esc_html_e('All recurring bookings', 'community-calendar-study-rooms'); ?></option>
                        </select></label>
                        <span class="description"><?php esc_html_e('The title, public program, room, and equipment apply to the selected bookings. Conflicting occurrences are skipped and left unchanged.', 'community-calendar-study-rooms'); ?></span></p>
                    <div class="calsys-form-wide" data-calsys-room-repeat>
                        <p><label class="calsys-checkbox-label"><input name="recurring" type="checkbox" value="1" data-calsys-toggle-recurrence> <?php esc_html_e('Repeat this booking or event', 'community-calendar-study-rooms'); ?></label></p>
                        <?php echo calsys_recurrence_fields('weekly'); ?>
                        <p data-calsys-register-recurrences hidden><label class="calsys-checkbox-label"><input name="register_all_recurrences" type="checkbox" value="1"> <?php esc_html_e('Let attendees register for all recurring events', 'community-calendar-study-rooms'); ?></label></p>
                        <p class="description" data-calsys-recurrence-field hidden><?php esc_html_e('Conflicting private room bookings are skipped. For public events, conflicting room reservations are skipped but the events are created.', 'community-calendar-study-rooms'); ?></p>
                    </div>
                <?php endif; ?>
                <?php echo calsys_room_availability_messages($staff_booking); ?>
                <div class="calsys-form-wide"><?php                 echo calsys_room_equipment_fields(!$staff_booking); ?></div>
                </div>
            </section>
            <?php if ($staff_booking) : ?>
                <?php echo calsys_public_room_program_fields(); ?>
            <?php else : ?>
                <?php echo calsys_public_request_program_fields(); ?>
            <?php endif; ?>
            <?php if (!$staff_booking) : ?>
            <section class="calsys-form-section">
                <h3><?php esc_html_e('Contact information', 'community-calendar-study-rooms'); ?></h3>
                <div class="calsys-form-grid">
                <p><label><?php esc_html_e('Your name', 'community-calendar-study-rooms'); ?><input name="requester_name" type="text" autocomplete="name" maxlength="200" required></label></p>
                <p><label><?php esc_html_e('Email address', 'community-calendar-study-rooms'); ?><input name="requester_email" type="email" autocomplete="email" maxlength="200" required></label></p>
                <p class="calsys-form-wide"><label><?php esc_html_e('Reason for requesting room', 'community-calendar-study-rooms'); ?><textarea name="request_reason" rows="3" maxlength="1000"></textarea></label></p>
                </div>
            </section>
            <?php endif; ?>
                <?php if ($staff_booking) : ?>
                    <div data-calsys-public-event-fields hidden>
                        <section class="calsys-form-section">
                        <h3><?php esc_html_e('Public event details', 'community-calendar-study-rooms'); ?></h3>
                        <div class="calsys-form-grid">
                            <?php echo calsys_event_staff_field(); ?>
                            <?php echo calsys_event_room_buffer_field(); ?>
                            <p><label><?php esc_html_e('Category', 'community-calendar-study-rooms'); ?><select name="category"><?php foreach (calsys_event_categories() as $key => $category_data) : 
                                $label = is_array($category_data) ? ($category_data['label'] ?? '') : $category_data;
                                ?><option value="<?php echo esc_attr($key); ?>" <?php selected($key, 'adult'); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label></p>
                            <p class="calsys-form-wide"><label><?php esc_html_e('Description', 'community-calendar-study-rooms'); ?><textarea name="description" rows="3"></textarea></label></p>
                            <div class="calsys-form-wide"><?php echo calsys_event_image_field(); ?></div>
                            <input name="status" type="hidden" value="published">
                        </div>
                        </section>
                        <section class="calsys-form-section">
                        <h3><?php esc_html_e('Series', 'community-calendar-study-rooms'); ?></h3>
                        <div class="calsys-form-grid"><?php echo calsys_event_series_field(); ?></div>
                        </section>
                        <section class="calsys-form-section">
                        <h3><?php esc_html_e('Registration', 'community-calendar-study-rooms'); ?></h3>
                        <div class="calsys-form-grid">
                            <p><label><?php esc_html_e('Registration limit (0 means unlimited)', 'community-calendar-study-rooms'); ?><input name="capacity" type="number" min="0" step="1" value="0"></label></p>
                            <?php echo calsys_event_count_visibility_field(); ?>
                            <div class="calsys-form-wide"><?php echo calsys_event_registration_editor(
                                !empty(calsys_get_settings()['event_registration']['enabled_by_default']),
                                calsys_get_settings()['event_registration']['default_fields']
                            ); ?></div>
                        </div>
                        </section>
                    </div>
                <?php endif; ?>
            <?php if (!$staff_booking && ($booking_rules['min_notice_hours'] > 0 || $booking_rules['time_increment'] > 0 || $booking_rules['max_duration_minutes'] > 0)) : ?>
                <p class="description">
                    <?php
                    $booking_guidance = array();
                    if ($booking_rules['min_notice_hours'] > 0) {
                        $booking_guidance[] = sprintf(__('Please book at least %d hours ahead.', 'community-calendar-study-rooms'), $booking_rules['min_notice_hours']);
                    }
                    if ($booking_rules['time_increment'] > 0) {
                        $booking_guidance[] = sprintf(__('Start and end times must use %d-minute increments.', 'community-calendar-study-rooms'), $booking_rules['time_increment']);
                    }
                    if ($booking_rules['max_duration_minutes'] > 0) {
                        $booking_guidance[] = sprintf(__('Bookings may last at most %d minutes.', 'community-calendar-study-rooms'), $booking_rules['max_duration_minutes']);
                    }
                    echo esc_html(implode(' ', $booking_guidance));
                    ?>
                </p>
            <?php endif; ?>
            <?php if (!$staff_booking) : ?><p class="calsys-privacy-note"><?php esc_html_e('We use your contact details to process your room request.', 'community-calendar-study-rooms'); ?><?php if (get_privacy_policy_url()) : ?> <a href="<?php echo esc_url(get_privacy_policy_url()); ?>"><?php esc_html_e('Read our privacy policy.', 'community-calendar-study-rooms'); ?></a><?php endif; ?></p><?php endif; ?>
            <div class="calsys-action-buttons">
                <button type="submit" data-calsys-save-room><?php esc_html_e('Send request', 'community-calendar-study-rooms'); ?></button>
                <button class="calsys-button-secondary" data-calsys-reset-room type="button"><?php esc_html_e('Clear form', 'community-calendar-study-rooms'); ?></button>
                <button class="calsys-button-secondary" data-calsys-close-room type="button"><?php esc_html_e('Cancel', 'community-calendar-study-rooms'); ?></button>
            </div>
        </form>
        <?php if ($staff_booking) : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="calsys-delete-form" data-calsys-delete-room-booking-form hidden>
                <?php wp_nonce_field('calsys_front_delete_room_booking'); ?>
                <input type="hidden" name="action" value="calsys_front_delete_room_booking">
                <input type="hidden" name="booking_id" value="0">
                <input type="hidden" name="calsys_frontend" value="1">
                <div data-calsys-room-cancellation-message>
                    <label><?php esc_html_e('Message to the room contact (optional)', 'community-calendar-study-rooms'); ?><textarea name="cancellation_comment" rows="3" maxlength="4000"></textarea></label>
                    <p><?php esc_html_e('The room contact will be emailed when a public or private booking is cancelled.', 'community-calendar-study-rooms'); ?></p>
                </div>
                <button class="calsys-delete-button" type="submit"><?php esc_html_e('Delete room booking', 'community-calendar-study-rooms'); ?></button>
            </form>
        <?php endif; ?>
    </section>
    </dialog>
    <?php
    return ob_get_clean();
}
