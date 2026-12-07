<?php
// Run with: php tests/alert-banner.php
define('ABSPATH', __DIR__ . '/');
define('CALSYS_PLUGIN_FILE', __FILE__);
function add_action() {}
function is_admin() { return false; }
function __($value) { return $value; }
function esc_attr__($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_attr($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_html($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_html_e($value) { echo esc_html($value); }
function esc_url($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function checked($value) { if ($value) { echo 'checked="checked"'; } }
function selected($value, $current) { if ($value == $current) { echo 'selected="selected"'; } }
function get_option($name, $default = false) { return $GLOBALS['alert_option'] ?? $default; }
function absint($value) { return abs((int) $value); }
function wp_timezone() { return new DateTimeZone('America/New_York'); }
function sanitize_hex_color($value) {
    return preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $value) ? $value : null;
}
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function esc_url_raw($value) {
    return preg_match('/^https?:\/\//i', $value) ? trim($value) : '';
}
class WP_Error {
    private $message;
    public function __construct($code, $message) { $this->message = $message; }
    public function get_error_message() { return $this->message; }
}
function expect($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}
require __DIR__ . '/../includes/alert-banner.php';

$alert_option = array();
expect(calsys_alert_markup() === '', 'No saved alert must render nothing');

$alert_option = array('enabled' => 1, 'message' => '   ');
expect(calsys_alert_markup() === '', 'A blank message must render nothing');

$alert_option = array('enabled' => 0, 'message' => 'Closed for snow');
expect(calsys_alert_markup() === '', 'A disabled alert must render nothing');

$alert_option = array('enabled' => 1, 'message' => 'Closed for snow', 'presets' => array('#aa1111', '#1d5f8a', '#2e7d32', '#f9a825', '#c62828'), 'active' => 0);
$markup = calsys_alert_markup();
expect(strpos($markup, 'Closed for snow') !== false, 'The message must appear in the banner');
expect(strpos($markup, 'background-color:#aa1111') !== false, 'The active preset color must be applied');
expect(strpos($markup, 'calsys-alert-sticky') === false, 'Non-sticky alerts must not get the sticky class');
expect(strpos($markup, '<a ') === false, 'An alert without a link must not render an anchor');

$alert_option['active'] = 3;
expect(strpos(calsys_alert_markup(), 'background-color:#f9a825') !== false, 'Switching the active preset must change the banner color');

$markup = calsys_alert_markup();
expect(strpos($markup, 'font-size:15px') !== false, 'The default text size must be 15px');
expect(strpos($markup, 'text-align:center') !== false, 'The default alignment must be centered');
expect(strpos($markup, 'font-family:') === false, 'The theme default font must not force a font-family');

$alert_option['size'] = 24;
$alert_option['align'] = 'left';
$alert_option['font'] = 'serif';
$alert_option['bold'] = 1;
$alert_option['italic'] = 1;
$markup = calsys_alert_markup();
expect(strpos($markup, 'font-size:24px') !== false, 'A custom text size must be applied');
expect(strpos($markup, 'text-align:left') !== false, 'A custom alignment must be applied');
expect(strpos($markup, "font-family:Georgia, 'Times New Roman', serif") !== false, 'The chosen font stack must be applied');
expect(strpos($markup, 'font-weight:700') !== false, 'Bold must be applied');
expect(strpos($markup, 'font-style:italic') !== false, 'Italic must be applied');
expect(strpos($markup, 'font-family:Georgia, "') === false, 'Font stacks must not contain double quotes that break the style attribute');

$alert_option['size'] = 500;
$alert_option['align'] = 'sideways';
$alert_option['font'] = 'comic-sans';
$markup = calsys_alert_markup();
expect(strpos($markup, 'font-size:48px') !== false, 'Oversized text must be capped');
expect(strpos($markup, 'text-align:center') !== false, 'Unknown alignments must fall back to center');
expect(strpos($markup, 'font-family:') === false, 'Unknown fonts must fall back to the theme default');

$alert_option = array('enabled' => 1, 'message' => 'Legacy', 'color' => '#aa1111');
expect(strpos(calsys_alert_markup(), 'background-color:#aa1111') !== false, 'A legacy single color must carry over as the first preset');

$alert_option = array('enabled' => 1, 'message' => 'Bad data', 'presets' => array('#111111'), 'active' => 99);
$markup = calsys_alert_markup();
expect(strpos($markup, 'background-color:#') !== false, 'Broken preset data must fall back to the defaults');

$alert_option['sticky'] = 1;
$alert_option['link'] = 'https://example.org/storm.pdf';
$alert_option['new_tab'] = 1;
$markup = calsys_alert_markup();
expect(strpos($markup, 'calsys-alert-sticky') !== false, 'Sticky alerts must get the sticky class');
expect(strpos($markup, 'href="https://example.org/storm.pdf"') !== false, 'The link must wrap the message');
expect(strpos($markup, 'target="_blank" rel="noopener"') !== false, 'New-tab links must open safely in a new tab');

$alert_option = array('enabled' => 1, 'message' => 'Book <sale> & more');
$markup = calsys_alert_markup();
expect(strpos($markup, '<sale>') === false, 'Message HTML must be escaped');
expect(strpos($markup, 'Book &lt;sale&gt; &amp; more') !== false, 'The escaped message must still read correctly');

expect(calsys_alert_text_color('#ffffff') === '#1e1e1e', 'Light backgrounds must use dark text');
expect(calsys_alert_text_color('#fff200') === '#1e1e1e', 'Yellow backgrounds must use dark text');
expect(calsys_alert_text_color('#175c66') === '#ffffff', 'Dark backgrounds must use white text');
expect(calsys_alert_text_color('nonsense') === '#ffffff', 'Bad color values must fall back safely');

$palette = array('#123456', '#234567', '#345678', '#456789', '#567890');
$alert_option = array(
    'enabled' => 1, 'message' => 'Existing notice', 'presets' => $palette,
    'active' => 4, 'size' => 21, 'font' => 'mono', 'bold' => 1, 'italic' => 1,
    'align' => 'right', 'sticky' => 1, 'link' => 'https://example.org/hours', 'new_tab' => 1,
);
$settings = calsys_alert_settings();
expect(array_slice($settings['presets'], 0, 5) === $palette, 'Upgrading must preserve all five customized colors');
expect(count($settings['presets']) === 6, 'The migrated palette must include a sixth usable preset');
expect($settings['banners'][0] === calsys_alert_normalize_banner($alert_option), 'The existing banner must retain all of its settings');
expect(count($settings['banners']) === 1, 'Upgrading must retain the existing banner without creating unused slots');
expect($settings['banners'][0]['name'] === '', 'Existing banners must start with an empty internal name');
ob_start();
calsys_alert_banner_panel($settings, 0);
$panel = ob_get_clean();
expect(strpos($panel, '>Banner 1</summary>') !== false, 'Unnamed banners must retain their numbered labels');

$alert_option = array(
    'sticky' => 1,
    'presets' => array_merge($palette, array('#678901')),
    'banners' => array(
        array('enabled' => 1, 'message' => 'First notice', 'active' => 0, 'bold' => 1),
        array('enabled' => 1, 'message' => 'Second <notice>', 'active' => 2, 'link' => 'https://example.org/notice', 'new_tab' => 1),
        array('enabled' => 1, 'message' => 'Third notice', 'active' => 5, 'size' => 22, 'align' => 'left'),
    ),
);
$markup = calsys_alert_markup();
preg_match_all('/<div class="calsys-alert" style="([^"]*)">(.*?)<\/div>/s', $markup, $rows, PREG_SET_ORDER);
expect(count($rows) === 3, 'All three enabled banners must render as separate rows');
expect(substr_count($markup, 'id="calsys-alert"') === 1 && substr_count($markup, 'calsys-alert-sticky') === 1, 'Only the outer stack may have the public ID and sticky class');
expect(strpos($rows[0][1], '#123456') !== false && strpos($rows[0][1], 'font-weight:700') !== false && $rows[0][2] === 'First notice', 'The first row must keep its own color, styling, message and position');
expect(strpos($rows[1][1], '#345678') !== false && strpos($rows[1][1], 'font-weight:700') === false, 'The second row must use its own color without inheriting the first row styling');
expect(strpos($rows[1][2], 'href="https://example.org/notice" target="_blank" rel="noopener"') !== false && strpos($rows[1][2], 'Second &lt;notice&gt;') !== false, 'The second banner must retain a safe independent link and escaped message');
expect(strpos($rows[2][1], '#678901') !== false && strpos($rows[2][1], 'font-size:22px;text-align:left') !== false && $rows[2][2] === 'Third notice', 'The third row must support the sixth preset and independent styling');

$post = array('alert_sticky' => '1', 'alert_presets' => $alert_option['presets'], 'alert_banners' => array(), 'alert_count' => '3', 'alert_complete' => '1');
foreach (calsys_alert_settings()['banners'] as $i => $banner) {
    $post['alert_banners'][$i] = array_map('strval', calsys_alert_normalize_banner($banner));
    foreach (array('enabled', 'bold', 'italic', 'new_tab') as $field) {
        if ($post['alert_banners'][$i][$field] === '0') {
            unset($post['alert_banners'][$i][$field]);
        }
    }
}
$post['alert_banners'][1]['message'] = 'Second notice';
$post['alert_banners'][1]['name'] = 'Summer & reading';
$parsed = calsys_alert_parse_settings($post);
$expected = calsys_alert_settings();
$expected['banners'][1]['message'] = 'Second notice';
$expected['banners'][1]['name'] = 'Summer & reading';
$expected['dynamic'] = 1;
expect($parsed === $expected, 'Saving the form must preserve all banner fields and shared settings');
ob_start();
calsys_alert_banner_panel($parsed, 1);
$panel = ob_get_clean();
expect(strpos($panel, '>Summer &amp; reading</summary>') !== false, 'Saved names must appear escaped in banner labels');
$saved_option = $alert_option;
$alert_option = $parsed;
expect(strpos(calsys_alert_markup(), 'Summer') === false, 'Internal names must not appear in public banners');
$alert_option = $saved_option;
$post['alert_banners'][1]['name'] = str_repeat('a', 101);
expect(calsys_alert_parse_settings($post) instanceof WP_Error, 'Overlong banner names must reject the save');
$post['alert_banners'][1]['name'] = 'Summer & reading';
unset($post['alert_banners'][1]['name']);
expect(calsys_alert_parse_settings($post) instanceof WP_Error, 'An outdated form must not erase saved names');
$post['alert_banners'][1]['name'] = 'Summer & reading';
$post['alert_banners'][2]['message'] = 'Updated third notice';
$alert_option = calsys_alert_parse_settings($post);
expect(strpos(calsys_alert_markup(), 'Updated third notice') !== false, 'A saved change to the third banner must survive reloading settings');
$post['alert_presets'][5] = 'not-a-color';
expect(calsys_alert_parse_settings($post) instanceof WP_Error, 'Invalid shared colors must reject the save instead of silently replacing a preset');
$post['alert_presets'][5] = '#678901';
unset($post['alert_banners'][2]);
expect(calsys_alert_parse_settings($post) instanceof WP_Error, 'Incomplete forms must not erase saved banners');
$post['alert_count'] = '2';
expect(count(calsys_alert_parse_settings($post)['banners']) === 2, 'Removing a banner and updating the count must save the remaining banners');
$post['alert_complete'] = '';
expect(calsys_alert_parse_settings($post) instanceof WP_Error, 'A truncated form must not erase saved banners');
$post['alert_complete'] = '1';

$post['alert_banners'][24] = array_map('strval', calsys_alert_normalize_banner(array()));
$post['alert_count'] = '3';
foreach (array('enabled', 'bold', 'italic', 'new_tab') as $field) {
    unset($post['alert_banners'][24][$field]);
}
$post['alert_banners'][24]['enabled'] = '1';
$post['alert_banners'][24]['message'] = 'Scheduled notice';
$post['alert_banners'][24]['start'] = '2026-03-08T10:00';
$post['alert_banners'][24]['end'] = '2026-03-08T11:00';
$parsed = calsys_alert_parse_settings($post);
expect(!($parsed instanceof WP_Error), 'A valid scheduled banner with a nonconsecutive key must be saved');
$scheduled = $parsed['banners'][2];
$start = (new DateTimeImmutable('2026-03-08 10:00', wp_timezone()))->getTimestamp();
$end = (new DateTimeImmutable('2026-03-08 11:00', wp_timezone()))->getTimestamp();
expect(!calsys_alert_is_visible($scheduled, $start - 1), 'Scheduled banners must not appear before their start');
expect(calsys_alert_is_visible($scheduled, $start), 'Scheduled banners must appear at their start');
expect(calsys_alert_is_visible($scheduled, $end - 1) && !calsys_alert_is_visible($scheduled, $end), 'Scheduled banners must disappear at their end');
expect(calsys_alert_next_change(array('banners' => array($scheduled)), $start - 1) === $start, 'The next change must use the site time zone');
expect(calsys_alert_next_change(array('banners' => array($scheduled)), $start) === $end, 'The next change must advance to the end');
$post['alert_banners'][24]['end'] = '2026-03-08T10:00';
expect(calsys_alert_parse_settings($post) instanceof WP_Error, 'An end at or before the start must be rejected');
$post['alert_banners'][24]['start'] = '2026-03-08T02:30';
$post['alert_banners'][24]['end'] = '';
expect(calsys_alert_parse_settings($post) instanceof WP_Error, 'A nonexistent local time must be rejected');

$alert_option['banners'][0]['enabled'] = 0;
$alert_option['banners'][1]['message'] = '   ';
$markup = calsys_alert_markup();
expect(substr_count($markup, 'class="calsys-alert"') === 1 && strpos($markup, 'Updated third notice') !== false, 'Disabled and blank rows must be skipped without hiding later banners');
$alert_option['sticky'] = 0;
expect(strpos(calsys_alert_markup(), 'calsys-alert-sticky') === false, 'The shared sticky switch must unpin the entire stack');
$alert_option['banners'][2]['enabled'] = 0;
expect(calsys_alert_markup() === '', 'An empty stack must not leave a wrapper or whitespace on the page');

$alert_option = array('banners' => array(
    array(),
    array('name' => 'Summer'),
    array('message' => 'Existing notice'),
    array('start' => '2026-03-08T10:00'),
    array('name' => '   '),
));
$migrated = calsys_alert_settings();
expect(count($migrated['banners']) === 3 && $migrated['banners'][0]['name'] === 'Summer' &&
    $migrated['banners'][1]['message'] === 'Existing notice' && $migrated['banners'][2]['start'] !== '',
    'Migration must discard unused unnamed slots while preserving named, populated, and scheduled banners');
$alert_option = array('dynamic' => 1, 'banners' => array(array()));
expect(count(calsys_alert_settings()['banners']) === 1, 'New blank banners must remain saved after migration');
$empty_post = array('alert_presets' => calsys_alert_default_presets(), 'alert_count' => '0', 'alert_complete' => '1');
expect(calsys_alert_parse_settings($empty_post)['banners'] === array(), 'Removing all banners must be supported');
$many_post = $empty_post;
$many_post['alert_banners'] = array();
for ($i = 0; $i < 26; $i++) {
    $many_post['alert_banners'][] = array_map('strval', calsys_alert_normalize_banner(array()));
    foreach (array('enabled', 'bold', 'italic', 'new_tab') as $field) {
        unset($many_post['alert_banners'][$i][$field]);
    }
}
$many_post['alert_count'] = '26';
expect(count(calsys_alert_parse_settings($many_post)['banners']) === 26, 'Saving must support more than 25 banners');

echo "Alert banner tests passed\n";
