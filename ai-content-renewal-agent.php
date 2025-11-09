<?php
/**
 * AI Content Renewal Agent
 *
 * @package           AIContentRenewalAgent
 * @author            ncreighton
 * @copyright         2025 ncreighton
 * @license           MIT
 *
 * @wordpress-plugin
 * Plugin Name:       AI Content Renewal Agent
 * Plugin URI:        https://github.com/ncreighton/ai-content-renewal-agent
 * Description:       Advanced AI-powered content renewal system with multi-provider support, intelligent scheduling, SEO optimization, and comprehensive analytics.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            ncreighton
 * Author URI:        https://github.com/ncreighton
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       ai-content-renewal-agent
 * Domain Path:       /languages
 */

namespace AIContentRenewal;

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Plugin version
define('AICRA_VERSION', '1.0.0');
define('AICRA_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AICRA_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AICRA_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Autoloader
require_once AICRA_PLUGIN_DIR . 'vendor/autoload.php';

use AIContentRenewal\Includes\Plugin;
use AIContentRenewal\Includes\Activator;
use AIContentRenewal\Includes\Deactivator;

/**
 * Plugin activation hook
 */
function activate_ai_content_renewal_agent() {
    Activator::activate();
}

/**
 * Plugin deactivation hook
 */
function deactivate_ai_content_renewal_agent() {
    Deactivator::deactivate();
}

register_activation_hook(__FILE__, 'AIContentRenewal\activate_ai_content_renewal_agent');
register_deactivation_hook(__FILE__, 'AIContentRenewal\deactivate_ai_content_renewal_agent');

/**
 * Initialize the plugin
 */
function run_ai_content_renewal_agent() {
    $plugin = new Plugin();
    $plugin->run();
}

run_ai_content_renewal_agent();
