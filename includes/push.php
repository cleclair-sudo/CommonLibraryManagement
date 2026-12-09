<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_push_available() {
    return PHP_VERSION_ID >= 80200 && extension_loaded('openssl') && extension_loaded('curl') &&
        extension_loaded('mbstring') && is_file(dirname(CALSYS_PLUGIN_FILE) . '/push-vendor/autoload.php');
}

function calsys_push_preferences($user_id) {
    global $wpdb;
    $saved = get_user_meta($user_id, $wpdb->prefix . 'calsys_push_preferences', true);
    return wp_parse_args(is_array($saved) ? $saved : array(), array(
        'tasks' => array(), 'events' => false, 'communication' => false, 'initials' => '',
    ));
}

function calsys_push_device_preferences($row) {
    if ($row->preferences === null) {
        return calsys_push_preferences($row->user_id);
    }
    $prefs = json_decode($row->preferences, true);
    if (!is_array($prefs) || !isset($prefs['tasks'], $prefs['events'], $prefs['communication'], $prefs['initials']) || !is_array($prefs['tasks'])) {
        error_log('CommonCalendar: invalid device notification preferences.');
        return false;
    }
    return $prefs;
}

function calsys_push_task_offsets() {
    return array(
        24 => array('seconds' => 24 * HOUR_IN_SECONDS, 'label' => __('24 hours before', 'community-calendar-study-rooms')),
        4 => array('seconds' => 4 * HOUR_IN_SECONDS, 'label' => __('4 hours before', 'community-calendar-study-rooms')),
        1 => array('seconds' => HOUR_IN_SECONDS, 'label' => __('1 hour before', 'community-calendar-study-rooms')),
        '15m' => array('seconds' => 15 * MINUTE_IN_SECONDS, 'label' => __('15 minutes before', 'community-calendar-study-rooms')),
    );
}

function calsys_push_enqueue($app = false) {
    wp_enqueue_script('calsys-push', plugins_url('assets/calendar-push.js', CALSYS_PLUGIN_FILE), array(), CALSYS_VERSION, true);
    wp_localize_script('calsys-push', 'calsysPush', array(
        'url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('calsys_push'),
        'pageId' => $app ? get_queried_object_id() : 0,
        'available' => calsys_push_available(),
        'saved' => __('Notification preferences saved for this device.', 'community-calendar-study-rooms'),
        'enabled' => __('Notifications are enabled on this device.', 'community-calendar-study-rooms'),
        'disabled' => __('Notifications are disabled on this device.', 'community-calendar-study-rooms'),
        'preparing' => __('Preparing device notifications...', 'community-calendar-study-rooms'),
        'ready' => __('This device is ready to enable notifications.', 'community-calendar-study-rooms'),
        'enableFirst' => __('Enable notifications on this device before saving preferences.', 'community-calendar-study-rooms'),
        'keyChanged' => __('The notification key changed. Disable notifications on this device before enabling them again.', 'community-calendar-study-rooms'),
        'unsupported' => __('Push notifications are not available here. Use HTTPS and open the installed staff app.', 'community-calendar-study-rooms'),
        'failed' => __('Notifications could not be updated. Check your connection, browser permission, and site configuration.', 'community-calendar-study-rooms'),
    ));
}

function calsys_push_settings_panel() {
    ?>
    <section class="calsys-app-notifications" id="calsys-settings-staff-notifications">
        <h2><?php esc_html_e('Staff app notifications', 'community-calendar-study-rooms'); ?></h2>
        <p><?php esc_html_e('Enable notifications and choose preferences separately on each device.', 'community-calendar-study-rooms'); ?></p>
        <?php if (!calsys_push_available()) : ?>
            <p role="alert"><?php esc_html_e('Push notifications require PHP 8.2 or newer and the curl, mbstring, and OpenSSL extensions. Contact your administrator.', 'community-calendar-study-rooms'); ?></p>
        <?php endif; ?>
        <noscript><p role="alert"><?php esc_html_e('JavaScript is required to manage notification preferences and devices.', 'community-calendar-study-rooms'); ?></p></noscript>
        <form method="post" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-calsys-push-preferences>
            <fieldset>
                <legend><?php esc_html_e('Task reminders', 'community-calendar-study-rooms'); ?></legend>
                <?php foreach (calsys_push_task_offsets() as $offset => $option) : ?>
                    <label><input type="checkbox" name="tasks[]" value="<?php echo esc_attr($offset); ?>"> <?php echo esc_html($option['label']); ?></label><br>
                <?php endforeach; ?>
            </fieldset>
            <p><?php esc_html_e('Tasks use their due time, or 9:30 a.m. if none is set, in the site time zone. Event-linked tasks use the earliest event start.', 'community-calendar-study-rooms'); ?></p>
            <p><label><input type="checkbox" name="events" value="1"> <?php esc_html_e('Remind me one hour before entries matching my initials', 'community-calendar-study-rooms'); ?></label></p>
            <p><label><?php esc_html_e('My initials', 'community-calendar-study-rooms'); ?> <input name="initials" type="text" maxlength="40"></label></p>
            <p><?php esc_html_e('Initials identify who last saved an entry, not necessarily its assigned staff member.', 'community-calendar-study-rooms'); ?></p>
            <p><label><input type="checkbox" name="communication" value="1"> <?php esc_html_e('New communication messages from other staff', 'community-calendar-study-rooms'); ?></label></p>
            <button type="submit"><?php esc_html_e('Save notification preferences', 'community-calendar-study-rooms'); ?></button>
        </form>
        <p><button type="button" data-calsys-push-enable><?php esc_html_e('Enable on this device', 'community-calendar-study-rooms'); ?></button>
        <button type="button" data-calsys-push-disable><?php esc_html_e('Disable on this device', 'community-calendar-study-rooms'); ?></button></p>
        <p data-calsys-push-status hidden></p>
    </section>
    <?php
}

function calsys_push_keys() {
    $keys = get_option('calsys_push_keys');
    if (is_array($keys) && isset($keys['publicKey'], $keys['privateKey'])) {
        return $keys;
    }
    $locked_at = get_option('calsys_push_key_lock');
    if ($locked_at && (int) $locked_at < time() - 300) {
        delete_option('calsys_push_key_lock');
    }
    if (!add_option('calsys_push_key_lock', time(), '', false)) {
        return false;
    }
    try {
        require_once dirname(CALSYS_PLUGIN_FILE) . '/push-vendor/autoload.php';
        $keys = \Minishlink\WebPush\VAPID::createVapidKeys();
        if (!add_option('calsys_push_keys', $keys, '', false)) {
            $keys = get_option('calsys_push_keys');
        }
    } catch (Throwable $e) {
        error_log('CommonCalendar: unable to generate Web Push keys (' . get_class($e) . ').');
        $keys = false;
    }
    delete_option('calsys_push_key_lock');
    if (!is_array($keys) || empty($keys['publicKey']) || empty($keys['privateKey'])) {
        error_log('CommonCalendar: invalid stored Web Push keys.');
        return false;
    }
    return $keys;
}

function calsys_push_valid_endpoint($endpoint) {
    $url = wp_parse_url($endpoint);
    if (!is_array($url) || ($url['scheme'] ?? '') !== 'https' || !empty($url['user']) ||
        !empty($url['pass']) || !empty($url['port']) || !empty($url['fragment'])) {
        return false;
    }
    $host = strtolower($url['host'] ?? '');
    return $host === 'fcm.googleapis.com' || $host === 'updates.push.services.mozilla.com' ||
        $host === 'web.push.apple.com' || substr($host, -15) === '.push.apple.com' ||
        $host === 'wns.windows.com' || substr($host, -16) === '.wns.windows.com';
}

function calsys_push_ajax() {
    if (!current_user_can('manage_calendar_system') || !check_ajax_referer('calsys_push', 'nonce', false)) {
        wp_send_json_error(array('message' => __('Sign in again to manage notifications.', 'community-calendar-study-rooms')), 403);
    }
    global $wpdb;
    $user_id = get_current_user_id();
    $operation = sanitize_key(wp_unslash($_POST['operation'] ?? ''));
    if ($operation === 'key') {
        if (!calsys_push_available()) {
            wp_send_json_error(array('message' => __('Push notifications are unavailable on this server.', 'community-calendar-study-rooms')), 503);
        }
        $keys = calsys_push_keys();
        if (!$keys) {
            wp_send_json_error(array('message' => __('Push keys could not be created.', 'community-calendar-study-rooms')), 500);
        }
        wp_send_json_success(array('publicKey' => $keys['publicKey']));
    }
    $endpoint = esc_url_raw(wp_unslash($_POST['endpoint'] ?? ''), array('https'));
    if (!$endpoint || strlen($endpoint) > 2048 || !calsys_push_valid_endpoint($endpoint)) {
        wp_send_json_error(array('message' => __('Invalid push subscription.', 'community-calendar-study-rooms')), 400);
    }
    $hash = hash('sha256', $endpoint);
    $table = calsys_table('push_subscriptions');
    if ($operation === 'get_preferences' || $operation === 'preferences') {
        $row = $wpdb->get_row($wpdb->prepare("SELECT id, user_id, preferences FROM $table WHERE endpoint_hash = %s AND user_id = %d", $hash, $user_id));
        if ($wpdb->last_error) {
            error_log('CommonCalendar: unable to load device notification preferences: ' . $wpdb->last_error);
            wp_send_json_error(array('message' => __('Preferences could not be loaded.', 'community-calendar-study-rooms')), 500);
        }
        if (!$row) {
            if ($operation === 'get_preferences') {
                wp_send_json_success(array('registered' => false));
            }
            wp_send_json_error(array('message' => __('Enable notifications on this device before saving preferences.', 'community-calendar-study-rooms')), 404);
        }
        if ($operation === 'get_preferences') {
            $prefs = calsys_push_device_preferences($row);
            if ($prefs === false) {
                wp_send_json_error(array('message' => __('Preferences could not be loaded.', 'community-calendar-study-rooms')), 500);
            }
            wp_send_json_success(array('registered' => true, 'preferences' => $prefs));
        }
    }
    if ($operation === 'preferences') {
        $raw = $_POST['tasks'] ?? array();
        if (!is_array($raw)) {
            wp_send_json_error(array('message' => __('Choose valid task reminders.', 'community-calendar-study-rooms')), 400);
        }
        $options = calsys_push_task_offsets();
        $selected = array();
        foreach ($raw as $value) {
            if (!is_string($value)) {
                wp_send_json_error(array('message' => __('Choose valid task reminders.', 'community-calendar-study-rooms')), 400);
            }
            $value = wp_unslash($value);
            if (!array_key_exists($value, $options)) {
                wp_send_json_error(array('message' => __('Choose valid task reminders.', 'community-calendar-study-rooms')), 400);
            }
            $selected[] = $value;
        }
        $tasks = array();
        foreach ($options as $offset => $option) {
            if (in_array((string) $offset, $selected, true)) {
                $tasks[] = $offset;
            }
        }
        $initials = sanitize_text_field(wp_unslash($_POST['initials'] ?? ''));
        if (strlen($initials) > 40 || (!empty($_POST['events']) && $initials === '')) {
            wp_send_json_error(array('message' => __('Enter initials to enable event reminders.', 'community-calendar-study-rooms')), 400);
        }
        $prefs = array('tasks' => $tasks, 'events' => !empty($_POST['events']),
            'communication' => !empty($_POST['communication']), 'initials' => $initials);
        $encoded = wp_json_encode($prefs);
        $result = $wpdb->update($table, array('preferences' => $encoded), array('id' => $row->id, 'user_id' => $user_id), array('%s'), array('%d', '%d'));
        if ($result === false) {
            error_log('CommonCalendar: unable to save device notification preferences: ' . $wpdb->last_error);
            wp_send_json_error(array('message' => __('Preferences could not be saved.', 'community-calendar-study-rooms')), 500);
        }
        if ($result === 0) {
            $saved = $wpdb->get_var($wpdb->prepare("SELECT preferences FROM $table WHERE id = %d AND user_id = %d", $row->id, $user_id));
            if ($wpdb->last_error || $saved !== $encoded) {
                error_log('CommonCalendar: unable to confirm device notification preferences: ' . $wpdb->last_error);
                wp_send_json_error(array('message' => __('Preferences could not be saved.', 'community-calendar-study-rooms')), 500);
            }
        }
        wp_send_json_success();
    }
    if ($operation === 'unsubscribe') {
        $result = $wpdb->delete(calsys_table('push_subscriptions'), array('endpoint_hash' => $hash, 'user_id' => $user_id));
        if ($result === false) {
            error_log('CommonCalendar: unable to remove push subscription: ' . $wpdb->last_error);
            wp_send_json_error(array('message' => __('The device could not be removed.', 'community-calendar-study-rooms')), 500);
        }
        wp_send_json_success();
    }
    if (!calsys_push_available()) {
        wp_send_json_error(array('message' => __('Push notifications are unavailable on this server.', 'community-calendar-study-rooms')), 503);
    }
    $page = get_post(absint($_POST['page_id'] ?? 0));
    $public = sanitize_text_field(wp_unslash($_POST['p256dh'] ?? ''));
    $auth = sanitize_text_field(wp_unslash($_POST['auth'] ?? ''));
    if ($operation !== 'subscribe' || !$page || $page->post_type !== 'page' || $page->post_status !== 'publish' || $page->post_password !== '' ||
        !has_shortcode($page->post_content, 'calendar_staff_app') || !calsys_pwa_has_scoped_url(get_permalink($page)) ||
        !preg_match('/^[A-Za-z0-9_-]{87}$/', $public) || !preg_match('/^[A-Za-z0-9_-]{22}$/', $auth)) {
        wp_send_json_error(array('message' => __('Invalid push subscription or app page.', 'community-calendar-study-rooms')), 400);
    }
    $subscription = wp_json_encode(array('endpoint' => $endpoint, 'keys' => array('p256dh' => $public, 'auth' => $auth), 'contentEncoding' => 'aes128gcm'));
    $prefs = wp_json_encode(calsys_push_preferences($user_id));
    $result = $wpdb->query($wpdb->prepare(
        "INSERT INTO $table (user_id, endpoint_hash, subscription, app_url, preferences) VALUES (%d, %s, %s, %s, %s)
        ON DUPLICATE KEY UPDATE preferences = IF(user_id = VALUES(user_id), preferences, VALUES(preferences)), user_id = VALUES(user_id), subscription = VALUES(subscription), app_url = VALUES(app_url)",
        $user_id, $hash, $subscription, get_permalink($page), $prefs
    ));
    if ($result === false) {
        error_log('CommonCalendar: unable to save push subscription: ' . $wpdb->last_error);
        wp_send_json_error(array('message' => __('The device could not be saved.', 'community-calendar-study-rooms')), 500);
    }
    wp_send_json_success();
}
add_action('wp_ajax_calsys_push', 'calsys_push_ajax');

function calsys_push_schedules($schedules) {
    $schedules['calsys_five_minutes'] = array('interval' => 300, 'display' => __('Every five minutes', 'community-calendar-study-rooms'));
    return $schedules;
}
add_filter('cron_schedules', 'calsys_push_schedules');

function calsys_push_schedule() {
    if (calsys_push_available() && !wp_next_scheduled('calsys_push_reminders')) {
        $result = wp_schedule_event(time() + 300, 'calsys_five_minutes', 'calsys_push_reminders', array(), true);
        if (is_wp_error($result) || !$result) {
            error_log('CommonCalendar: unable to schedule push reminders.');
        }
    }
}
add_action('init', 'calsys_push_schedule');

function calsys_push_release_claim($delivery) {
    global $wpdb;
    if ($wpdb->delete(calsys_table('push_deliveries'), array('delivery_key' => $delivery)) === false) {
        error_log('CommonCalendar: unable to release push delivery claim: ' . $wpdb->last_error);
    }
}

function calsys_push_send($row, $kind, $id, $start, $offset, $body = null) {
    global $wpdb;
    $delivery = hash('sha256', implode(':', array($row->id, $row->user_id, $kind, $id, $start, $offset)));
    $table = calsys_table('push_deliveries');
    $claimed = $wpdb->query($wpdb->prepare("INSERT IGNORE INTO $table (delivery_key, created_at) VALUES (%s, %s)", $delivery, current_time('mysql', true)));
    if ($claimed === false) {
        error_log('CommonCalendar: unable to record push delivery: ' . $wpdb->last_error);
        return false;
    }
    if (!$claimed) {
        return true;
    }
    $subscription = json_decode($row->subscription, true);
    $keys = get_option('calsys_push_keys');
    if (!is_array($subscription) || !calsys_push_valid_endpoint($subscription['endpoint'] ?? '') || !is_array($keys)) {
        error_log('CommonCalendar: invalid push subscription or missing push keys.');
        calsys_push_release_claim($delivery);
        return false;
    }
    $texts = array(
        'task' => __('You have a task reminder. Open the staff app for details.', 'community-calendar-study-rooms'),
        'event' => __('You have an upcoming calendar entry. Open the staff app for details.', 'community-calendar-study-rooms'),
        'message' => __('There is a new staff message. Open the staff app to read it.', 'community-calendar-study-rooms'),
    );
    try {
        require_once dirname(CALSYS_PLUGIN_FILE) . '/push-vendor/autoload.php';
        $keys['subject'] = home_url('/');
        $push = new \Minishlink\WebPush\WebPush(array('VAPID' => $keys), array('TTL' => 300), 10, array('allow_redirects' => false));
        $payload = wp_json_encode(array('body' => $body === null ? $texts[$kind] : $body, 'url' => $row->app_url));
        $report = $push->sendOneNotification(\Minishlink\WebPush\Subscription::create($subscription), $payload);
        if ($report->isSuccess()) {
            return true;
        }
        if ($report->isSubscriptionExpired()) {
            if ($wpdb->delete(calsys_table('push_subscriptions'), array('id' => $row->id)) === false) {
                error_log('CommonCalendar: unable to remove an expired push subscription: ' . $wpdb->last_error);
                calsys_push_release_claim($delivery);
                return false;
            }
            return true;
        }
        $response = $report->getResponse();
        $status = $response ? (string) $response->getStatusCode() : 'connection error';
        error_log('CommonCalendar: push service rejected a notification (' . $status . ').');
    } catch (Throwable $e) {
        error_log('CommonCalendar: unable to send a push notification (' . get_class($e) . ').');
    }
    calsys_push_release_claim($delivery);
    return false;
}

function calsys_push_queue_message($message_id) {
    if (!calsys_push_available()) {
        return;
    }
    $result = wp_schedule_single_event(time() + 1, 'calsys_push_message', array($message_id), true);
    if (is_wp_error($result) || !$result) {
        error_log('CommonCalendar: unable to schedule communication push notification.');
    }
}

function calsys_push_message($message_id, $attempt = 0) {
    global $wpdb;
    if (!calsys_push_available() || !calsys_communication_enabled()) {
        return;
    }
    $sender = $wpdb->get_var($wpdb->prepare('SELECT user_id FROM ' . calsys_table('messages') . ' WHERE id = %d', $message_id));
    if ($wpdb->last_error) {
        error_log('CommonCalendar: unable to load message for push: ' . $wpdb->last_error);
        return;
    }
    if (!$sender) {
        return;
    }
    $rows = $wpdb->get_results('SELECT * FROM ' . calsys_table('push_subscriptions'));
    if ($wpdb->last_error) {
        error_log('CommonCalendar: unable to load push subscriptions: ' . $wpdb->last_error);
        return;
    }
    $failed = false;
    foreach ($rows as $row) {
        $prefs = calsys_push_device_preferences($row);
        if ($prefs === false) {
            continue;
        }
        if ((int) $row->user_id !== (int) $sender && !empty($prefs['communication']) &&
            user_can($row->user_id, 'manage_calendar_system') &&
            (user_can($row->user_id, 'manage_options') || user_can($row->user_id, 'calsys_use_communication'))) {
            if (!calsys_push_send($row, 'message', $message_id, '', 0)) {
                $failed = true;
            }
        }
    }
    if ($failed && $attempt < 3) {
        $result = wp_schedule_single_event(time() + 300, 'calsys_push_message', array($message_id, $attempt + 1), true);
        if (is_wp_error($result) || !$result) {
            error_log('CommonCalendar: unable to schedule a push retry.');
        }
    }
}
add_action('calsys_push_message', 'calsys_push_message', 10, 2);

function calsys_push_due($row, $kind, $id, $start, $offset, $threshold, $body = null) {
    try {
        $date = new DateTimeImmutable($start, wp_timezone());
    } catch (Exception $e) {
        error_log('CommonCalendar: invalid push reminder date.');
        return;
    }
    $seconds = $date->getTimestamp() - time();
    if ($seconds >= 0 && $seconds <= $threshold && $seconds > $threshold - 15 * MINUTE_IN_SECONDS) {
        calsys_push_send($row, $kind, $id, $start, $offset, $body);
    }
}

function calsys_push_reminders() {
    global $wpdb;
    if (!calsys_push_available()) {
        return;
    }
    $rows = $wpdb->get_results('SELECT * FROM ' . calsys_table('push_subscriptions'));
    if ($wpdb->last_error) {
        error_log('CommonCalendar: unable to load push subscriptions: ' . $wpdb->last_error);
        return;
    }
    foreach ($rows as $row) {
        if (!user_can($row->user_id, 'manage_calendar_system')) {
            continue;
        }
        $prefs = calsys_push_device_preferences($row);
        if ($prefs === false) {
            continue;
        }
        if (!empty($prefs['tasks'])) {
            calsys_push_task_reminders($row, $prefs['tasks']);
        }
        if (!empty($prefs['events']) && !empty($prefs['initials'])) {
            calsys_push_event_reminders($row, $prefs['initials']);
        }
    }
    $cutoff = gmdate('Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS);
    if ($wpdb->query($wpdb->prepare('DELETE FROM ' . calsys_table('push_deliveries') . ' WHERE created_at < %s', $cutoff)) === false) {
        error_log('CommonCalendar: unable to clean push delivery records: ' . $wpdb->last_error);
    }
}
add_action('calsys_push_reminders', 'calsys_push_reminders');

function calsys_push_task_reminders($row, $offsets) {
    global $wpdb;
    $selected = array_map('strval', (array) $offsets);
    $options = calsys_push_task_offsets();
    $tasks = $wpdb->get_results($wpdb->prepare('SELECT id, title, due_date, due_time, event_ids FROM ' . calsys_table('tasks') . ' WHERE user_id = %d AND completed = 0', $row->user_id));
    if ($wpdb->last_error) {
        error_log('CommonCalendar: unable to load tasks for push: ' . $wpdb->last_error);
        return;
    }
    foreach ($tasks as $task) {
        $start = $task->due_date ? $task->due_date . ' ' . ($task->due_time ?: calsys_task_default_time()) : '';
        $ids = json_decode($task->event_ids, true);
        if (!$start && is_array($ids) && $ids) {
            $ids = array_values(array_unique(array_filter(array_map('absint', $ids))));
            if ($ids) {
                $placeholders = implode(', ', array_fill(0, count($ids), '%d'));
                $start = $wpdb->get_var($wpdb->prepare('SELECT MIN(starts_at) FROM ' . calsys_table('events') . " WHERE id IN ($placeholders)", $ids));
                if ($wpdb->last_error) {
                    error_log('CommonCalendar: unable to load task events for push: ' . $wpdb->last_error);
                    continue;
                }
            }
        }
        if ($start) {
            foreach ($options as $offset => $option) {
                if (in_array((string) $offset, $selected, true)) {
                    $body = sprintf(__('Task due: %s', 'community-calendar-study-rooms'), $task->title);
                    calsys_push_due($row, 'task', $task->id, $start, $offset, $option['seconds'], $body);
                }
            }
        }
    }
}

function calsys_push_event_reminders($row, $initials) {
    global $wpdb;
    $now = current_time('mysql');
    $end = (new DateTimeImmutable('now', wp_timezone()))->modify('+1 hour')->format('Y-m-d H:i:s');
    $queries = array(
        'event' => $wpdb->prepare('SELECT id, starts_at FROM ' . calsys_table('events') . ' WHERE staff_initials = %s AND starts_at BETWEEN %s AND %s', $initials, $now, $end),
        'staff' => $wpdb->prepare('SELECT id, starts_at FROM ' . calsys_table('staff_calendar') . ' WHERE staff_initials = %s AND starts_at BETWEEN %s AND %s', $initials, $now, $end),
        'room' => $wpdb->prepare("SELECT id, CONCAT(booking_date, ' ', starts_at) AS starts_at FROM " . calsys_table('bookings') . " WHERE staff_initials = %s AND source_type = 'private' AND status IN ('pending', 'approved') AND CONCAT(booking_date, ' ', starts_at) BETWEEN %s AND %s", $initials, $now, $end),
    );
    foreach ($queries as $type => $query) {
        $items = $wpdb->get_results($query);
        if ($wpdb->last_error) {
            error_log('CommonCalendar: unable to load calendar entries for push: ' . $wpdb->last_error);
            continue;
        }
        foreach ($items as $item) {
            calsys_push_due($row, 'event', $type . '-' . $item->id, $item->starts_at, 1, HOUR_IN_SECONDS);
        }
    }
}

function calsys_push_delete_user($user_id, $blog_id = 0) {
    global $wpdb;
    $switched = is_multisite() && $blog_id && (int) $blog_id !== get_current_blog_id();
    if ($switched) {
        switch_to_blog($blog_id);
    }
    if ($wpdb->delete(calsys_table('push_subscriptions'), array('user_id' => $user_id)) === false) {
        error_log('CommonCalendar: unable to remove user push subscriptions: ' . $wpdb->last_error);
    }
    if ($switched) {
        restore_current_blog();
    }
}
add_action('delete_user', 'calsys_push_delete_user');
add_action('remove_user_from_blog', 'calsys_push_delete_user', 10, 2);

function calsys_push_privacy_exporters($exporters) {
    $exporters['calsys-push'] = array(
        'exporter_friendly_name' => __('Staff app notifications', 'community-calendar-study-rooms'),
        'callback' => 'calsys_push_export',
    );
    return $exporters;
}
add_filter('wp_privacy_personal_data_exporters', 'calsys_push_privacy_exporters');

function calsys_push_export($email, $page = 1) {
    global $wpdb;
    $user = get_user_by('email', $email);
    if (!$user || $page > 1) {
        return array('data' => array(), 'done' => true);
    }
    $rows = $wpdb->get_results($wpdb->prepare('SELECT id, user_id, preferences FROM ' . calsys_table('push_subscriptions') . ' WHERE user_id = %d ORDER BY id', $user->ID));
    if ($wpdb->last_error) {
        error_log('CommonCalendar: unable to export push subscriptions: ' . $wpdb->last_error);
        return new WP_Error('calsys_push_export', __('Notification data could not be exported.', 'community-calendar-study-rooms'));
    }
    $items = array(array(
        'group_id' => 'calsys-push',
        'group_label' => __('Staff app notifications', 'community-calendar-study-rooms'),
        'item_id' => 'calsys-push-' . $user->ID,
        'data' => array(array('name' => __('Registered devices', 'community-calendar-study-rooms'), 'value' => count($rows))),
    ));
    foreach ($rows as $row) {
        $prefs = calsys_push_device_preferences($row);
        if ($prefs === false) {
            return new WP_Error('calsys_push_export', __('Notification preferences could not be exported.', 'community-calendar-study-rooms'));
        }
        $items[] = calsys_push_export_preferences('calsys-push-device-' . $row->id, $prefs);
    }
    if (metadata_exists('user', $user->ID, $wpdb->prefix . 'calsys_push_preferences')) {
        $items[] = calsys_push_export_preferences('calsys-push-legacy-' . $user->ID, calsys_push_preferences($user->ID));
    }
    return array('data' => $items, 'done' => true);
}

function calsys_push_export_preferences($item_id, $prefs) {
    $selected = array_map('strval', (array) $prefs['tasks']);
    $task_reminders = array();
    foreach (calsys_push_task_offsets() as $offset => $option) {
        if (in_array((string) $offset, $selected, true)) {
            $task_reminders[] = $option['label'];
        }
    }
    return array(
        'group_id' => 'calsys-push',
        'group_label' => __('Staff app notifications', 'community-calendar-study-rooms'),
        'item_id' => $item_id,
        'data' => array(
            array('name' => __('Initials', 'community-calendar-study-rooms'), 'value' => $prefs['initials']),
            array('name' => __('Task reminders', 'community-calendar-study-rooms'), 'value' => implode(', ', $task_reminders)),
            array('name' => __('Event reminders', 'community-calendar-study-rooms'), 'value' => $prefs['events'] ? __('Yes', 'community-calendar-study-rooms') : __('No', 'community-calendar-study-rooms')),
            array('name' => __('Communication notifications', 'community-calendar-study-rooms'), 'value' => $prefs['communication'] ? __('Yes', 'community-calendar-study-rooms') : __('No', 'community-calendar-study-rooms')),
        ),
    );
}

function calsys_push_privacy_erasers($erasers) {
    $erasers['calsys-push'] = array(
        'eraser_friendly_name' => __('Staff app notifications', 'community-calendar-study-rooms'),
        'callback' => 'calsys_push_erase',
    );
    return $erasers;
}
add_filter('wp_privacy_personal_data_erasers', 'calsys_push_privacy_erasers');

function calsys_push_erase($email, $page = 1) {
    global $wpdb;
    $user = get_user_by('email', $email);
    if (!$user || $page > 1) {
        return array('items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true);
    }
    $removed = $wpdb->delete(calsys_table('push_subscriptions'), array('user_id' => $user->ID));
    if ($removed === false) {
        error_log('CommonCalendar: unable to erase push subscriptions: ' . $wpdb->last_error);
        return array('items_removed' => false, 'items_retained' => true, 'messages' => array(__('Notification data could not be erased.', 'community-calendar-study-rooms')), 'done' => true);
    }
    $key = $wpdb->prefix . 'calsys_push_preferences';
    $had_preferences = metadata_exists('user', $user->ID, $key);
    if ($had_preferences && !delete_user_meta($user->ID, $key)) {
        error_log('CommonCalendar: unable to erase push preferences.');
        return array('items_removed' => (bool) $removed, 'items_retained' => true, 'messages' => array(__('Notification preferences could not be erased.', 'community-calendar-study-rooms')), 'done' => true);
    }
    return array('items_removed' => (bool) $removed || $had_preferences, 'items_retained' => false, 'messages' => array(), 'done' => true);
}
