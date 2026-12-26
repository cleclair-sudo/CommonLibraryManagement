<?php
if (!defined('ABSPATH')) {
    exit;
}

/** Identifies a dedicated published app page. */
function calsys_pwa_page_url() {
    if (!is_page()) {
        return '';
    }
    $page = get_queried_object();
    if (!$page || $page->post_status !== 'publish' || $page->post_password !== '' ||
        !has_shortcode($page->post_content, 'calendar_staff_app')) {
        return '';
    }
    return get_permalink($page);
}

/** A trailing-slash permalink confines the service worker to the app page. */
function calsys_pwa_has_scoped_url($url) {
    $path = wp_parse_url($url, PHP_URL_PATH);
    $home_path = wp_parse_url(home_url('/'), PHP_URL_PATH);
    return is_string($path) && rtrim($path, '/') !== rtrim((string) $home_path, '/') &&
        substr($path, -1) === '/' &&
        !wp_parse_url($url, PHP_URL_QUERY) && !wp_parse_url($url, PHP_URL_FRAGMENT);
}

function calsys_pwa_logo() {
    $logo_id = get_theme_mod('custom_logo');
    if (!$logo_id) {
        return false;
    }
    $image = wp_get_attachment_image_src($logo_id, 'full');
    $type = get_post_mime_type($logo_id);
    if (!$image || empty($image[1]) || empty($image[2]) || !in_array($type, array('image/png', 'image/jpeg', 'image/webp'), true)) {
        error_log('CommonCalendar: the configured site logo could not be used for the staff app icon.');
        return false;
    }
    return array('src' => $image[0], 'sizes' => $image[1] . 'x' . $image[2], 'type' => $type);
}

/** Returns the public manifest, without any calendar or account data. */
function calsys_pwa_manifest($url) {
    $logo = calsys_pwa_logo();
    $icons = array(
        array('src' => plugins_url('assets/calendar-app-192.png', CALSYS_PLUGIN_FILE), 'sizes' => '192x192', 'type' => 'image/png'),
        array('src' => plugins_url('assets/calendar-app-512.png', CALSYS_PLUGIN_FILE), 'sizes' => '512x512', 'type' => 'image/png'),
    );
    if ($logo) {
        array_unshift($icons, $logo);
        $size = explode('x', $logo['sizes']);
        if ($size[0] === $size[1] && (int) $size[0] >= 512) {
            $icons = array($logo);
        }
    }
    return array(
        'name' => __('CommonLibrary: Web', 'community-calendar-study-rooms'),
        'short_name' => __('CLS', 'community-calendar-study-rooms'),
        'id' => $url,
        'start_url' => $url,
        'scope' => $url,
        'display' => 'standalone',
        'background_color' => '#f4f7f8',
        'theme_color' => '#175c66',
        'icons' => $icons,
    );
}

/** Serves the dedicated app and its install resources without theme navigation. */
function calsys_pwa_serve() {
    $url = calsys_pwa_page_url();
    if (!$url) {
        return;
    }
    calsys_disable_calendar_page_cache();
    if (!headers_sent()) {
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('X-Robots-Tag: noindex, nofollow');
    }
    $resource = $_GET['calsys_app_resource'] ?? '';
    if ($resource === 'manifest' && calsys_pwa_has_scoped_url($url)) {
        header('Content-Type: application/manifest+json; charset=UTF-8');
        echo wp_json_encode(calsys_pwa_manifest($url), JSON_UNESCAPED_SLASHES);
        exit;
    }
    if ($resource === 'worker' && calsys_pwa_has_scoped_url($url)) {
        header('Content-Type: application/javascript; charset=UTF-8');
        echo 'importScripts(' . wp_json_encode(add_query_arg('ver', CALSYS_VERSION, plugins_url('assets/calendar-app-worker.js', CALSYS_PLUGIN_FILE))) . ');';
        exit;
    }

    show_admin_bar(false);
    status_header(200);
    $logo = calsys_pwa_logo();
    $app_icon = $logo ? $logo['src'] : plugins_url('assets/calendar-app-192.png', CALSYS_PLUGIN_FILE);
    ?><!doctype html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo('charset'); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
        <meta name="theme-color" content="#175c66">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <title><?php esc_html_e('CommonLibrary: Web Staff', 'community-calendar-study-rooms'); ?></title>
        <?php if (calsys_pwa_has_scoped_url($url)) : ?>
            <link rel="manifest" href="<?php echo esc_url(add_query_arg('calsys_app_resource', 'manifest', $url)); ?>">
            <link rel="apple-touch-icon" href="<?php echo esc_url($app_icon); ?>">
            <meta name="calsys-app-worker" content="<?php echo esc_url(add_query_arg('calsys_app_resource', 'worker', $url)); ?>">
            <meta name="calsys-app-scope" content="<?php echo esc_url($url); ?>">
        <?php endif; ?>
        <?php
        $filter_site_icon = function ($tags) {
            return array_filter($tags, function ($tag) {
                return strpos($tag, 'apple-touch-icon') === false;
            });
        };
        add_filter('site_icon_meta_tags', $filter_site_icon);
        wp_head();
        remove_filter('site_icon_meta_tags', $filter_site_icon);
        ?>
    </head>
    <body class="calsys-app">
        <?php wp_body_open(); ?>
        <main class="calsys-app-main">
            <header class="calsys-app-header">
                <h1><?php esc_html_e('Staff app', 'community-calendar-study-rooms'); ?></h1>
            </header>
            <p class="calsys-app-warning" data-calsys-app-status
                data-insecure="<?php esc_attr_e('Installing the app requires HTTPS. Contact your website administrator.', 'community-calendar-study-rooms'); ?>"
                data-failed="<?php esc_attr_e('The app could not be installed for offline status. Contact your website administrator.', 'community-calendar-study-rooms'); ?>" role="alert" hidden></p>
            <?php if (!calsys_pwa_has_scoped_url($url)) : ?>
                <p class="calsys-app-warning" role="alert"><?php esc_html_e('The app requires a dedicated page with a trailing-slash permalink. Change the WordPress permalink settings before installing it.', 'community-calendar-study-rooms'); ?></p>
            <?php endif; ?>
            <?php echo calsys_pwa_content($url); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php calsys_brand_logo_markup(); ?>
        </main>
        <?php wp_footer(); ?>
    </body>
    </html><?php
    exit;
}
add_action('template_redirect', 'calsys_pwa_serve', 0);

/** Loads app-only assets on the dedicated page. */
function calsys_pwa_enqueue() {
    if (!calsys_pwa_page_url()) {
        return;
    }
    $style_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-app.css';
    wp_enqueue_style('calsys-app', plugins_url('assets/calendar-app.css', CALSYS_PLUGIN_FILE), array('calsys-public'), file_exists($style_path) ? (string) filemtime($style_path) : CALSYS_VERSION);
    wp_enqueue_script('calsys-app', plugins_url('assets/calendar-app.js', CALSYS_PLUGIN_FILE), array(), CALSYS_VERSION, true);
    if (current_user_can('manage_calendar_system')) {
        calsys_push_enqueue(true);
    }
}
add_action('wp_enqueue_scripts', 'calsys_pwa_enqueue');

/** Renders only calendars available to an authorized staff account. */
function calsys_pwa_content($url) {
    if (!current_user_can('manage_calendar_system')) {
        return calsys_staff_calendar_shortcode();
    }
    $view = sanitize_key(wp_unslash($_GET['calsys_app_view'] ?? ''));
    $tabs = array('' => __('Staff calendar', 'community-calendar-study-rooms'), 'rooms' => __('Room calendar', 'community-calendar-study-rooms'));
    if (!isset($tabs[$view])) {
        $view = '';
    }
    $output = '<nav class="calsys-app-tabs" aria-label="' . esc_attr__('Staff tools', 'community-calendar-study-rooms') . '">';
    foreach ($tabs as $key => $label) {
        $link = $key ? add_query_arg('calsys_app_view', $key, $url) : $url;
        $output .= '<a href="' . esc_url($link) . '"' . ($view === $key ? ' aria-current="page"' : '') . '>' . esc_html($label) . '</a>';
    }
    ob_start();
    calsys_push_settings_panel();
    $settings = ob_get_clean();
    $label = esc_attr__('Staff app notifications', 'community-calendar-study-rooms');
    $output .= '<details class="calsys-app-settings"><summary aria-label="' . $label . '" title="' . $label . '">' .
        '<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' .
        '<circle cx="12" cy="12" r="7"></circle><circle cx="12" cy="12" r="2.5"></circle>' .
        '<path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2.2 2.2m9.6 9.6L19 19M19 5l-2.2 2.2m-9.6 9.6L5 19"></path>' .
        '</svg></summary>' . $settings . '</details>';
    if (calsys_communication_allowed()) {
        $output .= '<button type="button" data-chat-toggle aria-controls="calsys-chat-panel" aria-expanded="false">' .
            esc_html__('Communication', 'community-calendar-study-rooms') . '</button>';
    }
    $output .= '</nav>';
    return $output . ($view === 'rooms' ? calsys_rooms_calendar_shortcode() : calsys_staff_calendar_shortcode());
}

/** Explains how to use the shortcode when it is embedded somewhere other than a dedicated page. */
function calsys_pwa_shortcode() {
    return '<p>' . esc_html__('Place this shortcode on its own published page to use the staff calendar app.', 'community-calendar-study-rooms') . '</p>';
}
add_shortcode('calendar_staff_app', 'calsys_pwa_shortcode');
