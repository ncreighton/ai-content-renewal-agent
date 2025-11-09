<?php
/**
 * Plugin Deactivator
 *
 * @package AIContentRenewal\Includes
 */

namespace AIContentRenewal\Includes;

/**
 * Fired during plugin deactivation
 */
class Deactivator {
    /**
     * Deactivation tasks
     */
    public static function deactivate() {
        // Clear scheduled events
        wp_clear_scheduled_hook('aicra_scheduled_renewal');
        wp_clear_scheduled_hook('aicra_cleanup_logs');
        wp_clear_scheduled_hook('aicra_analytics_update');

        // Flush rewrite rules
        flush_rewrite_rules();

        // Clear transients
        delete_transient('aicra_activation_redirect');
        delete_transient('aicra_analytics_cache');
        delete_transient('aicra_queue_cache');
    }
}
