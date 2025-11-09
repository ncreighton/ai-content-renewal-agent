<?php
/**
 * OpenAI Provider
 *
 * @package AIContentRenewal\AIProviders
 */

namespace AIContentRenewal\AIProviders;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use AIContentRenewal\Utils\Logger;

/**
 * OpenAI API integration
 */
class OpenAIProvider implements AIProviderInterface {
    /**
     * API key
     *
     * @var string
     */
    private $api_key;

    /**
     * HTTP client
     *
     * @var Client
     */
    private $client;

    /**
     * Logger instance
     *
     * @var Logger
     */
    private $logger;

    /**
     * Model to use
     *
     * @var string
     */
    private $model;

    /**
     * API endpoint
     *
     * @var string
     */
    private const API_ENDPOINT = 'https://api.openai.com/v1/chat/completions';

    /**
     * Constructor
     */
    public function __construct() {
        $this->api_key = get_option('aicra_openai_api_key', '');
        $this->model = get_option('aicra_ai_model', 'gpt-4-turbo-preview');
        $this->logger = new Logger();

        $this->client = new Client([
            'timeout' => 120,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    /**
     * Renew content using OpenAI
     */
    public function renew_content(string $content, array $options = []): array {
        $mode = $options['mode'] ?? 'refresh';
        $tone = $options['tone'] ?? 'professional';
        $preserve_structure = $options['preserve_structure'] ?? true;

        $system_prompt = $this->get_system_prompt($mode, $tone, $preserve_structure);

        try {
            $response = $this->client->post(self::API_ENDPOINT, [
                'json' => [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => $system_prompt],
                        ['role' => 'user', 'content' => $content]
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => 4000,
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            $renewed_content = $data['choices'][0]['message']['content'] ?? '';

            $this->logger->info('Content renewed successfully', [
                'model' => $this->model,
                'tokens_used' => $data['usage']['total_tokens'] ?? 0,
            ]);

            return [
                'success' => true,
                'content' => $renewed_content,
                'tokens_used' => $data['usage']['total_tokens'] ?? 0,
                'model' => $this->model,
                'provider' => 'openai',
            ];
        } catch (GuzzleException $e) {
            $this->logger->error('OpenAI API error', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Generate SEO metadata
     */
    public function generate_seo_metadata(string $content, string $title): array {
        $prompt = "Based on the following content and title, generate SEO metadata:\n\n";
        $prompt .= "Title: {$title}\n\nContent:\n{$content}\n\n";
        $prompt .= "Provide:\n1. Meta description (150-160 characters)\n2. Focus keyword\n3. 5 related keywords\n4. Suggested title variations (3)\n\n";
        $prompt .= "Format as JSON.";

        try {
            $response = $this->client->post(self::API_ENDPOINT, [
                'json' => [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are an SEO expert. Generate SEO metadata in JSON format.'],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'temperature' => 0.5,
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            $result = $data['choices'][0]['message']['content'] ?? '{}';

            return json_decode($result, true) ?: [];
        } catch (GuzzleException $e) {
            $this->logger->error('SEO metadata generation failed', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Analyze content quality
     */
    public function analyze_content(string $content): array {
        $prompt = "Analyze this content and provide metrics:\n\n{$content}\n\n";
        $prompt .= "Provide JSON with: readability_score (0-100), engagement_score (0-100), ";
        $prompt .= "seo_score (0-100), issues (array), suggestions (array)";

        try {
            $response = $this->client->post(self::API_ENDPOINT, [
                'json' => [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are a content quality analyst. Respond in JSON format only.'],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'temperature' => 0.3,
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            $result = $data['choices'][0]['message']['content'] ?? '{}';

            return json_decode($result, true) ?: [];
        } catch (GuzzleException $e) {
            return [];
        }
    }

    /**
     * Generate summary
     */
    public function generate_summary(string $content, int $max_length = 160): string {
        $prompt = "Summarize this content in {$max_length} characters or less:\n\n{$content}";

        try {
            $response = $this->client->post(self::API_ENDPOINT, [
                'json' => [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are a content summarization expert.'],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'temperature' => 0.5,
                    'max_tokens' => 100,
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            return $data['choices'][0]['message']['content'] ?? '';
        } catch (GuzzleException $e) {
            return '';
        }
    }

    /**
     * Extract keywords
     */
    public function extract_keywords(string $content, int $count = 10): array {
        $prompt = "Extract {$count} most important keywords from:\n\n{$content}\n\nReturn as JSON array.";

        try {
            $response = $this->client->post(self::API_ENDPOINT, [
                'json' => [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'Extract keywords and return as JSON array only.'],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'temperature' => 0.3,
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            $result = $data['choices'][0]['message']['content'] ?? '[]';

            return json_decode($result, true) ?: [];
        } catch (GuzzleException $e) {
            return [];
        }
    }

    /**
     * Check if configured
     */
    public function is_configured(): bool {
        return !empty($this->api_key);
    }

    /**
     * Get provider name
     */
    public function get_name(): string {
        return 'OpenAI';
    }

    /**
     * Get available models
     */
    public function get_available_models(): array {
        return [
            'gpt-4-turbo-preview' => 'GPT-4 Turbo (Recommended)',
            'gpt-4' => 'GPT-4',
            'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
        ];
    }

    /**
     * Get system prompt based on mode
     */
    private function get_system_prompt(string $mode, string $tone, bool $preserve_structure): string {
        $prompts = [
            'refresh' => "You are a content renewal expert. Refresh this content to make it current and engaging while preserving its core message. Update outdated information, improve clarity, and enhance readability. Maintain a {$tone} tone.",
            'expand' => "You are a content expansion expert. Expand this content with additional insights, examples, and details while maintaining coherence. Make it more comprehensive and valuable. Use a {$tone} tone.",
            'improve_seo' => "You are an SEO content expert. Rewrite this content to be more SEO-friendly while maintaining quality and readability. Optimize for search engines without keyword stuffing. Use a {$tone} tone.",
            'modernize' => "You are a content modernization expert. Update this content to reflect current best practices, trends, and language. Make it feel fresh and relevant for today's audience. Maintain a {$tone} tone.",
        ];

        $prompt = $prompts[$mode] ?? $prompts['refresh'];

        if ($preserve_structure) {
            $prompt .= " Preserve the original structure, headings, and formatting.";
        }

        $prompt .= " Return only the renewed content without additional commentary.";

        return $prompt;
    }
}
