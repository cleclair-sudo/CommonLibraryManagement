<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_career_save_application($career_id, $name, $email, $message, $attachments, $copy_requested) {
    global $wpdb;
    $saved = $wpdb->insert(calsys_table('career_applications'), array(
        'career_id' => $career_id,
        'career_title' => get_the_title($career_id),
        'applicant_name' => $name,
        'applicant_email' => $email,
        'message' => $message,
        'resume_name' => $attachments['resume']['file_name'] ?? '',
        'resume_data' => $attachments['resume']['file_data'] ?? '',
        'cover_name' => $attachments['cover']['file_name'] ?? '',
        'cover_data' => $attachments['cover']['file_data'] ?? '',
        'copy_requested' => $copy_requested ? 1 : 0,
        'notification_status' => 'pending',
        'created_at' => current_time('mysql'),
    ));
    if ($saved === false || !$wpdb->insert_id) {
        error_log('CommonCalendar: unable to save career application: ' . $wpdb->last_error);
        return false;
    }
    return (int) $wpdb->insert_id;
}

function calsys_career_application_notification_status($id, $status) {
    global $wpdb;
    $updated = $wpdb->update(
        calsys_table('career_applications'),
        array('notification_status' => $status),
        array('id' => $id),
        array('%s'),
        array('%d')
    );
    if ($updated === false) {
        error_log('CommonCalendar: unable to update career application notification status: ' . $wpdb->last_error);
    }
}

function calsys_career_applications_url($page = 1, $notice = '') {
    $args = array('page' => 'calsys-career-applications', 'calsys_careers_page' => $page);
    if ($notice !== '') {
        $args['calsys_career_applications_notice'] = $notice;
    }
    return add_query_arg($args, admin_url('admin.php'));
}

function calsys_career_application_views($views) {
    if (current_user_can('manage_options')) {
        $views['applications'] = '<a href="' . esc_url(calsys_career_applications_url()) . '">' .
            esc_html__('Saved applications', 'community-calendar-study-rooms') . '</a>';
    }
    return $views;
}
add_filter('views_edit-calsys_career', 'calsys_career_application_views');

function calsys_career_applications_panel() {
    if (!current_user_can('manage_options')) {
        return;
    }
    global $wpdb;
    $table = calsys_table('career_applications');
    $total = $wpdb->get_var("SELECT COUNT(*) FROM $table");
    if ($total === null || $wpdb->last_error) {
        error_log('CommonCalendar: unable to count career applications: ' . $wpdb->last_error);
        echo '<p role="alert">' . esc_html__('Saved applications could not be loaded. Check the site error log.', 'community-calendar-study-rooms') . '</p>';
        return;
    }
    $pages = max(1, (int) ceil((int) $total / 20));
    $requested = isset($_GET['calsys_careers_page']) && is_scalar($_GET['calsys_careers_page']) ? absint($_GET['calsys_careers_page']) : 1;
    $page = min($pages, max(1, $requested));
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT id, career_title, applicant_name, applicant_email, message, resume_name, cover_name, copy_requested, notification_status, created_at FROM $table ORDER BY id DESC LIMIT 20 OFFSET %d",
        ($page - 1) * 20
    ));
    if (!is_array($rows) || $wpdb->last_error) {
        error_log('CommonCalendar: unable to load career applications: ' . $wpdb->last_error);
        echo '<p role="alert">' . esc_html__('Saved applications could not be loaded. Check the site error log.', 'community-calendar-study-rooms') . '</p>';
        return;
    }
    $notice = isset($_GET['calsys_career_applications_notice']) && is_string($_GET['calsys_career_applications_notice'])
        ? sanitize_key(wp_unslash($_GET['calsys_career_applications_notice'])) : '';
    ?>
    <div class="wrap calsys-admin-page">
        <h1><?php esc_html_e('Saved applications', 'community-calendar-study-rooms'); ?> (<?php echo esc_html(number_format_i18n((int) $total)); ?>)</h1>
        <p><a href="<?php echo esc_url(admin_url('edit.php?post_type=calsys_career')); ?>"><?php esc_html_e('Back to job listings', 'community-calendar-study-rooms'); ?></a></p>
        <div class="calsys-career-applications">
        <p><?php esc_html_e('Only administrators can view and delete these applications. Copies and attachments remain until deleted.', 'community-calendar-study-rooms'); ?></p>
        <?php if ($notice === 'deleted') : ?>
            <p role="status"><?php esc_html_e('Application deleted.', 'community-calendar-study-rooms'); ?></p>
        <?php elseif ($notice === 'missing') : ?>
            <p role="alert"><?php esc_html_e('That application no longer exists.', 'community-calendar-study-rooms'); ?></p>
        <?php elseif ($notice === 'error') : ?>
            <p role="alert"><?php esc_html_e('The application could not be deleted. Check the site error log.', 'community-calendar-study-rooms'); ?></p>
        <?php endif; ?>
        <?php if (!$rows) : ?>
            <p><?php esc_html_e('No applications have been saved yet.', 'community-calendar-study-rooms'); ?></p>
        <?php endif; ?>
        <?php foreach ($rows as $row) : ?>
            <?php calsys_career_application_row($row, $page); ?>
        <?php endforeach; ?>
        <?php if ($pages > 1) : ?>
            <p>
                <?php if ($page > 1) : ?>
                    <a href="<?php echo esc_url(calsys_career_applications_url($page - 1)); ?>"><?php esc_html_e('Previous', 'community-calendar-study-rooms'); ?></a>
                <?php endif; ?>
                <?php echo esc_html(sprintf(__('Page %1$d of %2$d', 'community-calendar-study-rooms'), $page, $pages)); ?>
                <?php if ($page < $pages) : ?>
                    <a href="<?php echo esc_url(calsys_career_applications_url($page + 1)); ?>"><?php esc_html_e('Next', 'community-calendar-study-rooms'); ?></a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
        </div>
    </div>
    <?php
}

function calsys_career_application_row($row, $page) {
    $statuses = array(
        'pending' => __('Notification status unknown', 'community-calendar-study-rooms'),
        'sent' => __('Notification accepted by WordPress', 'community-calendar-study-rooms'),
        'failed' => __('Notification failed', 'community-calendar-study-rooms'),
    );
    $status = isset($statuses[$row->notification_status]) ? $statuses[$row->notification_status] : $statuses['pending'];
    ?>
    <details>
        <summary><?php echo esc_html($row->applicant_name . ' — ' . $row->career_title . ' — ' . $row->created_at); ?></summary>
        <p><strong><?php esc_html_e('Email:', 'community-calendar-study-rooms'); ?></strong> <a href="<?php echo esc_url('mailto:' . $row->applicant_email); ?>"><?php echo esc_html($row->applicant_email); ?></a></p>
        <p><strong><?php esc_html_e('Email notification:', 'community-calendar-study-rooms'); ?></strong> <?php echo esc_html($status); ?></p>
        <p><strong><?php esc_html_e('Applicant requested a copy:', 'community-calendar-study-rooms'); ?></strong> <?php echo esc_html($row->copy_requested ? __('Yes', 'community-calendar-study-rooms') : __('No', 'community-calendar-study-rooms')); ?></p>
        <p><strong><?php esc_html_e('Message:', 'community-calendar-study-rooms'); ?></strong><br><?php echo nl2br(esc_html($row->message)); ?></p>
        <?php foreach (array('resume' => $row->resume_name, 'cover' => $row->cover_name) as $field => $name) : ?>
            <?php if ($name !== '') :
                $url = add_query_arg(array('action' => 'calsys_career_download', 'id' => $row->id, 'file' => $field), admin_url('admin-post.php'));
                $url = wp_nonce_url($url, 'calsys_career_download_' . $row->id . '_' . $field);
                $label = $field === 'resume' ? __('Resume:', 'community-calendar-study-rooms') : __('Cover letter:', 'community-calendar-study-rooms');
                ?>
                <p><strong><?php echo esc_html($label); ?></strong> <a href="<?php echo esc_url($url); ?>"><?php echo esc_html($name); ?></a></p>
            <?php endif; ?>
        <?php endforeach; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('calsys_delete_career_application_' . $row->id); ?>
            <input type="hidden" name="action" value="calsys_delete_career_application">
            <input type="hidden" name="id" value="<?php echo esc_attr($row->id); ?>">
            <input type="hidden" name="return_page" value="<?php echo esc_attr($page); ?>">
            <button type="submit" class="button" onclick="return confirm('<?php echo esc_js(__('Permanently delete this application and its attachments?', 'community-calendar-study-rooms')); ?>');"><?php esc_html_e('Delete application', 'community-calendar-study-rooms'); ?></button>
        </form>
    </details>
    <?php
}

function calsys_career_download() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Only administrators can access applications.', 'community-calendar-study-rooms'), '', array('response' => 403));
    }
    $id = isset($_GET['id']) && is_scalar($_GET['id']) ? absint($_GET['id']) : 0;
    $field = isset($_GET['file']) && is_string($_GET['file']) ? wp_unslash($_GET['file']) : '';
    if (!$id || !in_array($field, array('resume', 'cover'), true)) {
        wp_die(esc_html__('That attachment does not exist.', 'community-calendar-study-rooms'), '', array('response' => 404));
    }
    check_admin_referer('calsys_career_download_' . $id . '_' . $field);
    global $wpdb;
    $file = $wpdb->get_row($wpdb->prepare(
        'SELECT ' . $field . '_name AS file_name, ' . $field . '_data AS file_data FROM ' . calsys_table('career_applications') . ' WHERE id = %d',
        $id
    ));
    if ($wpdb->last_error) {
        error_log('CommonCalendar: unable to load career application attachment: ' . $wpdb->last_error);
        wp_die(esc_html__('The attachment could not be loaded.', 'community-calendar-study-rooms'), '', array('response' => 500));
    }
    if (!$file || $file->file_name === '') {
        wp_die(esc_html__('That attachment no longer exists.', 'community-calendar-study-rooms'), '', array('response' => 404));
    }
    calsys_private_file_download($file->file_name, $file->file_data);
}
add_action('admin_post_calsys_career_download', 'calsys_career_download');

function calsys_delete_career_application() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Only administrators can delete applications.', 'community-calendar-study-rooms'), '', array('response' => 403));
    }
    $id = isset($_POST['id']) && is_scalar($_POST['id']) ? absint($_POST['id']) : 0;
    check_admin_referer('calsys_delete_career_application_' . $id);
    $page = isset($_POST['return_page']) && is_scalar($_POST['return_page']) ? max(1, absint($_POST['return_page'])) : 1;
    global $wpdb;
    $deleted = $wpdb->delete(calsys_table('career_applications'), array('id' => $id), array('%d'));
    if ($deleted === false) {
        error_log('CommonCalendar: unable to delete career application: ' . $wpdb->last_error);
        $notice = 'error';
    } else {
        $notice = $deleted ? 'deleted' : 'missing';
    }
    wp_safe_redirect(calsys_career_applications_url($page, $notice));
    exit;
}
add_action('admin_post_calsys_delete_career_application', 'calsys_delete_career_application');

function calsys_career_privacy_exporters($exporters) {
    $exporters['calsys-career-applications'] = array(
        'exporter_friendly_name' => __('CLM job applications', 'community-calendar-study-rooms'),
        'callback' => 'calsys_career_export_applications',
    );
    return $exporters;
}
add_filter('wp_privacy_personal_data_exporters', 'calsys_career_privacy_exporters');

function calsys_career_export_applications($email, $page = 1) {
    if (!is_email($email)) {
        return new WP_Error('calsys_career_invalid_email', __('A valid email address is required.', 'community-calendar-study-rooms'));
    }
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare(
        'SELECT id, career_title, applicant_name, applicant_email, message, resume_name, cover_name, copy_requested, created_at FROM ' . calsys_table('career_applications') . ' WHERE applicant_email = %s ORDER BY id LIMIT 50 OFFSET %d',
        $email, max(0, ((int) $page - 1) * 50)
    ));
    if (!is_array($rows) || $wpdb->last_error) {
        error_log('CommonCalendar: unable to export career applications: ' . $wpdb->last_error);
        return new WP_Error('calsys_career_export', __('Job applications could not be exported. Check the site error log.', 'community-calendar-study-rooms'));
    }
    $items = array();
    foreach ($rows as $row) {
        $items[] = array(
            'group_id' => 'calsys-career-applications',
            'group_label' => __('Job applications', 'community-calendar-study-rooms'),
            'item_id' => 'calsys-career-application-' . $row->id,
            'data' => array(
                array('name' => __('Position', 'community-calendar-study-rooms'), 'value' => $row->career_title),
                array('name' => __('Name', 'community-calendar-study-rooms'), 'value' => $row->applicant_name),
                array('name' => __('Email', 'community-calendar-study-rooms'), 'value' => $row->applicant_email),
                array('name' => __('Message', 'community-calendar-study-rooms'), 'value' => $row->message),
                array('name' => __('Resume filename', 'community-calendar-study-rooms'), 'value' => $row->resume_name),
                array('name' => __('Cover letter filename', 'community-calendar-study-rooms'), 'value' => $row->cover_name),
                array('name' => __('Copy requested', 'community-calendar-study-rooms'), 'value' => $row->copy_requested ? __('Yes', 'community-calendar-study-rooms') : __('No', 'community-calendar-study-rooms')),
                array('name' => __('Submitted at', 'community-calendar-study-rooms'), 'value' => $row->created_at),
            ),
        );
    }
    return array('data' => $items, 'done' => count($rows) < 50);
}

function calsys_career_privacy_erasers($erasers) {
    $erasers['calsys-career-applications'] = array(
        'eraser_friendly_name' => __('CLM job applications', 'community-calendar-study-rooms'),
        'callback' => 'calsys_career_erase_applications',
    );
    return $erasers;
}
add_filter('wp_privacy_personal_data_erasers', 'calsys_career_privacy_erasers');

function calsys_career_erase_applications($email, $page = 1) {
    if (!is_email($email)) {
        return array('items_removed' => false, 'items_retained' => true, 'messages' => array(__('A valid email address is required.', 'community-calendar-study-rooms')), 'done' => true);
    }
    global $wpdb;
    $deleted = $wpdb->query($wpdb->prepare(
        'DELETE FROM ' . calsys_table('career_applications') . ' WHERE applicant_email = %s LIMIT 100',
        $email
    ));
    if ($deleted === false) {
        error_log('CommonCalendar: unable to erase career applications: ' . $wpdb->last_error);
        return array('items_removed' => false, 'items_retained' => true, 'messages' => array(__('Job applications could not be erased. Check the site error log.', 'community-calendar-study-rooms')), 'done' => true);
    }
    return array('items_removed' => $deleted > 0, 'items_retained' => false, 'messages' => array(), 'done' => $deleted < 100);
}
