<?php
// Run with: php tests/site-export.php
define('ABSPATH', __DIR__ . '/');
define('ARRAY_N', 'ARRAY_N');
define('ARRAY_A', 'ARRAY_A');
function add_action() {}
function expect($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        exit(1);
    }
}
require __DIR__ . '/../includes/site-export.php';

class ExportTestDatabase {
    public $base_prefix = 'wp_';
    public $last_error = '';
    public $triggers = array();

    public function get_results($sql, $format) {
        if ($sql === 'SHOW FULL TABLES') {
            return array(array('wp_data', 'BASE TABLE'), array('other_data', 'BASE TABLE'));
        }
        if ($sql === 'SHOW TRIGGERS') {
            return $this->triggers;
        }
        if ($sql === 'SHOW FULL COLUMNS FROM `wp_data`') {
            return array(
                array('Field' => 'id', 'Extra' => 'auto_increment'),
                array('Field' => 'body', 'Extra' => 'DEFAULT_GENERATED'),
                array('Field' => 'computed', 'Extra' => 'STORED GENERATED'),
                array('Field' => 'nullable', 'Extra' => ''),
            );
        }
        if ($sql === 'SELECT `id`, `body`, `nullable` FROM `wp_data` LIMIT 0, 100') {
            return array(array('1', "A\0B", null));
        }
        throw new RuntimeException('Unexpected query: ' . $sql);
    }

    public function get_row($sql, $format) {
        return array('wp_data', 'CREATE TABLE `wp_data` (`id` int)');
    }
}

$wpdb = new ExportTestDatabase();
$path = tempnam(sys_get_temp_dir(), 'clm-export-test-');
try {
    calsys_export_database($path);
    $dump = file_get_contents($path);
    expect(strpos($dump, "INSERT INTO `wp_data` (`id`, `body`, `nullable`) VALUES (X'31', X'410042', NULL);") !== false,
        'The backup must preserve binary values and default-generated columns.');
    expect(strpos($dump, 'other_data') === false, 'Tables outside the WordPress prefix must not be exported.');
    $wpdb->triggers = array(array('Table' => 'wp_data'));
    try {
        calsys_export_database($path);
        expect(false, 'A table with triggers must not produce an incomplete backup.');
    } catch (RuntimeException $error) {
        expect(strpos($error->getMessage(), 'triggers') !== false, 'Trigger failure must be reported.');
    }
} finally {
    unlink($path);
}
