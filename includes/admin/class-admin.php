<?php
/**
 * Admin Functionality
 *
 * @package AIContentRenewal\Admin
 */

namespace AIContentRenewal\Admin;

use AIContentRenewal\Core\ContentAnalyzer;
use AIContentRenewal\Core\ContentRenewer;
use AIContentRenewal\Core\Scheduler;

/**
 * Admin-specific functionality
 */
class Admin {
    private $plugin_name;
    private $version;
    private $settings;
    private $dashboard;
    private $meta_boxes;

    public function __construct(string $plugin_name, string $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
        $this->settings = new Settings();
        $this->dashboard = new Dashboard();
        $this->meta_boxes = new MetaBoxes();
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu(): void {
        add_menu_page(
            __('AI Content Renewal', 'ai-content-renewal-agent'),
            __('Content Renewal', 'ai-content-renewal-agent'),
            'manage_options',
            'aicra-dashboard',
            [$this->dashboard, 'render_dashboard'],
            'dashicons-update',
            30
        );

        add_submenu_page(
            'aicra-dashboard',
            __('Dashboard', 'ai-content-renewal-agent'),
            __('Dashboard', 'ai-content-renewal-agent'),
            'manage_options',
            'aicra-dashboard',
            [$this->dashboard, 'render_dashboard']
        );

        add_submenu_page(
            'aicra-dashboard',
            __('Content Queue', 'ai-content-renewal-agent'),
            __('Queue', 'ai-content-renewal-agent'),
            'manage_options',
            'aicra-queue',
            [$this, 'render_queue_page']
        );

        add_submenu_page(
            'aicra-dashboard',
            __('Analytics', 'ai-content-renewal-agent'),
            __('Analytics', 'ai-content-renewal-agent'),
            'manage_options',
            'aicra-analytics',
            [$this, 'render_analytics_page']
        );

        add_submenu_page(
            'aicra-dashboard',
            __('Settings', 'ai-content-renewal-agent'),
            __('Settings', 'ai-content-renewal-agent'),
            'manage_options',
            'aicra-settings',
            [$this->settings, 'render_settings']
        );

        add_submenu_page(
            'aicra-dashboard',
            __('Logs', 'ai-content-renewal-agent'),
            __('Logs', 'ai-content-renewal-agent'),
            'manage_options',
            'aicra-logs',
            [$this, 'render_logs_page']
        );
    }

    /**
     * Enqueue admin styles
     */
    public function enqueue_styles($hook): void {
        if (strpos($hook, 'aicra') === false) {
            return;
        }

        wp_enqueue_style(
            $this->plugin_name,
            AICRA_PLUGIN_URL . 'admin/css/admin-style.css',
            [],
            $this->version
        );
    }

    /**
     * Enqueue admin scripts
     */
    public function enqueue_scripts($hook): void {
        if (strpos($hook, 'aicra') === false && $hook !== 'post.php' && $hook !== 'post-new.php') {
            return;
        }

        // React Dashboard
        if (strpos($hook, 'aicra-dashboard') !== false) {
            $asset_file = AICRA_PLUGIN_DIR . 'build/index.asset.php';

            if (file_exists($asset_file)) {
                $asset = require $asset_file;

                wp_enqueue_script(
                    $this->plugin_name . '-react',
                    AICRA_PLUGIN_URL . 'build/index.js',
                    $asset['dependencies'],
                    $asset['version'],
                    true
                );

                wp_enqueue_style(
                    $this->plugin_name . '-react',
                    AICRA_PLUGIN_URL . 'build/index.css',
                    [],
                    $asset['version']
                );
            }
        }

        // Admin script
        wp_enqueue_script(
            $this->plugin_name,
            AICRA_PLUGIN_URL . 'admin/js/admin-script.js',
            ['jquery'],
            $this->version,
            true
        );

        wp_localize_script($this->plugin_name, 'aicraAdmin', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('aicra_admin'),
            'rest_url' => rest_url('aicra/v1/'),
            'rest_nonce' => wp_create_nonce('wp_rest'),
        ]);
    }

    /**
     * Add meta boxes to post editor
     */
    public function add_meta_boxes(): void {
        $this->meta_boxes->register();
    }

    /**
     * Save meta box data
     */
    public function save_meta_box_data(int $post_id): void {
        $this->meta_boxes->save($post_id);
    }

    /**
     * Render queue page
     */
    public function render_queue_page(): void {
        $analyzer = new ContentAnalyzer();
        $posts = $analyzer->get_posts_needing_renewal(50);

        require_once AICRA_PLUGIN_DIR . 'admin/views/queue.php';
    }

    /**
     * Render analytics page
     */
    public function render_analytics_page(): void {
        global $wpdb;
        $table = $wpdb->prefix . 'aicra_analytics';

        $stats = get_option('aicra_analytics_stats', []);
        $recent_renewals = $wpdb->get_results("
            SELECT * FROM {$table}
            WHERE event_type = 'renewal'
            ORDER BY created_at DESC
            LIMIT 20
        ");

        require_once AICRA_PLUGIN_DIR . 'admin/views/analytics.php';
    }

    /**
     * Render logs page
     */
    public function render_logs_page(): void {
        global $wpdb;
        $table = $wpdb->prefix . 'aicra_logs';

        $level_filter = $_GET['level'] ?? '';
        $where = $level_filter ? $wpdb->prepare("WHERE level = %s", $level_filter) : '';

        $logs = $wpdb->get_results("
            SELECT * FROM {$table}
            {$where}
            ORDER BY created_at DESC
            LIMIT 100
        ");

        require_once AICRA_PLUGIN_DIR . 'admin/views/logs.php';
    }
}
