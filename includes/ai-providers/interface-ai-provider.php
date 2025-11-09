<?php
/**
 * AI Provider Interface
 *
 * @package AIContentRenewal\AIProviders
 */

namespace AIContentRenewal\AIProviders;

/**
 * Interface for AI providers
 */
interface AIProviderInterface {
    /**
     * Renew content using AI
     *
     * @param string $content Original content
     * @param array $options Renewal options
     * @return array Result with renewed content and metadata
     */
    public function renew_content(string $content, array $options = []): array;

    /**
     * Generate SEO metadata
     *
     * @param string $content Post content
     * @param string $title Post title
     * @return array SEO metadata
     */
    public function generate_seo_metadata(string $content, string $title): array;

    /**
     * Analyze content quality
     *
     * @param string $content Content to analyze
     * @return array Quality metrics
     */
    public function analyze_content(string $content): array;

    /**
     * Generate content summary
     *
     * @param string $content Content to summarize
     * @param int $max_length Maximum summary length
     * @return string Summary
     */
    public function generate_summary(string $content, int $max_length = 160): string;

    /**
     * Extract keywords
     *
     * @param string $content Content to analyze
     * @param int $count Number of keywords
     * @return array Keywords
     */
    public function extract_keywords(string $content, int $count = 10): array;

    /**
     * Check if provider is configured
     *
     * @return bool True if configured
     */
    public function is_configured(): bool;

    /**
     * Get provider name
     *
     * @return string Provider name
     */
    public function get_name(): string;

    /**
     * Get available models
     *
     * @return array Available models
     */
    public function get_available_models(): array;
}
