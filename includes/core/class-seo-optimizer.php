<?php
/**
 * SEO Optimizer
 *
 * @package AIContentRenewal\Core
 */

namespace AIContentRenewal\Core;

use AIContentRenewal\AIProviders\ProviderFactory;

/**
 * SEO optimization for renewed content
 */
class SEOOptimizer {
    /**
     * Optimize post SEO
     *
     * @param int $post_id Post ID
     * @param string $content Content
     * @return array Update data
     */
    public function optimize_post(int $post_id, string $content): array {
        $post = get_post($post_id);
        if (!$post) {
            return [];
        }

        $provider = ProviderFactory::get_provider();
        $update_data = [];

        // Generate SEO metadata using AI
        if ($provider && $provider->is_configured()) {
            $seo_data = $provider->generate_seo_metadata($content, $post->post_title);

            if (!empty($seo_data)) {
                $this->update_seo_metadata($post_id, $seo_data);

                // Update title if better options available
                if (!empty($seo_data['title_variations'])) {
                    $best_title = $this->select_best_title($post->post_title, $seo_data['title_variations']);
                    if ($best_title !== $post->post_title) {
                        $update_data['post_title'] = $best_title;
                    }
                }
            }
        }

        // Generate excerpt if missing
        if (empty($post->post_excerpt)) {
            $update_data['post_excerpt'] = $this->generate_excerpt($content);
        }

        return $update_data;
    }

    /**
     * Update SEO metadata for various plugins
     *
     * @param int $post_id Post ID
     * @param array $seo_data SEO data from AI
     */
    private function update_seo_metadata(int $post_id, array $seo_data): void {
        // Yoast SEO
        if (class_exists('WPSEO_Options')) {
            if (!empty($seo_data['meta_description'])) {
                update_post_meta($post_id, '_yoast_wpseo_metadesc', $seo_data['meta_description']);
            }
            if (!empty($seo_data['focus_keyword'])) {
                update_post_meta($post_id, '_yoast_wpseo_focuskw', $seo_data['focus_keyword']);
            }
        }

        // Rank Math SEO
        if (class_exists('RankMath')) {
            if (!empty($seo_data['meta_description'])) {
                update_post_meta($post_id, 'rank_math_description', $seo_data['meta_description']);
            }
            if (!empty($seo_data['focus_keyword'])) {
                update_post_meta($post_id, 'rank_math_focus_keyword', $seo_data['focus_keyword']);
            }
        }

        // All in One SEO
        if (class_exists('AIOSEO\\Plugin\\AIOSEO')) {
            if (!empty($seo_data['meta_description'])) {
                update_post_meta($post_id, '_aioseo_description', $seo_data['meta_description']);
            }
        }

        // Store in our own meta for reference
        update_post_meta($post_id, '_aicra_seo_data', $seo_data);
    }

    /**
     * Select best title from variations
     */
    private function select_best_title(string $original, array $variations): string {
        $all_titles = array_merge([$original], $variations);

        // Score each title
        $scored = [];
        foreach ($all_titles as $title) {
            $scored[] = [
                'title' => $title,
                'score' => $this->score_title($title),
            ];
        }

        // Sort by score
        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

        return $scored[0]['title'];
    }

    /**
     * Score a title for SEO
     */
    private function score_title(string $title): int {
        $score = 50; // Base score

        $length = strlen($title);

        // Ideal length: 50-60 characters
        if ($length >= 50 && $length <= 60) {
            $score += 30;
        } elseif ($length >= 40 && $length < 50) {
            $score += 20;
        } elseif ($length > 60 && $length <= 70) {
            $score += 10;
        }

        // Has numbers (often perform well)
        if (preg_match('/\d+/', $title)) {
            $score += 10;
        }

        // Has power words
        $power_words = ['ultimate', 'complete', 'essential', 'proven', 'effective', 'best', 'top'];
        foreach ($power_words as $word) {
            if (stripos($title, $word) !== false) {
                $score += 5;
                break;
            }
        }

        return $score;
    }

    /**
     * Generate excerpt from content
     */
    private function generate_excerpt(string $content, int $length = 160): string {
        $provider = ProviderFactory::get_provider();

        if ($provider && $provider->is_configured()) {
            $excerpt = $provider->generate_summary($content, $length);
            if ($excerpt) {
                return $excerpt;
            }
        }

        // Fallback to WordPress default
        return wp_trim_words(strip_tags($content), 30);
    }

    /**
     * Optimize images alt text
     *
     * @param int $post_id Post ID
     */
    public function optimize_image_alt_text(int $post_id): void {
        $post = get_post($post_id);
        if (!$post) return;

        // Get all images in content
        preg_match_all('/<img[^>]+>/i', $post->post_content, $images);

        if (empty($images[0])) return;

        $provider = ProviderFactory::get_provider();
        if (!$provider || !$provider->is_configured()) return;

        foreach ($images[0] as $img_tag) {
            // Check if alt text is missing
            if (strpos($img_tag, 'alt=') === false || preg_match('/alt=["\'][\s]*["\']/', $img_tag)) {
                // Extract image context (surrounding text)
                $context = $this->get_image_context($post->post_content, $img_tag);

                // Generate alt text
                // This is a simplified version - you'd want more sophisticated generation
                $keywords = $provider->extract_keywords($context, 3);
                $alt_text = implode(' ', $keywords);

                // Update image tag
                // In production, you'd want to properly update the image
                // This is just a demonstration
            }
        }
    }

    /**
     * Get context around an image
     */
    private function get_image_context(string $content, string $img_tag): string {
        $pos = strpos($content, $img_tag);
        if ($pos === false) return '';

        // Get 200 characters before and after
        $start = max(0, $pos - 200);
        $end = min(strlen($content), $pos + strlen($img_tag) + 200);

        return substr($content, $start, $end - $start);
    }

    /**
     * Generate schema markup
     *
     * @param int $post_id Post ID
     * @return array Schema data
     */
    public function generate_schema_markup(int $post_id): array {
        $post = get_post($post_id);
        if (!$post) return [];

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->post_title,
            'datePublished' => get_the_date('c', $post_id),
            'dateModified' => get_the_modified_date('c', $post_id),
            'author' => [
                '@type' => 'Person',
                'name' => get_the_author_meta('display_name', $post->post_author),
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => get_bloginfo('name'),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => get_site_icon_url(),
                ],
            ],
            'description' => get_the_excerpt($post_id),
        ];
    }
}
