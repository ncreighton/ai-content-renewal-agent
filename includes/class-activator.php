<?php
/**
 * Plugin Activator
 *
 * @package AIContentRenewal\Includes
 */

namespace AIContentRenewal\Includes;

use AIContentRenewal\Database\Database;
use AIContentRenewal\Database\Migrations;

/**
 * Fired during plugin activation
 */
class Activator {
    /**
     * Activation tasks
     */
    public static function activate() {
        // Check PHP version
        if (version_compare(PHP_VERSION, '8.0', '<')) {
            deactivate_plugins(AICRA_PLUGIN_BASENAME);
            wp_die(
                esc_html__('This plugin requires PHP 8.0 or higher.', 'ai-content-renewal-agent'),
                esc_html__('Plugin Activation Error', 'ai-content-renewal-agent'),
                ['back_link' => true]
            );
        }

        // Check WordPress version
        if (version_compare(get_bloginfo('version'), '6.0', '<')) {
            deactivate_plugins(AICRA_PLUGIN_BASENAME);
            wp_die(
                esc_html__('This plugin requires WordPress 6.0 or higher.', 'ai-content-renewal-agent'),
                esc_html__('Plugin Activation Error', 'ai-content-renewal-agent'),
                ['back_link' => true]
            );
        }

        // Create database tables
        $database = new Database();
        $database->create_tables();

        // Run migrations
        $migrations = new Migrations();
        $migrations->run();

        // Set default options
        self::set_default_options();

        // Schedule cron events
        self::schedule_events();

        // Set activation flag
        set_transient('aicra_activation_redirect', true, 30);

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Set default plugin options
     */
    private static function set_default_options() {
        $defaults = [
            'aicra_version' => AICRA_VERSION,
            'aicra_ai_provider' => 'openai',
            'aicra_ai_model' => 'gpt-4-turbo-preview',
            'aicra_auto_publish' => false,
            'aicra_renewal_mode' => 'refresh',
            'aicra_schedule_enabled' => false,
            'aicra_schedule_interval' => 'weekly',
            'aicra_min_post_age' => 180, // days
            'aicra_batch_size' => 5,
            'aicra_preserve_images' => true,
            'aicra_preserve_links' => true,
            'aicra_update_seo' => true,
            'aicra_notification_email' => get_option('admin_email'),
            'aicra_enable_logging' => true,
            'aicra_cache_enabled' => true,
            'aicra_cache_ttl' => 3600,
        ];

        foreach ($defaults as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
            }
        }
    }

    /**
     * Schedule cron events
     */
    private static function schedule_events() {
        // Clear existing schedules
        wp_clear_scheduled_hook('aicra_scheduled_renewal');
        wp_clear_scheduled_hook('aicra_cleanup_logs');
        wp_clear_scheduled_hook('aicra_analytics_update');

        // Schedule renewal check (hourly)
        if (!wp_next_scheduled('aicra_scheduled_renewal')) {
            wp_schedule_event(time(), 'hourly', 'aicra_scheduled_renewal');
        }

        // Schedule log cleanup (daily)
        if (!wp_next_scheduled('aicra_cleanup_logs')) {
            wp_schedule_event(time(), 'daily', 'aicra_cleanup_logs');
        }

        // Schedule analytics update (daily)
        if (!wp_next_scheduled('aicra_analytics_update')) {
            wp_schedule_event(time(), 'daily', 'aicra_analytics_update');
        }
    }
}
