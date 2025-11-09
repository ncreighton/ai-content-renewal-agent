<?php
/**
 * Content Analyzer
 *
 * @package AIContentRenewal\Core
 */

namespace AIContentRenewal\Core;

use AIContentRenewal\AIProviders\ProviderFactory;

/**
 * Analyze content quality and determine renewal priority
 */
class ContentAnalyzer {
    /**
     * Analyze a post
     *
     * @param int $post_id Post ID
     * @return array Analysis results
     */
    public function analyze_post(int $post_id): array {
        $post = get_post($post_id);
        if (!$post) {
            return ['error' => 'Post not found'];
        }

        $analysis = [
            'post_id' => $post_id,
            'age_score' => $this->calculate_age_score($post),
            'length_score' => $this->calculate_length_score($post),
            'traffic_score' => $this->calculate_traffic_score($post_id),
            'seo_score' => $this->calculate_seo_score($post),
            'readability_score' => $this->calculate_readability_score($post),
            'ai_analysis' => $this->get_ai_analysis($post),
        ];

        $analysis['overall_score'] = $this->calculate_overall_score($analysis);
        $analysis['priority'] = $this->determine_priority($analysis);

        return $analysis;
    }

    /**
     * Calculate age score (older = higher score = more need for renewal)
     */
    private function calculate_age_score(\WP_Post $post): int {
        $age_days = (time() - strtotime($post->post_date)) / DAY_IN_SECONDS;

        return match (true) {
            $age_days > 730 => 100, // 2+ years
            $age_days > 365 => 80,  // 1-2 years
            $age_days > 180 => 60,  // 6-12 months
            $age_days > 90 => 40,   // 3-6 months
            default => 20,
        };
    }

    /**
     * Calculate content length score
     */
    private function calculate_length_score(\WP_Post $post): int {
        $word_count = str_word_count(strip_tags($post->post_content));

        return match (true) {
            $word_count < 300 => 100, // Too short, needs expansion
            $word_count < 600 => 60,
            $word_count < 1000 => 40,
            default => 20, // Good length
        };
    }

    /**
     * Calculate traffic score based on views
     */
    private function calculate_traffic_score(int $post_id): int {
        // Try to get views from popular plugins
        $views = 0;

        // WP Statistics
        if (function_exists('wp_statistics_pages')) {
            $stats = wp_statistics_pages('total', '', $post_id);
            $views = is_numeric($stats) ? $stats : 0;
        }
        // Post Views Counter
        elseif (function_exists('pvc_get_post_views')) {
            $views = pvc_get_post_views($post_id);
        }
        // Custom meta
        else {
            $views = (int) get_post_meta($post_id, '_aicra_views', true);
        }

        // Declining traffic = higher score
        $recent_views = (int) get_post_meta($post_id, '_aicra_recent_views', true);

        if ($views > 0 && $recent_views > 0) {
            $ratio = $recent_views / $views;
            return match (true) {
                $ratio < 0.2 => 100, // Severe decline
                $ratio < 0.4 => 80,
                $ratio < 0.6 => 60,
                default => 40,
            };
        }

        return 50; // Default
    }

    /**
     * Calculate basic SEO score
     */
    private function calculate_seo_score(\WP_Post $post): int {
        $score = 100;

        // Check meta description
        $meta_desc = get_post_meta($post->ID, '_yoast_wpseo_metadesc', true)
                  ?: get_post_meta($post->ID, 'rank_math_description', true);

        if (empty($meta_desc)) {
            $score -= 20;
        } elseif (strlen($meta_desc) < 120 || strlen($meta_desc) > 160) {
            $score -= 10;
        }

        // Check title length
        $title_length = strlen($post->post_title);
        if ($title_length < 30 || $title_length > 60) {
            $score -= 15;
        }

        // Check for images
        $image_count = substr_count($post->post_content, '<img');
        if ($image_count === 0) {
            $score -= 15;
        }

        // Check for headings
        $heading_count = preg_match_all('/<h[2-6][^>]*>/i', $post->post_content);
        if ($heading_count < 2) {
            $score -= 10;
        }

        // Check for internal links
        $site_url = get_site_url();
        $internal_links = substr_count($post->post_content, $site_url);
        if ($internal_links < 2) {
            $score -= 10;
        }

        return max(0, $score);
    }

    /**
     * Calculate readability score
     */
    private function calculate_readability_score(\WP_Post $post): int {
        $content = strip_tags($post->post_content);
        $sentences = preg_split('/[.!?]+/', $content, -1, PREG_SPLIT_NO_EMPTY);
        $words = str_word_count($content);

        if (count($sentences) === 0) return 0;

        $avg_sentence_length = $words / count($sentences);

        // Flesch Reading Ease approximation
        $score = match (true) {
            $avg_sentence_length < 15 => 90,  // Easy
            $avg_sentence_length < 20 => 70,  // Fairly easy
            $avg_sentence_length < 25 => 50,  // Standard
            $avg_sentence_length < 30 => 30,  // Fairly difficult
            default => 10, // Difficult
        };

        return $score;
    }

    /**
     * Get AI-powered analysis
     */
    private function get_ai_analysis(\WP_Post $post): ?array {
        $provider = ProviderFactory::get_provider();
        if (!$provider || !$provider->is_configured()) {
            return null;
        }

        return $provider->analyze_content($post->post_content);
    }

    /**
     * Calculate overall score
     */
    private function calculate_overall_score(array $analysis): int {
        $weights = [
            'age_score' => 0.3,
            'length_score' => 0.15,
            'traffic_score' => 0.25,
            'seo_score' => 0.2,
            'readability_score' => 0.1,
        ];

        $score = 0;
        foreach ($weights as $key => $weight) {
            $score += ($analysis[$key] ?? 0) * $weight;
        }

        return (int) round($score);
    }

    /**
     * Determine renewal priority
     */
    private function determine_priority(array $analysis): string {
        $score = $analysis['overall_score'];

        return match (true) {
            $score >= 80 => 'critical',
            $score >= 60 => 'high',
            $score >= 40 => 'medium',
            default => 'low',
        };
    }

    /**
     * Get posts needing renewal
     *
     * @param int $limit Limit
     * @param string $priority Priority filter
     * @return array Post IDs
     */
    public function get_posts_needing_renewal(int $limit = 10, string $priority = ''): array {
        $args = [
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => 100,
            'orderby' => 'date',
            'order' => 'ASC',
        ];

        $posts = get_posts($args);
        $analyzed = [];

        foreach ($posts as $post) {
            $analysis = $this->analyze_post($post->ID);

            if ($priority && $analysis['priority'] !== $priority) {
                continue;
            }

            $analyzed[] = [
                'post_id' => $post->ID,
                'title' => $post->post_title,
                'score' => $analysis['overall_score'],
                'priority' => $analysis['priority'],
                'analysis' => $analysis,
            ];
        }

        // Sort by score descending
        usort($analyzed, fn($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($analyzed, 0, $limit);
    }
}
