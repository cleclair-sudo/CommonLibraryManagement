<?php
// Run with: php tests/newsletter.php (requires DOM, mbstring, GD, and Composer dependencies).
define('ABSPATH', __DIR__ . '/');
define('CALSYS_PLUGIN_FILE', dirname(__DIR__) . '/community-calendar-study-rooms.php');
function add_action() {}
function __($value) { return $value; }
function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8', false); }
function esc_html__($value) { return esc_html($value); }
function esc_html_e($value) { echo esc_html($value); }
function wp_unslash($value) { return $value; }
function wp_timezone() { return new DateTimeZone('America/New_York'); }
function wp_date($format, $time, $timezone) { return (new DateTimeImmutable('@' . $time))->setTimezone($timezone)->format($format); }
function get_option($key) { return $key === 'date_format' ? 'Y-m-d' : 'H:i'; }
function get_bloginfo($key) { return 'Library & Friends'; }
function calsys_table($name) { return 'wp_calsys_' . $name; }
function wp_strip_all_tags($value) { return strip_tags($value); }
function is_wp_error($value) { return $value instanceof WP_Error; }
function calsys_require_staff() { if (empty($GLOBALS['staff'])) { wp_die('Forbidden'); } }
function check_admin_referer($action) { if (empty($GLOBALS['nonce'])) { wp_die('Invalid nonce'); } }
function wp_die($message) { throw new RuntimeException($message); }
class WP_Error {
    private $code;
    private $message;
    public function __construct($code, $message) { $this->code = $code; $this->message = $message; }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
}
class NewsletterDatabase {
    public $last_error = '';
    public $args = array();
    public $sql = '';
    public $rows = array();
    public function prepare($sql, ...$args) { $this->sql = $sql; $this->args = $args; return $sql; }
    public function get_results($sql) {
        if ($this->last_error) { return false; }
        return array_values(array_filter($this->rows, function ($row) {
            return $row->status === 'published' && $row->starts_at < $this->args[0] && $row->ends_at > $this->args[1];
        }));
    }
}
function expect($condition, $message) { if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); } }
require __DIR__ . '/../includes/newsletter.php';

foreach (array('', '2026-13', '2026-2', '0000-01', '9999-12', array('2026-02')) as $invalid) {
    expect(calsys_newsletter_month($invalid) === false, 'Invalid months must be rejected');
}
list($start, $end) = calsys_newsletter_month('2026-02');
expect($start->format('Y-m-d H:i:s') === '2026-02-01 00:00:00' && $end->format('Y-m-d H:i:s') === '2026-03-01 00:00:00', 'Month boundaries must use local dates');
$wpdb = new NewsletterDatabase();
$wpdb->rows = array(
    (object) array('id' => 1, 'title' => "Story & craft - Caf\xc3\xa9", 'description' => '<p>First line</p><p>Second <strong>line</strong> &amp; more</p>', 'starts_at' => '2026-02-01 10:00:00', 'ends_at' => '2026-02-01 11:00:00', 'image_id' => 2, 'status' => 'published'),
    (object) array('id' => 2, 'title' => 'Overnight', 'description' => 'Across the boundary', 'starts_at' => '2026-01-31 23:00:00', 'ends_at' => '2026-02-01 01:00:00', 'image_id' => 0, 'status' => 'published'),
    (object) array('id' => 3, 'title' => 'Draft', 'description' => '', 'starts_at' => '2026-02-02 10:00:00', 'ends_at' => '2026-02-02 11:00:00', 'image_id' => 0, 'status' => 'draft'),
    (object) array('id' => 4, 'title' => 'Next month', 'description' => '', 'starts_at' => '2026-03-01 00:00:00', 'ends_at' => '2026-03-01 01:00:00', 'image_id' => 0, 'status' => 'published'),
);
$events = calsys_newsletter_events($start, $end);
expect(count($events) === 2 && strpos($wpdb->sql, "status = 'published'") !== false && strpos($wpdb->sql, 'ORDER BY starts_at ASC, id ASC') !== false, 'Query must select published overlapping events in chronological order');
expect($wpdb->args === array('2026-03-01 00:00:00', '2026-02-01 00:00:00'), 'Query must use exclusive month boundaries');
$html = calsys_newsletter_html($start, $events);
expect(strpos($html, 'Library &amp; Friends') !== false && strpos($html, 'Story &amp; craft') !== false, 'Site and event names must be escaped');
expect(strpos($html, '2026-02-01 10:00 AM - 2026-02-01 11:00 AM') !== false && strpos($html, '2026-01-31 11:00 PM') !== false && strpos($html, 'First line Second line &amp; more') !== false, 'The newsletter must include 12-hour event times and plain-text descriptions');
expect(strpos($html, '<img') === false, 'The newsletter must not include images');
expect(strpos($html, 'Draft') === false && strpos($html, 'Next month') === false, 'Draft and out-of-month events must be excluded');
$dom = new DOMDocument();
@$dom->loadHTML($html);
$xpath = new DOMXPath($dom);
$cells = $xpath->query('//table[@class="events"]/tbody/tr/td');
expect($cells->length === 2 && strpos($cells->item(0)->textContent, 'Story & craft') !== false &&
    strpos($cells->item(1)->textContent, 'Overnight') !== false, 'Events must appear in two columns in order');
$excerpt_event = clone $events[0];
$excerpt_event->description = '<p>First sentence. Second sentence!</p><p>Third sentence.</p>';
$excerpt_html = calsys_newsletter_html($start, array($excerpt_event, $events[1], $excerpt_event));
expect(strpos($excerpt_html, 'First sentence. Second sentence!') !== false &&
    strpos($excerpt_html, 'Third sentence.') === false, 'Descriptions must include only the first two sentences');
@$dom->loadHTML($excerpt_html);
$xpath = new DOMXPath($dom);
expect($xpath->query('//table[@class="events"]/tbody/tr')->length === 2 &&
    $xpath->query('//table[@class="events"]/tbody/tr[2]/td')->length === 2, 'An odd event count must leave an empty second column');
$excerpt_event->description = str_repeat('Long description ', 30);
$excerpt_html = calsys_newsletter_html($start, array($excerpt_event));
expect(strpos($excerpt_html, '...') !== false, 'Long sentences must be shortened');

$pdf = calsys_newsletter_pdf($start, $end);
expect(is_string($pdf) && strpos($pdf, '%PDF-') === 0, 'The export must generate an actual PDF');
$original_rows = $wpdb->rows;
$wpdb->rows = array();
$empty_pdf = calsys_newsletter_pdf($start, $end);
expect(is_string($empty_pdf) && strpos($empty_pdf, '%PDF-') === 0, 'A month without events must still produce a PDF');
expect(strpos(calsys_newsletter_html($start, array()), 'No published events for this month.') !== false, 'An empty month must be explained');
$many = clone $original_rows[0];
$many->image_id = 0;
$many->description = 'STARTMARKER ' . str_repeat('Newsletter event description. ', 100) . ' ENDMARKER';
for ($i = 0; $i < 25; $i++) { $wpdb->rows[] = clone $many; }
$many_pdf = calsys_newsletter_pdf($start, $end);
expect(is_string($many_pdf) && preg_match_all('/\/Type\s*\/Page\b/', $many_pdf) > 1, 'Long newsletters must span multiple pages');
$wpdb->rows = $original_rows;
$invalid_event = clone $original_rows[0];
$invalid_event->starts_at = '2026-02-01 invalid';
$invalid_event->image_id = 0;
$wpdb->rows = array($invalid_event);
expect(is_wp_error(calsys_newsletter_pdf($start, $end)), 'Newsletter HTML errors must still produce a reported PDF error');
$wpdb->last_error = 'simulated database failure';
expect(is_wp_error(calsys_newsletter_events($start, $end)), 'Database failures must produce an error');

$staff = false;
$nonce = true;
$_POST = array('month' => '2026-02');
try { calsys_export_newsletter(); expect(false, 'Non-staff must be rejected'); } catch (RuntimeException $error) { expect($error->getMessage() === 'Forbidden', 'Non-staff must be rejected before export'); }
$staff = true;
$nonce = false;
try { calsys_export_newsletter(); expect(false, 'Invalid nonce must be rejected'); } catch (RuntimeException $error) { expect($error->getMessage() === 'Invalid nonce', 'Invalid nonce must be rejected'); }
$nonce = true;
$_POST = array('month' => array('2026-02'));
try { calsys_export_newsletter(); expect(false, 'Invalid month must be rejected'); } catch (RuntimeException $error) { expect($error->getMessage() === 'Choose a valid newsletter month.', 'Invalid month must be rejected'); }
$staff = false;
$_GET = array('month' => array('2026-02'));
try { calsys_public_newsletter(); expect(false, 'Invalid public month must be rejected'); } catch (RuntimeException $error) {
    expect($error->getMessage() === 'Choose a valid newsletter month.', 'Public newsletter month validation must not require staff access');
}
$nonce = false;
$_GET = array('month' => '2026-02');
try { calsys_public_newsletter(); expect(false, 'Public nonce must be checked before rendering'); } catch (RuntimeException $error) {
    expect($error->getMessage() === 'Invalid nonce', 'Visitors must use the newsletter link provided by the calendar');
}
echo "Newsletter PDF passed.\n";
