<?php
// Run with: php tests/calendar-room-titles.php
define('ABSPATH', __DIR__ . '/');
function add_action() {}
function add_shortcode() {}
function __($value) { return $value; }
function esc_attr($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_html($value) { return esc_attr($value); }
function current_user_can($capability) { return $GLOBALS['staff']; }
function is_user_logged_in() { return true; }
function calsys_table($name) { return $name; }
function calsys_get_settings() {
    return array('privacy' => array('hide_guest_room_bookings' => 0, 'show_room_names' => 1, 'show_room_status' => 1));
}
class CalendarTitleDatabase {
    public $last_error = '';
    public $query = '';
    public function prepare($sql, ...$args) { $this->query = $sql; return $sql; }
    public function get_results($sql) {
        return array((object) array(
            'id' => 3, 'room_id' => 1, 'room_name' => 'Blue room', 'room_color' => '#123456',
            'room_color_mode' => 'background', 'booking_date' => '2026-11-12', 'starts_at' => '10:00:00',
            'ends_at' => '11:00:00', 'status' => 'approved', 'source_type' => $GLOBALS['source_type'],
            'source_id' => 5, 'booking_title' => $GLOBALS['booking_title'], 'staff_title' => $GLOBALS['staff_title'],
            'event_title' => $GLOBALS['event_title'], 'requester_name' => 'Patron', 'requester_email' => 'patron@example.org',
            'staff_initials' => '<AB>',
        ));
    }
}
function expect($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}
require __DIR__ . '/../includes/calendars.php';
$wpdb = new CalendarTitleDatabase();
$staff = true;
$source_type = 'private';
$booking_title = 'Budget meeting';
$staff_title = '';
$event_title = '';
$start = new DateTimeImmutable('2026-11-01');
$end = new DateTimeImmutable('2026-12-01');
$entries = calsys_room_calendar_entries($start, $end, true);
expect($entries[0]->title === 'Budget meeting' && $entries[0]->calendar_detail === '' && $entries[0]->room_name === 'Blue room',
    'Staff room calendars must show the booking title and keep the room name in the details');
expect(calsys_calendar_title_with_initials($entries[0]->title, $entries[0]->staff_initials) === 'Budget meeting * <AB>',
    'Staff room titles must include saved initials');
expect(calsys_calendar_title_with_initials('Budget meeting', '') === 'Budget meeting', 'Missing initials must not leave a separator');
$source_type = 'staff';
$booking_title = '';
$staff_title = 'Team meeting';
$entries = calsys_room_calendar_entries($start, $end, true);
expect($entries[0]->title === 'Team meeting', 'Linked staff bookings must use the staff entry title');
$source_type = 'event';
$event_title = 'Story time';
$entries = calsys_room_calendar_entries($start, $end, true);
expect($entries[0]->title === 'Story time', 'Linked event bookings must use the event title');
$staff = false;
$entries = calsys_room_calendar_entries($start, $end);
expect($entries[0]->title === 'Blue room' && $entries[0]->staff_initials === '' &&
    strpos($wpdb->query, 'b.staff_initials') === false && strpos($wpdb->query, 'b.title') === false,
    'Public calendars must not expose staff-only titles or initials');
$event = (object) array('id' => 1, 'title' => 'Meeting', 'starts_at' => '2026-11-12 10:00:00',
    'ends_at' => '2026-11-12 11:00:00', 'staff_initials' => '<AB>', 'entry_type' => 'meeting');
$details = array('when' => 'Today', 'type' => '', 'room' => '', 'initials' => '<AB>', 'notes' => '');
$html = calsys_staff_entry_button($event, $details);
expect(strpos($html, '>Meeting * &lt;AB&gt;</span>') !== false && strpos($html, 'data-title="Meeting"') !== false,
    'Staff titles must escape initials without changing the editable title');
echo "Room and staff title tests passed.\n";
