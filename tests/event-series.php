<?php
// Run with: php tests/event-series.php
define('ABSPATH', __DIR__ . '/');
function wp_timezone() { return new DateTimeZone('America/New_York'); }
function calsys_table($name) { return 'wp_calsys_' . $name; }
function calsys_lock_linked_room_ids() { return true; }
function current_time($format) { return '2026-11-12 12:00:00'; }
function calsys_sync_equipment() { return 'saved'; }
function calsys_sync_linked_room_reservations($type, $id, $room, $start, $end, $allow, $initials, $buffer = 0) {
    $GLOBALS['linked_initials'][] = $initials;
    $GLOBALS['linked_buffers'][] = $buffer;
    return 0;
}
function expect($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}
require __DIR__ . '/../includes/event-series.php';

expect(calsys_shift_event_datetime('2030-03-03 10:00:00', 7 * 86400) === '2030-03-10 10:00:00', 'A date shift must preserve wall time across DST');
expect(calsys_shift_event_datetime('2030-03-10 01:30:00', 3600) === false, 'A shift into a nonexistent DST time must be rejected');
expect(calsys_shift_event_datetime('2030-11-03 10:00:00', -3600) === '2030-11-03 09:00:00', 'Negative time shifts must be supported');
class SeriesInitialsDatabase {
    public $last_error = '';
    public $updated = array();
    public $deleted = array();
    public function prepare($sql, ...$args) { return $sql; }
    public function get_row($sql) {
        return (object) array('id' => 1, 'recurrence_group' => 'group', 'starts_at' => '2026-12-01 10:00:00', 'ends_at' => '2026-12-01 11:00:00', 'room_buffer_minutes' => 30);
    }
    public function get_results($sql) {
        return array($this->get_row($sql), (object) array('id' => 2, 'starts_at' => '2026-12-08 10:00:00', 'ends_at' => '2026-12-08 11:00:00', 'room_buffer_minutes' => 60));
    }
    public function delete($table) { $this->deleted[] = $table; return 1; }
    public function update($table, $data, $where) { $this->updated[] = $data; return 1; }
}
$wpdb = new SeriesInitialsDatabase();
$linked_initials = array();
$equipment_before = null;
$ids = calsys_update_event_series(1, 'all', array('starts_at' => '2026-12-01 10:00:00',
    'ends_at' => '2026-12-01 11:00:00', 'staff_initials' => 'AB'), 2, array(), $equipment_before, true);
expect($ids === array(1, 2) && $linked_initials === array('AB', 'AB'), 'Requested room copies must receive initials for every occurrence');
expect($wpdb->updated[0]['staff_initials'] === 'AB' && $wpdb->updated[1]['staff_initials'] === 'AB', 'Recurring edits must save initials on every updated event');
expect($GLOBALS['linked_buffers'] === array(30, 60), 'Omitted buffer controls must preserve each occurrence setup and cleanup time');
$GLOBALS['linked_buffers'] = array();
$ids = calsys_update_event_series(1, 'all', array('starts_at' => '2026-12-01 10:00:00',
    'ends_at' => '2026-12-01 11:00:00', 'staff_initials' => 'AB', 'room_buffer_minutes' => 0), 2, array(), $equipment_before, true);
expect($ids === array(1, 2) && $GLOBALS['linked_buffers'] === array(0, 0) &&
    $wpdb->updated[2]['starts_at'] === '2026-12-01 10:00:00' && $wpdb->updated[3]['ends_at'] === '2026-12-08 11:00:00',
    'New room copies must use the selected buffer without changing event times');
$GLOBALS['linked_buffers'] = array();
$linked_initials = array();
$ids = calsys_update_event_series(1, 'all', array('starts_at' => '2026-12-01 12:00:00',
    'ends_at' => '2026-12-01 13:00:00', 'staff_initials' => 'CD', 'room_id' => 3), 3, array());
expect($ids === array(1, 2) && !$linked_initials && !$GLOBALS['linked_buffers'],
    'Ordinary event-series edits must not recreate or update independent room bookings');
expect(!in_array('wp_calsys_bookings', $wpdb->deleted, true),
    'Event-series edits must not delete existing room bookings');
$ids = calsys_update_event_series(1, 'all', array('starts_at' => '2026-11-01 10:00:00',
    'ends_at' => '2026-11-01 11:00:00', 'staff_initials' => 'AB'), 2, array(), $equipment_before, true);
expect($ids === 'past_time', 'Series edits must not create room copies in the past');
echo "Event series tests passed.\n";
