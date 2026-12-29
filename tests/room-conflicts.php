<?php
// Run with: php tests/room-conflicts.php
define('ABSPATH', __DIR__ . '/');
class BookingRedirect extends Exception {
    public $notice;
    public function __construct($notice) { $this->notice = $notice; }
}
class BookingDatabase {
    public $insert_id = 12;
    public $inserted = array();
    public $updated = null;
    public $room_hidden = false;
    public function query($sql) { return 1; }
    public function prepare($sql, ...$args) { return $sql; }
    public function get_var($sql) {
        return $this->room_hidden && strpos($sql, 'hide_public_requests = 0') !== false ? null : 1;
    }
    public function insert($table, $data) { $this->inserted[] = $data; return 1; }
    public function get_row($sql) { return (object) array('id' => 17, 'status' => 'pending'); }
    public function update($table, $data, $where) { $this->updated = $data; return 1; }
}
function add_action() {}
function calsys_require_staff() { if (!$GLOBALS['staff_authorized']) { throw new RuntimeException('Not authorized'); } }
function check_admin_referer() {}
function absint($value) { return abs((int) $value); }
function wp_unslash($value) { return $value; }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function __($value) { return $value; }
function calsys_validate_staff_initials($value) {
    if (!is_string($value)) { return false; }
    $value = trim(strip_tags($value));
    return $value !== '' && strlen($value) <= 40 ? $value : false;
}
function sanitize_textarea_field($value) { return $value; }
function calsys_parse_room_buffer($value) { return in_array($value, array('0', '30', '60'), true) ? (int) $value : false; }
function current_time($format) { return '2026-11-11 12:00:00'; }
function calsys_posted_room_equipment() { return $GLOBALS['posted_equipment']; }
function calsys_valid_booking_input($room, $name, $email) {
    return array('room_id' => 1, 'room_name' => 'Room', 'name' => $name, 'email' => $email,
        'date' => '2026-12-01', 'start' => '10:00:00', 'end' => '11:00:00');
}
function calsys_table($name) { return $name; }
function calsys_booking_conflict() { return $GLOBALS['conflict']; }
function calsys_get_settings() { return array('room_approval_required' => 1, 'notifications' => array('notify_equipment' => 0)); }
function calsys_sync_equipment() { return 'saved'; }
function calsys_notify_equipment_changes() { return true; }
function calsys_room_is_within_hours() { return true; }
function calsys_action_redirect($frontend, $page, $notice) { throw new BookingRedirect($notice); }
function expect($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}
require __DIR__ . '/../includes/room-actions.php';

$wpdb = new BookingDatabase();
$staff_authorized = true;
$posted_equipment = array();
$conflict = true;
$_POST = array('room_id' => '1', 'staff_initials' => 'AB', 'title' => 'Staff meeting');
foreach (array(array(false, 'invalid_room_request'), array('disabled', 'equipment_disabled')) as $case) {
    list($posted_equipment, $notice) = $case;
    foreach (array(false, true) as $staff_booking) {
        try { calsys_save_booking($staff_booking); expect(false, 'Expected equipment redirect'); } catch (BookingRedirect $result) {
            expect($result->notice === $notice && !$wpdb->inserted, 'Invalid or disabled equipment must not save a booking');
        }
    }
}
$posted_equipment = array();
$wpdb->room_hidden = true;
try { calsys_save_booking(false); expect(false, 'Hidden room accepted after visibility changed'); } catch (BookingRedirect $result) {
    expect($result->notice === 'room_lock_failed' && !$wpdb->inserted, 'The final room lock must reject a newly hidden room');
}
try { calsys_save_booking(true); expect(false, 'Expected staff conflict redirect'); } catch (BookingRedirect $result) {
    expect($result->notice === 'room_conflict', 'Staff must still reach conflict checks for a hidden room');
}
$wpdb->room_hidden = false;
try { calsys_save_booking(true); expect(false, 'Expected staff conflict redirect'); } catch (BookingRedirect $result) {
    expect($result->notice === 'room_conflict' && !$wpdb->inserted, 'Staff conflict must require acknowledgment');
}
$_POST['confirm_room_conflict'] = '1';
try { calsys_save_booking(false); expect(false, 'Expected public conflict redirect'); } catch (BookingRedirect $result) {
    expect($result->notice === 'room_conflict' && !$wpdb->inserted, 'Public requests must not override conflicts');
}
try { calsys_save_booking(true); expect(false, 'Expected staff success redirect'); } catch (BookingRedirect $result) {
    expect($result->notice === 'booking_saved' && count($wpdb->inserted) === 1, 'Acknowledged staff double booking was not saved');
}
expect($wpdb->inserted[0]['title'] === 'Staff meeting' && $wpdb->inserted[0]['staff_initials'] === 'AB' &&
    $wpdb->inserted[0]['requester_name'] === '' && $wpdb->inserted[0]['requester_email'] === '',
    'Staff bookings must save a title and creator initials without contact information');
$conflict = false;
$_POST = array('booking_id' => '17', 'room_id' => '1', 'title' => 'Updated meeting');
try { calsys_save_booking(true, true); expect(false, 'Expected edit success redirect'); } catch (BookingRedirect $result) {
    expect($result->notice === 'room_booking_saved' && $wpdb->updated['title'] === 'Updated meeting' &&
        !array_intersect(array('source_type', 'requester_name', 'requester_email', 'staff_initials'), array_keys($wpdb->updated)),
        'Editing must preserve contact details and creator or approver initials');
}
$staff_authorized = false;
try { calsys_save_booking(true); expect(false, 'Unauthorized staff booking'); } catch (RuntimeException $error) {}
echo "Room conflict override passed.\n";
