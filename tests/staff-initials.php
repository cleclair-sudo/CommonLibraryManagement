<?php
// Run with: php tests/staff-initials.php
$fixture = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'calsys-initials-' . uniqid();
mkdir($fixture . DIRECTORY_SEPARATOR . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes', 0777, true);
file_put_contents($fixture . DIRECTORY_SEPARATOR . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'upgrade.php', "<?php\n");
register_shutdown_function(function () use ($fixture) {
    unlink($fixture . DIRECTORY_SEPARATOR . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'upgrade.php');
    rmdir($fixture . DIRECTORY_SEPARATOR . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes');
    rmdir($fixture . DIRECTORY_SEPARATOR . 'wp-admin');
    rmdir($fixture);
});
define('ABSPATH', $fixture . DIRECTORY_SEPARATOR);
define('CALSYS_PLUGIN_FILE', __FILE__);
define('CALSYS_DB_VERSION', '40');
define('DAY_IN_SECONDS', 86400);
define('ARRAY_A', 'ARRAY_A');
$notification_mode = $argv[1] ?? '';

class InitialsRedirect extends Exception {
    public $notice;
    public function __construct($notice) { $this->notice = $notice; }
}
class InitialsDatabase {
    public $prefix = 'wp_';
    public $last_error = '';
    public $insert_id = 12;
    public $writes = array();
    public $queries = array();
    public $insert_error_at = null;
    public $missing_column = '';
    public $missing_notes = false;
    public $missing_calendar_index = false;
    public $last_args = array();
    public $series_anchor = null;
    public $series_entries = null;
    public $series_query = '';
    public function get_charset_collate() { return ''; }
    public function esc_like($value) { return $value; }
    public function prepare($sql, ...$args) { $this->last_args = $args; return $sql; }
    public function get_var($sql) {
        if (strpos($sql, 'SHOW TABLES LIKE') !== false) { return $this->last_args[0]; }
        if ($this->missing_calendar_index && strpos($sql, "Key_name = 'calendar_date'") !== false) { return null; }
        if ($this->missing_column && strpos($sql, 'SHOW COLUMNS FROM wp_calsys_' . $this->missing_column) !== false) { return null; }
        if ($this->missing_notes && strpos($sql, "LIKE 'notes'") !== false) { return null; }
        return 1;
    }
    public function get_row($sql, $output = null) {
        if (strpos($sql, 'SHOW TABLE STATUS') !== false) { return array('Engine' => 'InnoDB'); }
        if ($this->series_anchor && strpos($sql, 'wp_calsys_staff_calendar') !== false) { return $this->series_anchor; }
        return (object) array('id' => 17, 'status' => 'pending');
    }
    public function get_results($sql) {
        if (!empty($GLOBALS['public_room_visibility_fixture']) && strpos($sql, 'SELECT id, name, capacity FROM wp_calsys_rooms') !== false) {
            $rooms = empty($GLOBALS['only_hidden_rooms'])
                ? array((object) array('id' => 1, 'name' => 'Public room', 'capacity' => 5)) : array();
            if (strpos($sql, 'hide_public_requests = 0') === false) {
                $rooms[] = (object) array('id' => 2, 'name' => 'Staff room', 'capacity' => 5);
            }
            return $rooms;
        }
        if ($this->series_entries !== null && strpos($sql, 'wp_calsys_staff_calendar') !== false) {
            $this->series_query = $sql;
            return $this->series_entries;
        }
        return strpos($sql, 'wp_calsys_rooms') !== false
            ? array((object) array('id' => 1, 'name' => 'Room', 'capacity' => 5)) : array();
    }
    public function query($sql) { $this->queries[] = $sql; return 1; }
    public function delete() { return 1; }
    public function insert($table, $data, $formats = null) {
        if ($formats !== null) { expect(count($data) === count($formats), 'Insert formats must match fields'); }
        if ($this->insert_error_at === count($this->writes)) { return false; }
        $this->insert_id++;
        $this->writes[] = array($table, $data);
        return 1;
    }
    public function update($table, $data, $where, $formats = null, $where_formats = null) {
        if ($formats !== null) { expect(count($data) === count($formats), 'Update formats must match fields'); }
        $this->writes[] = array($table, $data);
        return 1;
    }
}
function expect($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}
function add_action() {}
function calsys_advance_booking_last_date($months) { return ''; }
function apply_filters($name, $value) { return $value; }
function add_filter() {}
function remove_filter() {}
function get_bloginfo($name) { return 'Library'; }
function register_activation_hook() {}
function register_deactivation_hook() {}
function dbDelta($sql) { $GLOBALS['schemas'][] = $sql; }
class InitialsTestRole {
    public $caps = array();
    public function has_cap($cap) { return !empty($this->caps[$cap]); }
    public function add_cap($cap) { $this->caps[$cap] = true; }
    public function remove_cap($cap) { unset($this->caps[$cap]); }
}
function get_role($name) { return $GLOBALS['roles'][$name] ?? null; }
function wp_clear_scheduled_hook() {}
function wp_unschedule_hook() {}
function wp_next_scheduled($name) { return true; }
function update_option($name, $value) { $GLOBALS['updated_options'][$name] = $value; }
function get_option($name, $default = false) {
    if (strpos($name, 'calsys_room_review_') === 0) { return $GLOBALS['review_options'][$name] ?? $default; }
    if ($name === 'calsys_db_version') { return $GLOBALS['previous_db_version']; }
    if ($name === 'admin_email') { return 'admin@example.org'; }
    if ($name === 'time_format') { return 'H:i'; }
    if ($name === 'calsys_settings') {
        $notifications = array('notify_staff_room_requests' => $GLOBALS['notification_mode'] !== 'disabled' ? 1 : 0, 'email_room_requester' => 1);
        if ($GLOBALS['notification_mode'] === 'multiple') {
            $notifications['room_request_recipients'] = array('first@example.org', 'second@example.org');
        } elseif ($GLOBALS['notification_mode'] === 'invalid') {
            $notifications['room_request_recipients'] = array('not-an-address');
        }
        $notifications['room_email_review_enabled'] = $GLOBALS['notification_mode'] === 'invalid_toggle' ? null : ($GLOBALS['notification_mode'] === 'links_off' ? 0 : 1);
        $notifications['room_email_review_days'] = $GLOBALS['notification_mode'] === 'invalid_duration' ? 'invalid' : ($GLOBALS['notification_mode'] === 'never' ? 0 : ($GLOBALS['notification_mode'] === 'custom' ? 30 : ($GLOBALS['notification_mode'] === 'single_day' ? 1 : 7)));
        $settings = array('notifications' => $notifications, 'room_approval_required' => $GLOBALS['notification_mode'] === 'confirmed' ? 0 : 1);
        if ($GLOBALS['notification_mode'] === 'time_intervals') {
            $settings['calendar_display'] = array('room_time_step' => 20, 'staff_time_step' => 30);
        }
        return $settings;
    }
    return $default;
}
function __($value) { return $value; }
function wp_json_encode($value) { return json_encode($value); }
function wp_generate_uuid4() { return '12345678-1234-4123-8123-123456789abc'; }
function _n($single, $plural, $count) { return $count === 1 ? $single : $plural; }
function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_attr($value) { return esc_html($value); }
function esc_url($value) { return esc_html($value); }
function esc_textarea($value) { return esc_html($value); }
function esc_html__($value) { return esc_html($value); }
function esc_attr__($value) { return esc_attr($value); }
function esc_html_e($value) { echo esc_html($value); }
function esc_attr_e($value) { echo esc_attr($value); }
function admin_url($value) { return ($GLOBALS['notification_mode'] === 'insecure' ? 'http' : 'https') . '://example.org/wp-admin/' . $value; }
function add_query_arg($args, $url) { return $url . '?' . http_build_query($args); }
function add_option($name, $value, $deprecated = '', $autoload = false) {
    if ($GLOBALS['notification_mode'] === 'save_failure') { return false; }
    $GLOBALS['review_options'][$name] = $value;
    return true;
}
function delete_option($name) { unset($GLOBALS['review_options'][$name]); return true; }
function wp_schedule_single_event($timestamp, $hook, $args, $wp_error) { return true; }
function wp_nonce_field() {}
function wp_create_nonce() { return 'nonce'; }
function selected($value, $expected) { if ($value === $expected) { echo 'selected'; } }
function checked($value) { if ($value) { echo 'checked'; } }
function wp_date($format, $timestamp, $timezone) { return (new DateTimeImmutable('@' . $timestamp))->setTimezone($timezone)->format($format); }
function mysql2date($format, $value) { return date($format, strtotime($value)); }
function wp_mail($to, $subject, $body, $headers = array()) {
    $GLOBALS['sent_mail'][] = compact('to', 'subject', 'body');
    return $to !== 'first@example.org';
}
function get_privacy_policy_url() { return ''; }
function calsys_equipment_fields() { return ''; }
function calsys_room_equipment_fields() { return ''; }
function absint($value) { return abs((int) $value); }
function wp_unslash($value) { return $value; }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function wp_kses_post($value) { return $value; }
function wp_strip_all_tags($value) { return strip_tags($value); }
function sanitize_textarea_field($value) { return trim(strip_tags($value)); }
function sanitize_key($value) { return $value; }
function sanitize_email($value) { return $value; }
function is_email($value) { return filter_var($value, FILTER_VALIDATE_EMAIL); }
function current_user_can($capability) { return $GLOBALS['staff']; }
function check_admin_referer() {}
function current_time($format) { return $format === 'Y-m-d' ? '2026-11-11' : '2026-11-11 12:00:00'; }
function wp_timezone() { return new DateTimeZone('UTC'); }
function calsys_normalize_room_schedule($weekly, $holidays) { return array('weekly' => $weekly, 'holidays' => $holidays); }
function calsys_action_redirect($frontend, $page, $notice, $skipped = 0) { throw new InitialsRedirect($notice); }
function calsys_frontend_redirect($notice) { throw new InitialsRedirect($notice); }
function calsys_posted_equipment() { return array(); }
function calsys_posted_room_equipment() { return array(); }
function calsys_parse_datetime($value) {
    if (is_array($value)) { $value = implode('T', $value); }
    return str_replace('T', ' ', $value) . ':00';
}
function calsys_parse_room_buffer($value) { return in_array($value, array('0', '30', '60'), true) ? (int) $value : false; }
function calsys_lock_linked_room_ids() { return true; }
function calsys_sync_linked_room_reservations($type, $id, $room, $start, $end, $allow, $initials, $buffer = 0, &$double_booked = null) {
    $GLOBALS['linked_initials'] = $initials;
    $GLOBALS['staff_room_schedule'][] = array('id' => $id, 'room' => $room, 'start' => $start, 'end' => $end, 'allow' => $allow);
    $double_booked = !empty($GLOBALS['staff_double_booked']);
    return !empty($GLOBALS['staff_room_conflict']) ? 1 : 0;
}
function calsys_event_occurrences(...$args) {
    $GLOBALS['staff_recurrence_input'] = $args;
    return $GLOBALS['staff_occurrences'];
}
function calsys_sync_equipment() { return 'saved'; }
function calsys_notify_equipment_changes() { return true; }
function calsys_booking_conflict() { return false; }
function calsys_has_confirmed_booking_conflict() { return false; }
function calsys_room_is_within_hours() { return true; }
function calsys_valid_booking_input() {
    return array('room_id' => 1, 'room_name' => 'Room', 'name' => 'Patron', 'email' => 'test@example.org',
        'date' => '2026-12-01', 'start' => '13:37:00', 'end' => '14:00:00');
}
function calsys_save_event($frontend) { throw new InitialsRedirect('event'); }

require __DIR__ . '/../includes/core.php';
require __DIR__ . '/../includes/admin-management.php';
require __DIR__ . '/../includes/event-series.php';
require __DIR__ . '/../includes/room-actions.php';
require __DIR__ . '/../includes/frontend-forms.php';

$roles = array();
foreach (array('administrator', 'editor', 'contributor', 'subscriber') as $name) {
    $roles[$name] = new InitialsTestRole();
}
calsys_grant_role_capabilities();
expect($roles['contributor']->has_cap('manage_calendar_system') && !$roles['contributor']->has_cap('manage_calendar_settings') &&
    !$roles['contributor']->has_cap('publish_posts'), 'Contributors must receive calendar access without settings access or WordPress publishing permissions');
expect($roles['administrator']->has_cap('manage_calendar_settings') && $roles['editor']->has_cap('manage_calendar_settings'),
    'Administrators and editors must retain calendar settings access');
expect(!$roles['subscriber']->has_cap('manage_calendar_system'), 'Subscribers must not receive staff calendar access');
calsys_deactivate();
expect(!$roles['contributor']->has_cap('manage_calendar_system') && !$roles['editor']->has_cap('manage_calendar_settings'),
    'Deactivation must remove both plugin capabilities from default roles');
unset($roles);

$wpdb = new InitialsDatabase();
$staff = true;
$sent_mail = array();
$schemas = array();
$updated_options = array();
$previous_db_version = 13;
if ($notification_mode === 'calendar-index') {
    $previous_db_version = 38;
    $wpdb->missing_calendar_index = true;
    calsys_activate();
    expect(!isset($updated_options['calsys_db_version']), 'An absent calendar index must prevent upgrade completion');
    $wpdb->missing_calendar_index = false;
    calsys_activate();
    expect(($updated_options['calsys_db_version'] ?? '') === '40', 'A successful calendar index upgrade must record its version');
    expect((bool) array_filter($schemas, function ($sql) {
        return strpos($sql, 'KEY calendar_date (booking_date, starts_at, status)') !== false;
    }), 'The booking schema must declare the date-oriented calendar index');
    echo "Calendar index upgrade passed.\n";
    exit(0);
}
if ($notification_mode === 'time_intervals') {
    $room_form = calsys_front_room_form();
    $staff_form = calsys_front_staff_form();
    expect(strpos($room_form, 'value="13:20">') !== false && strpos($room_form, 'value="13:30">') === false,
        'The room form must use the configured room interval');
    expect(strpos($staff_form, 'value="13:30">') !== false && strpos($staff_form, 'value="13:20">') === false,
        'The staff form must use the configured staff interval');
    exit(0);
}
$previous_db_version = 39;
$wpdb->missing_column = 'rooms';
calsys_activate();
expect(!isset($updated_options['calsys_db_version']), 'A missing public request visibility column must prevent upgrade completion');
$wpdb->missing_column = '';
$previous_db_version = 13;
foreach (array('bookings', 'staff_calendar') as $missing) {
    $wpdb->missing_column = $missing;
    calsys_activate();
    expect(!isset($updated_options['calsys_db_version']), 'A missing initials column must prevent upgrade completion');
}
$wpdb->missing_column = '';
$previous_db_version = 14;
$wpdb->missing_notes = true;
calsys_activate();
expect(!isset($updated_options['calsys_db_version']), 'A missing notes column must prevent upgrade completion');
$wpdb->missing_notes = false;
calsys_activate();
expect($updated_options['calsys_db_version'] === '40', 'A successful upgrade must record the current database version');
expect((bool) array_filter($schemas, function ($sql) {
    return strpos($sql, 'CREATE TABLE wp_calsys_rooms ') !== false &&
        strpos($sql, 'hide_public_requests tinyint(1) NOT NULL DEFAULT 0') !== false;
}), 'Existing rooms must remain visible to public requests by default');
foreach (array('bookings', 'staff_calendar') as $table) {
    $matches = array_filter($schemas, function ($sql) use ($table) {
        return strpos($sql, 'CREATE TABLE wp_calsys_' . $table . ' ') !== false &&
            strpos($sql, "staff_initials varchar(40) NOT NULL DEFAULT ''") !== false;
    });
    expect((bool) $matches, 'The upgrade must add a default-empty initials column to ' . $table);
}
expect((bool) array_filter($schemas, function ($sql) {
    return strpos($sql, 'CREATE TABLE wp_calsys_staff_calendar ') !== false && strpos($sql, 'notes text NOT NULL') !== false;
}), 'The upgrade must add staff calendar notes');

$staff_post = array('title' => 'Meeting', 'entry_type' => 'other', 'starts_at' => '2026-12-01T10:00',
    'ends_at' => '2026-12-01T11:00', 'room_id' => '1', 'staff_initials' => ' <b>AB</b> ', 'notes' => " <b>Agenda</b>\nDetails ");
$_POST = $staff_post;
try { calsys_save_staff_entry(); expect(false, 'Expected staff creation redirect'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'staff_event_saved', 'Staff entry creation failed');
}
expect($wpdb->writes[0][1]['staff_initials'] === 'AB' && $linked_initials === 'AB', 'Staff creation must save and propagate sanitized initials');
expect($wpdb->writes[0][1]['notes'] === "Agenda\nDetails", 'Staff creation must save sanitized multiline notes');
$_POST['entry_id'] = '17';
$_POST['staff_initials'] = 'CD';
$_POST['notes'] = '';
try { calsys_save_staff_entry(true); expect(false, 'Expected staff edit redirect'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'staff_event_saved', 'Staff entry editing failed');
}
expect($wpdb->writes[1][1]['staff_initials'] === 'CD' && $linked_initials === 'CD', 'Staff editing must save the current editor initials');
expect($wpdb->writes[1][1]['notes'] === '', 'Staff editing must allow notes to be cleared');

foreach (array(array('bad'), str_repeat('x', 16001)) as $invalid_notes) {
    $_POST = $staff_post;
    $_POST['notes'] = $invalid_notes;
    try { calsys_save_staff_entry(); expect(false, 'Invalid staff-entry notes accepted'); } catch (InitialsRedirect $result) {
        expect($result->notice === 'invalid' && count($wpdb->writes) === 2, 'Invalid staff-entry notes must not write');
    }
}

foreach (array(null, '', '  ', array('AB'), str_repeat('x', 41)) as $invalid) {
    $_POST = $staff_post;
    if ($invalid === null) { unset($_POST['staff_initials']); } else { $_POST['staff_initials'] = $invalid; }
    try { calsys_save_staff_entry(); expect(false, 'Invalid staff-entry initials accepted'); } catch (InitialsRedirect $result) {
        expect($result->notice === 'invalid' && count($wpdb->writes) === 2, 'Invalid staff-entry initials must not write');
    }
    try { calsys_save_booking(true); expect(false, 'Invalid room initials accepted'); } catch (InitialsRedirect $result) {
        expect($result->notice === 'invalid_room_request' && count($wpdb->writes) === 2, 'Invalid room initials must not write');
    }
}
$_POST = array('staff_initials' => ' <b>EF</b> ', 'title' => 'Team meeting');
try { calsys_save_booking(true); expect(false, 'Expected staff booking redirect'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'booking_saved', 'Staff booking creation failed');
}
expect($wpdb->writes[2][1]['staff_initials'] === 'EF', 'Staff room creation must save sanitized initials');
$_POST = array('staff_initials' => 'GH', 'booking_id' => '17', 'title' => 'Team meeting');
try { calsys_save_booking(true, true); expect(false, 'Expected booking edit redirect'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'room_booking_saved', 'Staff booking edit failed');
}
expect(!isset($wpdb->writes[3][1]['staff_initials']) && !isset($wpdb->writes[3][1]['source_type']), 'Editing must preserve creator or approver initials and the booking source');
$_POST = array();
try { calsys_save_booking(false); expect(false, 'Expected public booking redirect'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'room_request_sent', 'Public room requests must not require initials');
}
expect(!array_key_exists('staff_initials', $wpdb->writes[4][1]), 'Public requests must not supply staff initials');
$expected_recipients = $notification_mode === 'multiple' ? array('first@example.org', 'second@example.org', 'test@example.org')
    : (in_array($notification_mode, array('disabled', 'invalid'), true) ? array('test@example.org') : array('admin@example.org', 'test@example.org'));
expect(array_column($sent_mail, 'to') === $expected_recipients,
    'Room alerts must use the configured list, continue after a failed send, and retain the legacy default');
foreach ($sent_mail as $notification) {
    expect(strpos($notification['body'], '>Room:</strong> Room') !== false &&
        strpos($notification['body'], '>Date:</strong> 2026-12-01') !== false &&
        strpos($notification['body'], '>Time:</strong> 1:37 PM to 2:00 PM') !== false &&
        strpos($notification['body'], '>Status:</strong> ' . ($notification_mode === 'confirmed' ? 'confirmed' : 'awaiting staff approval')) !== false &&
        strpos($notification['body'], '>Reason:</strong> Not provided') !== false,
        'Room request emails must display the original booking details as labeled fields');
}
foreach ($sent_mail as $notification) {
    $staff_message = $notification['to'] !== 'test@example.org';
    if ($staff_message && !in_array($notification_mode, array('confirmed', 'insecure', 'save_failure', 'links_off', 'invalid_toggle', 'invalid_duration'), true)) {
        $expected_expiry = $notification_mode === 'never' ? 'do not expire' : ($notification_mode === 'custom' ? 'expire after 30 days' : ($notification_mode === 'single_day' ? 'expire after 1 day' : 'expire after 7 days'));
        expect(strpos($notification['body'], '>Approve request</a>') !== false &&
            strpos($notification['body'], '>Deny request</a>') !== false &&
            strpos($notification['body'], $expected_expiry) !== false, 'Pending staff alerts must contain both action links with their actual validity');
    } else {
        expect(strpos($notification['body'], '>Approve request</a>') === false &&
            strpos($notification['body'], '>Deny request</a>') === false &&
            strpos($notification['body'], 'calsys_room_email_review') === false, 'Requesters and already-confirmed bookings must not receive action links');
    }
    if ($staff_message && in_array($notification_mode, array('insecure', 'save_failure', 'invalid_duration'), true)) {
        expect(strpos($notification['body'], 'Email approval links could not be created') !== false,
            'Staff must be told when approval links cannot be created');
    }
}

$_POST = array('calsys_frontend' => '1', 'staff_booking' => '1', 'public_event' => '1', 'room_id' => '1',
    'booking_date' => '2026-12-01', 'starts_at' => '10:00', 'ends_at' => '11:00', 'staff_initials' => 'IJ');
try { calsys_public_room_booking(); expect(false, 'Expected event route'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'event' && $_POST['staff_initials'] === 'IJ', 'Public event bookings must pass the same initials to event creation');
}
$room_form = calsys_front_room_form();
$staff_form = calsys_front_staff_form();
$standalone_room_form = calsys_front_room_form(true);
expect(strpos($standalone_room_form, 'data-calsys-open-room>Request a room</button>') !== false &&
    strpos($standalone_room_form, 'name="staff_booking"') === false &&
    strpos($standalone_room_form, 'name="public_event"') === false &&
    strpos($standalone_room_form, 'name="recurring"') === false &&
    strpos($standalone_room_form, 'calsys-request-notice') !== false &&
    strpos($room_form, 'data-calsys-open-room') === false,
    'The standalone room form must show staff the public request form without adding a button to embedded forms');
expect(substr_count($room_form, 'name="staff_initials"') === 1 &&
    strpos($room_form, 'name="staff_initials" type="text" maxlength="10" required') !== false &&
    strpos($room_form, 'name="staff_initials"') < strpos($room_form, 'data-calsys-public-event-fields'),
    'The staff room form must have one required initials input outside the conditional public event fields');
expect(strpos($room_form, 'name="title"') !== false && strpos($room_form, 'name="title"') < strpos($room_form, 'name="staff_initials"') &&
    strpos($room_form, 'name="requester_name"') === false && strpos($room_form, 'name="requester_email"') === false,
    'The staff room form must ask for a title first and omit contact fields');
expect(strpos($room_form, 'name="booking_date" type="date" min=') === false,
    'Staff must be able to submit edits to past room bookings');
expect(strpos($staff_form, 'name="staff_initials" type="text" maxlength="10" required') !== false, 'The staff entry form must require initials');
expect(strpos($staff_form, 'name="notes" rows="3" maxlength="4000"') !== false, 'The staff entry form must offer optional notes');
expect(strpos($staff_form, 'name="starts_at_date"') !== false && strpos($staff_form, 'name="starts_at_time"') !== false &&
    strpos($staff_form, 'value="00:00">12:00 AM') !== false && strpos($staff_form, 'value="12:00">12:00 PM') !== false &&
    strpos($staff_form, 'value="13:45">1:45 PM') !== false && strpos($staff_form, 'value="13:37">') === false &&
    substr_count($staff_form, 'data-calsys-existing-time-select') === 2, 'Staff time dropdowns must offer 15-minute choices with 12-hour labels');
expect(strpos(calsys_datetime_fields('starts_at', 'Starts', '', 1), 'value="13:37">1:37 PM') !== false,
    'A one-minute interval must offer every minute');
$interval_options = calsys_room_time_options(0, 30);
expect(strpos($interval_options, 'value="13:30">1:30 PM') !== false && strpos($interval_options, 'value="13:15">') === false,
    'Time choices must respect the configured interval');
$public_options = calsys_room_time_options(20, 30);
expect(strpos($public_options, 'value="13:00">') !== false && strpos($public_options, 'value="13:30">') === false,
    'Public room choices must satisfy both the display interval and booking rule');
$existing_time = calsys_datetime_fields('starts_at', 'Starts', '2026-12-01 13:37:00', 30);
expect(strpos($existing_time, 'value="13:37" selected>1:37 PM') !== false,
    'Existing event times outside the configured interval must remain selected');
$_POST = $staff_post;
unset($_POST['starts_at'], $_POST['ends_at']);
$_POST += array('starts_at_date' => '2026-12-02', 'starts_at_time' => '13:37', 'ends_at_date' => '2026-12-02', 'ends_at_time' => '14:00');
try { calsys_save_staff_entry(); expect(false, 'Expected staff creation redirect'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'staff_event_saved', 'Split staff datetime fields must save');
}
expect($wpdb->writes[5][1]['starts_at'] === '2026-12-02 13:37:00', 'Split staff datetime fields must retain the selected minute');
$staff_occurrences = array(
    array('2026-12-02 14:00:00', '2026-12-02 15:00:00'),
    array('2026-12-09 14:00:00', '2026-12-09 15:00:00'),
    array('2026-12-16 14:00:00', '2026-12-16 15:00:00'),
);
$repeat_post = $staff_post;
$repeat_post['starts_at'] = '2026-12-02T14:00';
$repeat_post['ends_at'] = '2026-12-02T15:00';
$repeat_post += array('recurring' => '1', 'recurrence_frequency' => 'weekly', 'recurrence_end_type' => 'count', 'recurrence_count' => '3');
$_POST = $repeat_post;
$staff_double_booked = true;
$staff_room_schedule = array();
$before = count($wpdb->writes);
try { calsys_save_staff_entry(true); expect(false, 'Expected recurring staff redirect'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'staff_recurring_double_bookings', 'Recurring room overlaps must save and warn');
}
expect(count($wpdb->writes) === $before + 3 && count($staff_room_schedule) === 3 &&
    count(array_unique(array_column($staff_room_schedule, 'id'))) === 3 &&
    end($wpdb->queries) === 'COMMIT', 'Every repeated staff entry must save separately and commit');
expect($staff_recurrence_input[2] === 'weekly' && $staff_recurrence_input[4] === 3,
    'Staff repeats must use the shared recurrence generator with the selected schedule');
foreach ($staff_occurrences as $i => $occurrence) {
    $saved = $wpdb->writes[$before + $i][1];
    $room = $staff_room_schedule[$i];
    expect($saved['starts_at'] === $occurrence[0] && $saved['ends_at'] === $occurrence[1] &&
        $saved['notes'] === "Agenda\nDetails" && $saved['staff_initials'] === 'AB' &&
        $room['start'] === $occurrence[0] && $room['end'] === $occurrence[1] && $room['room'] === 1 && $room['allow'],
        'Each occurrence must keep the entry details and book its room even when overlapping');
    expect($saved['recurrence_group'] === '12345678-1234-4123-8123-123456789abc',
        'New recurring staff entries must share a recurrence group');
}
$_POST = $repeat_post;
$_POST['recurrence_count'] = '-3';
$before = count($wpdb->writes);
try { calsys_save_staff_entry(); expect(false, 'Negative repeat count accepted'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'invalid' && count($wpdb->writes) === $before, 'Malformed repeat counts must not save any entries');
}
$_POST = $repeat_post;
$wpdb->insert_error_at = $before + 1;
try { calsys_save_staff_entry(); expect(false, 'Partial recurring save accepted'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'invalid' && end($wpdb->queries) === 'ROLLBACK', 'A later insert failure must roll back the whole recurring schedule');
}
$wpdb->insert_error_at = null;
$_POST = $staff_post;
$_POST['entry_id'] = (string) $staff_room_schedule[1]['id'];
$before = count($wpdb->writes);
try { calsys_save_staff_entry(true); expect(false, 'Expected single occurrence edit redirect'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'staff_event_saved' && count($wpdb->writes) === $before + 1, 'Editing a repeated entry must update only that entry');
}
$wpdb->series_anchor = (object) array(
    'id' => 10, 'starts_at' => '2026-12-02 14:00:00', 'ends_at' => '2026-12-02 15:00:00',
    'recurrence_group' => '12345678-1234-4123-8123-123456789abc',
);
$wpdb->series_entries = array(
    $wpdb->series_anchor,
    (object) array('id' => 11, 'starts_at' => '2026-12-09 14:00:00', 'ends_at' => '2026-12-09 15:00:00'),
);
$_POST = $staff_post;
$_POST['entry_id'] = '10';
$_POST['staff_scope'] = 'future';
$_POST['starts_at'] = '2026-12-02T15:00';
$_POST['ends_at'] = '2026-12-02T16:00';
$before = count($wpdb->writes);
$staff_room_schedule = array();
try { calsys_save_staff_entry(true); expect(false, 'Expected recurring staff edit redirect'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'staff_event_saved' && end($wpdb->queries) === 'COMMIT',
        'A valid staff series edit must commit');
}
expect(strpos($wpdb->series_query, 'starts_at > %s') !== false &&
    count($wpdb->writes) === $before + 2 && count($staff_room_schedule) === 2 &&
    $wpdb->writes[$before + 1][1]['starts_at'] === '2026-12-09 15:00:00' &&
    $staff_room_schedule[1]['end'] === '2026-12-09 16:00:00',
    'Future staff edits must shift each occurrence and its room reservation');
$staff_room_conflict = true;
try { calsys_save_staff_entry(true); expect(false, 'Conflicting staff series edit accepted'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'room_conflict' && end($wpdb->queries) === 'ROLLBACK',
        'A room conflict must roll back a staff series edit');
}
$staff_room_conflict = false;
$wpdb->series_anchor = null;
$wpdb->series_entries = null;
$_POST = $staff_post;
$_POST['starts_at'] = '2026-11-10T10:00';
$_POST['ends_at'] = '2026-11-10T11:00';
$before = count($wpdb->writes);
try { calsys_save_staff_entry(); expect(false, 'A new past staff entry was accepted'); } catch (InitialsRedirect $result) {
    expect($result->notice === 'past_time' && count($wpdb->writes) === $before, 'Past staff entries must not be created');
}
$_POST['entry_id'] = '17';
try { calsys_save_staff_entry(); } catch (InitialsRedirect $result) {
    expect($result->notice === 'staff_event_saved' && count($wpdb->writes) === $before + 1, 'Past staff entries must remain editable');
}
$_POST = $staff_post;
$_POST['starts_at'] = '2026-11-11T00:00';
$_POST['ends_at'] = '2026-11-11T23:00';
$_POST['all_day'] = '1';
try { calsys_save_staff_entry(); } catch (InitialsRedirect $result) {
    expect($result->notice === 'staff_event_saved', 'An all-day staff entry for today must be allowed');
}
$public_room_visibility_fixture = true;
$staff = true;
$visible_rooms = calsys_front_room_form();
expect(strpos($visible_rooms, 'Public room') !== false && strpos($visible_rooms, 'Staff room') !== false,
    'Staff must see both public and hidden rooms in booking forms');
$staff = false;
$visible_rooms = calsys_front_room_form();
expect(strpos($visible_rooms, 'Public room') !== false && strpos($visible_rooms, 'Staff room') === false,
    'Public request forms must omit rooms hidden from public requests');
$only_hidden_rooms = true;
expect(strpos(calsys_front_room_form(), 'Room requests are not available right now.') !== false,
    'Public request forms must explain when every room is hidden');
$only_hidden_rooms = false;
$public_room_visibility_fixture = false;
expect(strpos(calsys_front_room_form(), 'name="staff_initials"') === false, 'The public room request form must not ask for staff initials');
$standalone_room_form = calsys_front_room_form(true);
expect(strpos($standalone_room_form, 'data-calsys-open-room>Request a room</button>') !== false &&
    strpos($standalone_room_form, 'name="staff_booking"') === false,
    'The standalone room form must continue to offer public room requests to visitors');
expect(strpos($standalone_room_form, 'Add to our public calendar?') !== false &&
    strpos($standalone_room_form, 'name="public_program_title"') !== false &&
    strpos($standalone_room_form, 'name="room_buffer_minutes"') !== false,
    'Visitors must be able to request a public listing and room setup time');
if ($notification_mode === 'confirmed') {
    $before = count($wpdb->writes);
    $_POST = array('calsys_frontend' => '1', 'public_program_present' => '1', 'public_program' => '1',
        'public_program_title' => '0', 'public_program_description' => 'Open to all');
    try { calsys_public_room_booking(); expect(false, 'Expected public listing request redirect'); } catch (InitialsRedirect $result) {
        expect($result->notice === 'room_request_sent', 'Public calendar listings must require review when room approval is disabled');
    }
    expect($wpdb->writes[$before][1]['status'] === 'pending' &&
        $wpdb->writes[$before][1]['public_program_title'] === '0',
        'A requested public listing must remain pending with its proposed title');
}
if ($notification_mode === '') {
    foreach (array('multiple', 'disabled', 'invalid', 'confirmed', 'insecure', 'save_failure', 'links_off', 'never', 'custom', 'single_day', 'invalid_toggle', 'invalid_duration', 'time_intervals') as $mode) {
        $process = proc_open(array(PHP_BINARY, __FILE__, $mode), array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes);
        expect(is_resource($process), 'Could not start room notification test: ' . $mode);
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        expect(proc_close($process) === 0, 'Room notification test failed: ' . $mode . ': ' . $output);
    }
}
echo "Staff initials passed.\n";
