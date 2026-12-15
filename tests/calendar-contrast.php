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
