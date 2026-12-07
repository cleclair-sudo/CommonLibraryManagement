<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_desk_pdf_table($schedule, $desk, $grid, $days) {
    ?>
    <h2><?php echo esc_html($schedule['desks'][$desk]); ?></h2>
    <table class="desk">
        <thead><tr>
            <th class="time"><?php esc_html_e('Time', 'community-calendar-study-rooms'); ?></th>
            <?php foreach ($days as $date => $hours) : ?>
                <th><?php echo esc_html(wp_date('D', calsys_desk_date($date)->getTimestamp(), wp_timezone())); ?><br><?php echo esc_html(wp_date('n/j', calsys_desk_date($date)->getTimestamp(), wp_timezone())); ?></th>
            <?php endforeach; ?>
        </tr></thead>
        <tbody>
            <?php foreach ($grid as $time => $row) : ?>
                <tr>
                    <th class="time"><?php echo esc_html(calsys_hours_input_value($time)); ?></th>
                    <?php foreach ($days as $date => $hours) :
                        $entry = $schedule['entries'][$desk . '|' . $date . '|' . $time] ?? array('staff' => array(), 'note' => '');
                        ?>
                        <?php if (!in_array($date, $row['dates'], true)) : ?>
                            <td class="closed">-</td>
                        <?php else : ?>
                            <td>
                                <?php echo esc_html(implode(' ', $entry['staff'])); ?>
                                <?php if ($entry['note'] !== '') : ?><div class="note"><?php echo esc_html($entry['note']); ?></div><?php endif; ?>
                            </td>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
}

function calsys_desk_pdf_html($schedule, $size) {
    $grid = calsys_desk_grid($schedule['days'], $schedule['breaks'] ?? array());
    $days = array_filter($schedule['days'], function ($hours) { return $hours['mode'] === 'open'; });
    $start = calsys_desk_date($schedule['week']);
    $end = $start->modify('+6 days');
    ob_start();
    ?>
    <!doctype html>
    <html><head><meta charset="utf-8"><style>
        @page { margin: 24pt; }
        body { font-family: DejaVu Sans, sans-serif; color: #17333a; font-size: <?php echo esc_attr(number_format($size, 1, '.', '')); ?>pt; }
        h1 { font-size: 17pt; margin: 0 0 3pt; }
        .week { color: #526372; font-size: 9pt; margin: 0 0 12pt; }
        .layout { width: 100%; table-layout: fixed; border-collapse: collapse; }
        .layout > tbody > tr > td { vertical-align: top; padding: 0 4pt; }
        h2 { font-size: 10pt; color: #175c66; margin: 0 0 6pt; }
        .desk { width: 100%; table-layout: fixed; border-collapse: collapse; }
        .desk th, .desk td { border: 0.5pt solid #d5e1e4; text-align: center; padding: 2pt 1pt; line-height: 1.2; overflow-wrap: break-word; }
        .desk thead th { background: #175c66; color: #fff; font-weight: bold; }
        .desk tbody th { background: #edf4f5; font-weight: normal; }
        .desk .time { width: 34pt; font-size: 6pt; }
        .desk td { font-weight: bold; }
        .desk .closed { background: #f1f3f4; color: #99a6ab; }
        .note { color: #526372; font-weight: normal; font-size: 6pt; }
        .hours { margin-top: 6pt; font-size: 6pt; color: #526372; line-height: 1.4; }
        .footer { margin-top: 10pt; font-size: 7pt; color: #526372; }
        .programs { margin-top: 10pt; padding: 8pt; background: #edf4f5; overflow-wrap: break-word; }
        .programs h2 { margin-bottom: 4pt; }
    </style></head><body>
        <h1><?php echo esc_html(get_bloginfo('name')); ?> &middot; <?php esc_html_e('Desk schedule', 'community-calendar-study-rooms'); ?></h1>
        <p class="week"><?php echo esc_html(wp_date('M j', $start->getTimestamp(), wp_timezone()) . ' - ' . wp_date('M j, Y', $end->getTimestamp(), wp_timezone())); ?></p>
        <?php if (!$days) : ?>
            <p><?php esc_html_e('The library is closed all week.', 'community-calendar-study-rooms'); ?></p>
        <?php else : ?>
            <table class="layout"><tbody><tr>
                <?php foreach (array_keys($schedule['desks']) as $desk) : ?>
                    <td><?php calsys_desk_pdf_table($schedule, $desk, $grid, $days); ?></td>
                <?php endforeach; ?>
            </tr></tbody></table>
        <?php endif; ?>
        <div class="hours">
            <?php foreach ($schedule['days'] as $date => $hours) : ?>
                <?php echo esc_html(wp_date('D', calsys_desk_date($date)->getTimestamp(), wp_timezone())); ?>:
                <?php echo esc_html($hours['mode'] === 'closed' ? __('Closed', 'community-calendar-study-rooms') : calsys_hours_input_value($hours['open']) . ' - ' . calsys_hours_input_value($hours['close'])); ?> &nbsp;
            <?php endforeach; ?>
        </div>
        <?php if (($schedule['programs'] ?? '') !== '') : ?>
            <div class="programs">
                <h2><?php esc_html_e('Programs this week', 'community-calendar-study-rooms'); ?></h2>
                <?php echo nl2br(esc_html($schedule['programs'])); ?>
            </div>
        <?php endif; ?>
        <p class="footer"><?php esc_html_e('CLM - Common Library Management', 'community-calendar-study-rooms'); ?></p>
        <?php if (!empty($schedule['outside_hours'])) : ?>
            <p class="footer"><?php esc_html_e('Retained assignments outside opening hours are not shown here. Review them in CLM > Desk schedule.', 'community-calendar-study-rooms'); ?></p>
        <?php endif; ?>
    </body></html>
    <?php
    return ob_get_clean();
}

function calsys_desk_pdf($schedule) {
    for ($size = 8.5; $size >= 6; $size -= 0.5) {
        $pdf = calsys_render_pdf(calsys_desk_pdf_html($schedule, $size), 'landscape', true);
        if (!is_wp_error($pdf) || $pdf->get_error_code() !== 'pdf_pages') {
            return $pdf;
        }
    }
    return $pdf;
}

function calsys_desk_download($schedule) {
    nocache_headers();
    header('X-CLM-Schedule-Version: ' . $schedule['version']);
    $pdf = calsys_desk_pdf($schedule);
    if (is_wp_error($pdf)) {
        calsys_desk_stop(new WP_Error('desk_pdf', sprintf(__('The week was saved, but the PDF could not be downloaded: %s', 'community-calendar-study-rooms'), $pdf->get_error_message())));
    }
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="CLM-desk-' . $schedule['week'] . '.pdf"');
    header('Content-Length: ' . strlen($pdf));
    echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    exit;
}
