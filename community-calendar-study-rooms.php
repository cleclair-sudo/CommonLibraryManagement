<?php
/**
 * Plugin Name: CLM
 * Description: Publish events, accept registrations, and manage study room requests.
 * Version: 1.0.27
 * Author: Southern Maine Technology Initiative
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Update URI: https://github.com/cleclair-sudo/CommonLibraryManagement
 * Text Domain: community-calendar-study-rooms
 */

if (!defined('ABSPATH')) {
    exit;
}

define('CALSYS_VERSION', '1.0.27');
define('CALSYS_DB_VERSION', '40');
define('CALSYS_PLUGIN_FILE', __FILE__);

require_once __DIR__ . '/includes/core.php';
require_once __DIR__ . '/includes/updates.php';
require_once __DIR__ . '/includes/frontend-forms.php';
require_once __DIR__ . '/includes/admin-settings.php';
require_once __DIR__ . '/includes/site-export.php';
require_once __DIR__ . '/includes/calendar-import.php';
require_once __DIR__ . '/includes/admin-management.php';
require_once __DIR__ . '/includes/social-media.php';
require_once __DIR__ . '/includes/room-hours.php';
require_once __DIR__ . '/includes/room-validation.php';
require_once __DIR__ . '/includes/equipment.php';
require_once __DIR__ . '/includes/events.php';
require_once __DIR__ . '/includes/event-series.php';
require_once __DIR__ . '/includes/room-series.php';
require_once __DIR__ . '/includes/room-actions.php';
require_once __DIR__ . '/includes/registrations.php';
require_once __DIR__ . '/includes/waitlist.php';
require_once __DIR__ . '/includes/calendars.php';
require_once __DIR__ . '/includes/tasks.php';
require_once __DIR__ . '/includes/files.php';
require_once __DIR__ . '/includes/careers.php';
require_once __DIR__ . '/includes/careers-applications.php';
require_once __DIR__ . '/includes/communication.php';
require_once __DIR__ . '/includes/wiki.php';
require_once __DIR__ . '/includes/alert-banner.php';
require_once __DIR__ . '/includes/personal-calendars.php';
require_once __DIR__ . '/includes/pwa.php';
require_once __DIR__ . '/includes/push.php';
require_once __DIR__ . '/includes/ical.php';
require_once __DIR__ . '/includes/privacy.php';
require_once __DIR__ . '/includes/reports.php';
require_once __DIR__ . '/includes/newsletter.php';
require_once __DIR__ . '/includes/desk-schedule.php';
require_once __DIR__ . '/includes/desk-schedule-pdf.php';
