<?php
/**
 * Content Renewer
 *
 * @package AIContentRenewal\Core
 */

namespace AIContentRenewal\Core;

use AIContentRenewal\AIProviders\ProviderFactory;
use AIContentRenewal\Utils\Logger;
use AIContentRenewal\Utils\Cache;

/**
 * Main content renewal engine
 */
class ContentRenewer {
    private $logger;
    private $cache;
    private $version_control;
    private $seo_optimizer;

    public function __construct() {
        $this->logger = new Logger();
        $this->cache = new Cache();
        $this->version_control = new VersionControl();
        $this->seo_optimizer = new SEOOptimizer();
    }

    /**
     * Renew a single post
     *
     * @param int $post_id Post ID
     * @param array $options Renewal options
     * @return array Result
     */
    public function renew_post(int $post_id, array $options = []): array {
        $post = get_post($post_id);

        if (!$post || $post->post_status !== 'publish') {
            return ['success' => false, 'error' => 'Invalid post'];
        }

        // Backup original content
        $this->version_control->create_backup($post_id, $post);

        // Get AI provider
        $provider = ProviderFactory::get_provider();
        if (!$provider || !$provider->is_configured()) {
            return ['success' => false, 'error' => 'No AI provider configured'];
        }

        // Prepare content
        $content = $this->prepare_content($post->post_content, $options);

        // Renew content
        $this->logger->info("Renewing post: {$post_id}", ['title' => $post->post_title]);

        $result = $provider->renew_content($content, [
            'mode' => $options['mode'] ?? get_option('aicra_renewal_mode', 'refresh'),
            'tone' => $options['tone'] ?? 'professional',
            'preserve_structure' => $options['preserve_structure'] ?? true,
        ]);

        if (!$result['success']) {
            $this->logger->error("Renewal failed for post {$post_id}", ['error' => $result['error']]);
            return $result;
        }

        // Process renewed content
        $renewed_content = $this->post_process_content($result['content'], $post, $options);

        // Update post
        $update_data = ['ID' => $post_id, 'post_content' => $renewed_content];

        // Update SEO if enabled
        if ($options['update_seo'] ?? get_option('aicra_update_seo', true)) {
            $seo_data = $this->seo_optimizer->optimize_post($post_id, $renewed_content);
            $update_data = array_merge($update_data, $seo_data);
        }

        // Set status
        $auto_publish = $options['auto_publish'] ?? get_option('aicra_auto_publish', false);
        if (!$auto_publish) {
            $update_data['post_status'] = 'draft';
        }

        $updated = wp_update_post($update_data, true);

        if (is_wp_error($updated)) {
            $this->logger->error("Failed to update post {$post_id}", ['error' => $updated->get_error_message()]);
            return ['success' => false, 'error' => $updated->get_error_message()];
        }

        // Save metadata
        $this->save_renewal_metadata($post_id, $result);

        // Create version entry
        $this->version_control->create_version($post_id, $renewed_content, $result);

        $this->logger->info("Post {$post_id} renewed successfully");

        return [
            'success' => true,
            'post_id' => $post_id,
            'content_length_before' => strlen($content),
            'content_length_after' => strlen($renewed_content),
            'provider' => $result['provider'],
            'model' => $result['model'],
            'tokens_used' => $result['tokens_used'] ?? 0,
            'auto_published' => $auto_publish,
        ];
    }

    /**
     * Renew multiple posts in batch
     *
     * @param array $post_ids Post IDs
     * @param array $options Options
     * @return array Results
     */
    public function renew_batch(array $post_ids, array $options = []): array {
        $results = [];
        $batch_size = $options['batch_size'] ?? get_option('aicra_batch_size', 5);
        $delay = $options['delay'] ?? 2; // seconds between requests

        foreach (array_slice($post_ids, 0, $batch_size) as $post_id) {
            $results[$post_id] = $this->renew_post($post_id, $options);

            // Rate limiting
            if ($delay > 0) {
                sleep($delay);
            }
        }

        return $results;
    }

    /**
     * Prepare content for renewal
     */
    private function prepare_content(string $content, array $options): string {
        // Remove shortcodes if needed
        if (!($options['preserve_shortcodes'] ?? true)) {
            $content = strip_shortcodes($content);
        }

        // Remove HTML if plain text mode
        if ($options['plain_text'] ?? false) {
            $content = wp_strip_all_tags($content);
        }

        // Preserve images setting
        if (!($options['preserve_images'] ?? get_option('aicra_preserve_images', true))) {
            $content = preg_replace('/<img[^>]+>/i', '[IMAGE REMOVED]', $content);
        }

        return $content;
    }

    /**
     * Post-process renewed content
     */
    private function post_process_content(string $content, \WP_Post $post, array $options): string {
        // Preserve internal links
        if ($options['preserve_links'] ?? get_option('aicra_preserve_links', true)) {
            // Extract links from original
            preg_match_all('/<a[^>]*href=["\']([^"\']*)["\'][^>]*>/i', $post->post_content, $original_links);
            // This is a simplified version - in production you'd want more sophisticated link preservation
        }

        // Apply WordPress formatting
        $content = wpautop($content);

        // Run through content filters
        $content = apply_filters('aicra_renewed_content', $content, $post, $options);

        return $content;
    }

    /**
     * Save renewal metadata
     */
    private function save_renewal_metadata(int $post_id, array $result): void {
        $metadata = [
            'renewed_at' => current_time('mysql'),
            'provider' => $result['provider'] ?? '',
            'model' => $result['model'] ?? '',
            'tokens_used' => $result['tokens_used'] ?? 0,
            'version' => AICRA_VERSION,
        ];

        update_post_meta($post_id, '_aicra_last_renewal', $metadata);

        // Increment renewal count
        $count = (int) get_post_meta($post_id, '_aicra_renewal_count', true);
        update_post_meta($post_id, '_aicra_renewal_count', $count + 1);
    }

    /**
     * Check if post needs renewal
     *
     * @param int $post_id Post ID
     * @return bool
     */
    public function needs_renewal(int $post_id): bool {
        $post = get_post($post_id);
        if (!$post) return false;

        $min_age_days = get_option('aicra_min_post_age', 180);
        $post_age = (time() - strtotime($post->post_date)) / DAY_IN_SECONDS;

        if ($post_age < $min_age_days) {
            return false;
        }

        // Check last renewal date
        $last_renewal = get_post_meta($post_id, '_aicra_last_renewal', true);
        if ($last_renewal && isset($last_renewal['renewed_at'])) {
            $renewal_age = (time() - strtotime($last_renewal['renewed_at'])) / DAY_IN_SECONDS;
            $renewal_interval = get_option('aicra_renewal_interval_days', 180);

            if ($renewal_age < $renewal_interval) {
                return false;
            }
        }

        return true;
    }
}
