<?php
if (!defined('ABSPATH')) {
    exit;
}

/** Returns the local start and exclusive end of a valid newsletter month. */
function calsys_newsletter_month($month) {
    if (!is_string($month) || !preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/', $month) ||
        (int) substr($month, 0, 4) < 1000 || $month === '9999-12') {
        return false;
    }
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01', wp_timezone());
    if (!$start || $start->format('Y-m') !== $month) {
        return false;
    }
    return array($start, $start->modify('+1 month'));
}

/** Loads every published event overlapping the selected local month. */
function calsys_newsletter_events($start, $end) {
    global $wpdb;
    $events = $wpdb->get_results($wpdb->prepare(
        "SELECT id, title, description, starts_at, ends_at, image_id
        FROM " . calsys_table('events') . "
        WHERE status = 'published' AND starts_at < %s AND ends_at > %s
        ORDER BY starts_at ASC, id ASC",
        $end->format('Y-m-d H:i:s'),
        $start->format('Y-m-d H:i:s')
    ));
    if ($wpdb->last_error || !is_array($events)) {
        error_log('CommonCalendar: unable to load newsletter events: ' . $wpdb->last_error);
        return new WP_Error('newsletter_events', __('The newsletter events could not be loaded. Please check the site error log.', 'community-calendar-study-rooms'));
    }
    return $events;
}

/** Converts a local WordPress image into a safe, self-contained PDF image. */
function calsys_newsletter_image($attachment_id) {
    $path = get_attached_file($attachment_id);
    if (!wp_attachment_is_image($attachment_id) || !is_string($path) || !is_readable($path)) {
        error_log('CommonCalendar: newsletter image is unavailable for attachment ' . $attachment_id);
        return new WP_Error('newsletter_image', __('A newsletter image could not be loaded. Check the site logo and event images in the Media Library.', 'community-calendar-study-rooms'));
    }
    $editor = wp_get_image_editor($path);
    if (is_wp_error($editor)) {
        error_log('CommonCalendar: unable to open newsletter image ' . $attachment_id . ': ' . $editor->get_error_message());
        return new WP_Error('newsletter_image', __('A newsletter image could not be processed. Check the site error log.', 'community-calendar-study-rooms'));
    }
    $size = $editor->get_size();
    if ($size['width'] > 600 || $size['height'] > 600) {
        $resized = $editor->resize(600, 600, false);
        if (is_wp_error($resized)) {
            error_log('CommonCalendar: unable to resize newsletter image ' . $attachment_id . ': ' . $resized->get_error_message());
            return new WP_Error('newsletter_image', __('A newsletter image could not be processed. Check the site error log.', 'community-calendar-study-rooms'));
        }
    }
    if (!function_exists('wp_tempnam')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    $temp = wp_tempnam('calsys-newsletter');
    if (!$temp || !is_file($temp)) {
        error_log('CommonCalendar: unable to create a temporary newsletter image file.');
        return new WP_Error('newsletter_image', __('A temporary newsletter image could not be created. Check the site error log.', 'community-calendar-study-rooms'));
    }
    wp_delete_file($temp);
    if (file_exists($temp) || !@mkdir($temp, 0700)) {
        error_log('CommonCalendar: unable to create a private newsletter image directory.');
        return new WP_Error('newsletter_image', __('A temporary newsletter image could not be created. Check the site error log.', 'community-calendar-study-rooms'));
    }
    $png = $temp . DIRECTORY_SEPARATOR . 'image.png';
    $files_to_delete = array($png);
    try {
        $saved = $editor->save($png, 'image/png');
        if (is_array($saved) && isset($saved['path']) && is_string($saved['path']) &&
            realpath(dirname($saved['path'])) === realpath($temp) &&
            preg_match('/^image\.[a-z0-9]+$/i', basename($saved['path']))) {
            $files_to_delete[] = $saved['path'];
        }
        if (is_wp_error($saved) || !is_array($saved) || empty($saved['path']) ||
            !is_readable($png) || realpath($saved['path']) !== realpath($png)) {
            $detail = is_wp_error($saved) ? $saved->get_error_message() : 'Image file was not saved.';
            error_log('CommonCalendar: unable to convert newsletter image ' . $attachment_id . ': ' . $detail);
            return new WP_Error('newsletter_image', __('A newsletter image could not be processed. Check the site error log.', 'community-calendar-study-rooms'));
        }
        $data = file_get_contents($png);
        if ($data === false) {
            error_log('CommonCalendar: unable to read converted newsletter image ' . $attachment_id);
            return new WP_Error('newsletter_image', __('A newsletter image could not be read. Check the site error log.', 'community-calendar-study-rooms'));
        }
        return 'data:image/png;base64,' . base64_encode($data);
    } finally {
        foreach (array_unique($files_to_delete) as $file) {
            if (file_exists($file)) {
                wp_delete_file($file);
                if (file_exists($file)) {
                    error_log('CommonCalendar: unable to remove temporary newsletter image: ' . $file);
                }
            }
        }
        if (!@rmdir($temp)) {
            error_log('CommonCalendar: unable to remove temporary newsletter directory: ' . $temp);
        }
    }
}

function calsys_newsletter_event_html($event, $images, $date_format, $timezone) {
    $time_format = 'g:i A';
    $event_start = new DateTimeImmutable($event->starts_at, $timezone);
    $event_end = new DateTimeImmutable($event->ends_at, $timezone);
    $start_label = wp_date($date_format . ' ' . $time_format, $event_start->getTimestamp(), $timezone);
    $end_label = wp_date($date_format . ' ' . $time_format, $event_end->getTimestamp(), $timezone);
    ?>
    <article>
        <table class="event-heading"><tbody><tr>
            <td class="date-badge">
                <span class="badge-month"><?php echo esc_html(wp_date('M', $event_start->getTimestamp(), $timezone)); ?></span>
                <span class="badge-day"><?php echo esc_html(wp_date('j', $event_start->getTimestamp(), $timezone)); ?></span>
                <span class="badge-weekday"><?php echo esc_html(wp_date('D', $event_start->getTimestamp(), $timezone)); ?></span>
            </td>
            <td class="event-title">
                <h2><?php echo esc_html($event->title); ?></h2>
                <p class="time"><?php echo esc_html(sprintf(__('%1$s - %2$s', 'community-calendar-study-rooms'), $start_label, $end_label)); ?></p>
            </td>
        </tr></tbody></table>
        <div class="event-body">
            <?php if (!empty($event->image_id) && isset($images[(int) $event->image_id])) : ?>
                <img class="event-image" src="<?php echo esc_attr($images[(int) $event->image_id]); ?>" alt="">
            <?php endif; ?>
            <?php if ($event->description !== '') :
                $description = preg_replace('/<\s*(?:br\s*\/?|\/(?:p|div|li|h[1-6]|blockquote))\s*>/i', "\n", $event->description);
                ?>
                <p class="description"><?php echo nl2br(esc_html(wp_strip_all_tags($description))); ?></p>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

function calsys_newsletter_html($start, $events, $images, $logo_id) {
    $date_format = get_option('date_format');
    $timezone = wp_timezone();
    $month = wp_date('F Y', $start->getTimestamp(), $timezone);
    $site_name = get_bloginfo('name');
    ob_start();
    ?>
    <!doctype html>
    <html><head><meta charset="utf-8"><style>
        @page { margin: 36pt; }
        body { font-family: DejaVu Sans, sans-serif; color: #263b42; font-size: 10pt; line-height: 1.55; margin: 0; }
        .masthead { background: #17333a; color: #fff; padding: 22pt; margin-bottom: 22pt; border-bottom: 5pt solid #2b8388; page-break-inside: avoid; }
        .logo-wrap { display: inline-block; background: #fff; padding: 8pt 12pt; margin-bottom: 12pt; }
        .logo { max-width: 150pt; max-height: 54pt; }
        .eyebrow { color: #c7e2e3; font-size: 8pt; letter-spacing: 1.5pt; text-transform: uppercase; margin: 0 0 6pt; }
        h1 { font-family: DejaVu Serif, serif; font-size: 25pt; font-weight: normal; line-height: 1.2; margin: 0 0 10pt; overflow-wrap: break-word; }
        .month { color: #fff; font-size: 12pt; margin: 0; }
        article { margin-bottom: 20pt; }
        .event-heading { width: 100%; table-layout: fixed; border-collapse: collapse; background: #edf5f5; border-left: 3pt solid #2b8388; page-break-inside: avoid; page-break-after: avoid; }
        .event-heading td { vertical-align: middle; }
        .date-badge { width: 44pt; padding: 10pt; text-align: center; color: #175c66; border-right: 1pt solid #d0e3e4; }
        .date-badge span { display: block; }
        .badge-month { font-size: 8pt; text-transform: uppercase; letter-spacing: 1pt; }
        .badge-day { font-family: DejaVu Serif, serif; font-size: 26pt; line-height: 1.15; }
        .badge-weekday { font-size: 8pt; }
        .event-title { padding: 12pt; overflow-wrap: break-word; }
        h2 { font-family: DejaVu Serif, serif; color: #17333a; font-size: 16pt; line-height: 1.25; margin: 0 0 6pt; }
        .time { color: #405d65; font-size: 9pt; margin: 0; }
        .event-body { padding: 10pt 12pt 0; overflow-wrap: break-word; }
        .event-image { display: block; max-width: 420pt; max-height: 160pt; margin: 0 0 10pt; }
        .description { margin: 0; orphans: 2; widows: 2; }
        .empty { padding: 18pt; background: #edf5f5; border-left: 3pt solid #2b8388; }
        .footer { border-top: 1pt solid #d0e3e4; padding-top: 10pt; margin-top: 24pt; color: #526b72; font-size: 8pt; }
    </style></head><body>
    <header class="masthead">
        <?php if ($logo_id && isset($images[$logo_id])) : ?>
            <div class="logo-wrap">
                <img class="logo" src="<?php echo esc_attr($images[$logo_id]); ?>" alt="">
            </div>
        <?php endif; ?>
        <p class="eyebrow"><?php esc_html_e('Library newsletter', 'community-calendar-study-rooms'); ?></p>
        <h1><?php echo esc_html($site_name); ?></h1>
        <p class="month"><?php echo esc_html(sprintf(__('Events for %s', 'community-calendar-study-rooms'), $month)); ?></p>
    </header>
    <?php if (!$events) : ?>
        <p class="empty"><?php esc_html_e('No published events for this month.', 'community-calendar-study-rooms'); ?></p>
    <?php endif; ?>
    <?php foreach ($events as $event) : ?>
        <?php calsys_newsletter_event_html($event, $images, $date_format, $timezone); ?>
    <?php endforeach; ?>
    <p class="footer"><?php echo esc_html($site_name); ?> &middot; <?php echo esc_html($month); ?></p>
    </body></html>
    <?php
    return ob_get_clean();
}

function calsys_pdf_requirements() {
    foreach (array('dom', 'mbstring', 'gd') as $extension) {
        if (!extension_loaded($extension)) {
            error_log('CLM: PDF generation requires PHP extension ' . $extension);
            return new WP_Error('newsletter_extension', __('PDF generation requires the PHP DOM, mbstring, and GD extensions. Please contact the site administrator.', 'community-calendar-study-rooms'));
        }
    }
    $autoload = dirname(CALSYS_PLUGIN_FILE) . '/vendor/autoload.php';
    if (!is_readable($autoload)) {
        error_log('CLM: PDF dependencies are missing.');
        return new WP_Error('newsletter_dependency', __('The PDF library is missing. Reinstall the complete CLM ZIP.', 'community-calendar-study-rooms'));
    }
    return true;
}

function calsys_pdf_frame_inside_page($frame, $canvas) {
    if (in_array($frame->get_node()->nodeName, array('html', 'body'), true)) {
        return true;
    }
    $box = $frame->get_border_box();
    return $box['x'] >= -0.5 && $box['y'] >= -0.5 &&
        $box['x'] + $box['w'] <= $canvas->get_width() + 0.5 &&
        $box['y'] + $box['h'] <= $canvas->get_height() + 0.5;
}

function calsys_render_pdf($html, $orientation = 'portrait', $single_page = false) {
    $ready = calsys_pdf_requirements();
    if (is_wp_error($ready)) {
        return $ready;
    }
    try {
        require_once dirname(CALSYS_PLUGIN_FILE) . '/vendor/autoload.php';
        $options = new \Dompdf\Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $pdf = new \Dompdf\Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('letter', $orientation);
        $overflow = false;
        if ($single_page) {
            // A tall table row can overflow without creating a second PDF page.
            $pdf->setCallbacks(array(array('event' => 'end_frame', 'f' => function ($frame, $canvas) use (&$overflow) {
                $overflow = $overflow || !calsys_pdf_frame_inside_page($frame, $canvas);
            })));
        }
        $pdf->render();
        if ($single_page && ($overflow || $pdf->getCanvas()->get_page_count() !== 1)) {
            return new WP_Error('pdf_pages', __('This schedule is too dense for one page. Shorten cell notes or reduce the number of initials per cell, then download it again.', 'community-calendar-study-rooms'));
        }
        $output = $pdf->output();
        if (!is_string($output) || strpos($output, '%PDF-') !== 0) {
            throw new RuntimeException('PDF renderer returned invalid output.');
        }
        return $output;
    } catch (Throwable $error) {
        error_log('CLM: unable to generate PDF: ' . $error->getMessage());
        return new WP_Error('pdf_render', __('The PDF could not be generated. Please check the site error log.', 'community-calendar-study-rooms'));
    }
}

function calsys_newsletter_pdf($start, $end) {
    $ready = calsys_pdf_requirements();
    if (is_wp_error($ready)) {
        return $ready;
    }
    $events = calsys_newsletter_events($start, $end);
    if (is_wp_error($events)) {
        return $events;
    }
    $logo_id = absint(get_theme_mod('custom_logo'));
    $image_ids = $logo_id ? array($logo_id) : array();
    foreach ($events as $event) {
        if (!empty($event->image_id)) {
            $image_ids[] = (int) $event->image_id;
        }
    }
    $images = array();
    foreach (array_unique($image_ids) as $image_id) {
        $image = calsys_newsletter_image($image_id);
        if (is_wp_error($image)) {
            return $image;
        }
        $images[$image_id] = $image;
    }
    try {
        $html = calsys_newsletter_html($start, $events, $images, $logo_id);
    } catch (Throwable $error) {
        error_log('CLM: unable to generate newsletter HTML: ' . $error->getMessage());
        return new WP_Error('newsletter_pdf', __('The newsletter PDF could not be generated. Please check the site error log.', 'community-calendar-study-rooms'));
    }
    $pdf = calsys_render_pdf($html);
    if (is_wp_error($pdf) && $pdf->get_error_code() === 'pdf_render') {
        return new WP_Error('newsletter_pdf', __('The newsletter PDF could not be generated. Please check the site error log.', 'community-calendar-study-rooms'));
    }
    return $pdf;
}

function calsys_download_newsletter($month, $inline = false) {
    $range = calsys_newsletter_month($month);
    if (!$range) {
        wp_die(esc_html__('Choose a valid newsletter month.', 'community-calendar-study-rooms'));
    }
    $pdf = calsys_newsletter_pdf($range[0], $range[1]);
    if (is_wp_error($pdf)) {
        wp_die(esc_html($pdf->get_error_message()));
    }
    nocache_headers();
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="commonscal-newsletter-' . $month . '.pdf"');
    header('Content-Length: ' . strlen($pdf));
    echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    exit;
}

/** Downloads a staff-only newsletter for one validated month. */
function calsys_export_newsletter() {
    calsys_require_staff();
    check_admin_referer('calsys_export_newsletter');
    $month = isset($_POST['month']) && is_string($_POST['month']) ? wp_unslash($_POST['month']) : '';
    calsys_download_newsletter($month);
}
add_action('admin_post_calsys_export_newsletter', 'calsys_export_newsletter');

function calsys_public_newsletter() {
    $month = isset($_GET['month']) && is_string($_GET['month']) ? wp_unslash($_GET['month']) : '';
    if (!calsys_newsletter_month($month)) {
        wp_die(esc_html__('Choose a valid newsletter month.', 'community-calendar-study-rooms'));
    }
    check_admin_referer('calsys_public_newsletter_' . $month);
    calsys_download_newsletter($month, true);
}
add_action('admin_post_calsys_public_newsletter', 'calsys_public_newsletter');
add_action('admin_post_nopriv_calsys_public_newsletter', 'calsys_public_newsletter');
