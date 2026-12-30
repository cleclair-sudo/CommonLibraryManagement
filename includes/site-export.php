<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_site_export_allowed() {
    return is_multisite() ? current_user_can('manage_network_options') : current_user_can('manage_options');
}

function calsys_site_export_settings_panel() {
    if (!calsys_site_export_allowed()) {
        return;
    }
    ?>
    <section class="calsys-settings-card" id="calsys-settings-site-export">
        <h2><?php esc_html_e('Export site', 'community-calendar-study-rooms'); ?></h2>
        <p><?php esc_html_e('Download the WordPress files and database tables as a ZIP for manual restoration. On multisite, this exports the whole network. Tables sharing the WordPress database prefix are included.', 'community-calendar-study-rooms'); ?></p>
        <p><strong><?php esc_html_e('This unencrypted backup contains wp-config.php, passwords, private information, and other secrets. Store it securely and never share it publicly.', 'community-calendar-study-rooms'); ?></strong></p>
        <p><?php esc_html_e('Keep this page open while the backup is created. Avoid changes during the export: files and database tables are not captured at exactly the same instant. Large sites may exceed server time or storage limits. The export requires PHP ZipArchive and private temporary storage outside the website.', 'community-calendar-study-rooms'); ?></p>
        <p><?php esc_html_e('Remote media, files outside the WordPress installation, unprefixed database tables, database views, triggers, routines, server configuration, and email accounts are not included. Sites with symbolic links, external content or uploads, views, or triggers cannot be exported with this tool.', 'community-calendar-study-rooms'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('calsys_export_site'); ?>
            <input type="hidden" name="action" value="calsys_export_site">
            <button type="submit" class="button button-primary"><?php esc_html_e('Download site backup', 'community-calendar-study-rooms'); ?></button>
        </form>
    </section>
    <?php
}

function calsys_export_path_inside($path, $directory) {
    $path = rtrim(str_replace('\\', '/', $path), '/');
    $directory = rtrim(str_replace('\\', '/', $directory), '/');
    if (DIRECTORY_SEPARATOR === '\\') {
        $path = strtolower($path);
        $directory = strtolower($directory);
    }
    return $path === $directory || strpos($path, $directory . '/') === 0;
}

function calsys_export_write($file, $data) {
    $length = strlen($data);
    $offset = 0;
    while ($offset < $length) {
        $written = fwrite($file, substr($data, $offset));
        if ($written === false || $written === 0) {
            throw new RuntimeException('Unable to write database backup.');
        }
        $offset += $written;
    }
}

function calsys_export_identifier($name) {
    return '`' . str_replace('`', '``', $name) . '`';
}

function calsys_export_database($path) {
    global $wpdb;
    if (!is_string($wpdb->base_prefix) || $wpdb->base_prefix === '') {
        throw new RuntimeException('An empty database prefix is not supported.');
    }
    $file = fopen($path, 'wb');
    if ($file === false) {
        throw new RuntimeException('Unable to create database backup.');
    }
    try {
        $tables = $wpdb->get_results('SHOW FULL TABLES', ARRAY_N);
        if (!is_array($tables) || $wpdb->last_error) {
            throw new RuntimeException('Unable to list database tables: ' . $wpdb->last_error);
        }
        $selected = array();
        foreach ($tables as $table) {
            if (strpos($table[0], $wpdb->base_prefix) !== 0) {
                continue;
            }
            if (strtoupper($table[1]) !== 'BASE TABLE') {
                throw new RuntimeException('Database views are not supported.');
            }
            $selected[] = $table[0];
        }
        if (!$selected) {
            throw new RuntimeException('No WordPress database tables found.');
        }
        $triggers = $wpdb->get_results('SHOW TRIGGERS', ARRAY_A);
        if (!is_array($triggers) || $wpdb->last_error) {
            throw new RuntimeException('Unable to check database triggers: ' . $wpdb->last_error);
        }
        foreach ($triggers as $trigger) {
            if (in_array($trigger['Table'], $selected, true)) {
                throw new RuntimeException('Database triggers are not supported.');
            }
        }
        calsys_export_write($file, "SET NAMES utf8mb4;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSET FOREIGN_KEY_CHECKS=0;\n");
        foreach ($selected as $table) {
            $name = calsys_export_identifier($table);
            $schema = $wpdb->get_row("SHOW CREATE TABLE $name", ARRAY_N);
            if (!is_array($schema) || empty($schema[1]) || $wpdb->last_error) {
                throw new RuntimeException('Unable to read database table schema: ' . $wpdb->last_error);
            }
            calsys_export_write($file, "\nDROP TABLE IF EXISTS $name;\n" . $schema[1] . ";\n");
            $columns = $wpdb->get_results("SHOW FULL COLUMNS FROM $name", ARRAY_A);
            if (!is_array($columns) || !$columns || $wpdb->last_error) {
                throw new RuntimeException('Unable to read database table columns: ' . $wpdb->last_error);
            }
            $names = array();
            foreach ($columns as $column) {
                if (!preg_match('/\b(?:VIRTUAL|STORED) GENERATED\b/i', $column['Extra'])) {
                    $names[] = calsys_export_identifier($column['Field']);
                }
            }
            if (!$names) {
                throw new RuntimeException('No exportable columns in database table.');
            }
            $fields = implode(', ', $names);
            $offset = 0;
            do {
                $rows = $wpdb->get_results("SELECT $fields FROM $name LIMIT $offset, 100", ARRAY_N);
                if (!is_array($rows) || $wpdb->last_error) {
                    throw new RuntimeException('Unable to read database rows: ' . $wpdb->last_error);
                }
                foreach ($rows as $row) {
                    $values = array();
                    foreach ($row as $value) {
                        $values[] = $value === null ? 'NULL' : "X'" . bin2hex((string) $value) . "'";
                    }
                    calsys_export_write($file, "INSERT INTO $name ($fields) VALUES (" . implode(', ', $values) . ");\n");
                }
                $count = count($rows);
                $offset += $count;
            } while ($count === 100);
        }
        calsys_export_write($file, "SET FOREIGN_KEY_CHECKS=1;\n");
        if (!fflush($file)) {
            throw new RuntimeException('Unable to finish database backup.');
        }
    } finally {
        fclose($file);
    }
}

function calsys_export_site_files($zip, $root) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iterator as $item) {
        $path = $item->getPathname();
        $name = 'site/' . str_replace('\\', '/', substr($path, strlen(rtrim($root, '\\/')) + 1));
        if ($item->isLink()) {
            throw new RuntimeException('Symbolic links are not supported: ' . $path);
        }
        if ($item->isDir()) {
            if (!$zip->addEmptyDir($name)) {
                throw new RuntimeException('Unable to add directory to backup: ' . $path);
            }
        } elseif (!$item->isFile() || !$item->isReadable() || !$zip->addFile($path, $name)) {
            throw new RuntimeException('Unable to add file to backup: ' . $path);
        }
    }
}

function calsys_export_site() {
    if (!calsys_site_export_allowed()) {
        wp_die(esc_html__('You are not allowed to export this site.', 'community-calendar-study-rooms'), '', array('response' => 403));
    }
    check_admin_referer('calsys_export_site');
    if (!class_exists('ZipArchive')) {
        wp_die(esc_html__('Site export requires PHP ZipArchive.', 'community-calendar-study-rooms'));
    }
    $root = realpath(ABSPATH);
    $content = realpath(WP_CONTENT_DIR);
    $uploads = wp_upload_dir();
    $upload_root = empty($uploads['error']) ? realpath($uploads['basedir']) : false;
    $document_root = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $temp_root = realpath(sys_get_temp_dir());
    if (!$root || !$content || !$upload_root || !$document_root || !$temp_root ||
        !calsys_export_path_inside($content, $root) || !calsys_export_path_inside($upload_root, $root) ||
        calsys_export_path_inside($temp_root, $root) || calsys_export_path_inside($temp_root, $document_root)) {
        wp_die(esc_html__('Site export requires local WordPress content and uploads, plus private temporary storage outside the website.', 'community-calendar-study-rooms'));
    }
    foreach (array('WP_PLUGIN_DIR', 'WPMU_PLUGIN_DIR', 'WP_LANG_DIR') as $constant) {
        if (defined($constant) && is_dir(constant($constant))) {
            $directory = realpath(constant($constant));
            if (!$directory || !calsys_export_path_inside($directory, $root)) {
                wp_die(esc_html__('Site export cannot include plugin or language directories outside the WordPress installation.', 'community-calendar-study-rooms'));
            }
        }
    }
    $config = $root . DIRECTORY_SEPARATOR . 'wp-config.php';
    if (!is_file($config)) {
        $config = dirname($root) . DIRECTORY_SEPARATOR . 'wp-config.php';
    }
    if (!is_file($config) || is_link($config) || !is_readable($config)) {
        wp_die(esc_html__('The WordPress configuration file could not be included in the backup.', 'community-calendar-study-rooms'));
    }
    $dir = $temp_root . DIRECTORY_SEPARATOR . 'clm-backup-' . bin2hex(random_bytes(16));
    if (!mkdir($dir, 0700)) {
        wp_die(esc_html__('Private temporary storage could not be created.', 'community-calendar-study-rooms'));
    }
    $sql = $dir . DIRECTORY_SEPARATOR . 'database.sql';
    $archive = $dir . DIRECTORY_SEPARATOR . 'backup.zip';
    $zip = null;
    $zip_open = false;
    $cleanup = function () use ($sql, $archive, $dir, &$zip, &$zip_open) {
        if ($zip_open) {
            $zip->unchangeAll();
            $zip->close();
            $zip_open = false;
        }
        $zip = null;
        foreach (array($sql, $archive) as $path) {
            if (is_file($path) && !unlink($path)) {
                error_log('CommonCalendar: unable to remove temporary backup file.');
            }
        }
        if (is_dir($dir) && !rmdir($dir)) {
            error_log('CommonCalendar: unable to remove temporary backup directory.');
        }
    };
    register_shutdown_function($cleanup);
    try {
        calsys_export_database($sql);
        $zip = new ZipArchive();
        if ($zip->open($archive, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Unable to create ZIP archive.');
        }
        $zip_open = true;
        calsys_export_site_files($zip, $root);
        if (!calsys_export_path_inside($config, $root) && !$zip->addFile($config, 'config-outside-site/wp-config.php')) {
            throw new RuntimeException('Unable to add WordPress configuration.');
        }
        if (!$zip->addFile($sql, 'database.sql')) {
            throw new RuntimeException('Unable to add database backup to ZIP archive.');
        }
        $closed = $zip->close();
        $zip_open = false;
        if (!$closed) {
            throw new RuntimeException('Unable to finish ZIP archive.');
        }
        $download = fopen($archive, 'rb');
        if ($download === false || headers_sent()) {
            throw new RuntimeException('Unable to send ZIP archive.');
        }
        while (ob_get_level() > 0) {
            if (!ob_end_clean()) {
                fclose($download);
                throw new RuntimeException('Unable to clear output before download.');
            }
        }
        nocache_headers();
        header('Cache-Control: private, no-store, max-age=0');
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="clm-site-backup-' . gmdate('Y-m-d-His') . '.zip"');
        header('X-Content-Type-Options: nosniff');
        if (fpassthru($download) === false) {
            error_log('CommonCalendar: unable to send the complete site backup.');
        }
        fclose($download);
    } catch (Throwable $error) {
        error_log('CommonCalendar: site export failed: ' . $error->getMessage());
        $cleanup();
        wp_die(esc_html__('Site export failed. Check the site error log and use your hosting provider’s backup tool if needed.', 'community-calendar-study-rooms'));
    }
    $cleanup();
    exit;
}
add_action('admin_post_calsys_export_site', 'calsys_export_site');
