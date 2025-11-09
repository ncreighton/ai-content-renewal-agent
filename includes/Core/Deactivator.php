<?php
/**
 * Fired during plugin deactivation.
 *
 * @package AIContentRenewal\Core
 */

namespace AIContentRenewal\Core;

/**
 * Deactivator class.
 */
class Deactivator {

    /**
     * Deactivate the plugin.
     *
     * Clears scheduled tasks.
     */
    public static function deactivate() {
        // Clear scheduled cron jobs
        $timestamp = wp_next_scheduled('ai_content_renewal_daily_scan');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'ai_content_renewal_daily_scan');
        }

        // Note: We don't delete options or tables on deactivation
        // Only on uninstall (in uninstall.php)
    }
}
