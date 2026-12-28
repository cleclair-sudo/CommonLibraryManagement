<?php
// Run with: php tests/registration-fields.php
define('ABSPATH', __DIR__ . '/');
define('CALSYS_PLUGIN_FILE', __FILE__);

function add_action() {}
function add_shortcode() {}
function register_activation_hook() {}
function register_deactivation_hook() {}
function __($text) { return $text; }
function esc_html__($text) { return esc_html($text); }
function esc_html_e($text) { echo esc_html($text); }
function esc_html($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text) { return esc_html($text); }
function esc_attr__($text) { return esc_attr($text); }
function esc_textarea($text) { return esc_html($text); }
function selected($value, $expected) { if ($value === $expected) { echo 'selected'; } }
function checked($value) { if ($value) { echo 'checked'; } }
function current_user_can($capability) { return $GLOBALS['staff']; }

require __DIR__ . '/../includes/core.php';
require __DIR__ . '/../includes/calendars.php';
require __DIR__ . '/../includes/frontend-forms.php';

function expect($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        exit(1);
    }
}

foreach (array(false, true) as $staff_form) {
    $availability = calsys_room_availability_messages($staff_form);
    expect(strpos($availability, 'Open hours:') === false && strpos($availability, 'data-hours=') === false, 'Availability must not display an open-hours message');
    expect(strpos($availability, 'data-closed=') !== false && strpos($availability, 'data-conflict=') !== false, 'Availability warnings must remain available');
}

foreach (array('text', 'textarea', 'email', 'phone', 'select', 'checkbox') as $type) {
    foreach (array(false, true) as $required) {
        $html = calsys_registration_form_fields(array(array(
            'label' => 'Example',
            'type' => $type,
            'required' => $required,
            'options' => array('First'),
        )));
        expect((bool) preg_match('/\srequired(?:\s|>)/', $html) === $required, "$type: incorrect required attribute");
    }
}

foreach (array('text', 'select') as $type) {
    ob_start();
    calsys_registration_field_editor_row(0, array('type' => $type, 'options' => array('First')));
    $html = ob_get_clean();
    preg_match('/<textarea[^>]*>/', $html, $match);
    expect(isset($match[0]) && (bool) preg_match('/\srequired(?:\s|>)/', $match[0]) === ($type === 'select'), "$type: incorrect dropdown options requirement");
}

$staff = false;
$hidden_event = (object) array('registration_enabled' => 1, 'show_registration_counts' => 0, 'show_registration_capacity' => 1);
$visible_event = (object) array('registration_enabled' => 1, 'show_registration_counts' => 1, 'show_registration_capacity' => 0);
expect(!calsys_show_public_registration_counts($hidden_event), 'Hidden event counts must not be public');
expect(calsys_show_public_registration_counts($visible_event), 'Visible event counts must be public');
expect(calsys_show_public_registration_capacity($hidden_event), 'Capacity visibility must be independent of count visibility');
expect(!calsys_show_public_registration_capacity($visible_event), 'Hidden capacity must not be public');
$staff = true;
expect(calsys_show_public_registration_counts($hidden_event), 'Staff must still see hidden event counts');
expect(calsys_show_public_registration_capacity($visible_event), 'Staff must still see hidden capacity');
$visible_event->registration_enabled = 0;
expect(!calsys_show_public_registration_counts($visible_event) && !calsys_show_public_registration_capacity($visible_event), 'Events without online registration must not show counts or capacity');
expect(strpos(calsys_event_count_visibility_field(false, false), 'checked') === false, 'Editing a hidden event must start unchecked');
expect(strpos(calsys_event_count_visibility_field(true), 'checked') !== false, 'New events must default to showing counts');

$wpdb = new class {
    public $prefix = 'wp_';
    public function get_results($sql) { return array(); }
};
$series_field = calsys_event_series_field();
expect((bool) preg_match('/<p\b[^>]*data-calsys-series-name[^>]*>/', $series_field, $series_name_field), 'The series name needs a disclosure target');
expect(!preg_match('/\shidden(?:\s|>)/', $series_name_field[0]), 'The series name must remain available without JavaScript');

echo "Registration field rendering passed.\n";
