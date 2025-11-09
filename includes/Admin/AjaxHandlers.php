<?php
/**
 * AJAX handlers for admin interface.
 *
 * @package AIContentRenewal\Admin
 */

namespace AIContentRenewal\Admin;

use AIContentRenewal\Analysis\ContentAnalyzer;

/**
 * AJAX handlers class.
 */
class AjaxHandlers {

    /**
     * Content analyzer instance.
     *
     * @var ContentAnalyzer
     */
    private $analyzer;

    /**
     * Constructor.
     */
    public function __construct() {
        $this->analyzer = new ContentAnalyzer();
        $this->register_hooks();
    }

    /**
     * Register AJAX hooks.
     */
    private function register_hooks() {
        add_action('wp_ajax_ai_content_renewal_analyze', array($this, 'handle_analyze'));
        add_action('wp_ajax_ai_content_renewal_generate_update', array($this, 'handle_generate_update'));
        add_action('wp_ajax_ai_content_renewal_apply_update', array($this, 'handle_apply_update'));
    }

    /**
     * Handle content analysis AJAX request.
     */
    public function handle_analyze() {
        check_ajax_referer('ai_content_renewal_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'ai-content-renewal-agent'));
        }

        $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

        if (!$post_id) {
            wp_send_json_error(__('Invalid post ID.', 'ai-content-renewal-agent'));
        }

        $result = $this->analyzer->analyze_post($post_id);

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        wp_send_json_success($result);
    }

    /**
     * Handle update generation AJAX request.
     */
    public function handle_generate_update() {
        check_ajax_referer('ai_content_renewal_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'ai-content-renewal-agent'));
        }

        $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
        $analysis = isset($_POST['analysis']) ? sanitize_textarea_field($_POST['analysis']) : '';

        if (!$post_id || !$analysis) {
            wp_send_json_error(__('Invalid parameters.', 'ai-content-renewal-agent'));
        }

        $result = $this->analyzer->generate_update($post_id, $analysis);

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        wp_send_json_success($result);
    }

    /**
     * Handle apply update AJAX request.
     */
    public function handle_apply_update() {
        check_ajax_referer('ai_content_renewal_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(__('Insufficient permissions.', 'ai-content-renewal-agent'));
        }

        $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
        $new_content = isset($_POST['new_content']) ? $_POST['new_content'] : '';

        if (!$post_id || !$new_content) {
            wp_send_json_error(__('Invalid parameters.', 'ai-content-renewal-agent'));
        }

        $result = $this->analyzer->apply_update($post_id, array('updated_content' => $new_content));

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        wp_send_json_success(array('post_id' => $result));
    }
}

// Initialize AJAX handlers
new AjaxHandlers();
