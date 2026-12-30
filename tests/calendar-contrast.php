<?php
// Run with: php tests/calendar-contrast.php
define('ABSPATH', __DIR__ . '/');
define('CALSYS_PLUGIN_FILE', __FILE__);
function add_action() {}
function register_activation_hook() {}
function register_deactivation_hook() {}

require __DIR__ . '/../includes/core.php';

$colors = array(
    '#75eed1' => '#000000',
    '#ffec80' => '#000000',
    '#0f0' => '#000000',
    '#757575' => '#ffffff',
    '#767676' => '#000000',
    '#222222' => '#ffffff',
);
foreach ($colors as $color => $expected) {
    if (calsys_calendar_entry_text_color($color) !== $expected) {
        fwrite(STDERR, 'Incorrect contrast color for ' . $color . "\n");
        exit(1);
    }
}

foreach (array('#6366f1', '#2e75b6', '#800030', '#30bdd1', '#e08030', '#777', '#000', '#fff') as $color) {
    $opposite = calsys_calendar_entry_text_color($color);
    $readable = calsys_calendar_readable_color($color, $opposite);
    $luminance = calsys_calendar_color_luminance($readable);
    $ratio = $opposite === '#000000' ? ($luminance + 0.05) / 0.05 : 1.05 / ($luminance + 0.05);
    if ($ratio < 7) {
        fwrite(STDERR, 'Insufficient contrast for ' . $color . "\n");
        exit(1);
    }
}

if (calsys_calendar_readable_color('#000', '#ffffff') !== '#000' ||
    calsys_calendar_readable_color('#fff', '#000000') !== '#fff') {
    fwrite(STDERR, "Colors with sufficient contrast must remain unchanged\n");
    exit(1);
}
