<?php
// Run with: php tests/calendar-views.php
define('ABSPATH', __DIR__ . '/');
function add_shortcode() {}
function add_action() {}
function wp_timezone() { return new DateTimeZone('America/New_York'); }
function calsys_week_start_day() { return $GLOBALS['week_start']; }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower($value)); }
function wp_unslash($value) { return $value; }
function sanitize_text_field($value) { return is_string($value) ? trim($value) : ''; }
function current_time($format) { return $format === 'Y-m' ? '2026-11' : '2026-11-11'; }
function esc_attr($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_html_e($value) { echo esc_html($value); }
function esc_attr_e($value) { echo esc_attr($value); }
function esc_html__($value) { return esc_html($value); }
function esc_attr__($value) { return esc_attr($value); }
function esc_js($value) { return esc_attr($value); }
function esc_url($value) { return esc_attr($value); }
function __($value) { return $value; }
function absint($value) { return abs((int) $value); }
function admin_url($path) { return '/wp-admin/' . $path; }
function wp_json_encode($value) { return json_encode($value); }
function calsys_equipment_for_source() { return array(); }
function calsys_equipment_for_sources($sources) {
    $result = array();
    foreach ($sources as $type => $ids) {
        foreach ($ids as $id) { $result[$type . ':' . $id] = array(); }
    }
    return $result;
}
function current_user_can($capability) { return $GLOBALS['staff']; }
function is_admin() { return $GLOBALS['is_admin'] ?? false; }
function get_current_user_id() { return 1; }
function get_transient($key) { return false; }
function delete_transient($key) {}
function is_user_logged_in() { return $GLOBALS['logged_in']; }
function calsys_table($name) { return 'wp_calsys_' . $name; }
function calsys_get_settings() {
    return array(
        'privacy' => array('hide_guest_room_bookings' => $GLOBALS['hide_guest_room_bookings'], 'show_room_names' => $GLOBALS['show_room_names'], 'show_room_status' => $GLOBALS['show_room_status'] ?? true),
        'booking_rules' => $GLOBALS['booking_rules'],
        'calendar_display' => array('initial_month' => 'current', 'show_filter_heading' => $GLOBALS['show_filter_heading'] ?? 0, 'hide_sundays' => $GLOBALS['hide_sundays'] ?? 0, 'public_program_category' => 'adult'),
        'event_registration' => array('confirmation_message' => '', 'disabled_message' => '', 'closed_message' => '', 'full_message' => ''),
        'room_requests' => array('submitted_message' => '', 'already_booked_message' => '', 'advance_booking_message' => ''),
    );
}
function get_option($name) { return $name === 'time_format' ? 'H:i' : 'Y-m-d'; }
function wp_date($format, $timestamp, $timezone) { return (new DateTimeImmutable('@' . $timestamp))->setTimezone($timezone)->format($format); }
function remove_query_arg($args) {
    $query = $_GET;
    foreach ((array) $args as $key) { unset($query[$key]); }
    return 'https://example.org/calendar' . ($query ? '?' . http_build_query($query) : '');
}
function add_query_arg($args, $value, $url = null) {
    if (!is_array($args)) { $args = array($args => $value); } else { $url = $value; }
    $query = array();
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    $query = array_merge($query, $args);
    return strtok($url, '?') . ($query ? '?' . http_build_query($query) : '');
}
function wp_parse_url($url, $component) { return parse_url($url, $component); }
function calsys_event_categories() { return $GLOBALS['event_categories'] ?? array(); }
function calsys_staff_types() { return array('meeting' => 'Meeting', 'sick_time' => 'Sick time', 'time_off' => 'Time off'); }
function calsys_disable_calendar_page_cache() { $GLOBALS['cache_disable_count'] = ($GLOBALS['cache_disable_count'] ?? 0) + 1; }
function get_permalink() { return 'https://example.org/calendar'; }
function get_queried_object_id() { return 1; }
function home_url($path) { return 'https://example.org' . $path; }
function wp_login_url($url) { return 'https://example.org/login?redirect_to=' . rawurlencode($url); }
function wp_logout_url($url) { return 'https://example.org/logout?redirect_to=' . rawurlencode($url); }
function calsys_all_rooms() { return array(); }
function calsys_equipment_fields() { return ''; }
function calsys_admin_notice() {}
function wp_nonce_field() {}
function wp_nonce_url($url, $action) { return add_query_arg('_wpnonce', $action, $url); }
function submit_button() {}
function mysql2date($format, $date) { return date($format, strtotime($date)); }
function checked($value) { if ($value) { echo 'checked'; } }
function selected($value, $expected) { if ($value === $expected) { echo 'selected'; } }
function sanitize_html_class($value) { return preg_replace('/[^a-zA-Z0-9_-]/', '', $value); }
function calsys_calendar_entry_color() { return '#123456'; }
function calsys_calendar_entry_text_color() { return '#ffffff'; }
function calsys_calendar_readable_color($color) { return $color; }
function calsys_show_public_category_labels() { return true; }
function wp_strip_all_tags($value, $remove_breaks = false) { return strip_tags($value); }
class CalendarTestDatabase {
    public $last_error = '';
    public $query_count = 0;
    public $staff_queries = array();
    public $room_queries = array();
    public $staff_entries = array();
    public $staff_query_fails = false;
    public function prepare($sql, ...$args) {
        if (count($args) === 1 && is_array($args[0])) { $args = $args[0]; }
        foreach ($args as $arg) {
            $sql = preg_replace('/%s/', "'" . str_replace("'", "''", $arg) . "'", $sql, 1);
        }
        return $sql;
    }
    public function get_var($sql) {
        if (!empty($GLOBALS['only_hidden_rooms']) && strpos($sql, 'hide_public_requests = 0') !== false) {
            return null;
        }
        return $GLOBALS['active_rooms'] ? 1 : null;
    }
    public function get_results($sql) {
        $this->query_count++;
        if (!empty($GLOBALS['standalone_no_rooms']) && strpos($sql, 'SELECT id, name, capacity FROM wp_calsys_rooms') !== false) {
            return array();
        }
        if (strpos($sql, 'FROM wp_calsys_staff_calendar') !== false) {
            $this->staff_queries[] = $sql;
            if ($this->staff_query_fails) { return null; }
            $entries = $this->staff_entries;
            if (preg_match('/entry_type IN \(([^)]+)\)/', $sql, $match)) {
                preg_match_all("/'([^']*)'/", $match[1], $types);
                $entries = array_values(array_filter($entries, function ($entry) use ($types) {
                    return in_array($entry->entry_type, $types[1], true);
                }));
            }
            return array_map(function ($entry) { return clone $entry; }, $entries);
        }
        if (strpos($sql, 'SELECT DISTINCT s.id, s.name') !== false) { return array(); }
        if (strpos($sql, 'SELECT id, name, color, color_mode FROM wp_calsys_rooms') !== false) {
            return array(
                (object) array('id' => 1, 'name' => 'Blue room', 'color' => '#123456', 'color_mode' => 'background'),
                (object) array('id' => 2, 'name' => 'Green room', 'color' => '#287a58', 'color_mode' => 'text'),
            );
        }
        $this->room_queries[] = $sql;
        return array((object) array(
            'id' => 1, 'room_id' => 2, 'room_name' => 'Blue room', 'room_color' => '#123456',
            'booking_date' => '2026-11-30', 'starts_at' => '10:00:00', 'ends_at' => '11:00:00',
            'status' => $GLOBALS['room_status'] ?? 'approved', 'source_type' => 'staff', 'requester_name' => 'Test', 'requester_email' => 'test@example.org', 'staff_initials' => '<AB>',
        ));
    }
}
function expect($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}
require __DIR__ . '/../includes/calendars.php';
require __DIR__ . '/../includes/room-hours.php';
require __DIR__ . '/../includes/room-validation.php';
require __DIR__ . '/../includes/frontend-forms.php';
require __DIR__ . '/../includes/admin-management.php';

$month = new DateTimeImmutable('2026-11-01', wp_timezone());
$date = new DateTimeImmutable('2026-11-30', wp_timezone());
$week_start = 1;
list($start, $end) = calsys_calendar_range($month, 'week', $date);
expect($start->format('Y-m-d') === '2026-11-30' && $end->format('Y-m-d') === '2026-12-07', 'Week must span month boundaries');
list($start, $end) = calsys_calendar_range($month, 'day', $date);
expect($start->format('Y-m-d') === '2026-11-30' && $end->format('Y-m-d') === '2026-12-01', 'Day range must be one calendar day');
list($start, $end) = calsys_calendar_range($month, 'month', $date);
expect($start->format('Y-m-d') === '2026-10-26' && $end->format('Y-m-d') === '2026-12-07', 'Month must preserve the six-week grid');
$week_start = 0;
list($start, $end) = calsys_calendar_range($month, 'week', new DateTimeImmutable('2026-11-04', wp_timezone()));
expect($start->format('Y-m-d') === '2026-11-01' && $end->format('Y-m-d') === '2026-11-08', 'Week must honor configured week start across DST');

$_GET = array('calsys_view' => 'week', 'calsys_date' => '2026-02-29');
list($view, $selected) = calsys_calendar_view_state($month);
expect($view === 'week' && $selected->format('Y-m-d') === '2026-11-11', 'Invalid date must fall back to today');
$_GET = array('calsys_view' => array('day'), 'calsys_date' => '2026-12-01');
list($view, $selected) = calsys_calendar_view_state($month);
expect($view === 'month' && $selected->format('Y-m-d') === '2026-12-01', 'Invalid view must fall back to month');
$hide_sundays = 1;
$_GET = array('calsys_view' => 'day', 'calsys_date' => '2026-11-08');
list($view, $selected) = calsys_calendar_view_state($month);
expect($view === 'day' && $selected->format('Y-m-d') === '2026-11-09', 'Day view must skip a hidden Sunday');
$span_week = new DateTimeImmutable('2026-11-04', wp_timezone());
$spans = array(array(
    'first_day' => new DateTimeImmutable('2026-11-07', wp_timezone()),
    'last_day' => new DateTimeImmutable('2026-11-09', wp_timezone()),
));
$lanes = calsys_staff_span_lanes($spans, $span_week, 6, true);
expect($lanes[0][0]['column'] === 3 && $lanes[0][0]['length'] === 2, 'Staff spans must skip Sunday without shifting the remaining columns');
$hide_sundays = 0;
$fields = calsys_calendar_hidden_query_fields(array('page_id' => '6', 'filter' => array('x' => '<value>')));
expect(strpos($fields, 'name="page_id" value="6"') !== false && strpos($fields, 'name="filter[x]" value="&lt;value&gt;"') !== false, 'Query parameters must be retained and escaped');

$wpdb = new CalendarTestDatabase();
$_GET = array();
expect(calsys_event_group_filter_sql() === '', 'Unchecked group filters must show all events');
$_GET = array('calsys_recurring' => 'yes');
expect(calsys_event_group_filter_sql() === " AND (e.recurrence_group <> '')", 'Recurring filter must show recurring events');
$_GET = array('calsys_series' => 'yes');
expect(calsys_event_group_filter_sql() === ' AND (e.series_id > 0)', 'Series filter must show events in a series');
$_GET = array('calsys_recurring' => 'yes', 'calsys_series' => 'yes');
expect(calsys_event_group_filter_sql() === " AND (e.recurrence_group <> '' OR e.series_id > 0)", 'Both filters must match either event type');
$_GET = array('calsys_recurring' => array('yes'), 'calsys_series' => 'invalid');
expect(calsys_event_group_filter_sql() === '', 'Invalid group filters must not alter the query');
$_GET = array('calsys_recurring' => 'no', 'calsys_series' => 'id_3');
expect(calsys_event_group_filter_sql() === '', 'Removed dropdown values must not silently apply invisible filters');
$_GET = array();
$booking_rules = array(
    'max_advance_months' => 0,
    'weekly_hours' => array_fill(0, 7, array('mode' => 'unrestricted', 'open' => '', 'close' => '')),
    'holiday_hours' => array(),
);
$staff = false;
$logged_in = false;
$active_rooms = false;
$hide_guest_room_bookings = false;
$show_room_names = true;
$standalone_no_rooms = true;
foreach (array(false, true) as $signed_in) {
    $staff = $signed_in;
    $logged_in = $signed_in;
    $cache_disable_count = 0;
    $html = calsys_room_request_shortcode();
    expect(strpos($html, 'calsys-access-links') === false &&
        strpos($html, 'Room requests are not available right now.') !== false &&
        $cache_disable_count === 1,
        'The standalone room request shortcode must omit staff access links and disable page caching');
}
$standalone_no_rooms = false;
$wpdb->staff_entries = array(
    (object) array('id' => 1, 'title' => 'Team meeting', 'entry_type' => 'meeting', 'starts_at' => '2026-11-12 10:00:00', 'ends_at' => '2026-11-12 11:00:00', 'all_day' => 0, 'room_id' => 0, 'notes' => "Agenda \"A\"\nDetails"),
    (object) array('id' => 2, 'title' => 'Sick day', 'entry_type' => 'sick_time', 'starts_at' => '2026-11-13 10:00:00', 'ends_at' => '2026-11-13 11:00:00', 'all_day' => 0, 'room_id' => 0),
    (object) array('id' => 3, 'title' => 'Vacation', 'entry_type' => 'time_off', 'starts_at' => '2026-11-14 10:00:00', 'ends_at' => '2026-11-14 11:00:00', 'all_day' => 0, 'room_id' => 0),
);
$staff = true;
$logged_in = true;
foreach (array(
    array(array(), array('Team meeting', 'Sick day', 'Vacation')),
    array(array('meeting'), array('Team meeting')),
    array(array('meeting', 'time_off'), array('Team meeting', 'Vacation')),
    array(array('invalid', array('sick_time')), array('Team meeting', 'Sick day', 'Vacation')),
) as $case) {
    $_GET = array('page' => 'calsys-staff-calendar', 'calsys_month' => '2026-11', 'other' => 'retained', 'calsys_staff_type' => $case[0]);
    $wpdb->staff_queries = array();
    $html = calsys_staff_calendar_shortcode();
    expect(count($wpdb->staff_queries) === 1, 'Staff shortcode must query its calendar once');
    expect(strpos($wpdb->staff_queries[0], 'staff_initials, notes') !== false, 'Staff calendar must load saved notes');
    if (in_array('Team meeting', $case[1], true)) {
        expect(strpos($html, "data-notes=\"Agenda &quot;A&quot;\nDetails\"") !== false, 'Staff edit button must include safely escaped notes');
    }
    foreach (array('Team meeting', 'Sick day', 'Vacation') as $title) {
        expect((strpos($html, $title) !== false) === in_array($title, $case[1], true), "Shortcode filter must control $title");
    }
    ob_start();
    calsys_admin_staff_calendar_page();
    $admin_html = ob_get_clean();
    expect(count($wpdb->staff_queries) === 3, 'Dashboard must query both the grid and upcoming entries');
    expect(strpos($wpdb->staff_queries[2], 'staff_initials, notes') !== false, 'Dashboard calendar must load saved notes');
    foreach (array('Team meeting', 'Sick day', 'Vacation') as $title) {
        expect(substr_count($admin_html, $title) === (in_array($title, $case[1], true) ? 3 : 0), "Dashboard filter must control grid and upcoming list for $title");
    }
}
$_GET = array('page' => 'calsys-staff-calendar', 'calsys_month' => '2026-11', 'other' => 'retained', 'calsys_staff_type' => array('meeting', 'meeting', 'time_off', 'invalid', array('sick_time')));
expect(calsys_selected_staff_types() === array('meeting', 'time_off'), 'Staff types must reject invalid or nested values and remove duplicates');
expect(calsys_staff_type_sql() === " AND entry_type IN ('meeting', 'time_off')", 'Staff types must use prepared OR-style SQL');
$_GET['calsys_staff_type'] = 'sick_time';
expect(calsys_selected_staff_types() === array('sick_time'), 'A valid scalar staff type must be accepted');
$_GET['calsys_staff_type'] = array('meeting', 'meeting', 'time_off', 'invalid', array('sick_time'));
$html = calsys_render_calendar('Staff', array(), $month, 'staff');
expect(strpos($html, 'name="page" value="calsys-staff-calendar"') !== false && strpos($html, 'name="other" value="retained"') !== false, 'Filter submission must retain dashboard page and unrelated parameters');
expect(strpos($html, 'name="calsys_month" value="2026-11"') !== false && strpos($html, 'name="calsys_staff_type[0]"') === false, 'Filter submission must preserve month without stale hidden selections');
foreach (array('meeting' => true, 'sick_time' => false, 'time_off' => true) as $type => $is_checked) {
    expect((bool) preg_match('/<input type="checkbox" name="calsys_staff_type\[\]" value="' . $type . '"[^>]*>/', $html, $input), 'Each configured staff type must have a checkbox');
    expect((strpos($input[0], 'checked') !== false) === $is_checked, 'Staff type checkboxes must reflect valid selections');
}
expect(strpos($html, 'data-calsys-auto-submit') !== false && strpos($html, 'Apply filters') !== false, 'Staff filters must support automatic and manual submission');
preg_match('/<form class="calsys-category-filter"[^>]*>(.*?)<\/form>/s', $html, $staff_filter);
expect(!empty($staff_filter[1]) && strpos($staff_filter[1], '<nav class="calsys-calendar-navigation"') !== false &&
    strpos($staff_filter[1], '&larr;') !== false && strpos($staff_filter[1], '&rarr;') !== false, 'Staff month arrows must be inside the filter toolbar');
expect((bool) preg_match('/<div class="calsys-category-filter-actions">\s*<button type="submit">Apply filters<\/button>\s*<button type="button" data-calsys-print="calendar">Print calendar<\/button>/', $html) &&
    substr_count($html, 'data-calsys-print="calendar"') === 1, 'Staff print must appear beside apply without submitting the filter form');
preg_match('/<a href="([^"]+)" aria-label="Previous period"/', $html, $previous);
parse_str((string) parse_url(html_entity_decode($previous[1]), PHP_URL_QUERY), $previous_query);
expect($previous_query['calsys_staff_type'][0] === 'meeting' && $previous_query['calsys_month'] === '2026-10' && $previous_query['other'] === 'retained', 'Month navigation must retain filters and unrelated parameters');
preg_match('/<a href="([^"]+)">Clear filters<\/a>/', $html, $clear);
parse_str((string) parse_url(html_entity_decode($clear[1]), PHP_URL_QUERY), $clear_query);
expect(!isset($clear_query['calsys_staff_type']) && $clear_query['page'] === 'calsys-staff-calendar' && $clear_query['calsys_month'] === '2026-11' && $clear_query['other'] === 'retained', 'Clear must retain the page, month and unrelated parameters');
$access = calsys_staff_access_link('staff');
preg_match('/href="([^"]+)"/', $access, $logout);
parse_str((string) parse_url(html_entity_decode($logout[1]), PHP_URL_QUERY), $logout_query);
parse_str((string) parse_url($logout_query['redirect_to'], PHP_URL_QUERY), $return_query);
expect($return_query['calsys_staff_type'] === array('meeting', 'time_off') && $return_query['calsys_month'] === '2026-11', 'Logout return must retain valid staff filters and month');
$logged_in = false;
$staff = false;
$access = calsys_staff_access_link();
preg_match('/href="([^"]+)"/', $access, $login);
parse_str((string) parse_url(html_entity_decode($login[1]), PHP_URL_QUERY), $login_query);
parse_str((string) parse_url($login_query['redirect_to'], PHP_URL_QUERY), $return_query);
expect($return_query['calsys_staff_type'] === array('meeting', 'time_off'), 'Login return must retain valid staff filters');
expect(strpos(calsys_staff_calendar_shortcode(), 'available to staff only') !== false, 'Staff filters must not bypass access checks');
$staff = true;
$wpdb->staff_query_fails = true;
expect(strpos(calsys_staff_calendar_shortcode(), 'could not be loaded') !== false, 'Staff query errors must be visible');
$wpdb->staff_query_fails = false;
$staff = false;
$logged_in = false;
$event_categories = array('adult' => 'Adult');
foreach (array(array(), array('calsys_recurring' => 'yes'), array('calsys_series' => 'yes'), array('calsys_recurring' => 'yes', 'calsys_series' => 'yes')) as $filters) {
    $_GET = $filters;
    $html = calsys_render_calendar('Calendar', array(), $month, 'events', 'month', $month, true);
    expect((bool) preg_match('/<fieldset class="calsys-category-filter-options">\s*<legend class="screen-reader-text">Filter by category<\/legend>(.*?)<\/fieldset>/s', $html, $category_fieldset) &&
        strpos($category_fieldset[1], 'name="calsys_category[]"') !== false &&
        strpos($category_fieldset[1], 'name="calsys_recurring"') !== false &&
        strpos($category_fieldset[1], 'name="calsys_series"') !== false &&
        strpos($html, 'Filter by event type') === false, 'Event type choices must appear with category filters');
    foreach (array('calsys_recurring', 'calsys_series') as $filter) {
        expect((bool) preg_match('/<input type="checkbox" name="' . $filter . '" value="yes"[^>]*>/', $html, $input), "$filter must be a checkbox");
        expect((strpos($input[0], 'checked') !== false) === isset($filters[$filter]), "$filter must reflect its selected state");
        expect(strpos($html, '<select name="' . $filter . '"') === false, "$filter must not be a dropdown");
    }
}
unset($event_categories);
preg_match('/<form class="calsys-category-filter"[^>]*>(.*?)<\/form>/s', $html, $event_filter);
expect(!empty($event_filter[1]) && strpos($event_filter[1], '<nav class="calsys-calendar-navigation"') !== false &&
    strpos($event_filter[1], '&larr;') !== false && strpos($event_filter[1], '&rarr;') !== false, 'Event month arrows must be inside the filter toolbar');
expect((bool) preg_match('/<div class="calsys-filter-navigation">\s*<nav class="calsys-calendar-navigation".*?<\/nav>\s*<nav class="calsys-view-switcher".*?<\/nav>\s*<\/div>/s', $event_filter[1]),
    'Period navigation must be grouped directly above the view switcher');
expect((bool) preg_match('/<nav class="calsys-view-switcher" aria-label="Calendar view">\s*<div class="calsys-view-options">/s', $event_filter[1]),
    'View switcher must have an accessible label without a visible heading');
$show_filter_heading = 1;
$html = calsys_render_calendar('Calendar', array(), $month, 'combined', 'month', $month, true);
expect(strpos($html, '<legend>Filter by category</legend>') !== false, 'The category filter heading must be visible when enabled');
unset($show_filter_heading);
$_GET = array();
$entries = calsys_room_calendar_entries($month, $month->modify('+1 month'));
expect($entries[0]->room_color === '#123456' && $entries[0]->title === 'Blue room', 'Visible rooms must retain their individual color');
expect($entries[0]->calendar_detail === '', 'Approved room bookings must not show a status label');
$room_status = 'pending';
$entries = calsys_room_calendar_entries($month, $month->modify('+1 month'));
expect($entries[0]->calendar_detail === 'Request pending approval', 'Pending room requests must retain their status label');
$show_room_status = false;
$entries = calsys_room_calendar_entries($month, $month->modify('+1 month'));
expect($entries[0]->calendar_detail === '', 'Visitors must not see pending status when it is hidden');
unset($room_status, $show_room_status);
expect($entries[0]->staff_initials === '', 'Public room entries must not expose staff initials');
expect(strpos(end($wpdb->room_queries), 'b.staff_initials') === false, 'Public room queries must not select staff initials');
$show_room_names = false;
$entries = calsys_room_calendar_entries($month, $month->modify('+1 month'));
expect($entries[0]->room_color === '' && $entries[0]->title === 'Reserved room', 'Hidden room names must not expose individual colors');
$staff = true;
$entries = calsys_room_calendar_entries($month, $month->modify('+1 month'));
expect($entries[0]->room_color === '#123456' && $entries[0]->title === 'Blue room' && $entries[0]->source_type === 'staff', 'Staff must see room colors and booking type even when public room names are hidden');
expect($entries[0]->staff_initials === '<AB>', 'Staff room entries must include saved initials');
expect(strpos(end($wpdb->room_queries), 'b.staff_initials') !== false, 'Staff room queries must select saved initials');
$active_rooms = true;
$room_html = calsys_render_calendar('Rooms', $entries, $month, 'rooms');
expect(strpos($room_html, 'data-staff-initials="&lt;AB&gt;"') !== false, 'Staff edit controls must escape saved initials');
expect(strpos($room_html, '>Blue room - &lt;AB&gt;</button>') !== false, 'Room calendar entries must append escaped initials with a hyphen');
$room_html = calsys_render_calendar('Rooms', $entries, $month, 'combined', 'month', $month, true, 'rooms');
expect(strpos($room_html, '>Blue room - &lt;AB&gt;</button>') !== false, 'Room entries rendered through the combined view must also append initials');

$staff = false;
$show_room_names = true;
$hide_guest_room_bookings = true;
$query_count = $wpdb->query_count;
expect(calsys_room_calendar_entries($month, $month->modify('+1 month')) === array(), 'Logged-out visitors must not receive room bookings when hidden');
expect($wpdb->query_count === $query_count, 'Hidden room bookings must not be queried for logged-out visitors');
$logged_in = true;
$entries = calsys_room_calendar_entries($month, $month->modify('+1 month'));
expect(count($entries) === 1 && $entries[0]->title === 'Blue room', 'Signed-in non-staff must still see public bookings');
$staff = true;
$entries = calsys_room_calendar_entries($month, $month->modify('+1 month'));
expect(count($entries) === 1 && $entries[0]->title === 'Blue room', 'Staff must still see room bookings when hidden from guests');

$staff = false;
$active_rooms = true;
$booking_rules['weekly_hours'][3] = array('mode' => 'closed', 'open' => '', 'close' => '');
$booking_rules['weekly_hours'][4] = array('mode' => 'open', 'open' => '09:00', 'close' => '17:00');
$booking_rules['weekly_hours'][0] = array('mode' => 'closed', 'open' => '', 'close' => '');
$booking_rules['holiday_hours'] = array(
    array('date' => '2026-11-14', 'annual' => 0, 'mode' => 'closed', 'open' => '', 'close' => ''),
    array('date' => '2026-11-15', 'annual' => 0, 'mode' => 'open', 'open' => '10:00', 'close' => '14:00'),
    array('date' => '2025-11-16', 'annual' => 1, 'mode' => 'closed', 'open' => '', 'close' => ''),
    array('date' => '2025-11-17', 'annual' => 1, 'mode' => 'closed', 'open' => '', 'close' => ''),
    array('date' => '2026-11-17', 'annual' => 0, 'mode' => 'open', 'open' => '10:00', 'close' => '14:00'),
);
$_GET = array();
$week_start = 3;
$selected = new DateTimeImmutable('2026-11-11', wp_timezone());
foreach (array('rooms', 'combined') as $calendar_type) {
    foreach (array('month', 'week', 'day') as $view) {
        $html = calsys_render_calendar('Rooms', array(), $month, $calendar_type, $view, $selected, true);
        expect(strpos($html, 'data-calsys-add-room data-date="2026-11-11"') === false, "$calendar_type $view: closed weekday must not have a request button");
        if ($view !== 'day') {
            expect(strpos($html, 'data-calsys-add-room data-date="2026-11-12"') !== false, "$calendar_type $view: open weekday must have a request button");
            expect(strpos($html, 'data-calsys-add-room data-date="2026-11-13"') !== false, "$calendar_type $view: unrestricted weekday must have a request button");
            expect(strpos($html, 'data-calsys-add-room data-date="2026-11-14"') === false, "$calendar_type $view: closed special date must not have a request button");
            expect(strpos($html, 'data-calsys-add-room data-date="2026-11-15"') !== false, "$calendar_type $view: open special date must override a closed weekday");
            expect(strpos($html, 'data-calsys-add-room data-date="2026-11-16"') === false, "$calendar_type $view: annual closure must not have a request button");
            expect(strpos($html, 'data-calsys-add-room data-date="2026-11-17"') !== false, "$calendar_type $view: exact open date must override annual closure");
            expect(strpos($html, 'data-calsys-add-room data-date="2026-11-10"') === false, "$calendar_type $view: past days must not have a request button");
        }
    }
}
$staff = true;
$html = calsys_render_calendar('Rooms', array(), $month, 'combined', 'day', $selected, true);
expect((bool) preg_match('/<button\b[^>]*class="calsys-calendar-date-link"[^>]*data-calsys-add-room\b[^>]*data-date="2026-11-11"/', $html), 'Staff must still be able to book on closed days by selecting the date');
$only_hidden_rooms = true;
$open_date = new DateTimeImmutable('2026-11-12', wp_timezone());
$staff = false;
$html = calsys_render_calendar('Rooms', array(), $month, 'combined', 'day', $open_date, true);
expect(strpos($html, 'data-calsys-add-room') === false, 'Public request controls must be hidden when no public rooms remain');
$staff = true;
$html = calsys_render_calendar('Rooms', array(), $month, 'combined', 'day', $open_date, true);
expect(strpos($html, 'data-calsys-add-room') !== false, 'Staff must retain room controls when every room is hidden from the public');
$only_hidden_rooms = false;
foreach (array('month', 'week', 'day') as $view) {
    $html = calsys_render_calendar('Staff', array(), $month, 'staff', $view, $selected, true);
    expect((bool) preg_match('/<button\b[^>]*class="calsys-calendar-date-link"[^>]*data-calsys-add-staff\b[^>]*data-date="2026-11-11"/', $html),
        "$view: selecting a staff calendar date must open the staff entry form");
}
foreach (array('events', 'staff', 'rooms') as $type) {
    $html = calsys_render_calendar('Calendar', array(), $month, $type, 'month', $selected, true);
    expect(strpos($html, 'data-date="2026-11-10"') === false, "$type: past dates must not open creation forms");
    expect(strpos($html, 'datetime="2026-10-31"') === false && strpos($html, 'datetime="2026-12-01"') === false,
        "$type: month view must not show adjacent-month dates");
    expect(strpos($html, 'datetime="2026-11-01"') !== false && strpos($html, 'datetime="2026-11-30"') !== false,
        "$type: month view must retain its first and last dates");
}
$pending = (object) array(
    'id' => 17, 'title' => 'Room', 'calendar_type' => 'room', 'status' => 'pending',
    'starts_at' => '2026-11-11 10:00:00', 'ends_at' => '2026-11-11 11:00:00', 'all_day' => 0, 'source_type' => 'private',
);
$html = calsys_render_calendar('Rooms', array($pending), $month, 'combined', 'day', $selected, true);
expect(strpos($html, '/wp-admin/admin.php?page=calsys-room-approvals#calsys-room-request-17') !== false, 'Staff calendar must link to the matching backend request');
expect(strpos($html, 'Approve / Deny') !== false && strpos($html, 'decision_comment') === false && strpos($html, 'calsys_booking_decision') === false, 'Calendar must not offer a decision form or comment field');
expect(strpos($html, 'data-source-type="private"') !== false, 'Room editing must retain the booking type for cancellation messaging');
$staff = false;
$html = calsys_render_calendar('Rooms', array($pending), $month, 'combined', 'day', $selected, true);
expect(strpos($html, 'calsys-room-approvals') === false, 'Approval links must be visible only to staff');
$active_rooms = false;
$html = calsys_render_calendar('Rooms', array(), $month, 'rooms', 'day', new DateTimeImmutable('2026-11-12', wp_timezone()), true);
expect(strpos($html, 'data-calsys-add-room') === false, 'No room action should be shown when there are no active rooms');

$events = array(
    (object) array('id' => 1, 'title' => 'Outside month', 'starts_at' => '2026-10-28 10:00:00', 'ends_at' => '2026-10-28 11:00:00', 'all_day' => 0, 'calendar_type' => 'event'),
    (object) array('id' => 2, 'title' => 'Overlapping event', 'starts_at' => '2026-10-31 10:00:00', 'ends_at' => '2026-11-02 11:00:00', 'all_day' => 0, 'calendar_type' => 'event'),
    (object) array('id' => 3, 'title' => 'Week event', 'starts_at' => '2026-11-12 10:00:00', 'ends_at' => '2026-11-12 11:00:00', 'all_day' => 0, 'calendar_type' => 'event', 'description' => '<b>Details &amp; more</b>'),
    (object) array('id' => 4, 'title' => 'Room booking', 'starts_at' => '2026-11-12 10:00:00', 'ends_at' => '2026-11-12 11:00:00', 'all_day' => 0, 'calendar_type' => 'room'),
    (object) array('id' => 5, 'title' => 'Next month', 'starts_at' => '2026-12-01 10:00:00', 'ends_at' => '2026-12-01 11:00:00', 'all_day' => 0, 'calendar_type' => 'event'),
);
$html = calsys_render_calendar('Calendar', $events, $month, 'combined', 'month', $selected, true);
expect(strpos($html, 'Outside month') === false && strpos($html, 'Next month') === false &&
    strpos($html, 'Overlapping event') !== false, 'Month grids must hide adjacent-month events but retain overlaps');
expect(strpos($html, '10:00 AM') !== false && strpos($html, '11:00 AM') !== false, 'Calendar times must use AM/PM even when WordPress uses 24-hour time');
preg_match('/<form class="calsys-category-filter"[^>]*>(.*?)<\/form>/s', $html, $filter);
expect(strpos($filter[1], 'data-calsys-print') === false && substr_count($html, 'data-calsys-print="calendar"') === 1 &&
    strpos($html, 'class="calsys-calendar-toolbar"') > strpos($html, 'class="calsys-calendar-table"'),
    'Public print controls must move below the calendar without submitting filters or appearing twice');
expect(strpos($html, 'action=calsys_public_newsletter') === false && strpos($html, 'calsys_ical=events') === false,
    'Calendar toolbars must not include newsletter or subscription links');
expect(strpos($html, 'aria-label="Staff login"') !== false && strpos($html, 'focusable="false"') !== false &&
    strpos($html, '>Staff login</a>') === false,
    'The bottom toolbar must include an accessible icon-only login link');
preg_match('/<div class="calsys-print-events" hidden>(.*?)<\/div>/s', $html, $match);
expect(!empty($match[1]) && strpos($match[1], 'Overlapping event') !== false && strpos($match[1], 'Week event') !== false, 'Monthly print list must include events overlapping the month');
expect(strpos($match[1], 'Outside month') === false && strpos($match[1], 'Next month') === false && strpos($match[1], 'Room booking') === false, 'Monthly print list must exclude adjacent-month events and room bookings');
expect(strpos($match[1], '&lt;b&gt;') === false && strpos($match[1], 'Details') !== false, 'Event descriptions must be rendered as safe text');
$html = calsys_render_calendar('Calendar', $events, $month, 'combined', 'week', $selected, true);
preg_match('/<div class="calsys-print-events" hidden>(.*?)<\/div>/s', $html, $match);
expect(strpos($match[1], 'Week event') !== false && strpos($match[1], 'Overlapping event') === false, 'Weekly print list must use the configured week boundaries');
$week_start = 1;
$boundary_events = array(
    (object) array('id' => 6, 'title' => 'Week end', 'starts_at' => '2026-12-07 00:00:00', 'ends_at' => '2026-12-07 01:00:00', 'all_day' => 0, 'calendar_type' => 'event'),
    (object) array('id' => 7, 'title' => 'Next month in week', 'starts_at' => '2026-12-01 10:00:00', 'ends_at' => '2026-12-01 11:00:00', 'all_day' => 0, 'calendar_type' => 'event'),
    (object) array('id' => 8, 'title' => 'Ends at week start', 'starts_at' => '2026-11-29 23:00:00', 'ends_at' => '2026-11-30 00:00:00', 'all_day' => 0, 'calendar_type' => 'event'),
    (object) array('id' => 9, 'title' => 'First in week', 'starts_at' => '2026-11-30 10:00:00', 'ends_at' => '2026-11-30 11:00:00', 'all_day' => 0, 'calendar_type' => 'event'),
);
$html = calsys_render_calendar('Calendar', $boundary_events, $month, 'events', 'week', $date, true);
expect(strpos($html, 'datetime="2026-12-01"') !== false, 'Week grids must retain dates in adjacent months');
preg_match('/<div class="calsys-print-events" hidden>(.*?)<\/div>/s', $html, $match);
expect(strpos($match[1], 'Next month in week') !== false && strpos($match[1], 'First in week') < strpos($match[1], 'Next month in week'), 'Week list must include adjacent months in chronological order');
expect(strpos($match[1], 'Week end') === false && strpos($match[1], 'Ends at week start') === false, 'Week list must exclude events outside its exclusive boundaries');
$html = calsys_render_calendar('Calendar', array(), $month, 'events', 'week', $selected, true);
expect(strpos($html, 'No events for this period.') !== false, 'An empty print list must explain that there are no events');
$html = calsys_render_calendar('Calendar', array(), $month, 'events', 'day', $selected, true);
expect(strpos($html, 'data-calsys-print="calendar"') !== false && strpos($html, 'data-calsys-print="events"') === false, 'Day view must offer calendar printing but not a month or week list');
$html = calsys_render_calendar('Rooms', array(), $month, 'rooms', 'day', $selected, true);
expect(strpos($html, 'class="calsys-calendar-toolbar"') !== false &&
    substr_count($html, 'data-calsys-print="calendar"') === 1, 'Calendars without filters must still offer printing');
$staff = true;
$logged_in = true;
$active_rooms = true;
$html = calsys_render_calendar('Rooms', array(), $month, 'combined', 'month', $month, true, 'rooms');
preg_match('/<nav class="calsys-calendar-toolbar"[^>]*>(.*?)<\/nav>/s', $html, $toolbar);
expect(strpos($toolbar[1], '>Event calendar</a>') !== false && strpos($toolbar[1], '>Room calendar</a>') !== false &&
    strpos($toolbar[1], '>Staff calendar</a>') !== false && strpos($html, 'class="calsys-calendar-switcher"') === false,
    'Logged-in calendar staff must have all calendar switches inside the bottom toolbar');
preg_match('/href="([^"]+)">Staff calendar<\/a>/', $toolbar[1], $staff_link);
parse_str((string) parse_url(html_entity_decode($staff_link[1]), PHP_URL_QUERY), $switch_query);
expect($switch_query['page'] === 'calsys-staff-calendar' && $switch_query['calsys_month'] === '2026-11',
    'Calendar switches must preserve the displayed month');
expect(strpos($html, 'data-calsys-open-room') === false && strpos($html, 'aria-label="Staff log out"') !== false &&
    strpos($html, 'class="calsys-calendar-toolbar"') > strrpos($html, '</dialog>'),
    'Staff must see logout without a bottom request button');
$staff = false;
$logged_in = false;
$html = calsys_render_calendar('Rooms', array(), $month, 'combined', 'month', $month, true, 'rooms');
expect(strpos($html, 'data-calsys-open-room') !== false,
    'Public visitors must have a room request button in the toolbar');
expect(strpos($html, '>Staff calendar</a>') === false, 'Guests must not see calendar switches');
$logged_in = true;
$html = calsys_render_calendar('Calendar', array(), $month, 'combined', 'month', $month, true, 'combined');
expect(strpos($html, '>Staff calendar</a>') === false, 'Logged-in users without calendar access must not see staff switches');
$staff = true;
$logged_in = true;
$html = calsys_render_calendar('Staff', array(), $month, 'staff');
preg_match('/<nav class="calsys-calendar-toolbar"[^>]*>(.*?)<\/nav>/s', $html, $toolbar);
expect(strpos($toolbar[1], '>Room calendar</a>') !== false && substr_count($html, 'data-calsys-print="calendar"') === 1,
    'Dashboard calendars must move switches into the toolbar without duplicating print controls');
foreach (array('month', 'week', 'day') as $view) {
    $html = calsys_render_calendar('Rooms', array(), $month, 'combined', $view, $selected, true, 'rooms');
    expect((strpos($html, 'calsys-mobile-grid') !== false) === ($view !== 'day'),
        'Room month and week views must use the mobile grid; day view must retain its existing layout');
}
$html = calsys_render_calendar('Calendar', array(), $month, 'combined', 'month', $month, true, 'combined');
expect(strpos($html, 'calsys-mobile-grid') === false, 'The combined public calendar must retain its mobile layout');

$room_entries = array(
    (object) array('id' => 51, 'title' => 'Blue booking', 'room_id' => 1, 'calendar_type' => 'room',
        'starts_at' => '2026-11-12 10:00:00', 'ends_at' => '2026-11-12 11:00:00', 'all_day' => 0),
    (object) array('id' => 52, 'title' => 'Green booking', 'room_id' => 2, 'calendar_type' => 'room',
        'starts_at' => '2026-11-12 12:00:00', 'ends_at' => '2026-11-12 13:00:00', 'all_day' => 0),
);
$_GET = array('page' => 'calsys-rooms', 'calsys_room' => array('2', '2', '999', array('1')),
    'calsys_month' => '2026-11', 'calsys_date' => '2026-11-12', 'calsys_view' => 'day', 'other' => 'retained');
$html = calsys_render_calendar('Rooms', $room_entries, $month, 'rooms', 'day', new DateTimeImmutable('2026-11-12', wp_timezone()), true, 'rooms');
expect(strpos($html, 'Green booking') !== false && strpos($html, 'Blue booking') === false, 'Selected rooms must filter calendar entries');
preg_match('/<form class="calsys-category-filter calsys-room-key"[^>]*>(.*?)<\/form>/s', $html, $room_filter);
expect(strpos($room_filter[1], 'Filter by room') !== false && strpos($room_filter[1], '--calsys-entry-color: #287a58') !== false &&
    (bool) preg_match('/name="calsys_room\[\]" value="2" checked/', $room_filter[1]), 'Room filters must show colored checkboxes with saved selections');
expect(strpos($room_filter[1], 'name="page" value="calsys-rooms"') !== false &&
    strpos($room_filter[1], 'name="other" value="retained"') !== false &&
    strpos($room_filter[1], 'name="calsys_date" value="2026-11-12"') !== false &&
    strpos($room_filter[1], 'name="calsys_view" value="day"') !== false &&
    strpos($room_filter[1], 'name="calsys_room[0]"') === false, 'Room filter submissions must retain the page and view without stale hidden selections');
preg_match('/href="([^"]+)">Clear room filters<\/a>/', $html, $clear);
parse_str((string) parse_url(html_entity_decode($clear[1]), PHP_URL_QUERY), $clear_query);
expect(!isset($clear_query['calsys_room']) && $clear_query['calsys_view'] === 'day' && $clear_query['other'] === 'retained',
    'Clearing room filters must preserve the current view and unrelated query parameters');
$_GET['calsys_room'] = array('1', '2');
$html = calsys_render_calendar('Rooms', $room_entries, $month, 'rooms');
expect(strpos($html, 'Blue booking') !== false && strpos($html, 'Green booking') !== false, 'Selecting multiple rooms must show all selected rooms');
$_GET['calsys_room'] = array('999', array('2'));
$html = calsys_render_calendar('Rooms', $room_entries, $month, 'rooms');
expect(strpos($html, 'Blue booking') !== false && strpos($html, 'Green booking') !== false, 'Invalid or empty room selections must show all rooms');
$_GET['calsys_room'] = '2';
$combined_entries = array_merge($room_entries, array((object) array('id' => 53, 'title' => 'Public program', 'calendar_type' => 'event',
    'starts_at' => '2026-11-12 10:00:00', 'ends_at' => '2026-11-12 11:00:00', 'all_day' => 0)));
$html = calsys_render_calendar('Combined', $combined_entries, $month, 'combined');
expect(strpos($html, 'Public program') !== false && strpos($html, 'Blue booking') === false,
    'Room filters on combined calendars must not remove public events');
$staff = false;
$html = calsys_render_calendar('Combined', $room_entries, $month, 'combined');
expect(strpos($html, 'name="calsys_room[]"') === false && strpos($html, 'Blue booking') !== false,
    'Guests must not receive staff room filters or have entries hidden by a staff filter query');
$staff = true;
$_GET = array();

$wpdb = new class extends CalendarTestDatabase {
    public $program_query = '';
    public function get_results($sql) {
        if (strpos($sql, 'SELECT id, name, color, color_mode FROM wp_calsys_rooms') !== false) {
            return parent::get_results($sql);
        }
        $this->program_query = $sql;
        return array((object) array(
            'id' => 17, 'public_program_title' => 'Community group', 'public_program_description' => 'Open to all',
            'booking_date' => '2026-11-12', 'starts_at' => '09:30:00', 'ends_at' => '11:30:00',
            'event_starts_at' => '2026-11-12 10:00:00', 'event_ends_at' => '2026-11-12 11:00:00', 'recurrence_group' => '',
        ));
    }
};
$event_categories = array('adult' => 'Adult');
$_GET = array();
$programs = calsys_public_room_programs(new DateTimeImmutable('2026-11-01'), new DateTimeImmutable('2026-12-01'));
expect(count($programs) === 1 && $programs[0]->id === -17 && $programs[0]->title === 'Community group', 'A booking must provide its public program details');
expect($programs[0]->starts_at === '2026-11-12 10:00:00' && $programs[0]->ends_at === '2026-11-12 11:00:00',
    'Public programs must show event times rather than the buffered room reservation');
expect(strpos($wpdb->program_query, "b.status = 'approved'") !== false, 'Only approved bookings may publish programs');
$_GET = array('calsys_series' => 'yes');
expect(calsys_public_room_programs(new DateTimeImmutable('2026-11-01'), new DateTimeImmutable('2026-12-01')) === array(), 'Non-library programs must not match named event series');
$staff = true;
$buffered = (object) array('calendar_type' => 'room', 'room_buffer_minutes' => 30,
    'starts_at' => '2027-01-10 11:30:00', 'ends_at' => '2027-01-10 13:30:00');
expect(calsys_calendar_buffer_label($buffered, 'rooms') === 'Event: 12:00 PM - 1:00 PM', 'Legacy same-day room bookings must recover original event times');
expect(calsys_calendar_buffer_label($buffered, 'combined') === '', 'Combined calendars must not show the setup and cleanup tag');
$room_with_buffer = clone $pending;
$room_with_buffer->room_buffer_minutes = 60;
$room_with_buffer->starts_at = '2026-11-11 09:00:00';
$room_with_buffer->ends_at = '2026-11-11 12:00:00';
$buffer_date = new DateTimeImmutable('2026-11-11', wp_timezone());
$html = calsys_render_calendar('Rooms', array($room_with_buffer), $month, 'combined', 'day', $buffer_date, true, 'rooms');
expect((bool) preg_match('/calsys-calendar-entry-time">9:00 AM - 12:00 PM<\/span>\s*<span class="calsys-calendar-buffer-tag">Event: 10:00 AM - 11:00 AM<\/span>/', $html),
    'Room calendars must show the original event time directly below the reservation time');
$html = calsys_render_calendar('Combined', array($room_with_buffer), $month, 'combined', 'day', $buffer_date, true, 'combined');
expect(strpos($html, 'calsys-calendar-buffer-tag') === false, 'The combined calendar must hide the tag');
$public_room = clone $room_with_buffer;
$public_room->shown_start = '2026-11-11 10:00:00';
$public_room->shown_end = '2026-11-11 11:00:00';
$html = calsys_render_calendar('Combined', array($public_room), $month, 'combined', 'day', $buffer_date, true, 'combined');
expect(strpos($html, 'calsys-calendar-entry-time">10:00 AM - 11:00 AM<') !== false && strpos($html, '9:00 AM') === false,
    'Public calendars must not include setup and cleanup in room booking times');
$start = new DateTimeImmutable('2027-01-10 12:00:00', wp_timezone());
$end = new DateTimeImmutable('2027-01-10 13:00:00', wp_timezone());
$buffered_event = (object) array('calendar_type' => 'event', 'room_id' => 1, 'room_buffer_minutes' => 60,
    'starts_at' => '2027-01-10 12:00:00', 'ends_at' => '2027-01-10 13:00:00');
expect(calsys_calendar_buffer_label($buffered_event, 'events') === '', 'Event calendars must not show the setup and cleanup tag');
list($display_start, $display_end) = calsys_calendar_display_times($buffered_event, $start, $end);
expect($display_start === $start && $display_end === $end, 'Logged-in staff must see the original event times, even when a room buffer is set');
$buffered_event->calendar_type = 'staff';
expect(calsys_calendar_buffer_label($buffered_event, 'staff') === 'Event: 12:00 PM - 1:00 PM', 'Staff copies must show their original event times without subtracting the buffer');
$staff_copy = clone $room_with_buffer;
$staff_copy->calendar_type = 'staff';
$staff_copy->starts_at = '2026-11-11 10:00:00';
$staff_copy->ends_at = '2026-11-11 11:00:00';
$html = calsys_render_calendar('Staff', array($staff_copy), $month, 'staff', 'day', $buffer_date);
expect((bool) preg_match('/calsys-calendar-entry-time">9:00 AM - 12:00 PM<\/span>\s*<span class="calsys-calendar-buffer-tag">Event: 10:00 AM - 11:00 AM<\/span>/', $html),
    'Staff entry buttons must show original event times directly below reserved times');
$overnight_room = clone $room_with_buffer;
$overnight_room->starts_at = '2026-11-10 23:30:00';
$overnight_room->ends_at = '2026-11-10 23:59:59';
$overnight_room->event_starts_at = '2026-11-11 00:30:00';
$overnight_room->event_ends_at = '2026-11-11 01:30:00';
expect(calsys_calendar_buffer_label($overnight_room, 'rooms') === 'Event: 12:30 AM - 1:30 AM',
    'Split overnight room bookings must use saved event times rather than clipped segment times');
$overnight_room->event_starts_at = null;
$overnight_room->event_ends_at = null;
expect(calsys_calendar_buffer_label($overnight_room, 'rooms') === '',
    'Legacy split room bookings must not invent original event times');
$staff_copy->starts_at = '2026-11-11 23:30:00';
$staff_copy->ends_at = '2026-11-12 01:00:00';
$html = calsys_render_calendar('Staff', array($staff_copy), $month, 'staff');
expect((bool) preg_match('/calsys-calendar-entry-time">[^<]+<\/span>\s*<span class="calsys-calendar-buffer-tag">Event: Nov 11, 11:30 PM - Nov 12, 1:00 AM<\/span>/', $html),
    'Multi-day staff bars must show dated original event times immediately below the reserved time');
$staff_copy->starts_at = '2026-10-30 10:00:00';
$staff_copy->ends_at = '2026-11-02 11:00:00';
$staff_copy->room_buffer_minutes = 0;
$html = calsys_render_calendar('Staff', array($staff_copy), $month, 'staff');
expect(strpos($html, 'datetime="2026-10-31"') === false && strpos($html, 'datetime="2026-11-01"') !== false &&
    strpos($html, 'data-calsys-staff-details') !== false,
    'Staff spans crossing a month boundary must start inside the displayed month');
list($display_start, $display_end) = calsys_calendar_display_times($buffered_event, $start, $end);
expect($display_start->format('H:i') === '11:00' && $display_end->format('H:i') === '14:00', 'Staff copies must display their buffer snapshot');
expect(calsys_calendar_display_times($buffered, $start, $end) === array($start, $end), 'Room bookings already include their buffer and must not expand again');
$buffered_event->calendar_type = 'event';
list($display_start, $display_end) = calsys_calendar_display_times($buffered_event, $start->setTime(0, 30), $start->setTime(1, 30));
expect($display_start->format('Y-m-d H:i') === '2027-01-10 00:30' && $display_end->format('Y-m-d H:i') === '2027-01-10 01:30',
    'Event buffers must not move event calendar entries into adjacent days');
$buffered_staff = clone $buffered_event;
$buffered_staff->calendar_type = 'staff';
list($display_start, $display_end) = calsys_calendar_display_times($buffered_staff, $start->setTime(0, 30), $start->setTime(1, 30));
expect($display_start->format('Y-m-d H:i') === '2027-01-09 23:30', 'Buffered staff copies must still extend into the preceding day');
$staff = false;
expect(calsys_calendar_buffer_label($buffered, 'rooms') === '', 'Setup and cleanup details must not be public');
expect(calsys_calendar_display_times($buffered_event, $start, $end) === array($start, $end), 'Visitors must see the original event times');
echo "Calendar views passed.\n";
