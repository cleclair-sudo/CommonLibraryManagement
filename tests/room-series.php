<?php
// Run with: php tests/room-series.php
define('ABSPATH', __DIR__);

class RoomSeriesDatabase {
    public $rows = array();
    public $args = array();
    public function prepare($sql, ...$args) {
        $this->args = $args[0];
        return $sql;
    }
    public function get_var($sql) {
        list($room, $date, $end, $start) = $this->args;
        $excluded = array_slice($this->args, 4);
        $count = 0;
        foreach ($this->rows as $id => $row) {
            if (!in_array($id, $excluded, true) && $row['date'] === $date && $row['start'] < $end && $row['end'] > $start) {
                $count++;
            }
        }
        return $count;
    }
}
function calsys_table($name) { return $name; }
function add_action() {}
function wp_unslash($value) { return $value; }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function wp_kses_post($value) { return $value; }
function expect($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        exit(1);
    }
}
require __DIR__ . '/../includes/room-series.php';
require __DIR__ . '/../includes/room-actions.php';

$_POST = array('public_program_present' => '1', 'public_program' => '1', 'public_program_title' => 'Community group', 'public_program_description' => 'Open to all');
expect(calsys_posted_public_program() === array('public_program_title' => 'Community group', 'public_program_description' => 'Open to all'), 'Public program details must be saved with the booking');
$_POST['public_program_title'] = ' ';
expect(calsys_posted_public_program() === false, 'A public program must have a title');
$_POST = array('public_program_present' => '1');
expect(calsys_posted_public_program()['public_program_title'] === '', 'Unchecking the program must remove its public title');

$wpdb = new RoomSeriesDatabase();
$wpdb->rows = array(
    10 => array('date' => '2027-01-01', 'start' => '10:00:00', 'end' => '11:00:00'),
    11 => array('date' => '2027-01-08', 'start' => '10:00:00', 'end' => '11:00:00'),
);
$shifted = array(
    10 => array('date' => '2027-01-08', 'start' => '10:00:00', 'end' => '11:00:00'),
    11 => array('date' => '2027-01-15', 'start' => '10:00:00', 'end' => '11:00:00'),
);
expect(count(calsys_room_series_conflicts(1, $shifted)) === 2, 'Moving a series must not conflict with its own moving occurrences');
$wpdb->rows[55] = array('date' => '2027-01-15', 'start' => '10:30:00', 'end' => '11:30:00');
expect(calsys_room_series_conflicts(1, $shifted) === array(),
    'A skipped occurrence must keep its old reservation and block another occurrence from moving into it');
$shifted[10]['date'] = '2027-01-22';
expect(array_keys(calsys_room_series_conflicts(1, $shifted)) === array(10),
    'Unrelated non-conflicting occurrences must still be saved');
echo "Room series tests passed.\n";
