<?php
// Run with: php tests/careers.php
define('ABSPATH', __DIR__ . '/');
define('CALSYS_PLUGIN_FILE', dirname(__DIR__) . '/community-calendar-study-rooms.php');
define('CALSYS_VERSION', 'test');

function add_action($name, $callback) { $GLOBALS['hooks'][$name] = $callback; }
function add_filter() {}
function add_shortcode() {}
function register_deactivation_hook() {}
function __($text) { return $text; }
function esc_html__($text) { return esc_html($text); }
function esc_html_e($text) { echo esc_html($text); }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text) { return esc_html($text); }
function esc_url($text) { return esc_html($text); }
function admin_url($path) { return 'https://example.test/wp-admin/' . $path; }
function plugin_dir_path($path) { return dirname($path) . '/'; }
function plugins_url($path) { return 'https://example.test/plugin/' . $path; }
function wp_enqueue_script($handle, $url) { $GLOBALS['script'] = $url; }
function get_option($name, $default = false) { return array('email' => 'jobs@example.test'); }
function wp_parse_args($args, $defaults) { return array_merge($defaults, $args); }
function is_email($email) { return filter_var($email, FILTER_VALIDATE_EMAIL); }
function sanitize_email($email) { return $email; }
function absint($value) { return abs((int) $value); }
function get_post_type($id) { return $id === 42 ? $GLOBALS['type'] : false; }
function get_post_status($id) { return $GLOBALS['status']; }
function get_post_field($field, $id) { return $GLOBALS['password']; }
function wp_create_nonce($action) { return 'fresh-' . $action; }
function wp_nonce_field($action) { echo '<input name="_wpnonce" value="old-' . esc_attr($action) . '">'; }
function nocache_headers() { $GLOBALS['no_cache'] = true; }
function wp_send_json_success($data) { throw new JsonResponse(true, $data, 200); }
function wp_send_json_error($data, $status) { throw new JsonResponse(false, $data, $status); }
function wp_die($message) { throw new RuntimeException($message); }
function check_admin_referer($action) {
    if (($_POST['_wpnonce'] ?? '') !== wp_create_nonce($action)) {
        wp_die('Invalid nonce');
    }
}
function wp_unslash($value) { return $value; }
function sanitize_text_field($value) { return $value; }
function sanitize_textarea_field($value) { return $value; }
function calsys_private_attachment() { return array('file_data' => ''); }
function is_wp_error($value) { return false; }
function calsys_career_save_application() { throw new RuntimeException('Application saved'); }

class JsonResponse extends RuntimeException {
    public $success;
    public $data;
    public function __construct($success, $data, $status) {
        parent::__construct('', $status);
        $this->success = $success;
        $this->data = $data;
    }
}
function expect($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        exit(1);
    }
}
require __DIR__ . '/../includes/careers.php';

$type = 'calsys_career';
$status = 'publish';
$password = '';
$html = calsys_careers_application_form(42);
expect(strpos($html, 'data-nonce-url="https://example.test/wp-admin/admin-ajax.php"') !== false, 'Form must point to the nonce endpoint');
expect(strpos($html, 'name="career_id" value="42"') !== false && strpos($html, 'data-calsys-career-error') !== false, 'Form must retain the job ID and show refresh errors');
expect(strpos($script, 'calendar-careers.js') !== false, 'Form must enqueue its refresh script');
expect(isset($hooks['wp_ajax_calsys_career_application_nonce'], $hooks['wp_ajax_nopriv_calsys_career_application_nonce']), 'Signed-in and public visitors must be able to refresh the nonce');

$_POST = array('career_id' => '42', '_wpnonce' => 'old-calsys_apply_career_42', 'name' => 'Applicant', 'email' => 'applicant@example.test', 'message' => 'Hello');
try {
    calsys_apply_career();
    expect(false, 'Expired nonce must be rejected');
} catch (RuntimeException $error) {
    expect($error->getMessage() === 'Invalid nonce', 'Application must still check its nonce');
}
try {
    calsys_career_application_nonce();
    expect(false, 'Nonce endpoint must return a response');
} catch (JsonResponse $response) {
    expect($response->success && $response->data['nonce'] === 'fresh-calsys_apply_career_42' && !empty($no_cache), 'Open listing must receive an uncached job-specific nonce');
    $_POST['_wpnonce'] = $response->data['nonce'];
}
try {
    calsys_apply_career();
    expect(false, 'Application must reach the save step');
} catch (RuntimeException $error) {
    expect($error->getMessage() === 'Application saved', 'Refreshed nonce must permit the application to proceed');
}

foreach (array('draft', 'trash') as $closed_status) {
    $status = $closed_status;
    try {
        calsys_career_application_nonce();
        expect(false, 'Closed listing must not receive a nonce');
    } catch (JsonResponse $response) {
        expect(!$response->success && $response->getCode() === 404, 'Closed listing must return a 404');
    }
}
$status = 'publish';
$password = 'secret';
try {
    calsys_career_application_nonce();
    expect(false, 'Password-protected listing must not receive a nonce');
} catch (JsonResponse $response) {
    expect(!$response->success && $response->getCode() === 404, 'Password-protected listing must return a 404');
}
echo "Careers application nonce passed.\n";
