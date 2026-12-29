<?php
// Run with: php tests/equipment-reports.php
define('ABSPATH', __DIR__ . '/');
define('ARRAY_A', 'ARRAY_A');

class EquipmentTestDatabase {
    public $last_error = '';
    public $result = array();
    public $results = array();
    public $inserted = array();
    public $sql = '';
    public $query_count = 0;
    public function prepare($sql, ...$args) { $this->sql = $sql; return $sql; }
    public function get_results($sql, $output = null) {
        $this->query_count++;
        return $this->results ? array_shift($this->results) : $this->result;
    }
    public function delete($table, $where) { $this->inserted = array(); return 1; }
    public function insert($table, $data) { $this->inserted[] = $data; return 1; }
}
function add_action() {}
function wp_unslash($value) { return $value; }
function wp_timezone() { return new DateTimeZone('America/New_York'); }
function __($value) { return $value; }
function esc_html__($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_html_e($value) { echo esc_html__($value); }
function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_attr($value) { return esc_html($value); }
function current_user_can() { return false; }
function calsys_get_settings() {
    return array(
        'room_equipment_enabled' => $GLOBALS['room_equipment_enabled'] ?? 1,
        'notifications' => $GLOBALS['equipment_notifications'] ?? array('notify_equipment' => 0, 'equipment_recipients' => array()),
    );
}
function calsys_send_email($recipient, $subject, $message) {
    $GLOBALS['equipment_emails'][] = array($recipient, $subject, $message);
    return $recipient !== 'fail@example.org';
}
function mysql2date($format, $value) { return date($format, strtotime($value)); }
function get_option($name) { return 'Y-m-d'; }
function calsys_table($name) { return 'wp_calsys_' . $name; }
function expect($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}

require __DIR__ . '/../includes/equipment.php';
require __DIR__ . '/../includes/reports.php';

$wpdb = new EquipmentTestDatabase();
$wpdb->result = array(
    (object) array('source_type' => 'event', 'source_id' => 7, 'equipment_id' => 2, 'quantity' => 3),
    (object) array('source_type' => 'room', 'source_id' => 7, 'equipment_id' => 4, 'quantity' => 1),
);
$equipment = calsys_equipment_for_sources(array('event' => array(7, 7, 8), 'room' => array(7)));
expect($wpdb->query_count === 1 && $equipment === array('event:7' => array(2 => 3), 'event:8' => array(), 'room:7' => array(4 => 1)),
    'Batch equipment loading must use one query and distinguish source types, duplicates, and empty reservations');
$wpdb->last_error = 'Database unavailable';
expect(calsys_equipment_for_sources(array('event' => array(7))) === false,
    'Batch equipment loading must report database errors');
$wpdb->last_error = '';
$wpdb->result = array();
$start = '2026-03-08 10:00:00';
$end = '2026-03-08 11:00:00';
$inventory = (object) array('id' => 2, 'quantity' => 1, 'active' => 1);
$wpdb->results = array(array(), array($inventory));
expect(calsys_sync_equipment('room', 1, array(2 => 3), $start, $end, 'pending') === 'saved',
    'A public request exceeding inventory must still save');
expect($wpdb->inserted[0]['quantity'] === 3 && $wpdb->inserted[0]['status'] === 'pending',
    'The requested quantity must be kept for staff review');
$wpdb->results = array(array(), array($inventory));
$wpdb->result = array((object) array('starts_at' => $start, 'ends_at' => $end, 'quantity' => 1));
expect(calsys_sync_equipment('event', 7, array(2 => 1), $start, $end, 'approved') === 'saved',
    'An event must save even when overlapping requests already use all inventory');
expect($wpdb->inserted[0]['status'] === 'approved', 'An equipment shortage must not change the saved status');
$inventory->active = 0;
$wpdb->results = array(array(), array($inventory));
expect(calsys_sync_equipment('room', 2, array(2 => 1), $start, $end, 'pending') === 'conflict',
    'An item staff marked unavailable must still reject new equipment requests');
$wpdb->results = array(array((object) array('equipment_id' => 2, 'quantity' => 3)), array($inventory));
expect(calsys_sync_equipment('room', 1, null, $start, $end, 'approved') === 'saved',
    'Existing over-inventory requests must stay editable even when the item is inactive');

$equipment_notifications = array('notify_equipment' => 1, 'equipment_recipients' => array('one@example.org', 'fail@example.org'));
$equipment_emails = array();
$item = array('id' => 2, 'name' => 'Projector', 'quantity' => 2, 'start' => '2026-03-08 10:00:00', 'end' => '2026-03-08 11:00:00');
$wpdb->result = array((object) array('equipment_id' => 2, 'name' => 'Projector', 'quantity' => 2, 'starts_at' => $item['start'], 'ends_at' => $item['end']));
expect(calsys_equipment_snapshot('event', 7) === array($item), 'Equipment snapshots must capture quantities and dates for change detection');
$changes = array(7 => array('before' => array(), 'after' => array($item), 'room' => 'Blue room'));
expect(!calsys_notify_equipment_changes('Event: Story time', $changes), 'A failed equipment email must be reported');
expect(count($equipment_emails) === 2 && strpos($equipment_emails[0][2], 'Projector (2)') !== false &&
    strpos($equipment_emails[0][2], 'Blue room') !== false, 'Each recipient must get the equipment and room details');
$equipment_emails = array();
expect(calsys_notify_equipment_changes('Event: Story time', array()) && !$equipment_emails, 'Unchanged equipment must not send email');
$equipment_notifications['notify_equipment'] = 0;
expect(calsys_notify_equipment_changes('Event: Story time', $changes) && !$equipment_emails, 'Disabled equipment notifications must not send email');
$equipment_notifications = array('notify_equipment' => 1, 'equipment_recipients' => array());
expect(!calsys_notify_equipment_changes('Event: Story time', $changes), 'Enabled notifications without recipients must be reported');

$_POST = array();
expect(calsys_posted_equipment() === null, 'Absent equipment fields must preserve existing reservations');
$_POST = array('equipment_present' => '1', 'equipment' => array('2' => '3'));
expect(calsys_posted_equipment() === false, 'Truncated equipment fields must not remove reservations');
$_POST['equipment_complete'] = '1';
expect(calsys_posted_equipment() === array(2 => 3), 'Valid quantities must be parsed');
$_POST['equipment']['2'] = '-1';
expect(calsys_posted_equipment() === false, 'Negative quantities must be rejected');

$room_equipment_enabled = 1;
$wpdb->result = array((object) array('id' => 2, 'name' => 'Projector', 'quantity' => 3, 'active' => 1));
$room_fields = calsys_room_equipment_fields();
expect(strpos($room_fields, '<details') !== false && strpos($room_fields, '<details open') === false &&
    strpos($room_fields, 'name="equipment[2]"') !== false, 'Enabled room equipment must appear in a collapsed section');
expect(strpos($room_fields, 'max="3"') === false && strpos($room_fields, 'max="99999"') !== false,
    'Room equipment fields must allow quantities above inventory');
$_POST = array('equipment_present' => '1', 'equipment_complete' => '1', 'equipment' => array('2' => '2'));
expect(calsys_posted_room_equipment() === array(2 => 2), 'Enabled room equipment must accept requested quantities');
$room_equipment_enabled = 0;
expect(calsys_room_equipment_fields() === '', 'Disabled room equipment must not render controls');
expect(calsys_posted_room_equipment() === 'disabled', 'A stale room form must not add equipment while disabled');
$_POST['equipment']['2'] = '0';
expect(calsys_posted_room_equipment() === null, 'Disabled room equipment must preserve existing reservations on edit');
unset($_POST['equipment_complete']);
expect(calsys_posted_room_equipment() === false, 'Incomplete equipment submissions must still be rejected');
$_POST = array();
expect(calsys_posted_room_equipment() === null, 'Disabled forms without equipment fields must preserve existing reservations');

expect(calsys_report_dates('2024-02-29', '2024-03-01') === array('2024-02-29', '2024-03-01'), 'Leap day should be accepted');
expect(calsys_report_dates('2026-02-29', '2026-03-01') === false, 'Invalid dates must be rejected');
expect(calsys_report_dates('2026-03-02', '2026-03-01') === false, 'Reversed dates must be rejected');
expect(calsys_report_csv_cell(" \t=1+1") === "' \t=1+1", 'Spreadsheet formulas must be neutralized');
expect(calsys_report_csv_cell('Normal title') === 'Normal title', 'Ordinary CSV values must be preserved');
$wpdb->result = array(array('equipment' => 'Projector', 'starts_at' => '2026-01-05 13:37:00', 'ends_at' => '2026-01-05 14:00:00'));
$equipment_report = calsys_report_data('equipment', '2026-01-01', '2026-01-31');
expect(count($equipment_report['rows']) === 1 && $equipment_report['rows'][0]['starts_at'] === '2026-01-05 1:37 PM', 'Equipment report must format times in 12-hour form');
$wpdb->result = array(array('date' => '2026-01-05', 'start_time' => '00:00:00', 'end_time' => '12:00:00'));
$room_report = calsys_report_data('rooms', '2026-01-01', '2026-01-31');
expect($room_report['rows'][0]['start_time'] === '12:00 AM' && $room_report['rows'][0]['end_time'] === '12:00 PM', 'Room reports must distinguish midnight and noon');
$wpdb->result = array(array('equipment' => 'Projector', 'starts_at' => '2026-01-05 13:37:00', 'ends_at' => '2026-01-05 14:00:00'));
calsys_report_data('equipment', '2026-01-01', '2026-01-31');
expect(strpos($wpdb->sql, "r.status = 'approved'") !== false && strpos($wpdb->sql, 'r.starts_at < %s AND r.ends_at > %s') !== false, 'Equipment reports must include approved overlapping reservations');
$wpdb->result = array();
$wpdb->last_error = 'Simulated query failure';
expect(calsys_report_data('events', '2026-01-01', '2026-01-31') === false, 'Database errors must not appear as empty reports');
expect(calsys_equipment_for_source('room', 1) === false, 'Database errors must not appear as empty reservations');
echo "Equipment and report tests passed.\n";
