<?php
/**
 * Anthropic Claude Provider
 *
 * @package AIContentRenewal\AIProviders
 */

namespace AIContentRenewal\AIProviders;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use AIContentRenewal\Utils\Logger;

/**
 * Anthropic Claude API integration
 */
class ClaudeProvider implements AIProviderInterface {
    private $api_key;
    private $client;
    private $logger;
    private $model;
    private const API_ENDPOINT = 'https://api.anthropic.com/v1/messages';

    public function __construct() {
        $this->api_key = get_option('aicra_anthropic_api_key', '');
        $this->model = get_option('aicra_ai_model', 'claude-3-5-sonnet-20241022');
        $this->logger = new Logger();

        $this->client = new Client([
            'timeout' => 120,
            'headers' => [
                'x-api-key' => $this->api_key,
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    public function renew_content(string $content, array $options = []): array {
        $mode = $options['mode'] ?? 'refresh';
        $tone = $options['tone'] ?? 'professional';
        $preserve_structure = $options['preserve_structure'] ?? true;

        $system_prompt = $this->get_system_prompt($mode, $tone, $preserve_structure);

        try {
            $response = $this->client->post(self::API_ENDPOINT, [
                'json' => [
                    'model' => $this->model,
                    'max_tokens' => 4096,
                    'system' => $system_prompt,
                    'messages' => [
                        ['role' => 'user', 'content' => $content]
                    ],
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            $renewed_content = $data['content'][0]['text'] ?? '';

            $this->logger->info('Content renewed with Claude', [
                'model' => $this->model,
                'tokens_used' => $data['usage']['output_tokens'] ?? 0,
            ]);

            return [
                'success' => true,
                'content' => $renewed_content,
                'tokens_used' => $data['usage']['output_tokens'] ?? 0,
                'model' => $this->model,
                'provider' => 'claude',
            ];
        } catch (GuzzleException $e) {
            $this->logger->error('Claude API error', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function generate_seo_metadata(string $content, string $title): array {
        $prompt = "Generate SEO metadata for:\n\nTitle: {$title}\n\nContent: {$content}\n\n";
        $prompt .= "Return JSON with: meta_description, focus_keyword, related_keywords, title_variations";

        try {
            $response = $this->client->post(self::API_ENDPOINT, [
                'json' => [
                    'model' => $this->model,
                    'max_tokens' => 1024,
                    'system' => 'You are an SEO expert. Return only valid JSON.',
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            $result = $data['content'][0]['text'] ?? '{}';
            return json_decode($result, true) ?: [];
        } catch (GuzzleException $e) {
            return [];
        }
    }

    public function analyze_content(string $content): array {
        $prompt = "Analyze content quality:\n\n{$content}\n\nReturn JSON with scores (0-100) for: readability, engagement, seo, plus issues and suggestions arrays.";

        try {
            $response = $this->client->post(self::API_ENDPOINT, [
                'json' => [
                    'model' => $this->model,
                    'max_tokens' => 1024,
                    'system' => 'You are a content analyst. Return only valid JSON.',
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            $result = $data['content'][0]['text'] ?? '{}';
            return json_decode($result, true) ?: [];
        } catch (GuzzleException $e) {
            return [];
        }
    }

    public function generate_summary(string $content, int $max_length = 160): string {
        $prompt = "Summarize in {$max_length} characters:\n\n{$content}";

        try {
            $response = $this->client->post(self::API_ENDPOINT, [
                'json' => [
                    'model' => $this->model,
                    'max_tokens' => 256,
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            return $data['content'][0]['text'] ?? '';
        } catch (GuzzleException $e) {
            return '';
        }
    }

    public function extract_keywords(string $content, int $count = 10): array {
        $prompt = "Extract {$count} keywords from:\n\n{$content}\n\nReturn as JSON array only.";

        try {
            $response = $this->client->post(self::API_ENDPOINT, [
                'json' => [
                    'model' => $this->model,
                    'max_tokens' => 256,
                    'system' => 'Return only a valid JSON array of keywords.',
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            $result = $data['content'][0]['text'] ?? '[]';
            return json_decode($result, true) ?: [];
        } catch (GuzzleException $e) {
            return [];
        }
    }

    public function is_configured(): bool {
        return !empty($this->api_key);
    }

    public function get_name(): string {
        return 'Anthropic Claude';
    }

    public function get_available_models(): array {
        return [
            'claude-3-5-sonnet-20241022' => 'Claude 3.5 Sonnet (Recommended)',
            'claude-3-opus-20240229' => 'Claude 3 Opus',
            'claude-3-sonnet-20240229' => 'Claude 3 Sonnet',
            'claude-3-haiku-20240307' => 'Claude 3 Haiku (Fast)',
        ];
    }

    private function get_system_prompt(string $mode, string $tone, bool $preserve_structure): string {
        $prompts = [
            'refresh' => "Refresh this content to be current and engaging. Update outdated info, improve clarity. Maintain {$tone} tone.",
            'expand' => "Expand this content with insights, examples, and details. Make it comprehensive. Use {$tone} tone.",
            'improve_seo' => "Rewrite for SEO optimization while maintaining quality. Use {$tone} tone.",
            'modernize' => "Modernize this content for today's audience with current trends. Use {$tone} tone.",
        ];

        $prompt = $prompts[$mode] ?? $prompts['refresh'];
        if ($preserve_structure) $prompt .= " Preserve structure and formatting.";
        $prompt .= " Return only the renewed content.";

        return $prompt;
    }
}
