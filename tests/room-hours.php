<?php
// Run with: php tests/room-hours.php
define('ABSPATH', __DIR__ . '/');
function wp_timezone() { return new DateTimeZone('America/New_York'); }
function add_action() {}
function wp_unslash($value) { return $value; }
function sanitize_text_field($value) { return trim($value); }
function calsys_table($name) { return 'wp_calsys_' . $name; }
function __($value) { return $value; }
function sanitize_email($value) { return $value; }
function absint($value) { return abs((int) $value); }
function is_email($value) { return filter_var($value, FILTER_VALIDATE_EMAIL); }
function get_option($name) { return 'admin@example.org'; }
function current_time($format) {
    if ($format === 'Y-m-d') { return '2026-11-11'; }
    if ($format === 'H:i') { return '12:00'; }
    return '2026-11-11 12:00:00';
}
function calsys_get_settings() { global $booking_settings; return array('booking_rules' => $booking_settings); }
function expect($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}
require __DIR__ . '/../includes/room-hours.php';
require __DIR__ . '/../includes/room-validation.php';

expect(calsys_normalize_hours_time('12:00 AM') === '00:00' && calsys_normalize_hours_time('12:00 PM') === '12:00' &&
    calsys_normalize_hours_time('1:37 pm') === '13:37' && calsys_normalize_hours_time('17:00') === '17:00', 'Opening hours must normalize noon, midnight, and legacy times');
expect(calsys_normalize_hours_time('13:00 PM') === false && calsys_normalize_hours_time('0:00 AM') === false &&
    calsys_normalize_hours_time(array('9:00 AM')) === false, 'Invalid opening-hour times must be rejected');
expect(calsys_hours_input_value('00:00') === '12:00 AM' && calsys_hours_input_value('12:00') === '12:00 PM' &&
    calsys_hours_input_value('13:37') === '1:37 PM', 'Stored opening hours must display in 12-hour format');
expect(calsys_parse_datetime(array('2026-12-01', '13:37')) === '2026-12-01 13:37:00' &&
    calsys_parse_datetime('2026-12-01T13:37') === '2026-12-01 13:37:00', 'Separate and legacy datetime submissions must preserve arbitrary minutes');
expect(calsys_parse_datetime(array('2026-12-01', array('13:37'))) === false &&
    calsys_parse_datetime(array('2026-02-29', '13:37')) === false, 'Invalid split datetime submissions must be rejected');
expect(calsys_public_room_buffer_times('2026-12-01', '10:00', '11:00', 30) === array('09:30', '11:30') &&
    calsys_public_room_buffer_times('2026-12-01', '10:00', '11:00', 60) === array('09:00', '12:00'),
    'Public request buffers must extend both sides of the room reservation');
expect(calsys_public_room_buffer_times('2026-12-01', '00:15', '01:00', 30) === false &&
    calsys_public_room_buffer_times('2026-12-01', '22:30', '23:30', 30) === false,
    'Public request buffers must not cross into another day');

$weekly = array_fill(0, 7, array('mode' => 'open', 'open' => '09:00', 'close' => '17:00'));
$weekly[0] = array('mode' => 'closed', 'open' => '', 'close' => '');
$holidays = array(
    array('date' => '2026-12-25', 'annual' => '1', 'mode' => 'closed'),
    array('date' => '2027-12-25', 'mode' => 'open', 'open' => '10:00', 'close' => '13:00'),
);
$schedule = calsys_normalize_room_schedule($weekly, $holidays);
expect($schedule !== false, 'Valid weekly and holiday hours were rejected');
$rules = array('weekly_hours' => $schedule['weekly'], 'holiday_hours' => $schedule['holidays']);
expect(calsys_room_is_within_hours('2026-12-21', '09:00', '17:00', $rules), 'Opening and closing boundaries must be allowed');
expect(!calsys_room_is_within_hours('2026-12-21', '08:45', '10:00', $rules), 'Bookings before opening must be rejected');
expect(!calsys_room_is_within_hours('2026-12-27', '10:00', '11:00', $rules), 'Closed weekdays must reject bookings');
expect(!calsys_room_is_within_hours('2028-12-25', '10:00', '11:00', $rules), 'Annual holiday closure must recur');
expect(calsys_room_is_within_hours('2027-12-25', '10:00', '13:00', $rules), 'Specific-date hours must override annual closures');
expect(!calsys_room_is_within_hours('2027-12-25', '12:00', '13:15', $rules), 'Special hours must enforce closing time');
expect(calsys_room_hours_for_date('2026-02-29', $rules) === false, 'Invalid dates must be rejected');
$holidays[] = array('date' => '2028-12-25', 'annual' => '1', 'mode' => 'closed');
expect(calsys_normalize_room_schedule($weekly, $holidays) === false, 'Duplicate yearly exceptions must be rejected');
$weekly[1] = array('mode' => 'open', 'open' => '17:00', 'close' => '09:00');
expect(calsys_normalize_room_schedule($weekly, array()) === false, 'Overnight or reversed hours must be rejected');
$weekly[1] = array('mode' => 'unrestricted', 'open' => '09:00', 'close' => '17:00');
expect(calsys_normalize_room_schedule($weekly, array(), true) === false, 'Submitted unrestricted hours must not silently discard entered times');
expect(calsys_normalize_room_schedule($weekly, array()) !== false, 'Loading existing schedules must remain compatible with unused times');
$weekly[1] = array('mode' => 'open', 'open' => '09:00', 'close' => '17:00');
expect(calsys_normalize_room_schedule($weekly, array(array('date' => '2026-12-25', 'mode' => 'closed', 'open' => '10:00')), true) === false, 'Submitted closed holiday must not silently discard entered times');
expect(calsys_normalize_room_schedule($weekly, array(array('date' => '2026-12-25', 'mode' => 'closed')), true) !== false, 'Closed days without times must remain valid');
expect(!calsys_room_duration_exceeds_limit('09:00', '11:00', 120), 'Bookings at the duration limit must be allowed');
expect(calsys_room_duration_exceeds_limit('09:00', '11:15', 120), 'Bookings over the duration limit must be rejected');
expect(!calsys_room_duration_exceeds_limit('09:00', '17:00', 0), 'Zero must leave booking duration unrestricted');
class LinkedInitialsDatabase {
    public $inserted = array();
    public $conflicts = 0;
    public $busy = null;
    public $params = array();
    public function delete() { return 1; }
    public function prepare($sql, ...$args) {
        $this->params = count($args) === 1 && is_array($args[0]) ? $args[0] : $args;
        return $sql;
    }
    public function get_var($sql) {
        if ($this->busy) {
            return (int) ($this->params[1] === $this->busy['date'] &&
                $this->params[3] < $this->busy['end'] && $this->params[2] > $this->busy['start']);
        }
        return $this->conflicts;
    }
    public function get_row($sql) {
        return (object) array('id' => 1, 'active' => 1, 'name' => 'Room',
            'hide_public_requests' => !empty($GLOBALS['hidden_room']) ? 1 : 0);
    }
    public function insert($table, $data, $formats) {
        expect(count($data) === count($formats), 'Linked booking formats must match fields');
        $this->inserted[] = $data;
        return 1;
    }
}
$wpdb = new LinkedInitialsDatabase();
expect(is_array(calsys_valid_booking_input(1, '', '', '2026-12-01', '10:00', '11:00', true)),
    'Staff bookings must not require contact details');
expect(calsys_valid_booking_input(1, '', '', '2026-11-10', '10:00', '11:00', true) === 'invalid_date' &&
    calsys_valid_booking_input(1, '', '', '2026-11-11', '10:00', '11:00', true) === 'past_time',
    'New staff bookings must not start in the past');
expect(is_array(calsys_valid_booking_input(1, '', '', '2026-11-10', '10:00', '11:00', true, true)) &&
    is_array(calsys_valid_booking_input(1, '', '', '2026-11-11', '10:00', '11:00', true, true)),
    'Past staff bookings must remain editable');
expect(calsys_valid_booking_input(1, '', '', '2026-12-01', '10:00', '11:00') === 'invalid_name' &&
    calsys_valid_booking_input(1, 'Patron', '', '2026-12-01', '10:00', '11:00') === 'invalid_email',
    'Public requests must continue requiring a contact name and email');
$hidden_room = true;
expect(calsys_valid_booking_input(1, 'Patron', 'patron@example.org', '2026-12-01', '10:00', '11:00') === 'invalid_room' &&
    is_array(calsys_valid_booking_input(1, '', '', '2026-12-01', '10:00', '11:00', true)),
    'Hidden rooms must reject public submissions while remaining bookable by staff');
$hidden_room = false;
$booking_settings = array(
    'max_advance_months' => 1,
    'max_advance_days' => 0,
    'max_duration_minutes' => 0,
    'min_notice_hours' => 0,
    'time_increment' => 0,
    'weekly_hours' => array_fill(0, 7, array('mode' => 'unrestricted')),
    'holiday_hours' => array(),
);
expect(is_array(calsys_valid_booking_input(1, 'Patron', 'patron@example.org', '2026-11-30', '10:00', '11:00')),
    'The last day within the monthly booking window must be allowed');
expect(calsys_valid_booking_input(1, 'Patron', 'patron@example.org', '2026-12-01', '10:00', '11:00') === 'advance_booking_limit',
    'Public requests beyond the monthly booking window must be rejected');
expect(is_array(calsys_valid_booking_input(1, '', '', '2026-12-01', '10:00', '11:00', true)),
    'The public booking window must not restrict staff bookings');
expect(calsys_advance_booking_last_date(2) === '2026-12-31' && calsys_advance_booking_last_date(5) === '2027-03-31',
    'Monthly booking windows must handle year boundaries');
$booking_settings['max_advance_months'] = 0;
expect(is_array(calsys_valid_booking_input(1, 'Patron', 'patron@example.org', '2026-12-01', '10:00', '11:00')),
    'A zero monthly limit must leave the monthly window unrestricted');
$booking_settings['max_advance_months'] = 2;
$booking_settings['max_advance_days'] = 10;
expect(calsys_valid_booking_input(1, 'Patron', 'patron@example.org', '2026-12-01', '10:00', '11:00') === 'date_too_far',
    'The day limit must still apply when it is earlier than the monthly limit');
foreach (array('staff', 'event') as $source) {
    $result = calsys_sync_linked_room_reservations($source, 1, 2, '2026-12-01 23:00:00', '2026-12-02 01:00:00', false, 'XY');
    expect($result === 0, 'Linked room reservations should save');
}
expect(count($wpdb->inserted) === 4, 'Both sources should create reservations for each day');
foreach ($wpdb->inserted as $booking) {
    expect($booking['staff_initials'] === 'XY', 'Each linked room reservation must retain the source editor initials');
}
$wpdb->inserted = array();
$wpdb->conflicts = 1;
$double_booked = false;
$result = calsys_sync_linked_room_reservations('staff', 5, 2, '2026-12-01 23:00:00', '2026-12-02 01:00:00', true, 'XY', 0, $double_booked);
expect($result === 0 && $double_booked && count($wpdb->inserted) === 2,
    'Allowed staff overlaps must still create every room segment and report double bookings');
$wpdb->inserted = array();
$result = calsys_sync_linked_room_reservations('event', 5, 2, '2026-12-01 23:00:00', '2026-12-02 01:00:00', false, 'XY');
expect($result === 1 && !$wpdb->inserted, 'Callers that disallow room overlaps must keep their existing skip behavior');
$wpdb->conflicts = 0;
$result = calsys_sync_linked_room_reservations('event', 5, 2, '2026-12-01 00:15:00', '2026-12-01 23:45:00', false, 'XY', 30);
expect($result === 0 && count($wpdb->inserted) === 3 &&
    $wpdb->inserted[0]['booking_date'] === '2026-11-30' && $wpdb->inserted[0]['starts_at'] === '23:45:00' &&
    $wpdb->inserted[2]['booking_date'] === '2026-12-02' && $wpdb->inserted[2]['ends_at'] === '00:15:00',
    'Setup and cleanup must block the adjacent dates when the buffer crosses midnight');
foreach ($wpdb->inserted as $booking) {
    expect($booking['event_starts_at'] === '2026-12-01 00:15:00' && $booking['event_ends_at'] === '2026-12-01 23:45:00',
        'Every split room segment must preserve the original event time snapshot');
}
$wpdb->inserted = array();
$result = calsys_sync_linked_room_reservations('event', 5, 2, '2026-12-01 10:00:00', '2026-12-01 11:00:00', false, 'XY', 60);
expect($result === 0 && $wpdb->inserted[0]['starts_at'] === '09:00:00' && $wpdb->inserted[0]['ends_at'] === '12:00:00',
    'The one-hour option must reserve an hour at both ends');
$wpdb->inserted = array();
$wpdb->busy = array('date' => '2026-12-01', 'start' => '09:15:00', 'end' => '09:45:00');
$result = calsys_sync_linked_room_reservations('event', 5, 2, '2026-12-01 10:00:00', '2026-12-01 11:00:00', false, 'XY');
expect($result === 0, 'An event without setup time must not conflict with an earlier booking');
$wpdb->inserted = array();
$result = calsys_sync_linked_room_reservations('event', 5, 2, '2026-12-01 10:00:00', '2026-12-01 11:00:00', false, 'XY', 30);
expect($result === 1 && !$wpdb->inserted, 'A conflict during setup alone must reject the buffered room reservation');
echo "Room opening hours passed.\n";
