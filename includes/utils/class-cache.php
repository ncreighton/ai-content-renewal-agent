<?php
/**
 * Cache Manager
 *
 * @package AIContentRenewal\Utils
 */

namespace AIContentRenewal\Utils;

/**
 * Caching utility
 */
class Cache {
    private $enabled;
    private $ttl;

    public function __construct() {
        $this->enabled = get_option('aicra_cache_enabled', true);
        $this->ttl = get_option('aicra_cache_ttl', 3600);
    }

    /**
     * Get cached value
     */
    public function get(string $key, $default = null) {
        if (!$this->enabled) {
            return $default;
        }

        $cached = get_transient($this->prefix_key($key));

        return $cached !== false ? $cached : $default;
    }

    /**
     * Set cache value
     */
    public function set(string $key, $value, ?int $ttl = null): bool {
        if (!$this->enabled) {
            return false;
        }

        $ttl = $ttl ?? $this->ttl;

        return set_transient($this->prefix_key($key), $value, $ttl);
    }

    /**
     * Delete cached value
     */
    public function delete(string $key): bool {
        return delete_transient($this->prefix_key($key));
    }

    /**
     * Check if key exists in cache
     */
    public function has(string $key): bool {
        return get_transient($this->prefix_key($key)) !== false;
    }

    /**
     * Clear all plugin caches
     */
    public function clear_all(): void {
        global $wpdb;

        $wpdb->query(
            "DELETE FROM {$wpdb->options}
             WHERE option_name LIKE '_transient_aicra_%'
             OR option_name LIKE '_transient_timeout_aicra_%'"
        );
    }

    /**
     * Get or set cache value
     */
    public function remember(string $key, callable $callback, ?int $ttl = null) {
        $value = $this->get($key);

        if ($value !== null) {
            return $value;
        }

        $value = $callback();
        $this->set($key, $value, $ttl);

        return $value;
    }

    /**
     * Prefix cache key
     */
    private function prefix_key(string $key): string {
        return 'aicra_' . $key;
    }
}
