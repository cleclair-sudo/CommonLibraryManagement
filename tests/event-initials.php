<?php
// Run with: php tests/event-initials.php
define('ABSPATH', __DIR__ . '/');
class EventTestRedirect extends Exception {
    public $notice;
    public function __construct($notice) { $this->notice = $notice; }
}
class EventTestDatabase {
    public $insert_id = 1;
    public $last_error = '';
    public $writes = array();
    public $series = array();
    public $staff = array();
    public $queries = array();
    public $fail_staff = false;
    public function prepare($sql, ...$args) { return $sql; }
    public function get_var($sql) { return 1; }
    public function get_row($sql) { return (object) (end($this->writes) + array('room_name' => 'Blue room', 'recurrence_group' => '')); }
    public function query($sql) { $this->queries[] = $sql; return 1; }
    public function insert($table, $data, $formats = null) {
        if ($table === 'wp_calsys_staff_calendar') {
            if ($this->fail_staff) { return false; }
            $this->staff[] = $data;
            return 1;
        }
        expect(count($data) === count($formats), 'Insert formats must match event fields');
        if ($table === 'wp_calsys_series') { $this->series[] = $data; $this->insert_id = 42; } else { $this->writes[] = $data; }
        return 1;
    }
    public function update($table, $data, $where, $formats, $where_formats) { expect(count($data) === count($formats), 'Update formats must match event fields'); $this->writes[] = $data; return 1; }
}
function add_action() {}
function calsys_require_staff() {}
function check_admin_referer($action) {}
function calsys_action_redirect($frontend, $page, $notice, $count = 0) { throw new EventTestRedirect($notice); }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function wp_unslash($value) { return $value; }
function calsys_validate_staff_initials($value) {
    if (!is_string($value)) { return false; }
    $value = sanitize_text_field(wp_unslash($value));
    return $value !== '' && strlen($value) <= 40 ? $value : false;
}
function wp_kses_post($value) { return $value; }
function wp_strip_all_tags($value) { return strip_tags($value); }
function __($value, $domain = '') { return $value; }
function calsys_parse_datetime($value) {
    if (is_array($value)) { $value = implode('T', $value); }
    return str_replace('T', ' ', $value) . ':00';
}
function calsys_parse_room_buffer($value) { return in_array($value, array('0', '30', '60'), true) ? (int) $value : false; }
function absint($value) { return abs((int) $value); }
function sanitize_key($value) { return $value; }
function calsys_event_categories() { return array('adult' => 'Adult'); }
function calsys_staff_types() { return $GLOBALS['staff_types'] ?? array('other' => 'Other'); }
function calsys_get_settings() {
    $types = calsys_staff_types();
    return array(
        'event_staff_type' => $GLOBALS['event_staff_type'] ?? (isset($types['other']) ? 'other' : array_key_first($types)),
        'notifications' => array('notify_equipment' => 0),
    );
}
function calsys_posted_equipment() { return array(); }
function calsys_sanitize_registration_fields($fields) { return $fields; }
function calsys_sanitize_registration_recipients($recipients) { return array(); }
function calsys_table($name) { return 'wp_calsys_' . $name; }
function wp_timezone() { return new DateTimeZone('UTC'); }
function wp_generate_uuid4() { return 'group'; }
function wp_json_encode($value) { return json_encode($value); }
function calsys_lock_linked_room_ids() { return true; }
function calsys_sync_linked_room_reservations($type, $id, $room, $start, $end, $allow, $initials) {
    $GLOBALS['room_copies'][] = array('room' => $room, 'initials' => $initials);
    return 0;
}
function calsys_sync_equipment() { return 'saved'; }
function calsys_promote_event_waitlist() { return 'ok'; }
function current_time($format) { return '2026-11-12 12:00:00'; }
function expect($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}
require __DIR__ . '/../includes/events.php';
$biweekly = calsys_event_occurrences('2026-12-01 10:00:00', '2026-12-01 11:00:00', 'biweekly', 'count', 3, '');
expect(array_column($biweekly, 0) === array('2026-12-01 10:00:00', '2026-12-15 10:00:00', '2026-12-29 10:00:00'), 'Biweekly events must repeat every two weeks');
$wpdb = new EventTestDatabase();
$post = array(
    'title' => 'Event', 'description' => '', 'starts_at' => '2026-12-01T10:00',
    'ends_at' => '2026-12-01T11:00', 'status' => 'published', 'category' => 'adult',
    'registration_enabled' => '1', 'registration_fields_present' => '1',
    'registration_recipients' => '', 'staff_initials' => ' AB ',
);
$_POST = $post;
try { calsys_save_event(); } catch (EventTestRedirect $redirect) { expect($redirect->notice === 'saved', 'Event creation failed'); }
expect($wpdb->writes[0]['staff_initials'] === 'AB', 'Creation must save sanitized initials');
$_POST = $post;
$_POST['event_id'] = '1';
$_POST['staff_initials'] = 'CD';
try { calsys_save_event(); } catch (EventTestRedirect $redirect) { expect($redirect->notice === 'saved', 'Event edit failed'); }
expect($wpdb->writes[1]['staff_initials'] === 'CD', 'Editing must save the current staff initials');
foreach (array('', '   ', array('AB'), str_repeat('x', 41)) as $invalid) {
    $_POST = $post;
    $_POST['staff_initials'] = $invalid;
    try { calsys_save_event(); expect(false, 'Invalid initials were accepted'); } catch (EventTestRedirect $redirect) {
        expect($redirect->notice === 'invalid' && count($wpdb->writes) === 2, 'Invalid initials must not write an event');
    }
}
$_POST = $post;
unset($_POST['staff_initials']);
try { calsys_save_event(); expect(false, 'Missing initials were accepted'); } catch (EventTestRedirect $redirect) {
    expect($redirect->notice === 'invalid' && count($wpdb->writes) === 2, 'Missing initials must not write an event');
}
$_POST = $post;
$_POST['recurring'] = '1';
$_POST['recurrence_frequency'] = 'weekly';
$_POST['recurrence_end_type'] = 'count';
$_POST['recurrence_count'] = '2';
try { calsys_save_event(); } catch (EventTestRedirect $redirect) { expect($redirect->notice === 'saved', 'Recurring event creation failed'); }
expect(count($wpdb->writes) === 4 && $wpdb->writes[2]['staff_initials'] === 'AB' && $wpdb->writes[3]['staff_initials'] === 'AB', 'All occurrences must record the staff initials');
$_POST['series_id'] = 'new';
$_POST['series_name'] = ' Reading Club ';
$_POST['register_all_recurrences'] = '1';
try { calsys_save_event(); } catch (EventTestRedirect $redirect) { expect($redirect->notice === 'saved', 'Named recurring series creation failed'); }
expect($wpdb->series[0]['name'] === 'Reading Club' && $wpdb->writes[4]['series_id'] === 42 && $wpdb->writes[5]['series_id'] === 42, 'New series must be attached to all created occurrences');
expect($wpdb->writes[4]['register_all_recurrences'] === 1 && $wpdb->writes[5]['register_all_recurrences'] === 1, 'Recurring registration option must be saved on each occurrence');
$_POST = $post;
$_POST['event_id'] = '1';
$_POST['series_id'] = '1';
try { calsys_save_event(); } catch (EventTestRedirect $redirect) { expect($redirect->notice === 'saved', 'Attaching an existing series failed'); }
expect($wpdb->writes[6]['series_id'] === 1 && $wpdb->writes[6]['register_all_recurrences'] === 0, 'Existing series and unchecked recurrence option must be saved');
$_POST['series_id'] = 'new';
$_POST['series_name'] = ' ';
try { calsys_save_event(); expect(false, 'Empty series name was accepted'); } catch (EventTestRedirect $redirect) {
    expect($redirect->notice === 'invalid' && count($wpdb->series) === 1 && count($wpdb->writes) === 7, 'Invalid series must not be created');
}
$_POST = $post;
unset($_POST['starts_at'], $_POST['ends_at']);
$_POST += array('starts_at_date' => '2026-12-02', 'starts_at_time' => '13:37', 'ends_at_date' => '2026-12-02', 'ends_at_time' => '14:00');
try { calsys_save_event(); } catch (EventTestRedirect $redirect) { expect($redirect->notice === 'saved', 'Split event datetime fields must save'); }
expect($wpdb->writes[7]['starts_at'] === '2026-12-02 13:37:00', 'Split event datetime fields must retain the selected minute');
$_POST = $post + array('room_id' => '2', 'add_to_staff_calendar_present' => '1');
$GLOBALS['room_copies'] = array();
try { calsys_save_event(); } catch (EventTestRedirect $redirect) { expect($redirect->notice === 'saved', 'Room-copy event creation failed'); }
expect(!$wpdb->staff && $GLOBALS['room_copies'] === array(array('room' => 2, 'initials' => 'AB')),
    'Staff copies must be opt-in while new room bookings receive the event initials');
$_POST['add_to_staff_calendar'] = '1';
$_POST['description'] = '<p>Story time</p>';
try { calsys_save_event(); } catch (EventTestRedirect $redirect) { expect($redirect->notice === 'saved', 'Staff-copy event creation failed'); }
expect(count($wpdb->staff) === 1 && $wpdb->staff[0]['title'] === 'Event' && $wpdb->staff[0]['staff_initials'] === 'AB' &&
    $wpdb->staff[0]['starts_at'] === '2026-12-01 10:00:00' && $wpdb->staff[0]['ends_at'] === '2026-12-01 11:00:00' &&
    $wpdb->staff[0]['room_id'] === 0 && !isset($wpdb->staff[0]['event_id']) &&
    $wpdb->staff[0]['notes'] === "Story time\n\nRoom: Blue room",
    'A staff copy must retain event details and initials without an event link or duplicate room reservation');
$_POST = $post + array('event_id' => '1', 'room_id' => '2', 'create_room_booking_present' => '1', 'add_to_staff_calendar_present' => '1');
$_POST['starts_at'] = '2026-12-01T12:00';
$_POST['ends_at'] = '2026-12-01T13:00';
$GLOBALS['room_copies'] = array();
try { calsys_save_event(); } catch (EventTestRedirect $redirect) { expect($redirect->notice === 'saved', 'Independent event edit failed'); }
expect(!$GLOBALS['room_copies'] && count($wpdb->staff) === 1 && $wpdb->staff[0]['starts_at'] === '2026-12-01 10:00:00',
    'Editing an event with copy options unchecked must leave existing room and staff copies unchanged');
$wpdb->fail_staff = true;
$_POST['add_to_staff_calendar'] = '1';
try { calsys_save_event(); expect(false, 'A failed staff copy was accepted'); } catch (EventTestRedirect $redirect) {
    expect($redirect->notice === 'invalid' && end($wpdb->queries) === 'ROLLBACK', 'A failed staff copy must roll back the event save');
}
$wpdb->fail_staff = false;
$GLOBALS['staff_types'] = array('meeting' => 'Meeting');
expect(calsys_copy_event_to_staff(1) && $wpdb->staff[1]['entry_type'] === 'meeting',
    'Staff copies must use a configured type when Other has been removed');
$GLOBALS['staff_types'] = array('other' => 'Other', 'meeting' => 'Meeting');
$GLOBALS['event_staff_type'] = 'meeting';
expect(calsys_copy_event_to_staff(1) && $wpdb->staff[2]['entry_type'] === 'meeting',
    'Staff copies must use the selected type instead of Other');
$GLOBALS['event_staff_type'] = 'missing';
expect(!calsys_copy_event_to_staff(1) && count($wpdb->staff) === 3,
    'Staff copies must fail rather than use an unavailable selected type');
$_POST = $post;
$_POST['starts_at'] = '2026-11-12T11:00';
$_POST['ends_at'] = '2026-11-12T13:00';
$_POST['create_room_booking_present'] = '1';
$before = count($wpdb->writes);
try { calsys_save_event(); expect(false, 'A new event in the past was accepted'); } catch (EventTestRedirect $redirect) {
    expect($redirect->notice === 'past_time' && count($wpdb->writes) === $before, 'Past events must not be created');
}
$_POST['event_id'] = '1';
try { calsys_save_event(); } catch (EventTestRedirect $redirect) {
    expect($redirect->notice === 'saved' && count($wpdb->writes) === $before + 1, 'Past events must remain editable');
}
echo "Event initials passed.\n";
