<?php
/**
 * Google Gemini Provider
 *
 * @package AIContentRenewal\AIProviders
 */

namespace AIContentRenewal\AIProviders;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use AIContentRenewal\Utils\Logger;

/**
 * Google Gemini API integration
 */
class GeminiProvider implements AIProviderInterface {
    private $api_key;
    private $client;
    private $logger;
    private $model;
    private const API_ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public function __construct() {
        $this->api_key = get_option('aicra_google_api_key', '');
        $this->model = get_option('aicra_ai_model', 'gemini-1.5-pro');
        $this->logger = new Logger();

        $this->client = new Client(['timeout' => 120]);
    }

    public function renew_content(string $content, array $options = []): array {
        $mode = $options['mode'] ?? 'refresh';
        $tone = $options['tone'] ?? 'professional';
        $preserve_structure = $options['preserve_structure'] ?? true;

        $system_prompt = $this->get_system_prompt($mode, $tone, $preserve_structure);
        $prompt = $system_prompt . "\n\nContent:\n" . $content;

        try {
            $url = self::API_ENDPOINT . $this->model . ':generateContent?key=' . $this->api_key;

            $response = $this->client->post($url, [
                'json' => [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]]
                    ],
                    'generationConfig' => [
                        'temperature' => 0.7,
                        'maxOutputTokens' => 8192,
                    ],
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            $renewed_content = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

            $this->logger->info('Content renewed with Gemini', ['model' => $this->model]);

            return [
                'success' => true,
                'content' => $renewed_content,
                'model' => $this->model,
                'provider' => 'gemini',
            ];
        } catch (GuzzleException $e) {
            $this->logger->error('Gemini API error', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function generate_seo_metadata(string $content, string $title): array {
        $prompt = "Generate SEO metadata for:\n\nTitle: {$title}\nContent: {$content}\n\n";
        $prompt .= "Return JSON with: meta_description, focus_keyword, related_keywords, title_variations";

        try {
            $url = self::API_ENDPOINT . $this->model . ':generateContent?key=' . $this->api_key;
            $response = $this->client->post($url, [
                'json' => ['contents' => [['parts' => [['text' => $prompt]]]]],
            ]);

            $data = json_decode($response->getBody(), true);
            $result = $data['candidates'][0]['content']['parts'][0]['text'] ?? '{}';
            return json_decode($result, true) ?: [];
        } catch (GuzzleException $e) {
            return [];
        }
    }

    public function analyze_content(string $content): array {
        $prompt = "Analyze content quality:\n\n{$content}\n\nReturn JSON with readability, engagement, seo scores (0-100) plus issues and suggestions.";

        try {
            $url = self::API_ENDPOINT . $this->model . ':generateContent?key=' . $this->api_key;
            $response = $this->client->post($url, [
                'json' => ['contents' => [['parts' => [['text' => $prompt]]]]],
            ]);

            $data = json_decode($response->getBody(), true);
            $result = $data['candidates'][0]['content']['parts'][0]['text'] ?? '{}';
            return json_decode($result, true) ?: [];
        } catch (GuzzleException $e) {
            return [];
        }
    }

    public function generate_summary(string $content, int $max_length = 160): string {
        $prompt = "Summarize in {$max_length} characters:\n\n{$content}";

        try {
            $url = self::API_ENDPOINT . $this->model . ':generateContent?key=' . $this->api_key;
            $response = $this->client->post($url, [
                'json' => ['contents' => [['parts' => [['text' => $prompt]]]]],
            ]);

            $data = json_decode($response->getBody(), true);
            return $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
        } catch (GuzzleException $e) {
            return '';
        }
    }

    public function extract_keywords(string $content, int $count = 10): array {
        $prompt = "Extract {$count} keywords from:\n\n{$content}\n\nReturn as JSON array.";

        try {
            $url = self::API_ENDPOINT . $this->model . ':generateContent?key=' . $this->api_key;
            $response = $this->client->post($url, [
                'json' => ['contents' => [['parts' => [['text' => $prompt]]]]],
            ]);

            $data = json_decode($response->getBody(), true);
            $result = $data['candidates'][0]['content']['parts'][0]['text'] ?? '[]';
            return json_decode($result, true) ?: [];
        } catch (GuzzleException $e) {
            return [];
        }
    }

    public function is_configured(): bool {
        return !empty($this->api_key);
    }

    public function get_name(): string {
        return 'Google Gemini';
    }

    public function get_available_models(): array {
        return [
            'gemini-1.5-pro' => 'Gemini 1.5 Pro (Recommended)',
            'gemini-1.5-flash' => 'Gemini 1.5 Flash (Fast)',
            'gemini-pro' => 'Gemini Pro',
        ];
    }

    private function get_system_prompt(string $mode, string $tone, bool $preserve_structure): string {
        $prompts = [
            'refresh' => "Refresh this content to be current and engaging. Update outdated information, improve clarity. Maintain {$tone} tone.",
            'expand' => "Expand this content with additional insights, examples, and details. Make it comprehensive. Use {$tone} tone.",
            'improve_seo' => "Rewrite for SEO while maintaining quality and readability. Use {$tone} tone.",
            'modernize' => "Modernize this content for current trends and best practices. Use {$tone} tone.",
        ];

        $prompt = $prompts[$mode] ?? $prompts['refresh'];
        if ($preserve_structure) $prompt .= " Preserve original structure and formatting.";
        $prompt .= " Return only the renewed content.";

        return $prompt;
    }
}
