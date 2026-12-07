<?php
// Run with: php tests/desk-schedule.php (requires DOM, mbstring, GD, and bundled Composer dependencies).
define('ABSPATH', __DIR__ . '/');
define('CALSYS_PLUGIN_FILE', dirname(__DIR__) . '/community-calendar-study-rooms.php');
function add_action() {}
function __($value) { return $value; }
function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_attr($value) { return esc_html($value); }
function esc_html_e($value) { echo esc_html($value); }
function wp_timezone() { return new DateTimeZone('America/New_York'); }
function wp_date($format, $timestamp, $timezone) { return (new DateTimeImmutable('@' . $timestamp))->setTimezone($timezone)->format($format); }
function wp_unslash($value) { return $value; }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function sanitize_textarea_field($value) { return trim(strip_tags($value)); }
function calsys_validate_staff_initials($value) { return is_string($value) && $value !== '' ? trim($value) : false; }
function wp_generate_uuid4() { static $version = 0; return sprintf('00000000-0000-4000-8000-%012d', ++$version); }
function is_wp_error($value) { return $value instanceof WP_Error; }
function maybe_serialize($value) { return serialize($value); }
function wp_cache_delete() {}
function get_option($key, $default = false) { return $GLOBALS['options'][$key] ?? $default; }
function calsys_get_settings() { return array('booking_rules' => $GLOBALS['rules']); }
function get_bloginfo($key) { return 'Library & Friends'; }
function calsys_require_staff() { if (!$GLOBALS['staff_allowed']) { wp_die('Forbidden'); } }
function check_admin_referer($action) { if (!$GLOBALS['nonce_allowed']) { wp_die('Invalid nonce'); } }
function wp_die($message) { throw new RuntimeException($message); }
function expect($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}
class WP_Error {
    private $code;
    private $message;
    public function __construct($code, $message) { $this->code = $code; $this->message = $message; }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
}
class DeskDatabase {
    public $options = 'wp_options';
    public $last_error = '';
    public $args;
    public function prepare($sql, ...$args) { $this->args = $args; return $sql; }
    public function query($sql) {
        list($next, $key, $old) = $this->args;
        if (serialize($GLOBALS['options'][$key]) !== $old) { return 0; }
        $GLOBALS['options'][$key] = unserialize($next);
        return 1;
    }
}
require __DIR__ . '/../includes/room-hours.php';
require __DIR__ . '/../includes/newsletter.php';
require __DIR__ . '/../includes/desk-schedule.php';
require __DIR__ . '/../includes/desk-schedule-pdf.php';

$options = array();
$setup = calsys_desk_validate_setup(array("Children's Room", 'Adult Room', 'Circulation Desk'), array('jh', 'CL', 'KLC'));
$weekly = array_fill(0, 7, array('mode' => 'open', 'open' => '09:30', 'close' => '20:00'));
$weekly[0] = array('mode' => 'closed', 'open' => '', 'close' => '');
$weekly[1]['open'] = '09:45';
$weekly[6]['close'] = '16:00';
$rules = array('weekly_hours' => $weekly, 'holiday_hours' => array(
    array('date' => '2025-12-04', 'annual' => 1, 'mode' => 'closed', 'open' => '', 'close' => ''),
    array('date' => '2026-12-04', 'annual' => 0, 'mode' => 'open', 'open' => '11:00', 'close' => '14:15'),
));
$schedule = calsys_desk_new_week('2026-11-30', $setup, $rules);
expect(!is_wp_error($schedule) && count($schedule['days']) === 7, 'The builder must create seven local dates');
expect($schedule['days']['2026-12-04']['open'] === '11:00' && $schedule['days']['2026-12-04']['close'] === '14:15', 'The builder must use exact-date hours ahead of annual exceptions');
$grid = calsys_desk_grid($schedule['days']);
expect($grid['09:30']['end'] === '09:45' && !in_array('2026-11-30', $grid['09:30']['dates'], true), 'The grid must not create assignments before an off-grid opening time');
expect(in_array('2026-11-30', $grid['09:45']['dates'], true) && $grid['14:00']['end'] === '14:15', 'Partial blocks must end at actual opening-hour boundaries');
expect(!in_array('2026-12-04', $grid['14:15']['dates'], true), 'The grid must not schedule after a special closing time');
$unrestricted = $rules;
$unrestricted['weekly_hours'][2]['mode'] = 'unrestricted';
expect(is_wp_error(calsys_desk_new_week('2026-11-30', $setup, $unrestricted)), 'Days without finite opening hours must report an actionable error');
expect(is_wp_error(calsys_desk_new_week('2026-02-29', $setup, $rules)), 'Invalid week dates must be rejected');

$key = '0|2026-11-30|09:45';
$entries = array($key => array('staff' => array('JH', 'CL'), 'note' => 'Staff meeting'));
$clean = calsys_desk_validate_entries($entries, $schedule);
expect($clean === $entries, 'Multiple roster initials and a short note must survive validation');
expect(is_wp_error(calsys_desk_validate_entries(array('0|2026-12-06|10:00' => $entries[$key]), $schedule)), 'Closed-day assignments must be rejected');
$bad = $entries;
$bad[$key]['staff'][] = 'UNKNOWN';
expect(is_wp_error(calsys_desk_validate_entries($bad, $schedule)), 'Initials outside the saved roster must be rejected');
$bad = $entries;
$bad[$key]['staff'][] = 'JH';
expect(is_wp_error(calsys_desk_validate_entries($bad, $schedule)), 'Duplicate staff assignments must be rejected');
expect(is_wp_error(calsys_desk_validate_setup($setup['desks'], array('JH', 'jh'))), 'Roster duplicates must be rejected after normalization');

$option_key = 'calsys_desk_week_' . $schedule['week'];
$options[$option_key] = $schedule;
$loaded = calsys_desk_load_week($schedule['week']);
expect($loaded === $schedule, 'Older weeks without programs must load without changing their serialized revision');
$programs = calsys_desk_validate_programs("Monday: Story time at 10 AM\nTuesday: Crafts & games");
expect($programs === "Monday: Story time at 10 AM\nTuesday: Crafts & games", 'Programs must preserve separate lines');
expect(calsys_desk_validate_programs('<b>Story time</b>') === 'Story time' && calsys_desk_validate_programs('') === '', 'Programs must be plain text and may be cleared');
expect(is_wp_error(calsys_desk_validate_programs(array())) && is_wp_error(calsys_desk_validate_programs(str_repeat('x', 2001))), 'Invalid or oversized program text must be rejected');
$rules['weekly_hours'][1]['open'] = '12:00';
$wpdb = new DeskDatabase();
$next = calsys_desk_commit($loaded, $clean, $loaded['version'], array('programs' => $programs));
expect(!is_wp_error($next) && $options[$option_key]['entries'] === $clean, 'Valid assignments must persist');
$stale = calsys_desk_commit($loaded, array(), $loaded['version']);
expect(is_wp_error($stale) && $stale->get_error_code() === 'desk_conflict' && $options[$option_key]['entries'] === $clean, 'An interleaved save must not overwrite newer work');

$synced = calsys_desk_sync_week($next, $rules);
expect(!is_wp_error($synced) && $options[$option_key]['days']['2026-11-30']['open'] === '12:00', 'Opening an existing week must persist current opening hours');
expect(!$synced['entries'] && count($synced['outside_hours']) === 1 && $synced['outside_hours'][0]['staff'] === $clean[$key]['staff'], 'Assignments outside changed hours must be retained, not deleted');
$reloaded = calsys_desk_load_week($schedule['week']);
expect(!is_wp_error($reloaded) && $reloaded === $synced, 'Retained assignments must survive a save and reload');
expect($reloaded['programs'] === $programs, 'Programs must persist through saving, reloading, and opening-hours changes');
expect(calsys_desk_sync_week($reloaded, $rules) === $reloaded, 'Unchanged hours must not rewrite a saved week');
expect(strpos(calsys_desk_pdf_html($synced, 7.5), 'Retained assignments outside opening hours') !== false, 'The PDF must disclose assignments omitted due to changed hours');
$rules['weekly_hours'][1]['open'] = '09:45';
$restored = calsys_desk_sync_week($reloaded, $rules);
expect(!is_wp_error($restored) && !$restored['outside_hours'] && $restored['entries'][$key] === $clean[$key], 'Expanding hours must restore retained initials and notes');
$earlier_rules = $rules;
$earlier_rules['weekly_hours'][1]['open'] = '09:30';
$earlier = calsys_desk_rebase_hours($next, $earlier_rules);
expect(!isset($earlier['entries']['0|2026-11-30|09:30']) && $earlier['entries'][$key] === $clean[$key], 'Newly opened time must stay blank rather than stretching existing assignments');

$partial_rules = $rules;
$partial_rules['weekly_hours'][1]['open'] = '09:50';
$partial = calsys_desk_rebase_hours($next, $partial_rules);
expect($partial['entries']['0|2026-11-30|09:50'] === $clean[$key] && $partial['outside_hours'][0]['start'] === '09:45' && $partial['outside_hours'][0]['end'] === '09:50', 'A partial opening-time change must preserve both the active and retained portions');
$expanded = calsys_desk_rebase_hours($partial, $rules);
expect(!$expanded['outside_hours'] && $expanded['entries'][$key] === $clean[$key] && $expanded['entries']['0|2026-11-30|09:50'] === $clean[$key], 'Reopening a partial block must restore its exact original coverage');

$adjacent = $schedule;
$adjacent['entries'] = array(
    '0|2026-12-01|09:30' => array('staff' => array('JH'), 'note' => ''),
    '0|2026-12-01|09:45' => array('staff' => array('CL'), 'note' => ''),
);
$collapse_rules = $rules;
$collapse_rules['weekly_hours'][1]['open'] = '09:30';
$rebased = calsys_desk_rebase_hours($adjacent, $collapse_rules);
$rebased_grid = calsys_desk_grid($rebased['days'], $rebased['breaks']);
expect($rebased_grid['09:30']['end'] === '09:45' && $rebased['entries'] === $adjacent['entries'], 'Changing another day must not merge distinct assignments into one block');
$closed_rules = $rules;
$closed_rules['weekly_hours'][1] = array('mode' => 'closed', 'open' => '', 'close' => '');
$closed = calsys_desk_rebase_hours($next, $closed_rules);
expect(!$closed['entries'] && $closed['outside_hours'][0]['end'] === '10:00', 'A newly closed day must retain every assigned interval');

$html = calsys_desk_pdf_html($next, 7.5);
expect(strpos($html, 'Programs this week') > strpos($html, 'class="layout"') && strpos($html, "Monday: Story time at 10 AM<br />\nTuesday: Crafts &amp; games") !== false, 'Programs must print beneath the PDF grid with escaped text and line breaks');
expect(strpos(calsys_desk_pdf_html($schedule, 7.5), 'class="programs"') === false, 'An empty programs field must not add a PDF section');
foreach ($setup['desks'] as $name) {
    expect(strpos($html, esc_html($name)) !== false, 'The PDF must include each desk');
}
expect(strpos($html, 'JH CL') !== false && strpos($html, 'Staff meeting') !== false, 'PDF content must retain assignments and notes');
$pdf = calsys_desk_pdf($next);
expect(is_string($pdf) && strpos($pdf, '%PDF-') === 0 && preg_match_all('/\/Type\s*\/Page\b/', $pdf) === 1, 'The weekly export must be an actual single-page PDF');
expect(preg_match('/\/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+792(?:\.0+)?\s+612(?:\.0+)?\s*\]/', $pdf) === 1, 'The PDF must use landscape letter dimensions');
$oversize = calsys_render_pdf('<html><body><table><tr><td style="height:1000pt">Do not truncate this table</td></tr></table></body></html>', 'landscape', true);
expect(is_wp_error($oversize) && $oversize->get_error_code() === 'pdf_pages', 'A table that runs off the page must not produce a clipped successful export');

$staff_allowed = false;
$nonce_allowed = true;
try { calsys_desk_save_week(); expect(false, 'Public schedule save accepted'); } catch (RuntimeException $error) { expect($error->getMessage() === 'Forbidden', 'Staff access must be checked before saving'); }
$staff_allowed = true;
$nonce_allowed = false;
try { calsys_desk_save_week(); expect(false, 'Missing nonce accepted'); } catch (RuntimeException $error) { expect($error->getMessage() === 'Invalid nonce', 'Save actions must check the nonce'); }
$nonce_allowed = true;
$rules['weekly_hours'][1]['open'] = '12:00';
$before = $options[$option_key];
$_POST = array('week' => $schedule['week'], 'version' => $before['version'], 'entries' => json_encode($clean), 'intent' => 'pdf');
try {
    calsys_desk_save_week();
    expect(false, 'Export accepted a stale opening-hours grid');
} catch (RuntimeException $error) {
    expect(strpos($error->getMessage(), 'Opening hours changed') !== false && $options[$option_key] === $before, 'Changed hours must reject a stale save or PDF export without overwriting assignments');
}
echo "Desk schedule passed.\n";
