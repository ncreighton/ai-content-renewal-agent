<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package AIContentRenewalAgent
 */

// If uninstall not called from WordPress, exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Remove plugin data on uninstall.
 */
function ai_content_renewal_uninstall() {
    global $wpdb;

    // Delete options
    delete_option('ai_content_renewal_api_key');
    delete_option('ai_content_renewal_model');
    delete_option('ai_content_renewal_content_age_threshold');
    delete_option('ai_content_renewal_auto_update');
    delete_option('ai_content_renewal_post_types');
    delete_option('ai_content_renewal_min_word_count');
    delete_option('ai_content_renewal_excluded_categories');
    delete_option('ai_content_renewal_activated');
    delete_option('ai_content_renewal_version');

    // Delete post meta
    $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_ai_content_renewal%'");

    // Drop custom table
    $table_name = $wpdb->prefix . 'ai_content_renewal_logs';
    $wpdb->query("DROP TABLE IF EXISTS {$table_name}");

    // Clear scheduled events
    wp_clear_scheduled_hook('ai_content_renewal_daily_scan');
}

// Run the uninstall function
ai_content_renewal_uninstall();
