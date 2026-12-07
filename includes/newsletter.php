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
        "SELECT id, title, description, starts_at, ends_at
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

function calsys_newsletter_event_html($event, $date_format, $timezone) {
    $time_format = 'g:i A';
    $event_start = new DateTimeImmutable($event->starts_at, $timezone);
    $event_end = new DateTimeImmutable($event->ends_at, $timezone);
    $start_label = wp_date($date_format . ' ' . $time_format, $event_start->getTimestamp(), $timezone);
    $end_label = wp_date($date_format . ' ' . $time_format, $event_end->getTimestamp(), $timezone);
    $description = preg_replace('/<\s*(?:br\s*\/?|\/(?:p|div|li|h[1-6]|blockquote))\s*>/i', ' ', $event->description);
    $description = html_entity_decode(wp_strip_all_tags($description), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $description = trim(preg_replace('/\s+/u', ' ', $description));
    $sentences = preg_split('/(?<=[.!?])\s+/u', $description, 3);
    $description = implode(' ', array_slice($sentences, 0, 2));
    if (mb_strlen($description, 'UTF-8') > 350) {
        $description = rtrim(mb_substr($description, 0, 350, 'UTF-8')) . '...';
    }
    ?>
    <article>
        <h2><?php echo esc_html($event->title); ?></h2>
        <p class="time"><?php echo esc_html(sprintf(__('%1$s - %2$s', 'community-calendar-study-rooms'), $start_label, $end_label)); ?></p>
        <?php if ($description !== '') : ?>
            <p class="description"><?php echo esc_html($description); ?></p>
        <?php endif; ?>
    </article>
    <?php
}

function calsys_newsletter_html($start, $events) {
    $date_format = get_option('date_format');
    $timezone = wp_timezone();
    $month = wp_date('F Y', $start->getTimestamp(), $timezone);
    $site_name = get_bloginfo('name');
    ob_start();
    ?>
    <!doctype html>
    <html><head><meta charset="utf-8"><style>
        @page { margin: 36pt; }
        body { font-family: DejaVu Sans, sans-serif; color: #263b42; font-size: 9pt; line-height: 1.35; margin: 0; }
        .masthead { border-bottom: 3pt solid #2b8388; margin-bottom: 14pt; padding-bottom: 10pt; }
        h1 { font-family: DejaVu Serif, serif; color: #17333a; font-size: 20pt; margin: 0 0 4pt; overflow-wrap: break-word; }
        .month { font-size: 11pt; margin: 0; }
        .events { width: 100%; table-layout: fixed; border-collapse: collapse; }
        .events tr { page-break-inside: avoid; }
        .events td { width: 50%; vertical-align: top; padding: 0 10pt 14pt; overflow-wrap: break-word; }
        .events td:first-child { padding-left: 0; }
        .events td:last-child { padding-right: 0; }
        h2 { font-family: DejaVu Serif, serif; color: #17333a; font-size: 12pt; line-height: 1.2; margin: 0 0 4pt; }
        .time { color: #405d65; font-size: 9pt; margin: 0 0 4pt; }
        .description { margin: 0; }
        .empty { padding: 18pt; background: #edf5f5; border-left: 3pt solid #2b8388; }
    </style></head><body>
    <header class="masthead">
        <h1><?php echo esc_html($site_name); ?></h1>
        <p class="month"><?php echo esc_html(sprintf(__('Events for %s', 'community-calendar-study-rooms'), $month)); ?></p>
    </header>
    <?php if (!$events) : ?>
        <p class="empty"><?php esc_html_e('No published events for this month.', 'community-calendar-study-rooms'); ?></p>
    <?php else : ?>
        <table class="events"><tbody>
            <?php foreach (array_chunk($events, 2) as $row) : ?>
                <tr>
                    <?php foreach ($row as $event) : ?>
                        <td><?php calsys_newsletter_event_html($event, $date_format, $timezone); ?></td>
                    <?php endforeach; ?>
                    <?php if (count($row) === 1) : ?>
                        <td></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody></table>
    <?php endif; ?>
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
    try {
        $html = calsys_newsletter_html($start, $events);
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
