<?php
/**
 * Main Plugin Class
 *
 * @package AIContentRenewal\Includes
 */

namespace AIContentRenewal\Includes;

use AIContentRenewal\Admin\Admin;
use AIContentRenewal\API\RestAPI;
use AIContentRenewal\Core\Scheduler;
use AIContentRenewal\Utils\Logger;

/**
 * The core plugin class
 */
class Plugin {
    /**
     * The loader that's responsible for maintaining and registering all hooks
     *
     * @var Loader
     */
    protected $loader;

    /**
     * The unique identifier of this plugin
     *
     * @var string
     */
    protected $plugin_name;

    /**
     * The current version of the plugin
     *
     * @var string
     */
    protected $version;

    /**
     * Logger instance
     *
     * @var Logger
     */
    protected $logger;

    /**
     * Initialize the plugin
     */
    public function __construct() {
        $this->version = AICRA_VERSION;
        $this->plugin_name = 'ai-content-renewal-agent';

        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_api_hooks();
        $this->define_scheduler_hooks();
    }

    /**
     * Load required dependencies
     */
    private function load_dependencies() {
        $this->loader = new Loader();
        $this->logger = new Logger();
    }

    /**
     * Define the locale for internationalization
     */
    private function set_locale() {
        $this->loader->add_action('plugins_loaded', $this, 'load_plugin_textdomain');
    }

    /**
     * Load plugin text domain
     */
    public function load_plugin_textdomain() {
        load_plugin_textdomain(
            'ai-content-renewal-agent',
            false,
            dirname(AICRA_PLUGIN_BASENAME) . '/languages/'
        );
    }

    /**
     * Register admin hooks
     */
    private function define_admin_hooks() {
        $admin = new Admin($this->get_plugin_name(), $this->get_version());

        $this->loader->add_action('admin_menu', $admin, 'add_admin_menu');
        $this->loader->add_action('admin_enqueue_scripts', $admin, 'enqueue_styles');
        $this->loader->add_action('admin_enqueue_scripts', $admin, 'enqueue_scripts');
        $this->loader->add_action('add_meta_boxes', $admin, 'add_meta_boxes');
        $this->loader->add_action('save_post', $admin, 'save_meta_box_data');
    }

    /**
     * Register API hooks
     */
    private function define_api_hooks() {
        $api = new RestAPI();
        $this->loader->add_action('rest_api_init', $api, 'register_routes');
    }

    /**
     * Register scheduler hooks
     */
    private function define_scheduler_hooks() {
        $scheduler = new Scheduler();
        $this->loader->add_action('aicra_scheduled_renewal', $scheduler, 'process_scheduled_renewals');
        $this->loader->add_filter('cron_schedules', $scheduler, 'add_custom_cron_schedules');
    }

    /**
     * Run the loader to execute all hooks
     */
    public function run() {
        $this->loader->run();
    }

    /**
     * Get plugin name
     */
    public function get_plugin_name() {
        return $this->plugin_name;
    }

    /**
     * Get plugin version
     */
    public function get_version() {
        return $this->version;
    }

    /**
     * Get the loader
     */
    public function get_loader() {
        return $this->loader;
    }
}
