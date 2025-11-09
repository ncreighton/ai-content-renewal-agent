<?php
/**
 * Settings Page
 *
 * @package AIContentRenewal\Admin
 */

namespace AIContentRenewal\Admin;

use AIContentRenewal\AIProviders\ProviderFactory;

/**
 * Handle plugin settings
 */
class Settings {
    public function __construct() {
        add_action('admin_init', [$this, 'register_settings']);
    }

    /**
     * Register settings
     */
    public function register_settings(): void {
        // AI Provider Settings
        register_setting('aicra_settings', 'aicra_ai_provider');
        register_setting('aicra_settings', 'aicra_ai_model');
        register_setting('aicra_settings', 'aicra_openai_api_key');
        register_setting('aicra_settings', 'aicra_anthropic_api_key');
        register_setting('aicra_settings', 'aicra_google_api_key');

        // Renewal Settings
        register_setting('aicra_settings', 'aicra_renewal_mode');
        register_setting('aicra_settings', 'aicra_auto_publish');
        register_setting('aicra_settings', 'aicra_preserve_images');
        register_setting('aicra_settings', 'aicra_preserve_links');
        register_setting('aicra_settings', 'aicra_update_seo');

        // Schedule Settings
        register_setting('aicra_settings', 'aicra_schedule_enabled');
        register_setting('aicra_settings', 'aicra_schedule_interval');
        register_setting('aicra_settings', 'aicra_min_post_age');
        register_setting('aicra_settings', 'aicra_batch_size');

        // Notification Settings
        register_setting('aicra_settings', 'aicra_notification_enabled');
        register_setting('aicra_settings', 'aicra_notification_email');
        register_setting('aicra_settings', 'aicra_notify_on_renewal');
        register_setting('aicra_settings', 'aicra_notify_on_error');

        // Advanced Settings
        register_setting('aicra_settings', 'aicra_enable_logging');
        register_setting('aicra_settings', 'aicra_cache_enabled');
        register_setting('aicra_settings', 'aicra_cache_ttl');
    }

    /**
     * Render settings page
     */
    public function render_settings(): void {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Save settings
        if (isset($_POST['aicra_save_settings'])) {
            check_admin_referer('aicra_settings');
            $this->save_settings();
            echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
        }

        $providers = ProviderFactory::get_all_providers();
        $current_provider = get_option('aicra_ai_provider', 'openai');

        require_once AICRA_PLUGIN_DIR . 'admin/views/settings.php';
    }

    /**
     * Save settings
     */
    private function save_settings(): void {
        $fields = [
            'aicra_ai_provider',
            'aicra_ai_model',
            'aicra_openai_api_key',
            'aicra_anthropic_api_key',
            'aicra_google_api_key',
            'aicra_renewal_mode',
            'aicra_auto_publish',
            'aicra_preserve_images',
            'aicra_preserve_links',
            'aicra_update_seo',
            'aicra_schedule_enabled',
            'aicra_schedule_interval',
            'aicra_min_post_age',
            'aicra_batch_size',
            'aicra_notification_enabled',
            'aicra_notification_email',
            'aicra_notify_on_renewal',
            'aicra_notify_on_error',
            'aicra_enable_logging',
            'aicra_cache_enabled',
            'aicra_cache_ttl',
        ];

        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $value = $_POST[$field];

                // Checkbox handling
                if (in_array($field, ['aicra_auto_publish', 'aicra_preserve_images', 'aicra_preserve_links',
                    'aicra_update_seo', 'aicra_schedule_enabled', 'aicra_notification_enabled',
                    'aicra_notify_on_renewal', 'aicra_notify_on_error', 'aicra_enable_logging', 'aicra_cache_enabled'])) {
                    $value = $value === '1';
                }

                // Sanitize
                if (strpos($field, 'api_key') !== false) {
                    $value = sanitize_text_field($value);
                } elseif (is_numeric($value)) {
                    $value = (int) $value;
                } elseif (is_string($value)) {
                    $value = sanitize_text_field($value);
                }

                update_option($field, $value);
            }
        }
    }
}
