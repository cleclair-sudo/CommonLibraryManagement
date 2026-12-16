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
function expect($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        exit(1);
    }
}
require __DIR__ . '/../includes/room-series.php';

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
