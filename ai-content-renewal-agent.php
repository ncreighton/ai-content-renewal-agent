<?php
/**
 * Plugin Name: AI Content Renewal Agent
 * Plugin URI: https://github.com/ncreighton/ai-content-renewal-agent
 * Description: Automatically analyzes, updates, and refreshes your WordPress content using AI to keep it relevant, accurate, and SEO-optimized. Identifies outdated posts, generates fresh content suggestions, and maintains your site's content quality.
 * Version: 1.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Nick Creighton
 * Author URI: https://github.com/ncreighton
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-content-renewal-agent
 * Domain Path: /languages
 *
 * @package AIContentRenewalAgent
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Current plugin version.
 */
define('AI_CONTENT_RENEWAL_VERSION', '1.0.0');

/**
 * Plugin directory path.
 */
define('AI_CONTENT_RENEWAL_PATH', plugin_dir_path(__FILE__));

/**
 * Plugin directory URL.
 */
define('AI_CONTENT_RENEWAL_URL', plugin_dir_url(__FILE__));

/**
 * Plugin basename.
 */
define('AI_CONTENT_RENEWAL_BASENAME', plugin_basename(__FILE__));

/**
 * Autoloader for plugin classes.
 */
spl_autoload_register(function ($class) {
    // Project-specific namespace prefix
    $prefix = 'AIContentRenewal\\';

    // Base directory for the namespace prefix
    $base_dir = AI_CONTENT_RENEWAL_PATH . 'includes/';

    // Does the class use the namespace prefix?
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    // Get the relative class name
    $relative_class = substr($class, $len);

    // Replace namespace separators with directory separators
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    // If the file exists, require it
    if (file_exists($file)) {
        require_once $file;
    }
});

/**
 * Plugin activation hook.
 */
function activate_ai_content_renewal() {
    require_once AI_CONTENT_RENEWAL_PATH . 'includes/Core/Activator.php';
    AIContentRenewal\Core\Activator::activate();
}
register_activation_hook(__FILE__, 'activate_ai_content_renewal');

/**
 * Plugin deactivation hook.
 */
function deactivate_ai_content_renewal() {
    require_once AI_CONTENT_RENEWAL_PATH . 'includes/Core/Deactivator.php';
    AIContentRenewal\Core\Deactivator::deactivate();
}
register_deactivation_hook(__FILE__, 'deactivate_ai_content_renewal');

/**
 * Initialize the plugin.
 */
function run_ai_content_renewal() {
    $plugin = new AIContentRenewal\Core\Plugin();
    $plugin->run();
}

// Run the plugin
run_ai_content_renewal();
