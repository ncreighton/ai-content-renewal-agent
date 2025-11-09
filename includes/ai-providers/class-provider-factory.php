<?php
/**
 * AI Provider Factory
 *
 * @package AIContentRenewal\AIProviders
 */

namespace AIContentRenewal\AIProviders;

/**
 * Factory for creating AI provider instances
 */
class ProviderFactory {
    /**
     * Get AI provider instance
     *
     * @param string|null $provider Provider name (openai, claude, gemini)
     * @return AIProviderInterface|null
     */
    public static function get_provider(?string $provider = null): ?AIProviderInterface {
        if ($provider === null) {
            $provider = get_option('aicra_ai_provider', 'openai');
        }

        return match (strtolower($provider)) {
            'openai' => new OpenAIProvider(),
            'claude', 'anthropic' => new ClaudeProvider(),
            'gemini', 'google' => new GeminiProvider(),
            default => null,
        };
    }

    /**
     * Get all available providers
     *
     * @return array
     */
    public static function get_all_providers(): array {
        return [
            'openai' => new OpenAIProvider(),
            'claude' => new ClaudeProvider(),
            'gemini' => new GeminiProvider(),
        ];
    }

    /**
     * Get configured providers only
     *
     * @return array
     */
    public static function get_configured_providers(): array {
        $all_providers = self::get_all_providers();
        $configured = [];

        foreach ($all_providers as $key => $provider) {
            if ($provider->is_configured()) {
                $configured[$key] = $provider;
            }
        }

        return $configured;
    }

    /**
     * Check if any provider is configured
     *
     * @return bool
     */
    public static function has_configured_provider(): bool {
        return count(self::get_configured_providers()) > 0;
    }
}
