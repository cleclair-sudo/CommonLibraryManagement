<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_careers_register() {
    $caps = array_fill_keys(array(
        'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts',
        'delete_posts', 'delete_private_posts', 'delete_published_posts',
        'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts',
    ), 'manage_options');
    register_post_type('calsys_career', array(
        'labels' => array(
            'name' => __('Careers', 'community-calendar-study-rooms'),
            'singular_name' => __('Job listing', 'community-calendar-study-rooms'),
            'add_new_item' => __('Add job listing', 'community-calendar-study-rooms'),
            'edit_item' => __('Edit job listing', 'community-calendar-study-rooms'),
            'all_items' => __('Job listings', 'community-calendar-study-rooms'),
        ),
        'public' => true,
        'show_ui' => true,
        'show_in_menu' => false,
        'has_archive' => false,
        'rewrite' => array('slug' => 'clm-career'),
        'supports' => array('title', 'editor', 'revisions'),
        'map_meta_cap' => true,
        'capabilities' => $caps,
    ));
}
add_action('init', 'calsys_careers_register');

function calsys_careers_rewrite_rules() {
    if (get_option('calsys_careers_rewrite_version') !== '1') {
        flush_rewrite_rules(false);
        update_option('calsys_careers_rewrite_version', '1');
    }
}
add_action('init', 'calsys_careers_rewrite_rules', 20);

function calsys_careers_deactivate() {
    if (post_type_exists('calsys_career')) {
        unregister_post_type('calsys_career');
    }
    flush_rewrite_rules(false);
    delete_option('calsys_careers_rewrite_version');
}
register_deactivation_hook(CALSYS_PLUGIN_FILE, 'calsys_careers_deactivate');

function calsys_careers_settings() {
    $settings = get_option('calsys_careers_settings', array());
    return wp_parse_args(is_array($settings) ? $settings : array(), array(
        'email' => '',
        'heading' => __('Apply Now', 'community-calendar-study-rooms'),
        'text' => __('Applications will be accepted until the position is filled. To apply, email a cover letter and resume to {email}, or fill out the form below.', 'community-calendar-study-rooms'),
        'allow_copy' => '0',
        'colors' => array(),
    ));
}

function calsys_careers_emails($value) {
    if (!is_string($value)) {
        return false;
    }
    if (trim($value) === '') {
        return array();
    }
    $emails = array();
    foreach (preg_split('/[,\r\n]+/', $value) as $email) {
        $email = trim($email);
        if ($email === '') {
            continue;
        }
        if (!is_email($email)) {
            return false;
        }
        $emails[] = sanitize_email($email);
    }
    return $emails ? array_values(array_unique($emails)) : false;
}

function calsys_careers_color_labels() {
    return array(
        'heading' => __('Listing and description headings', 'community-calendar-study-rooms'),
        'text' => __('Listing and description text', 'community-calendar-study-rooms'),
        'link' => __('Links and buttons', 'community-calendar-study-rooms'),
        'list_background' => __('Listings background', 'community-calendar-study-rooms'),
        'card_background' => __('Job card background', 'community-calendar-study-rooms'),
        'apply_background' => __('Application section background', 'community-calendar-study-rooms'),
        'apply_text' => __('Application section text', 'community-calendar-study-rooms'),
        'form_background' => __('Application form background', 'community-calendar-study-rooms'),
        'form_text' => __('Application form text and borders', 'community-calendar-study-rooms'),
    );
}

function calsys_careers_settings_panel() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $settings = calsys_careers_settings();
    $notice = isset($_GET['calsys_careers_notice']) ? sanitize_key(wp_unslash($_GET['calsys_careers_notice'])) : '';
    ?>
    <section class="calsys-settings-card" id="calsys-settings-careers">
        <h2><?php esc_html_e('Careers', 'community-calendar-study-rooms'); ?></h2>
        <p><?php esc_html_e('Applications for all job listings are emailed to these addresses.', 'community-calendar-study-rooms'); ?></p>
        <p><strong><?php esc_html_e('Careers shortcode:', 'community-calendar-study-rooms'); ?></strong> <code>[calsys_careers]</code></p>
        <p class="description"><?php esc_html_e('Add this shortcode to a page to show open positions.', 'community-calendar-study-rooms'); ?></p>
        <?php if ($notice === 'saved') : ?>
            <p role="status"><?php esc_html_e('Careers settings saved.', 'community-calendar-study-rooms'); ?></p>
        <?php elseif ($notice === 'error') : ?>
            <p role="alert"><?php esc_html_e('Careers settings could not be saved. Check the email addresses, heading, and colors, then try again.', 'community-calendar-study-rooms'); ?></p>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('calsys_save_careers_settings'); ?>
            <input type="hidden" name="action" value="calsys_save_careers_settings">
            <table class="form-table" role="presentation"><tbody>
                <tr>
                    <th scope="row"><label for="calsys-careers-email"><?php esc_html_e('Application emails', 'community-calendar-study-rooms'); ?></label></th>
                    <td><textarea class="large-text" id="calsys-careers-email" name="email" rows="3"><?php echo esc_textarea($settings['email']); ?></textarea>
                        <p class="description"><?php esc_html_e('Enter one address per line or separate addresses with commas. The first address is used for {email} in the instructions and for replies to applicant copies. The application form is unavailable until an address is saved.', 'community-calendar-study-rooms'); ?></p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="calsys-careers-heading"><?php esc_html_e('Application heading', 'community-calendar-study-rooms'); ?></label></th>
                    <td><input class="regular-text" id="calsys-careers-heading" name="heading" value="<?php echo esc_attr($settings['heading']); ?>" required></td>
                </tr>
                <tr>
                    <th scope="row"><label for="calsys-careers-text"><?php esc_html_e('Application instructions', 'community-calendar-study-rooms'); ?></label></th>
                    <td><textarea class="large-text" id="calsys-careers-text" name="text" rows="5"><?php echo esc_textarea($settings['text']); ?></textarea>
                        <p class="description"><?php esc_html_e('Use {email} to insert the first application email address.', 'community-calendar-study-rooms'); ?></p></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Applicant copy', 'community-calendar-study-rooms'); ?></th>
                    <td><label><input type="checkbox" name="allow_copy" value="1" <?php checked($settings['allow_copy'], '1'); ?>>
                        <?php esc_html_e('Let applicants request an emailed copy of their application and attachments', 'community-calendar-study-rooms'); ?></label></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Colors', 'community-calendar-study-rooms'); ?></th>
                    <td><p class="description"><?php esc_html_e('Leave a color blank to use the theme color where available. Choose contrasting text and background colors for readability.', 'community-calendar-study-rooms'); ?></p></td>
                </tr>
                <?php foreach (calsys_careers_color_labels() as $key => $label) :
                    $value = isset($settings['colors'][$key]) && is_string($settings['colors'][$key]) ? $settings['colors'][$key] : '';
                    ?>
                    <tr>
                        <th scope="row"><label for="calsys-careers-color-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
                        <td><input class="calsys-color-picker" id="calsys-careers-color-<?php echo esc_attr($key); ?>" type="text" name="colors[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($value); ?>" placeholder="<?php esc_attr_e('Theme default', 'community-calendar-study-rooms'); ?>"></td>
                    </tr>
                <?php endforeach; ?>
            </tbody></table>
            <p><button class="button button-primary" type="submit"><?php esc_html_e('Save Careers settings', 'community-calendar-study-rooms'); ?></button></p>
        </form>
    </section>
    <?php
}

function calsys_save_careers_settings() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Only administrators can change Careers settings.', 'community-calendar-study-rooms'), '', array('response' => 403));
    }
    check_admin_referer('calsys_save_careers_settings');
    $email = isset($_POST['email']) && is_string($_POST['email']) ? trim(wp_unslash($_POST['email'])) : '';
    $emails = calsys_careers_emails($email);
    $heading = isset($_POST['heading']) && is_string($_POST['heading']) ? sanitize_text_field(wp_unslash($_POST['heading'])) : '';
    $text = isset($_POST['text']) && is_string($_POST['text']) ? sanitize_textarea_field(wp_unslash($_POST['text'])) : '';
    $allow_copy = isset($_POST['allow_copy']) && $_POST['allow_copy'] === '1' ? '1' : '0';
    $posted_colors = isset($_POST['colors']) && is_array($_POST['colors']) ? wp_unslash($_POST['colors']) : array();
    $colors = array();
    $valid_colors = true;
    foreach (calsys_careers_color_labels() as $key => $label) {
        $raw = $posted_colors[$key] ?? '';
        if (!is_string($raw)) {
            $valid_colors = false;
            break;
        }
        $raw = trim($raw);
        if ($raw === '') {
            continue;
        }
        $color = sanitize_hex_color($raw);
        if (!$color) {
            $valid_colors = false;
            break;
        }
        $colors[$key] = $color;
    }
    $notice = 'error';
    if ($emails !== false && $heading !== '' && $valid_colors) {
        $settings = array('email' => implode("\n", $emails), 'heading' => $heading, 'text' => $text, 'allow_copy' => $allow_copy, 'colors' => $colors);
        update_option('calsys_careers_settings', $settings);
        if (get_option('calsys_careers_settings') === $settings) {
            $notice = 'saved';
        } else {
            error_log('CommonCalendar: unable to save Careers settings.');
        }
    }
    $url = add_query_arg(array('page' => 'calsys-settings', 'calsys_careers_notice' => $notice), admin_url('admin.php'));
    wp_safe_redirect($url . '#calsys-settings-careers');
    exit;
}
add_action('admin_post_calsys_save_careers_settings', 'calsys_save_careers_settings');

function calsys_careers_style() {
    $path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-careers.css';
    wp_enqueue_style('calsys-careers', plugins_url('assets/calendar-careers.css', CALSYS_PLUGIN_FILE), array(), file_exists($path) ? (string) filemtime($path) : CALSYS_VERSION);
    static $colors_added = false;
    if ($colors_added) {
        return;
    }
    $colors_added = true;
    $settings = calsys_careers_settings();
    $colors = is_array($settings['colors']) ? $settings['colors'] : array();
    $rules = '';
    foreach (calsys_careers_color_labels() as $key => $label) {
        $color = isset($colors[$key]) && is_string($colors[$key]) ? sanitize_hex_color($colors[$key]) : '';
        if ($color) {
            $rules .= '--calsys-career-' . str_replace('_', '-', $key) . ':' . $color . ';';
        }
    }
    if ($rules !== '') {
        wp_add_inline_style('calsys-careers', '.calsys-careers, body.single-calsys_career {' . $rules . '}');
    }
}

function calsys_careers_single_style() {
    if (is_singular('calsys_career')) {
        calsys_careers_style();
    }
}
add_action('wp_enqueue_scripts', 'calsys_careers_single_style');

function calsys_careers_shortcode() {
    calsys_careers_style();
    $jobs = get_posts(array(
        'post_type' => 'calsys_career',
        'post_status' => 'publish',
        'has_password' => false,
        'numberposts' => -1,
        'orderby' => 'date',
        'order' => 'DESC',
    ));
    ob_start();
    ?>
    <div class="calsys-careers">
        <p class="calsys-careers-eyebrow"><?php esc_html_e('Apply Now', 'community-calendar-study-rooms'); ?></p>
        <h2><?php esc_html_e('Current Open Positions', 'community-calendar-study-rooms'); ?></h2>
        <?php if (!$jobs) : ?>
            <p><?php esc_html_e('There are no open positions at this time.', 'community-calendar-study-rooms'); ?></p>
        <?php endif; ?>
        <?php foreach ($jobs as $job) : ?>
            <article class="calsys-career-card">
                <h3><a href="<?php echo esc_url(get_permalink($job)); ?>"><?php echo esc_html(get_the_title($job)); ?></a></h3>
                <p><?php echo esc_html(wp_trim_words(wp_strip_all_tags(strip_shortcodes($job->post_content)), 35, '…')); ?></p>
                <a class="calsys-career-link" href="<?php echo esc_url(get_permalink($job)); ?>" aria-label="<?php echo esc_attr(sprintf(__('Learn more about %s', 'community-calendar-study-rooms'), get_the_title($job))); ?>"><?php esc_html_e('Learn More', 'community-calendar-study-rooms'); ?> <span aria-hidden="true">&rarr;</span></a>
            </article>
        <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('calsys_careers', 'calsys_careers_shortcode');

function calsys_careers_application_form($post_id) {
    $settings = calsys_careers_settings();
    $emails = calsys_careers_emails($settings['email']);
    if ($emails) {
        $path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-careers.js';
        wp_enqueue_script('calsys-careers', plugins_url('assets/calendar-careers.js', CALSYS_PLUGIN_FILE), array(), file_exists($path) ? (string) filemtime($path) : CALSYS_VERSION, true);
    }
    ob_start();
    ?>
    <section class="calsys-career-apply">
        <h2><?php echo esc_html($settings['heading']); ?></h2>
        <?php if (!$emails) : ?>
            <p><?php esc_html_e('Online applications are currently unavailable. Please contact the library.', 'community-calendar-study-rooms'); ?></p>
        <?php else : ?>
            <p class="calsys-career-instructions"><?php echo nl2br(esc_html(str_replace('{email}', $emails[0], $settings['text']))); ?></p>
            <?php if (isset($_GET['calsys_application']) && $_GET['calsys_application'] === 'copy_failed') : ?>
                <p role="alert"><?php esc_html_e('Your application was sent to the library, but your copy could not be sent.', 'community-calendar-study-rooms'); ?></p>
            <?php elseif (isset($_GET['calsys_application']) && $_GET['calsys_application'] === 'sent') : ?>
                <p role="status"><?php esc_html_e('Your application has been sent. Thank you!', 'community-calendar-study-rooms'); ?></p>
            <?php else : ?>
                <form class="calsys-career-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-nonce-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>">
                    <input type="hidden" name="action" value="calsys_apply_career">
                    <input type="hidden" name="career_id" value="<?php echo esc_attr($post_id); ?>">
                    <?php wp_nonce_field('calsys_apply_career_' . $post_id); ?>
                    <label for="calsys-career-name"><?php esc_html_e('Your name', 'community-calendar-study-rooms'); ?></label>
                    <input id="calsys-career-name" name="name" type="text" maxlength="200" required>
                    <label for="calsys-career-email"><?php esc_html_e('Your email', 'community-calendar-study-rooms'); ?></label>
                    <input id="calsys-career-email" name="email" type="email" maxlength="254" required>
                    <label for="calsys-career-message"><?php esc_html_e('Message (paste your cover letter or attach it below)', 'community-calendar-study-rooms'); ?></label>
                    <textarea id="calsys-career-message" name="message" rows="5" maxlength="50000" required></textarea>
                    <p class="calsys-career-attachment-note"><?php esc_html_e('Optional attachments: PDF, DOC, or DOCX, up to 5 MB each.', 'community-calendar-study-rooms'); ?></p>
                    <label for="calsys-career-resume"><?php esc_html_e('Resume', 'community-calendar-study-rooms'); ?></label>
                    <input id="calsys-career-resume" name="resume" type="file" accept=".pdf,.doc,.docx">
                    <label for="calsys-career-cover"><?php esc_html_e('Cover letter', 'community-calendar-study-rooms'); ?></label>
                    <input id="calsys-career-cover" name="cover" type="file" accept=".pdf,.doc,.docx">
                    <?php if ($settings['allow_copy'] === '1') : ?>
                        <label class="calsys-career-copy"><input name="send_copy" type="checkbox" value="1"> <?php esc_html_e('Email me a copy of my application and attachments', 'community-calendar-study-rooms'); ?></label>
                    <?php endif; ?>
                    <p class="calsys-career-attachment-note"><?php esc_html_e('Your application and attachments are stored for review by administrators.', 'community-calendar-study-rooms'); ?></p>
                    <p role="alert" data-calsys-career-error hidden><?php esc_html_e('Could not prepare your application. Please check your connection and try again, or contact the library.', 'community-calendar-study-rooms'); ?></p>
                    <button type="submit"><?php esc_html_e('Submit Application', 'community-calendar-study-rooms'); ?></button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </section>
    <?php
    return ob_get_clean();
}

function calsys_careers_content($content) {
    if (is_singular('calsys_career') && in_the_loop() && is_main_query() &&
        get_post_status() === 'publish' && get_post_field('post_password', get_the_ID()) === '') {
        return '<div class="calsys-career-description">' . $content . '</div>' . calsys_careers_application_form(get_the_ID());
    }
    return $content;
}
add_filter('the_content', 'calsys_careers_content');

function calsys_career_is_open($post_id) {
    return $post_id && get_post_type($post_id) === 'calsys_career' &&
        get_post_status($post_id) === 'publish' && get_post_field('post_password', $post_id) === '';
}

function calsys_career_application_nonce() {
    $post_id = isset($_POST['career_id']) && is_scalar($_POST['career_id']) ? absint($_POST['career_id']) : 0;
    if (!calsys_career_is_open($post_id)) {
        wp_send_json_error(array('message' => __('This job listing is no longer available.', 'community-calendar-study-rooms')), 404);
    }
    nocache_headers();
    wp_send_json_success(array('nonce' => wp_create_nonce('calsys_apply_career_' . $post_id)));
}
add_action('wp_ajax_calsys_career_application_nonce', 'calsys_career_application_nonce');
add_action('wp_ajax_nopriv_calsys_career_application_nonce', 'calsys_career_application_nonce');

function calsys_apply_career() {
    $post_id = isset($_POST['career_id']) && is_scalar($_POST['career_id']) ? absint($_POST['career_id']) : 0;
    if (!calsys_career_is_open($post_id)) {
        wp_die(esc_html__('This job listing is no longer available.', 'community-calendar-study-rooms'), '', array('response' => 404, 'back_link' => true));
    }
    check_admin_referer('calsys_apply_career_' . $post_id);
    $settings = calsys_careers_settings();
    $emails = calsys_careers_emails($settings['email']);
    if (!$emails) {
        wp_die(esc_html__('Online applications are currently unavailable. Please contact the library.', 'community-calendar-study-rooms'), '', array('response' => 503, 'back_link' => true));
    }
    $name = isset($_POST['name']) && is_string($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $email = isset($_POST['email']) && is_string($_POST['email']) ? trim(wp_unslash($_POST['email'])) : '';
    $message = isset($_POST['message']) && is_string($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';
    if ($name === '' || strlen($name) > 200 || !is_email($email) || strlen($email) > 254 || $message === '' || strlen($message) > 50000) {
        wp_die(esc_html__('Enter your name, a valid email address, and a message of no more than 50,000 characters.', 'community-calendar-study-rooms'), '', array('response' => 400, 'back_link' => true));
    }
    $mimes = array(
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    );
    $attachments = array();
    foreach (array('resume', 'cover') as $field) {
        $file = calsys_private_attachment($field, $mimes);
        if (is_wp_error($file)) {
            wp_die(esc_html($file->get_error_message()), '', array('response' => 400, 'back_link' => true));
        }
        if ($file['file_data'] !== '') {
            $attachments[$field] = $file;
        }
    }
    $send_copy = $settings['allow_copy'] === '1' && isset($_POST['send_copy']) && $_POST['send_copy'] === '1';
    $application_id = calsys_career_save_application($post_id, $name, $email, $message, $attachments, $send_copy);
    if (!$application_id) {
        wp_die(esc_html__('Your application could not be saved or sent. Please contact the library directly.', 'community-calendar-study-rooms'), '', array('response' => 500, 'back_link' => true));
    }
    $add_attachments = function ($mailer) use ($attachments) {
        foreach ($attachments as $file) {
            $mailer->addStringAttachment(base64_decode($file['file_data']), $file['file_name'], 'base64', $file['file_type']);
        }
    };
    $subject = sprintf(__('Job application: %s', 'community-calendar-study-rooms'), get_the_title($post_id));
    $body = sprintf("Name: %s\nEmail: %s\nPosition: %s\n\n%s", $name, $email, get_the_title($post_id), $message);
    $sender_name = function () {
        return 'Career Application';
    };
    $headers = array('Content-Type: text/plain; charset=UTF-8');
    $mail_settings = calsys_get_settings()['email_settings'];
    if ($mail_settings['from_email'] !== '') {
        $headers[] = 'From: ' . $mail_settings['from_email'];
    }
    add_action('phpmailer_init', $add_attachments);
    add_filter('wp_mail_from_name', $sender_name, 999);
    $copy_sent = true;
    try {
        $sent = wp_mail($emails, $subject, $body, array_merge($headers, array('Reply-To: ' . sanitize_email($email))));
        if ($sent && $send_copy) {
            $copy_sent = wp_mail($email, $subject, $body, array_merge($headers, array('Reply-To: ' . $emails[0])));
        }
    } finally {
        remove_action('phpmailer_init', $add_attachments);
        remove_filter('wp_mail_from_name', $sender_name, 999);
    }
    calsys_career_application_notification_status($application_id, $sent ? 'sent' : 'failed');
    if (!$sent) {
        error_log('CommonCalendar: unable to send a job application.');
        wp_die(esc_html__('Your application was saved, but the email notification could not be sent. Please contact the library before submitting again.', 'community-calendar-study-rooms'), '', array('response' => 500));
    }
    if (!$copy_sent) {
        error_log('CommonCalendar: unable to send a job application copy.');
    }
    wp_safe_redirect(add_query_arg('calsys_application', $copy_sent ? 'sent' : 'copy_failed', get_permalink($post_id)));
    exit;
}
add_action('admin_post_calsys_apply_career', 'calsys_apply_career');
add_action('admin_post_nopriv_calsys_apply_career', 'calsys_apply_career');
