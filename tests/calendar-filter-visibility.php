<?php
// Run with: php tests/calendar-filter-visibility.php
define('ABSPATH', __DIR__ . '/');
function add_action() {}
function add_shortcode() {}
function is_admin() { return $GLOBALS['is_admin']; }
function wp_unslash($value) { return $value; }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower($value)); }
function sanitize_text_field($value) { return trim($value); }
function sanitize_title($value) { return strtolower(str_replace(' ', '-', $value)); }
function sanitize_hex_color($value) { return preg_match('/^#[a-f0-9]{6}$/i', $value) ? $value : null; }
function calsys_event_categories() { return $GLOBALS['categories']; }
function wp_timezone() { return new DateTimeZone('UTC'); }
function current_user_can($capability) { return true; }
function esc_html__($value) { return $value; }
function calsys_get_settings() {
    return array('booking_rules' => array('max_advance_months' => 0), 'room_requests' => array(), 'calendar_display' => array());
}
function calsys_advance_booking_last_date($months) { return ''; }
function calsys_equipment_for_sources($sources) {
    $GLOBALS['equipment_calls'][] = $sources;
    return false;
}
function expect($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}
class FilterTestDatabase {
    public function prepare($sql, ...$args) {
        if (count($args) === 1 && is_array($args[0])) { $args = $args[0]; }
        foreach ($args as $arg) {
            $sql = preg_replace('/%s/', "'" . str_replace("'", "''", $arg) . "'", $sql, 1);
        }
        return $sql;
    }
}
require __DIR__ . '/../includes/calendars.php';
require __DIR__ . '/../includes/admin-settings.php';

$wpdb = new FilterTestDatabase();
$categories = calsys_settings_categories(array(
    array('key' => 'adult', 'label' => 'Adult', 'color' => '#123456'),
    array('key' => 'closed', 'label' => 'Closed', 'color' => '#654321', 'hide_public_filter' => '1'),
));
expect($categories['adult']['hide_public_filter'] === 0 && $categories['closed']['hide_public_filter'] === 1,
    'Category settings must save both visible and hidden choices');
expect(calsys_settings_categories(array(
    array('key' => 'closed', 'label' => 'Closed', 'color' => '#654321', 'hide_public_filter' => array('1')),
)) === false, 'Invalid filter visibility values must be rejected');
$restored = calsys_settings_categories(array(
    array('key' => '', 'label' => 'Teen Programs', 'color' => '#123456'),
), array('teen' => 'Teen Programs'));
expect(isset($restored['teen']), 'Recreating a renamed category must restore its original identifier');
$different = calsys_settings_categories(array(
    array('key' => '', 'label' => 'Teen', 'color' => '#123456'),
), array('teen' => 'Teen Programs'));
expect(isset($different['teen_2']), 'A different category must not reuse a removed category identifier');

$is_admin = false;
$_GET = array('calsys_category' => array('closed'));
expect(calsys_selected_event_categories() === array() && calsys_event_category_sql() === " AND e.category IN ('adult', 'closed')",
    'An old public link with only a hidden category must not filter events');
$_GET['calsys_category'][] = 'adult';
expect(calsys_selected_event_categories() === array('adult') && calsys_event_category_sql() === " AND e.category IN ('adult')",
    'A visible category must still filter when an old link includes a hidden category');
$is_admin = true;
expect(calsys_selected_event_categories() === array('closed', 'adult'),
    'Staff dashboard filters must continue accepting categories hidden from the public');
unset($categories['closed']);
$_GET = array();
expect(calsys_event_category_sql() === " AND e.category IN ('adult')" &&
    calsys_event_category_sql('category', false) === " AND category IN ('adult')",
    'Removed categories must be excluded from calendars and the subscription feed');
$categories['closed'] = array('label' => 'Closed');
expect(calsys_event_category_sql() === " AND e.category IN ('adult', 'closed')",
    'Restored categories must be included in calendars again');
$equipment_calls = array();
$date = new DateTimeImmutable('2026-11-12', wp_timezone());
$entries = array(
    (object) array('id' => 1, 'calendar_type' => 'event', 'starts_at' => '2026-11-12 10:00:00', 'ends_at' => '2026-11-12 11:00:00', 'all_day' => 0),
    (object) array('id' => 2, 'calendar_type' => 'room', 'starts_at' => '2026-11-12 12:00:00', 'ends_at' => '2026-11-12 13:00:00', 'all_day' => 0),
    (object) array('id' => 3, 'calendar_type' => 'event', 'starts_at' => '2026-11-12 14:00:00', 'ends_at' => '2026-11-12 15:00:00', 'all_day' => 0),
    (object) array('id' => -4, 'calendar_type' => 'event', 'is_room_program' => true, 'starts_at' => '2026-11-12 14:00:00', 'ends_at' => '2026-11-12 15:00:00', 'all_day' => 0),
);
$html = calsys_render_calendar('Events', $entries, $date, 'events', 'day', $date);
expect($equipment_calls === array(array('event' => array(1, 3), 'room' => array(2))) &&
    strpos($html, 'Calendar equipment could not be loaded') !== false,
    'A calendar must batch all visible equipment sources once and report a loading failure');
echo "Calendar filter visibility passed.\n";
