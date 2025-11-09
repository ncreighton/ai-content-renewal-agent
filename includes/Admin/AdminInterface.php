<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @package AIContentRenewal\Admin
 */

namespace AIContentRenewal\Admin;

use AIContentRenewal\API\AnthropicClient;
use AIContentRenewal\Analysis\ContentAnalyzer;

/**
 * Admin interface class.
 */
class AdminInterface {

    /**
     * The ID of this plugin.
     *
     * @var string
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @var string
     */
    private $version;

    /**
     * Initialize the class.
     *
     * @param string $plugin_name The name of this plugin.
     * @param string $version     The version of this plugin.
     */
    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    /**
     * Register the stylesheets for the admin area.
     */
    public function enqueue_styles() {
        if ($this->is_plugin_page()) {
            wp_enqueue_style(
                $this->plugin_name,
                AI_CONTENT_RENEWAL_URL . 'assets/css/admin.css',
                array(),
                $this->version,
                'all'
            );
        }
    }

    /**
     * Register the JavaScript for the admin area.
     */
    public function enqueue_scripts() {
        if ($this->is_plugin_page()) {
            wp_enqueue_script(
                $this->plugin_name,
                AI_CONTENT_RENEWAL_URL . 'assets/js/admin.js',
                array('jquery'),
                $this->version,
                false
            );

            wp_localize_script(
                $this->plugin_name,
                'aiContentRenewal',
                array(
                    'ajax_url' => admin_url('admin-ajax.php'),
                    'nonce' => wp_create_nonce('ai_content_renewal_nonce'),
                )
            );
        }
    }

    /**
     * Check if we're on a plugin page.
     *
     * @return bool
     */
    private function is_plugin_page() {
        $screen = get_current_screen();
        return $screen && strpos($screen->id, 'ai-content-renewal') !== false;
    }

    /**
     * Add plugin admin menu.
     */
    public function add_plugin_admin_menu() {
        add_menu_page(
            __('AI Content Renewal', 'ai-content-renewal-agent'),
            __('AI Content Renewal', 'ai-content-renewal-agent'),
            'manage_options',
            'ai-content-renewal',
            array($this, 'display_plugin_dashboard'),
            'dashicons-update',
            30
        );

        add_submenu_page(
            'ai-content-renewal',
            __('Dashboard', 'ai-content-renewal-agent'),
            __('Dashboard', 'ai-content-renewal-agent'),
            'manage_options',
            'ai-content-renewal',
            array($this, 'display_plugin_dashboard')
        );

        add_submenu_page(
            'ai-content-renewal',
            __('Content Analysis', 'ai-content-renewal-agent'),
            __('Content Analysis', 'ai-content-renewal-agent'),
            'manage_options',
            'ai-content-renewal-analysis',
            array($this, 'display_content_analysis')
        );

        add_submenu_page(
            'ai-content-renewal',
            __('Settings', 'ai-content-renewal-agent'),
            __('Settings', 'ai-content-renewal-agent'),
            'manage_options',
            'ai-content-renewal-settings',
            array($this, 'display_plugin_settings')
        );

        add_submenu_page(
            'ai-content-renewal',
            __('Activity Log', 'ai-content-renewal-agent'),
            __('Activity Log', 'ai-content-renewal-agent'),
            'manage_options',
            'ai-content-renewal-logs',
            array($this, 'display_activity_logs')
        );
    }

    /**
     * Display the plugin dashboard.
     */
    public function display_plugin_dashboard() {
        require_once AI_CONTENT_RENEWAL_PATH . 'includes/Admin/views/dashboard.php';
    }

    /**
     * Display content analysis page.
     */
    public function display_content_analysis() {
        require_once AI_CONTENT_RENEWAL_PATH . 'includes/Admin/views/analysis.php';
    }

    /**
     * Display the plugin settings page.
     */
    public function display_plugin_settings() {
        require_once AI_CONTENT_RENEWAL_PATH . 'includes/Admin/views/settings.php';
    }

    /**
     * Display activity logs page.
     */
    public function display_activity_logs() {
        require_once AI_CONTENT_RENEWAL_PATH . 'includes/Admin/views/logs.php';
    }

    /**
     * Register plugin settings.
     */
    public function register_settings() {
        register_setting('ai_content_renewal_settings', 'ai_content_renewal_api_key');
        register_setting('ai_content_renewal_settings', 'ai_content_renewal_model');
        register_setting('ai_content_renewal_settings', 'ai_content_renewal_content_age_threshold');
        register_setting('ai_content_renewal_settings', 'ai_content_renewal_auto_update');
        register_setting('ai_content_renewal_settings', 'ai_content_renewal_post_types');
        register_setting('ai_content_renewal_settings', 'ai_content_renewal_min_word_count');
        register_setting('ai_content_renewal_settings', 'ai_content_renewal_excluded_categories');
    }
}
