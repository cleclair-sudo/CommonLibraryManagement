<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_smm_settings() {
    $settings = get_option('calsys_smm', array());
    return wp_parse_args(is_array($settings) ? $settings : array(), array(
        'enabled' => 0,
        'post_time' => '09:00',
        'page_id' => '',
        'instagram_id' => '',
        'token' => '',
        'calendar_url' => '',
        'flyer_enabled' => 0,
    ));
}

function calsys_smm_facebook_ready() {
    $settings = calsys_smm_settings();
    return !empty($settings['enabled']) && $settings['page_id'] !== '' && $settings['token'] !== '';
}

function calsys_smm_event_status($event) {
    $status = $event->facebook_post_status ?? '';
    if ($status === 'published') {
        return __('Facebook: published.', 'community-calendar-study-rooms');
    }
    if ($status === 'publishing') {
        return __('Facebook: publishing or result unknown. Check the Page before posting manually.', 'community-calendar-study-rooms');
    }
    if ($status === 'failed') {
        return sprintf(__('Facebook: not confirmed. %s', 'community-calendar-study-rooms'), $event->facebook_post_message ?? '');
    }
    if (!isset($event->facebook_days_before)) {
        return __('Facebook: not scheduled.', 'community-calendar-study-rooms');
    }
    if ($event->starts_at <= current_time('mysql')) {
        return __('Facebook: not posted; the event has started.', 'community-calendar-study-rooms');
    }
    $settings = calsys_smm_settings();
    $start = new DateTimeImmutable($event->starts_at, wp_timezone());
    $due = $start->modify('-' . (int) $event->facebook_days_before . ' days');
    $due = $due->setTime((int) substr($settings['post_time'], 0, 2), (int) substr($settings['post_time'], 3, 2));
    return sprintf(
        __('Facebook: scheduled for %s (site timezone). Drafts and disabled SMM do not publish.', 'community-calendar-study-rooms'),
        wp_date(get_option('date_format') . ' ' . get_option('time_format'), $due->getTimestamp(), wp_timezone())
    );
}

function calsys_smm_settings_panel() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $settings = calsys_smm_settings();
    $notice = isset($_GET['calsys_smm_notice']) && is_string($_GET['calsys_smm_notice'])
        ? sanitize_key(wp_unslash($_GET['calsys_smm_notice'])) : '';
    ?>
    <section class="calsys-settings-card" id="calsys-settings-smm">
        <h2><?php esc_html_e('Social media', 'community-calendar-study-rooms'); ?></h2>
        <p><?php esc_html_e('Connect a Facebook Page and, optionally, its linked Instagram professional account. Publish manually in SMM or opt in to scheduled Facebook posts in the event editor.', 'community-calendar-study-rooms'); ?></p>
        <p><?php esc_html_e('Create a Meta app and obtain a Page access token with the required publishing permissions. Meta may require app review. The token is stored in the WordPress database; protect database backups and administrator access.', 'community-calendar-study-rooms'); ?></p>
        <?php if ($notice === 'saved') : ?>
            <p role="status"><?php esc_html_e('Social media settings saved.', 'community-calendar-study-rooms'); ?></p>
        <?php elseif ($notice === 'error') : ?>
            <p role="alert"><?php esc_html_e('Social media settings could not be saved. Check the IDs, calendar URL, and posting time, then try again.', 'community-calendar-study-rooms'); ?></p>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('calsys_save_smm'); ?>
            <input type="hidden" name="action" value="calsys_save_smm">
            <table class="form-table" role="presentation"><tbody>
                <tr>
                    <th scope="row"><?php esc_html_e('Social media management', 'community-calendar-study-rooms'); ?></th>
                    <td>
                        <label><input type="checkbox" name="enabled" value="1" <?php checked(!empty($settings['enabled'])); ?>> <?php esc_html_e('Enable SMM', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('Disabling SMM stops manual and scheduled publishing without deleting credentials or event schedules.', 'community-calendar-study-rooms'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="calsys-smm-time"><?php esc_html_e('Facebook posting time', 'community-calendar-study-rooms'); ?></label></th>
                    <td>
                        <input id="calsys-smm-time" name="post_time" type="time" required value="<?php echo esc_attr($settings['post_time']); ?>">
                        <p class="description"><?php esc_html_e('Site timezone. Applies to all pending Facebook schedules. WordPress checks every five minutes; low traffic can delay delivery. Overdue posts are sent on the next check, but never after the event starts.', 'community-calendar-study-rooms'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Flyer images', 'community-calendar-study-rooms'); ?></th>
                    <td>
                        <label><input type="checkbox" name="flyer_enabled" value="1" <?php checked(!empty($settings['flyer_enabled'])); ?>> <?php esc_html_e('Enable flyer image attachments', 'community-calendar-study-rooms'); ?></label>
                        <p class="description"><?php esc_html_e('Allow a separate flyer on events. Social posts use the flyer when available; otherwise they use the cover photo. Disabling this keeps saved flyers but does not use them.', 'community-calendar-study-rooms'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="calsys-smm-page"><?php esc_html_e('Facebook Page ID', 'community-calendar-study-rooms'); ?></label></th>
                    <td><input id="calsys-smm-page" name="page_id" type="text" inputmode="numeric" value="<?php echo esc_attr($settings['page_id']); ?>"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="calsys-smm-instagram"><?php esc_html_e('Instagram professional account ID', 'community-calendar-study-rooms'); ?></label></th>
                    <td><input id="calsys-smm-instagram" name="instagram_id" type="text" inputmode="numeric" value="<?php echo esc_attr($settings['instagram_id']); ?>"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="calsys-smm-token"><?php esc_html_e('Page access token', 'community-calendar-study-rooms'); ?></label></th>
                    <td>
                        <input id="calsys-smm-token" name="token" type="password" value="" autocomplete="new-password" class="regular-text">
                        <p class="description"><?php echo esc_html($settings['token'] !== '' ? __('A token is saved. Leave this blank to keep it, or enter a replacement.', 'community-calendar-study-rooms') : __('Enter a Page access token.', 'community-calendar-study-rooms')); ?></p>
                        <label><input type="checkbox" name="remove_token" value="1"> <?php esc_html_e('Remove the saved token', 'community-calendar-study-rooms'); ?></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="calsys-smm-url"><?php esc_html_e('Public calendar URL', 'community-calendar-study-rooms'); ?></label></th>
                    <td>
                        <input id="calsys-smm-url" name="calendar_url" type="url" class="regular-text" value="<?php echo esc_attr($settings['calendar_url']); ?>">
                        <p class="description"><?php esc_html_e('Optional. This calendar link is included in each post; it does not open a specific event.', 'community-calendar-study-rooms'); ?></p>
                    </td>
                </tr>
            </tbody></table>
            <button type="submit" class="button button-primary"><?php esc_html_e('Save social media settings', 'community-calendar-study-rooms'); ?></button>
        </form>
    </section>
    <?php
}

function calsys_save_smm_settings() {
    if (!current_user_can('manage_options') || !current_user_can('manage_calendar_system')) {
        wp_die(esc_html__('You are not allowed to change social media settings.', 'community-calendar-study-rooms'), '', array('response' => 403));
    }
    check_admin_referer('calsys_save_smm');
    $settings = calsys_smm_settings();
    $fields = array('page_id', 'instagram_id', 'token', 'calendar_url');
    foreach ($fields as $field) {
        if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
            calsys_smm_settings_redirect('error');
        }
    }
    $page_id = trim(wp_unslash($_POST['page_id']));
    $instagram_id = trim(wp_unslash($_POST['instagram_id']));
    $token = trim(wp_unslash($_POST['token']));
    $url = trim(wp_unslash($_POST['calendar_url']));
    if (($page_id !== '' && !preg_match('/^[0-9]+$/D', $page_id)) ||
        ($instagram_id !== '' && !preg_match('/^[0-9]+$/D', $instagram_id)) ||
        ($url !== '' && (!wp_http_validate_url($url) || !in_array(wp_parse_url($url, PHP_URL_SCHEME), array('http', 'https'), true))) ||
        ($token !== '' && preg_match('/\s/', $token)) ||
        (isset($_POST['remove_token']) && $token !== '')) {
        calsys_smm_settings_redirect('error');
    }
    $settings['page_id'] = $page_id;
    $settings['instagram_id'] = $instagram_id;
    $settings['calendar_url'] = $url;
    if ((isset($_POST['enabled']) && $_POST['enabled'] !== '1') ||
        !isset($_POST['post_time']) || !is_string($_POST['post_time']) ||
        !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $_POST['post_time'])) {
        calsys_smm_settings_redirect('error');
    }
    $settings['enabled'] = isset($_POST['enabled']) ? 1 : 0;
    $settings['post_time'] = $_POST['post_time'];
    if (isset($_POST['flyer_enabled']) && $_POST['flyer_enabled'] !== '1') {
        calsys_smm_settings_redirect('error');
    }
    $settings['flyer_enabled'] = isset($_POST['flyer_enabled']) ? 1 : 0;
    if (isset($_POST['remove_token'])) {
        $settings['token'] = '';
    } elseif ($token !== '') {
        $settings['token'] = $token;
    }
    if (get_option('calsys_smm', false) === false) {
        add_option('calsys_smm', $settings, '', false);
    } else {
        update_option('calsys_smm', $settings, false);
    }
    if (get_option('calsys_smm') !== $settings) {
        error_log('CommonCalendar: unable to save social media settings.');
        calsys_smm_settings_redirect('error');
    }
    calsys_smm_settings_redirect('saved');
}
add_action('admin_post_calsys_save_smm', 'calsys_save_smm_settings');

function calsys_smm_settings_redirect($notice) {
    $url = add_query_arg(array('page' => 'calsys-settings', 'calsys_smm_notice' => $notice), admin_url('admin.php'));
    wp_safe_redirect($url . '#calsys-settings-smm');
    exit;
}

function calsys_smm_enqueue() {
    $path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-smm.js';
    wp_enqueue_script('calsys-smm', plugins_url('assets/calendar-smm.js', CALSYS_PLUGIN_FILE), array(), file_exists($path) ? (string) filemtime($path) : CALSYS_VERSION, true);
    wp_localize_script('calsys-smm', 'calsysSmm', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('calsys_smm_publish'),
        'choose' => __('Select at least one event and one platform.', 'community-calendar-study-rooms'),
        'confirm' => __('Publish the selected events now? Selecting an event again can create a duplicate post.', 'community-calendar-study-rooms'),
        'working' => __('Publishing', 'community-calendar-study-rooms'),
        'processing' => __('Waiting for Instagram to process the image', 'community-calendar-study-rooms'),
        'processingTimeout' => __('Instagram did not finish processing in time. No publish request was sent; try again later.', 'community-calendar-study-rooms'),
        'done' => __('Finished. Review each result below.', 'community-calendar-study-rooms'),
        'unknown' => __('The result is unknown. Check the platform before retrying to avoid duplicate posts.', 'community-calendar-study-rooms'),
        'leave' => __('Publishing is still in progress.', 'community-calendar-study-rooms'),
    ));
}

function calsys_smm_page() {
    global $wpdb;
    calsys_require_staff();
    if (empty(calsys_smm_settings()['enabled'])) {
        echo '<div class="wrap"><h1>' . esc_html__('Social media management', 'community-calendar-study-rooms') . '</h1><p>' .
            esc_html__('SMM is disabled. An administrator can enable it in Settings > Social media.', 'community-calendar-study-rooms') . '</p></div>';
        return;
    }
    $flyer_enabled = !empty(calsys_smm_settings()['flyer_enabled']);
    $events = $wpdb->get_results($wpdb->prepare(
        "SELECT id, title, starts_at, image_id, flyer_image_id, facebook_days_before, facebook_post_status, facebook_post_message FROM " . calsys_table('events') .
        " WHERE status = %s AND ends_at > %s ORDER BY starts_at ASC, id ASC",
        'published',
        current_time('mysql')
    ));
    ?>
    <div class="wrap calsys-admin-page">
        <h1><?php esc_html_e('Social media management', 'community-calendar-study-rooms'); ?></h1>
        <p><?php esc_html_e('Publish selected events as Facebook Page or Instagram posts, not Facebook Events. Each selected event creates a separate post on each selected platform.', 'community-calendar-study-rooms'); ?></p>
        <p><?php esc_html_e('Instagram requires a publicly accessible JPEG image and a linked professional account. Keep this page open while publishing manually. CLM saves automatic Facebook results, not manual posting history. Manual posts do not cancel automatic schedules. Reposting creates duplicates; changes to CLM events do not update existing posts.', 'community-calendar-study-rooms'); ?></p>
        <noscript><p role="alert"><?php esc_html_e('JavaScript is required to publish social media posts.', 'community-calendar-study-rooms'); ?></p></noscript>
        <?php if (current_user_can('manage_options')) : ?>
            <p><a href="<?php echo esc_url(admin_url('admin.php?page=calsys-settings#calsys-settings-smm')); ?>"><?php esc_html_e('Social media settings', 'community-calendar-study-rooms'); ?></a></p>
        <?php endif; ?>
        <?php if (calsys_smm_facebook_ready() && !wp_next_scheduled('calsys_smm_due_posts')) : ?>
            <p role="alert"><?php esc_html_e('The Facebook scheduler is not running. Reload this page; if this warning remains, contact the site administrator.', 'community-calendar-study-rooms'); ?></p>
        <?php endif; ?>
        <?php if (!is_array($events) || $wpdb->last_error) : ?>
            <?php error_log('CommonCalendar: unable to load social media events: ' . $wpdb->last_error); ?>
            <p role="alert"><?php esc_html_e('Events could not be loaded. Please contact the site administrator.', 'community-calendar-study-rooms'); ?></p>
        <?php elseif (!$events) : ?>
            <p><?php esc_html_e('There are no current or upcoming published events.', 'community-calendar-study-rooms'); ?></p>
        <?php else : ?>
            <form id="calsys-smm-form">
                <p>
                    <label><input type="checkbox" name="platform" value="facebook"> <?php esc_html_e('Facebook Page', 'community-calendar-study-rooms'); ?></label>
                    &nbsp;
                    <label><input type="checkbox" name="platform" value="instagram"> <?php esc_html_e('Instagram', 'community-calendar-study-rooms'); ?></label>
                </p>
                <table class="widefat striped">
                    <thead><tr>
                        <th scope="col"><label><input type="checkbox" id="calsys-smm-all"> <?php esc_html_e('Select all', 'community-calendar-study-rooms'); ?></label></th>
                        <th scope="col"><?php esc_html_e('Event', 'community-calendar-study-rooms'); ?></th>
                        <th scope="col"><?php esc_html_e('Starts', 'community-calendar-study-rooms'); ?></th>
                        <th scope="col"><?php esc_html_e('Post image', 'community-calendar-study-rooms'); ?></th>
                        <th scope="col"><?php esc_html_e('Automatic Facebook post', 'community-calendar-study-rooms'); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($events as $event) : ?>
                        <tr>
                            <td><input type="checkbox" name="event" value="<?php echo esc_attr($event->id); ?>" aria-label="<?php echo esc_attr(sprintf(__('Select %s', 'community-calendar-study-rooms'), $event->title)); ?>"></td>
                            <td><?php echo esc_html($event->title); ?></td>
                            <td><?php echo esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $event->starts_at)); ?></td>
                            <td><?php echo esc_html($flyer_enabled && $event->flyer_image_id ? __('Flyer', 'community-calendar-study-rooms') : ($event->image_id ? __('Cover photo', 'community-calendar-study-rooms') : __('None', 'community-calendar-study-rooms'))); ?></td>
                            <td><?php echo esc_html(calsys_smm_event_status($event)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p><button class="button button-primary" type="submit"><?php esc_html_e('Publish selected events', 'community-calendar-study-rooms'); ?></button></p>
                <p id="calsys-smm-status" role="status" aria-live="polite"></p>
                <ul id="calsys-smm-results" aria-live="polite"></ul>
            </form>
        <?php endif; ?>
    </div>
    <?php
}

function calsys_smm_request($path, $token, $body) {
    $response = wp_remote_post('https://graph.facebook.com/v27.0/' . $path, array(
        'timeout' => 30,
        'redirection' => 0,
        'headers' => array('Authorization' => 'Bearer ' . $token),
        'body' => $body,
    ));
    if (is_wp_error($response)) {
        return new WP_Error('connection', __('Meta could not be reached. The result may be unknown; check the platform before retrying.', 'community-calendar-study-rooms'));
    }
    if (wp_remote_retrieve_response_code($response) >= 500) {
        return new WP_Error('connection', __('Meta encountered an error. The result may be unknown; check the platform before retrying.', 'community-calendar-study-rooms'));
    }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (wp_remote_retrieve_response_code($response) < 200 || wp_remote_retrieve_response_code($response) >= 300) {
        $message = isset($data['error']['message']) && is_string($data['error']['message'])
            ? sanitize_text_field(str_replace($token, '[redacted]', $data['error']['message']))
            : __('Meta rejected the request.', 'community-calendar-study-rooms');
        return new WP_Error('meta', $message);
    }
    if (!is_array($data) || empty($data['id']) || !is_string($data['id'])) {
        return new WP_Error('response', __('Meta returned an unexpected response. Check the platform before retrying.', 'community-calendar-study-rooms'));
    }
    return $data['id'];
}

function calsys_smm_instagram_status($container, $token) {
    $url = add_query_arg('fields', 'status_code', 'https://graph.facebook.com/v27.0/' . $container);
    $response = wp_remote_get($url, array(
        'timeout' => 30,
        'redirection' => 0,
        'headers' => array('Authorization' => 'Bearer ' . $token),
    ));
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return new WP_Error('status', __('Instagram image processing status could not be checked. No publish request was sent.', 'community-calendar-study-rooms'));
    }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($data) || !isset($data['status_code']) || !is_string($data['status_code'])) {
        return new WP_Error('status', __('Instagram returned an unexpected processing status. No publish request was sent.', 'community-calendar-study-rooms'));
    }
    return $data['status_code'];
}

function calsys_smm_message($event, $calendar_url) {
    $date_format = get_option('date_format') . ' ' . get_option('time_format');
    $parts = array(
        $event->title,
        mysql2date($date_format, $event->starts_at) . ' - ' . mysql2date($date_format, $event->ends_at),
    );
    if ($event->room_name !== null && $event->room_name !== '') {
        $parts[] = $event->room_name;
    }
    $description = trim(html_entity_decode(wp_strip_all_tags($event->description), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($description !== '') {
        $parts[] = $description;
    }
    if ($calendar_url !== '') {
        $parts[] = $calendar_url;
    }
    return implode("\n\n", $parts);
}

function calsys_smm_facebook_post($event, $settings) {
    $image_id = !empty($settings['flyer_enabled']) && !empty($event->flyer_image_id)
        ? (int) $event->flyer_image_id : (int) $event->image_id;
    $image = $image_id ? wp_get_attachment_image_url($image_id, 'full') : false;
    if ($image_id && !$image) {
        return new WP_Error('image', __('The event image is unavailable.', 'community-calendar-study-rooms'));
    }
    $message = calsys_smm_message($event, $settings['calendar_url']);
    $body = $image ? array('url' => $image, 'caption' => $message) : array('message' => $message);
    return calsys_smm_request($settings['page_id'] . ($image ? '/photos' : '/feed'), $settings['token'], $body);
}

function calsys_smm_schedule() {
    if (!calsys_smm_facebook_ready() || wp_next_scheduled('calsys_smm_due_posts')) {
        return;
    }
    $result = wp_schedule_event(time() + 60, 'calsys_five_minutes', 'calsys_smm_due_posts', array(), true);
    if (is_wp_error($result) || !$result) {
        error_log('CommonCalendar: unable to schedule Facebook posts.');
    }
}
add_action('init', 'calsys_smm_schedule');

function calsys_smm_due_posts() {
    global $wpdb;
    if (!calsys_smm_facebook_ready()) {
        return;
    }
    $settings = calsys_smm_settings();
    $table = calsys_table('events');
    $now = current_time('mysql');
    $events = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table WHERE status = 'published' AND starts_at > %s
        AND facebook_days_before IS NOT NULL AND facebook_post_status = ''
        AND TIMESTAMP(DATE_SUB(DATE(starts_at), INTERVAL facebook_days_before DAY), %s) <= %s
        ORDER BY starts_at ASC, id ASC LIMIT 10",
        $now, $settings['post_time'], $now
    ));
    if (!is_array($events) || $wpdb->last_error) {
        error_log('CommonCalendar: unable to load scheduled Facebook posts: ' . $wpdb->last_error);
        return;
    }
    foreach ($events as $event) {
        if (!calsys_smm_facebook_ready()) {
            return;
        }
        if ($event->starts_at <= current_time('mysql')) {
            continue;
        }
        // Claim before contacting Meta: an interrupted request must not be retried automatically.
        $claimed = $wpdb->update($table, array('facebook_post_status' => 'publishing'), array(
            'id' => $event->id,
            'status' => 'published',
            'starts_at' => $event->starts_at,
            'facebook_days_before' => $event->facebook_days_before,
            'facebook_post_status' => '',
        ));
        if ($claimed === false) {
            error_log('CommonCalendar: unable to claim scheduled Facebook post: ' . $wpdb->last_error);
            return;
        }
        if ($claimed !== 1) {
            continue;
        }
        $event->room_name = $wpdb->get_var($wpdb->prepare(
            "SELECT r.name FROM " . calsys_table('bookings') . " b
            INNER JOIN " . calsys_table('rooms') . " r ON r.id = b.room_id
            WHERE b.source_type = 'event' AND b.source_id = %d ORDER BY b.id ASC LIMIT 1",
            $event->id
        ));
        $result = $wpdb->last_error
            ? new WP_Error('room', __('The event room could not be loaded.', 'community-calendar-study-rooms'))
            : calsys_smm_facebook_post($event, $settings);
        $failed = is_wp_error($result);
        if ($wpdb->update($table, array(
            'facebook_post_status' => $failed ? 'failed' : 'published',
            'facebook_post_message' => $failed ? $result->get_error_message() : __('Published.', 'community-calendar-study-rooms'),
        ), array('id' => $event->id, 'facebook_post_status' => 'publishing')) === false) {
            error_log('CommonCalendar: unable to save Facebook publishing result for event ' . (int) $event->id);
        }
        if ($failed) {
            error_log('CommonCalendar: scheduled Facebook post failed for event ' . (int) $event->id . ': ' . $result->get_error_message());
        }
    }
}
add_action('calsys_smm_due_posts', 'calsys_smm_due_posts');

function calsys_smm_publish() {
    global $wpdb;
    if (!current_user_can('manage_calendar_system') || !check_ajax_referer('calsys_smm_publish', 'nonce', false)) {
        wp_send_json_error(array('message' => __('Your session has expired or you cannot publish. Reload the page.', 'community-calendar-study-rooms')), 403);
    }
    if (empty(calsys_smm_settings()['enabled'])) {
        wp_send_json_error(array('message' => __('SMM is disabled.', 'community-calendar-study-rooms')), 403);
    }
    $id = isset($_POST['event_id']) && is_scalar($_POST['event_id']) ? absint($_POST['event_id']) : 0;
    $platform = isset($_POST['platform']) && is_string($_POST['platform']) ? sanitize_key(wp_unslash($_POST['platform'])) : '';
    if (!$id || !in_array($platform, array('facebook', 'instagram'), true)) {
        wp_send_json_error(array('message' => __('Invalid event or platform.', 'community-calendar-study-rooms')), 400);
    }
    $event = $wpdb->get_row($wpdb->prepare(
        "SELECT e.*, (SELECT r.name FROM " . calsys_table('bookings') . " b
        INNER JOIN " . calsys_table('rooms') . " r ON r.id = b.room_id
        WHERE b.source_type = 'event' AND b.source_id = e.id ORDER BY b.id ASC LIMIT 1) AS room_name
        FROM " . calsys_table('events') . " e WHERE e.id = %d AND e.status = %s AND e.ends_at > %s",
        $id,
        'published',
        current_time('mysql')
    ));
    if ($wpdb->last_error) {
        error_log('CommonCalendar: unable to load social media event: ' . $wpdb->last_error);
        wp_send_json_error(array('message' => __('The event could not be loaded.', 'community-calendar-study-rooms')), 500);
    }
    if (!$event) {
        wp_send_json_error(array('message' => __('This event is no longer published or has ended.', 'community-calendar-study-rooms')), 404);
    }
    $settings = calsys_smm_settings();
    $account = $platform === 'facebook' ? $settings['page_id'] : $settings['instagram_id'];
    if (!$account || !$settings['token']) {
        wp_send_json_error(array('message' => __('An administrator must configure the account ID and Page access token.', 'community-calendar-study-rooms')), 400);
    }
    $phase = isset($_POST['phase']) && is_string($_POST['phase']) ? sanitize_key(wp_unslash($_POST['phase'])) : '';
    $pending_key = 'calsys_smm_' . get_current_user_id() . '_' . $id;
    if ($platform === 'instagram' && $phase === 'check') {
        $pending = get_transient($pending_key);
        if (!is_array($pending) || ($pending['account'] ?? '') !== $account ||
            empty($pending['container']) || !preg_match('/^[0-9]+$/D', $pending['container'])) {
            wp_send_json_error(array('message' => __('Instagram processing expired. Select the event and try again.', 'community-calendar-study-rooms')), 400);
        }
        $status = calsys_smm_instagram_status($pending['container'], $settings['token']);
        if (is_wp_error($status)) {
            wp_send_json_error(array('message' => $status->get_error_message()), 400);
        }
        if ($status === 'IN_PROGRESS') {
            wp_send_json_success(array('pending' => true, 'message' => __('Waiting for Instagram to process the image.', 'community-calendar-study-rooms')));
        }
        if ($status !== 'FINISHED') {
            delete_transient($pending_key);
            wp_send_json_error(array('message' => __('Instagram could not process the image or the container has expired. Check Instagram before retrying.', 'community-calendar-study-rooms')), 400);
        }
        delete_transient($pending_key);
        $result = calsys_smm_request($account . '/media_publish', $settings['token'], array('creation_id' => $pending['container']));
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()), 400);
        }
        wp_send_json_success(array('message' => __('Published.', 'community-calendar-study-rooms')));
    }
    if ($phase !== '' && $phase !== 'start') {
        wp_send_json_error(array('message' => __('Invalid publishing step.', 'community-calendar-study-rooms')), 400);
    }
    if ($platform === 'facebook') {
        $result = calsys_smm_facebook_post($event, $settings);
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()), 400);
        }
        wp_send_json_success(array('message' => __('Published. Any automatic schedule remains separate; disable it in the event editor to avoid another post.', 'community-calendar-study-rooms')));
    }
    $image_id = !empty($settings['flyer_enabled']) && !empty($event->flyer_image_id)
        ? (int) $event->flyer_image_id : (int) $event->image_id;
    $image = $image_id ? wp_get_attachment_image_url($image_id, 'full') : false;
    if ($image_id && !$image) {
        wp_send_json_error(array('message' => __('The event image is unavailable.', 'community-calendar-study-rooms')), 400);
    }
    if ($platform === 'instagram' && (!$image || get_post_mime_type($image_id) !== 'image/jpeg')) {
        wp_send_json_error(array('message' => __('Instagram requires an event image in JPEG format.', 'community-calendar-study-rooms')), 400);
    }
    $message = calsys_smm_message($event, $settings['calendar_url']);
    $container = calsys_smm_request($account . '/media', $settings['token'], array('image_url' => $image, 'caption' => $message));
    if (is_wp_error($container)) {
        wp_send_json_error(array('message' => $container->get_error_message()), 400);
    }
    if (!preg_match('/^[0-9]+$/D', $container) ||
        !set_transient($pending_key, array('account' => $account, 'container' => $container), 10 * MINUTE_IN_SECONDS)) {
        wp_send_json_error(array('message' => __('Instagram processing could not be tracked. No publish request was sent.', 'community-calendar-study-rooms')), 500);
    }
    wp_send_json_success(array('pending' => true, 'message' => __('Waiting for Instagram to process the image.', 'community-calendar-study-rooms')));
}
add_action('wp_ajax_calsys_smm_publish', 'calsys_smm_publish');
