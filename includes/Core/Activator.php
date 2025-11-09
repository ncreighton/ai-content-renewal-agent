<?php
/**
 * Fired during plugin activation.
 *
 * @package AIContentRenewal\Core
 */

namespace AIContentRenewal\Core;

/**
 * Activator class.
 */
class Activator {

    /**
     * Activate the plugin.
     *
     * Creates necessary database tables and sets default options.
     */
    public static function activate() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'ai_content_renewal_logs';

        // Create logs table
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            post_id bigint(20) NOT NULL,
            action varchar(50) NOT NULL,
            details longtext,
            status varchar(20) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY post_id (post_id),
            KEY created_at (created_at)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        // Set default options if they don't exist
        if (!get_option('ai_content_renewal_api_key')) {
            add_option('ai_content_renewal_api_key', '');
        }

        if (!get_option('ai_content_renewal_model')) {
            add_option('ai_content_renewal_model', 'claude-3-5-sonnet-20241022');
        }

        if (!get_option('ai_content_renewal_content_age_threshold')) {
            add_option('ai_content_renewal_content_age_threshold', '180'); // 6 months
        }

        if (!get_option('ai_content_renewal_auto_update')) {
            add_option('ai_content_renewal_auto_update', 'no');
        }

        if (!get_option('ai_content_renewal_post_types')) {
            add_option('ai_content_renewal_post_types', array('post'));
        }

        // Schedule cron job for automatic content analysis
        if (!wp_next_scheduled('ai_content_renewal_daily_scan')) {
            wp_schedule_event(time(), 'daily', 'ai_content_renewal_daily_scan');
        }

        // Set activation flag
        add_option('ai_content_renewal_activated', current_time('mysql'));
        add_option('ai_content_renewal_version', AI_CONTENT_RENEWAL_VERSION);
    }
}
