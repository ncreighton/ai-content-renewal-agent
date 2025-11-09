<?php
/**
 * Content Analyzer.
 *
 * @package AIContentRenewal\Analysis
 */

namespace AIContentRenewal\Analysis;

use AIContentRenewal\API\AnthropicClient;

/**
 * Analyzes and scores content for renewal needs.
 */
class ContentAnalyzer {

    /**
     * Anthropic API client.
     *
     * @var AnthropicClient
     */
    private $api_client;

    /**
     * Constructor.
     */
    public function __construct() {
        $this->api_client = new AnthropicClient();
    }

    /**
     * Analyze a post for content renewal needs.
     *
     * @param int $post_id Post ID to analyze.
     * @return array|WP_Error Analysis results or error.
     */
    public function analyze_post($post_id) {
        $post = get_post($post_id);

        if (!$post) {
            return new \WP_Error('invalid_post', __('Post not found.', 'ai-content-renewal-agent'));
        }

        // Get post metadata
        $metadata = array(
            'post_date' => $post->post_date,
            'post_modified' => $post->post_modified,
            'post_type' => $post->post_type,
        );

        // Perform AI analysis
        $analysis_result = $this->api_client->analyze_content(
            $post->post_title,
            $post->post_content,
            $metadata
        );

        if (is_wp_error($analysis_result)) {
            $this->log_activity($post_id, 'analyzed', 'error', $analysis_result->get_error_message());
            return $analysis_result;
        }

        // Log the analysis
        $this->log_activity($post_id, 'analyzed', 'success', $analysis_result['analysis']);

        return array(
            'post_id' => $post_id,
            'post_title' => $post->post_title,
            'analysis' => $analysis_result['analysis'],
            'usage' => $analysis_result['usage'],
            'age_days' => $this->calculate_post_age($post),
            'word_count' => str_word_count(strip_tags($post->post_content)),
        );
    }

    /**
     * Generate updated content for a post.
     *
     * @param int    $post_id  Post ID.
     * @param string $analysis Analysis results.
     * @return array|WP_Error Updated content or error.
     */
    public function generate_update($post_id, $analysis) {
        $post = get_post($post_id);

        if (!$post) {
            return new \WP_Error('invalid_post', __('Post not found.', 'ai-content-renewal-agent'));
        }

        $result = $this->api_client->generate_updated_content(
            $post->post_title,
            $post->post_content,
            $analysis
        );

        if (is_wp_error($result)) {
            $this->log_activity($post_id, 'update_generated', 'error', $result->get_error_message());
            return $result;
        }

        $this->log_activity($post_id, 'update_generated', 'success', 'Content update generated');

        return $result;
    }

    /**
     * Apply an update to a post.
     *
     * @param int   $post_id     Post ID.
     * @param array $new_content Updated content array.
     * @return int|WP_Error Updated post ID or error.
     */
    public function apply_update($post_id, $new_content) {
        $auto_update = get_option('ai_content_renewal_auto_update', 'no');

        // Parse the JSON response
        $content_data = json_decode($new_content['updated_content'], true);

        if (!$content_data) {
            // If not JSON, use the raw content
            $content_data = array(
                'new_title' => get_the_title($post_id),
                'new_content' => $new_content['updated_content'],
            );
        }

        $post_data = array(
            'ID' => $post_id,
        );

        // Update title if provided
        if (!empty($content_data['new_title'])) {
            $post_data['post_title'] = sanitize_text_field($content_data['new_title']);
        }

        // Update content
        if (!empty($content_data['new_content'])) {
            $post_data['post_content'] = wp_kses_post($content_data['new_content']);
        }

        // Set post status based on settings
        if ($auto_update === 'draft') {
            $post_data['post_status'] = 'draft';
        } elseif ($auto_update === 'yes') {
            $post_data['post_status'] = 'publish';
        }
        // If 'no', we don't change the status

        $result = wp_update_post($post_data, true);

        if (is_wp_error($result)) {
            $this->log_activity($post_id, 'updated', 'error', $result->get_error_message());
            return $result;
        }

        // Add a post meta to track the update
        update_post_meta($post_id, '_ai_content_renewed', current_time('mysql'));
        update_post_meta($post_id, '_ai_content_renewal_summary', $content_data['changes_summary'] ?? '');

        $this->log_activity($post_id, 'updated', 'success', 'Post updated successfully');

        return $result;
    }

    /**
     * Get posts that need renewal.
     *
     * @param array $args Query arguments.
     * @return array Array of posts.
     */
    public function get_posts_needing_renewal($args = array()) {
        $age_threshold = get_option('ai_content_renewal_content_age_threshold', 180);
        $threshold_date = date('Y-m-d', strtotime("-{$age_threshold} days"));
        $min_word_count = get_option('ai_content_renewal_min_word_count', 300);
        $post_types = get_option('ai_content_renewal_post_types', array('post'));

        $defaults = array(
            'post_type' => $post_types,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'modified',
            'order' => 'ASC',
            'date_query' => array(
                array(
                    'column' => 'post_modified',
                    'before' => $threshold_date,
                ),
            ),
        );

        $query_args = wp_parse_args($args, $defaults);
        $posts = get_posts($query_args);

        // Filter by word count
        if ($min_word_count > 0) {
            $posts = array_filter($posts, function($post) use ($min_word_count) {
                $word_count = str_word_count(strip_tags($post->post_content));
                return $word_count >= $min_word_count;
            });
        }

        return $posts;
    }

    /**
     * Calculate the age of a post in days.
     *
     * @param WP_Post $post Post object.
     * @return int Age in days.
     */
    private function calculate_post_age($post) {
        $modified_time = strtotime($post->post_modified);
        $current_time = current_time('timestamp');
        return floor(($current_time - $modified_time) / DAY_IN_SECONDS);
    }

    /**
     * Log an activity.
     *
     * @param int    $post_id Post ID.
     * @param string $action  Action performed.
     * @param string $status  Status of the action.
     * @param string $details Additional details.
     */
    private function log_activity($post_id, $action, $status, $details = '') {
        global $wpdb;

        $table_name = $wpdb->prefix . 'ai_content_renewal_logs';

        $wpdb->insert(
            $table_name,
            array(
                'post_id' => $post_id,
                'action' => $action,
                'status' => $status,
                'details' => $details,
                'created_at' => current_time('mysql'),
            ),
            array('%d', '%s', '%s', '%s', '%s')
        );
    }

    /**
     * Get analysis summary for a post.
     *
     * @param int $post_id Post ID.
     * @return array Analysis summary.
     */
    public function get_post_analysis_summary($post_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ai_content_renewal_logs';

        $last_analysis = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE post_id = %d AND action = 'analyzed' ORDER BY created_at DESC LIMIT 1",
            $post_id
        ));

        $last_update = get_post_meta($post_id, '_ai_content_renewed', true);

        return array(
            'last_analyzed' => $last_analysis ? $last_analysis->created_at : null,
            'last_updated' => $last_update,
            'analysis_details' => $last_analysis ? $last_analysis->details : null,
        );
    }
}
