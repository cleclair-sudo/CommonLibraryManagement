<?php
// Run with: php -d extension=zip tests/calendar-import.php [bundle.zip]
$fixture = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'calsys-import-' . uniqid();
mkdir($fixture . DIRECTORY_SEPARATOR . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes', 0777, true);
foreach (array('file.php', 'media.php', 'image.php') as $name) {
    file_put_contents($fixture . DIRECTORY_SEPARATOR . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . $name, "<?php\n");
}
register_shutdown_function(function () use ($fixture) {
    foreach (array('file.php', 'media.php', 'image.php') as $name) {
        unlink($fixture . DIRECTORY_SEPARATOR . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . $name);
    }
    rmdir($fixture . DIRECTORY_SEPARATOR . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes');
    rmdir($fixture . DIRECTORY_SEPARATOR . 'wp-admin');
    rmdir($fixture);
});
define('ABSPATH', $fixture . DIRECTORY_SEPARATOR);
class WP_Error {
    private $code;
    private $message;
    public function __construct($code, $message) { $this->code = $code; $this->message = $message; }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
}
class ImportDatabase {
    public $last_error = '';
    public $insert_id = 0;
    public $saved = array();
    public $updates = array();
    public $match = false;
    public $room_found = false;
    public $room_saved = array();
    public function query($sql) { return 1; }
    public function prepare($sql, ...$args) { return $sql; }
    public function get_row($sql, $output = null) { return null; }
    public function get_col($sql) {
        if ($this->room_found && strpos($sql, 'FROM rooms WHERE name') !== false) { return array(3); }
        return $this->match ? array(7) : array();
    }
    public function get_var($sql) { return null; }
    public function insert($table, $data) {
        $this->insert_id++;
        if ($table === 'events') { $this->saved[] = $data; }
        if ($table === 'bookings') { $this->room_saved[] = $data; }
        return 1;
    }
    public function update($table, $data, $where) { $this->updates[] = $data; return 1; }
}
class ImportSourceZip {
    public function getStream($name) {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "ID,Subject,Categories,Start Date,End Date,Start Time,End Time,All day event,Status\n" .
            "1,Meeting,Room,2027-01-03,2027-01-03,10:00,11:00,0,\n" .
            "1,Meeting,Room,2027-01-10,2027-01-10,10:00,11:00,0,\n" .
            "2,One,Room,2027-01-03,2027-01-03,10:00,11:00,0,\n" .
            "2,Other,Room,2027-01-10,2027-01-10,10:00,11:00,0,\n" .
            "3,Meeting,Room,2027-01-17,2027-01-17,10:00,11:00,0,\n");
        rewind($stream);
        return $stream;
    }
}
define('ARRAY_A', 'ARRAY_A');
function add_action() {}
function __($value) { return $value; }
function is_wp_error($value) { return $value instanceof WP_Error; }
function calsys_table($name) { return $name; }
function wp_timezone() { return new DateTimeZone('America/New_York'); }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function sanitize_textarea_field($value) { return trim(strip_tags($value)); }
function is_email($value) { return filter_var($value, FILTER_VALIDATE_EMAIL); }
function sanitize_email($value) { return $value; }
function esc_url_raw($url, $protocols = null) { return $url; }
function wp_upload_dir() { return array('baseurl' => $GLOBALS['uploads_base'], 'error' => false); }
function trailingslashit($value) { return rtrim($value, '/') . '/'; }
function wp_parse_url($url) { return parse_url($url); }
function attachment_url_to_postid($url) { return $GLOBALS['simulate_site_attachments'] || strpos($url, '/existing') !== false ? 42 : 0; }
function wp_attachment_is_image($id) { return $id === 42 || $id === 501; }
function get_attached_file($id) { return __FILE__; }
function get_posts($args) {
    $id = array_search($args['meta_value'], $GLOBALS['image_meta'], true);
    return $id === false ? array() : array($id);
}
function download_url($url, $timeout) {
    if (strpos($url, '/missing') !== false) { return new WP_Error('missing', 'Image unavailable'); }
    $GLOBALS['downloads']++;
    $file = tempnam(sys_get_temp_dir(), 'calsys-image-');
    file_put_contents($file, 'image fixture');
    return $file;
}
function wp_basename($path) { return basename($path); }
function wp_check_filetype_and_ext($file, $name) { return array('type' => 'image/png'); }
function media_handle_sideload($file, $post_id) { unlink($file['tmp_name']); return 501; }
function update_post_meta($id, $key, $value) { $GLOBALS['image_meta'][$id] = $value; }
function get_post_meta($id, $key, $single) { return $GLOBALS['image_meta'][$id] ?? ''; }
function current_time($format) { return '2026-01-01 00:00:00'; }
function expect($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}
require __DIR__ . '/../includes/calendar-import.php';

$wpdb = new ImportDatabase();
$image_meta = array();
$downloads = 0;
$uploads_base = 'https://example.org/wp-content/uploads';
$simulate_site_attachments = false;
$categories = array('adult' => array('label' => 'Adult'));
$row = array(
    'title' => 'Story time', 'displayed_date' => 'Jan 03 2026', 'displayed_end_date' => '2026-01-04',
    'displayed_time' => '10:00 am - 11:00 am', 'url' => 'https://example.org/event/1',
    'description' => 'Details', 'schema_start' => '2026-01-03', 'schema_end' => '2026-01-04',
    'recurrence_group' => '12345678-1234-5234-8234-123456789abc',
    'image' => 'https://example.org/wp-content/uploads/existing.png',
);
expect(calsys_import_public_row($row, false, $categories) === 'inserted', 'An event with an existing image should import');
$saved = $wpdb->saved[0];
expect($saved['image_id'] === 42 && $saved['recurrence_group'] === $row['recurrence_group'] &&
    $saved['starts_at'] === '2026-01-03 10:00:00' && $saved['ends_at'] === '2026-01-04 11:00:00',
    'Imported events must retain their media attachment, recurrence group and multi-day range');
$row['recurrence_group'] = 'bad';
expect(is_wp_error(calsys_import_public_row($row, false, $categories)), 'Invalid recurrence groups must be reviewed');
$row['recurrence_group'] = '';
$row['image'] = 'https://other.example/image.png';
expect(is_wp_error(calsys_import_public_row($row, false, $categories)), 'Images outside the site uploads must be rejected');
$row['image'] = 'https://example.org/wp-content/uploads/missing.png';
expect(is_wp_error(calsys_import_public_row($row, false, $categories)), 'Unavailable images must be reviewed');
$row['image'] = 'https://example.org/wp-content/uploads/new.png';
expect(calsys_import_public_row($row, false, $categories) === 'inserted' && end($wpdb->saved)['image_id'] === 501,
    'An image not already in the media library must be added and attached to the event');
expect(calsys_import_public_row($row, false, $categories) === 'inserted' && $downloads === 1,
    'Repeated events must reuse the imported image');
$wpdb->match = true;
unset($row['image'], $row['recurrence_group'], $row['displayed_end_date']);
$row['schema_end'] = $row['schema_start'];
expect(calsys_import_public_row($row, false, $categories) === 'updated' &&
    !isset(end($wpdb->updates)['image_id']) && !isset(end($wpdb->updates)['recurrence_group']),
    'Older bundles must not overwrite existing images or recurrence groups');

$wpdb->match = false;
$wpdb->room_found = true;
$room_row = array(
    'Subject' => 'Meeting', 'Start Date' => '2027-01-03', 'Start Time' => '10:00',
    'End Date' => '2027-01-03', 'End Time' => '11:00', 'All day event' => '0',
    'Description' => '', 'Location' => '', 'Contact' => '', 'Categories' => 'Room', 'ID' => '123',
    'recurrence_group' => '12345678-1234-5234-8234-123456789abc',
);
$first = calsys_import_room_row($room_row, true);
$room_row['Start Date'] = $room_row['End Date'] = '2027-01-10';
$second = calsys_import_room_row($room_row, true);
expect(!is_wp_error($first) && !is_wp_error($second) &&
    $wpdb->room_saved[0]['recurrence_group'] !== '' &&
    $wpdb->room_saved[0]['recurrence_group'] === $wpdb->room_saved[1]['recurrence_group'],
    'Imported occurrences in the same room must share a stable recurrence group');
$room_row['recurrence_group'] = 'invalid';
expect(is_wp_error(calsys_import_room_row($room_row, true)), 'Invalid room recurrence groups must be reviewed');
$room_header = array('ID', 'Subject', 'Categories', 'Start Date', 'End Date', 'Start Time', 'End Time', 'All day event', 'Status');
$detected = calsys_import_room_recurrences(new ImportSourceZip(), $room_header);
expect(isset($detected['groups'][1]) && isset($detected['ambiguous'][2]) && !isset($detected['groups'][3]),
    'Only consistent repeated source IDs should be detected as room series');

if (isset($argv[1])) {
    $zip = new ZipArchive();
    expect($zip->open($argv[1]) === true, 'Could not open migration ZIP');
    $bundle_rows = json_decode($zip->getFromName('public-calendar-source.json'), true);
    $zip->close();
    $wpdb->match = false;
    $uploads_base = 'https://mcarthurlibrary.org/wp-content/uploads';
    $simulate_site_attachments = true;
    $categories = array(
        'adult' => array('label' => 'Adults'), 'children' => array('label' => 'Children'),
        'teens' => array('label' => 'Teens'), 'all_ages' => array('label' => 'All Ages'),
    );
    $reviews = array();
    foreach ($bundle_rows as $event) {
        $result = calsys_import_public_row($event, false, $categories);
        if (is_wp_error($result)) { $reviews[$result->get_error_message()] = ($reviews[$result->get_error_message()] ?? 0) + 1; }
    }
    echo count($bundle_rows) . ' bundle rows checked; reviews: ' . json_encode($reviews) . "\n";
}
echo "Calendar import tests passed.\n";
