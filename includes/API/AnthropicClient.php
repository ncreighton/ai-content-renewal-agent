<?php
/**
 * Anthropic API Client.
 *
 * @package AIContentRenewal\API
 */

namespace AIContentRenewal\API;

/**
 * Client for interacting with Anthropic's Claude API.
 */
class AnthropicClient {

    /**
     * API key.
     *
     * @var string
     */
    private $api_key;

    /**
     * API endpoint.
     *
     * @var string
     */
    private $api_endpoint = 'https://api.anthropic.com/v1/messages';

    /**
     * Claude model to use.
     *
     * @var string
     */
    private $model;

    /**
     * Maximum tokens for response.
     *
     * @var int
     */
    private $max_tokens = 4096;

    /**
     * Constructor.
     */
    public function __construct() {
        $this->api_key = get_option('ai_content_renewal_api_key', '');
        $this->model = get_option('ai_content_renewal_model', 'claude-3-5-sonnet-20241022');
    }

    /**
     * Send a request to the Claude API.
     *
     * @param string $prompt The prompt to send.
     * @param array  $options Additional options.
     * @return array|WP_Error Response data or error.
     */
    public function send_request($prompt, $options = array()) {
        if (empty($this->api_key)) {
            return new \WP_Error('no_api_key', __('Anthropic API key is not configured.', 'ai-content-renewal-agent'));
        }

        $defaults = array(
            'temperature' => 1.0,
            'system' => '',
        );

        $options = wp_parse_args($options, $defaults);

        $body = array(
            'model' => $this->model,
            'max_tokens' => $this->max_tokens,
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => $prompt,
                ),
            ),
        );

        if (!empty($options['system'])) {
            $body['system'] = $options['system'];
        }

        if (isset($options['temperature'])) {
            $body['temperature'] = floatval($options['temperature']);
        }

        $response = wp_remote_post($this->api_endpoint, array(
            'headers' => array(
                'Content-Type' => 'application/json',
                'x-api-key' => $this->api_key,
                'anthropic-version' => '2023-06-01',
            ),
            'body' => wp_json_encode($body),
            'timeout' => 60,
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        $data = json_decode($response_body, true);

        if ($response_code !== 200) {
            $error_message = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown API error';
            return new \WP_Error('api_error', $error_message, array('status' => $response_code));
        }

        return $data;
    }

    /**
     * Analyze content and get suggestions.
     *
     * @param string $title   Post title.
     * @param string $content Post content.
     * @param array  $metadata Additional metadata.
     * @return array|WP_Error Analysis results or error.
     */
    public function analyze_content($title, $content, $metadata = array()) {
        $word_count = str_word_count(strip_tags($content));
        $post_date = isset($metadata['post_date']) ? $metadata['post_date'] : '';
        $post_modified = isset($metadata['post_modified']) ? $metadata['post_modified'] : '';

        $system_prompt = 'You are an expert content analyst and SEO specialist. Your task is to analyze blog posts and provide detailed recommendations for updating and improving them.';

        $prompt = "Analyze the following blog post and provide recommendations for updating and improving it:\n\n";
        $prompt .= "Title: {$title}\n\n";
        $prompt .= "Content:\n{$content}\n\n";
        $prompt .= "Word Count: {$word_count}\n";

        if ($post_date) {
            $prompt .= "Originally Published: {$post_date}\n";
        }

        if ($post_modified) {
            $prompt .= "Last Modified: {$post_modified}\n";
        }

        $prompt .= "\nPlease provide:\n";
        $prompt .= "1. An overall content quality score (1-10)\n";
        $prompt .= "2. Identification of outdated information, statistics, or references\n";
        $prompt .= "3. SEO optimization opportunities\n";
        $prompt .= "4. Content gaps or missing information\n";
        $prompt .= "5. Specific suggestions for updates and improvements\n";
        $prompt .= "6. Recommended new sections or topics to add\n\n";
        $prompt .= "Format your response as structured JSON with the following keys: score, outdated_info, seo_opportunities, content_gaps, suggestions, new_sections";

        $response = $this->send_request($prompt, array(
            'system' => $system_prompt,
            'temperature' => 0.7,
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        if (isset($response['content'][0]['text'])) {
            return array(
                'analysis' => $response['content'][0]['text'],
                'usage' => isset($response['usage']) ? $response['usage'] : array(),
            );
        }

        return new \WP_Error('invalid_response', __('Invalid API response format.', 'ai-content-renewal-agent'));
    }

    /**
     * Generate updated content based on original post and analysis.
     *
     * @param string $title    Post title.
     * @param string $content  Original content.
     * @param string $analysis Analysis results.
     * @return array|WP_Error Updated content or error.
     */
    public function generate_updated_content($title, $content, $analysis) {
        $system_prompt = 'You are an expert content writer and editor. Your task is to update and improve blog posts while maintaining the original voice and style.';

        $prompt = "Based on the following analysis, please rewrite and update this blog post:\n\n";
        $prompt .= "Original Title: {$title}\n\n";
        $prompt .= "Original Content:\n{$content}\n\n";
        $prompt .= "Analysis and Recommendations:\n{$analysis}\n\n";
        $prompt .= "Please provide:\n";
        $prompt .= "1. An updated, engaging title (if needed)\n";
        $prompt .= "2. Completely rewritten and updated content that:\n";
        $prompt .= "   - Incorporates all relevant suggestions from the analysis\n";
        $prompt .= "   - Updates outdated information\n";
        $prompt .= "   - Adds missing content and fills gaps\n";
        $prompt .= "   - Maintains the original tone and style\n";
        $prompt .= "   - Is optimized for SEO\n";
        $prompt .= "   - Is engaging and valuable for readers\n\n";
        $prompt .= "Format your response as JSON with keys: new_title, new_content, changes_summary";

        $response = $this->send_request($prompt, array(
            'system' => $system_prompt,
            'temperature' => 0.8,
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        if (isset($response['content'][0]['text'])) {
            return array(
                'updated_content' => $response['content'][0]['text'],
                'usage' => isset($response['usage']) ? $response['usage'] : array(),
            );
        }

        return new \WP_Error('invalid_response', __('Invalid API response format.', 'ai-content-renewal-agent'));
    }

    /**
     * Set the model to use.
     *
     * @param string $model Model identifier.
     */
    public function set_model($model) {
        $this->model = $model;
    }

    /**
     * Set maximum tokens.
     *
     * @param int $max_tokens Maximum tokens.
     */
    public function set_max_tokens($max_tokens) {
        $this->max_tokens = intval($max_tokens);
    }
}
