<?php
/**
 * Logger
 *
 * @package AIContentRenewal\Utils
 */

namespace AIContentRenewal\Utils;

/**
 * Logging utility
 */
class Logger {
    private const LEVELS = ['debug', 'info', 'warning', 'error', 'critical'];

    /**
     * Log a message
     */
    public function log(string $level, string $message, array $context = []): void {
        if (!get_option('aicra_enable_logging', true)) {
            return;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'aicra_logs';

        $wpdb->insert($table, [
            'level' => $level,
            'message' => $message,
            'context' => json_encode($context),
            'created_at' => current_time('mysql'),
        ]);

        // Also log to WordPress debug log if enabled
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(sprintf('[AICRA][%s] %s %s', strtoupper($level), $message, json_encode($context)));
        }
    }

    public function debug(string $message, array $context = []): void {
        $this->log('debug', $message, $context);
    }

    public function info(string $message, array $context = []): void {
        $this->log('info', $message, $context);
    }

    public function warning(string $message, array $context = []): void {
        $this->log('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void {
        $this->log('error', $message, $context);
    }

    public function critical(string $message, array $context = []): void {
        $this->log('critical', $message, $context);
    }

    /**
     * Get recent logs
     */
    public function get_logs(int $limit = 100, ?string $level = null): array {
        global $wpdb;
        $table = $wpdb->prefix . 'aicra_logs';

        $where = $level ? $wpdb->prepare("WHERE level = %s", $level) : '';

        $logs = $wpdb->get_results("
            SELECT * FROM {$table}
            {$where}
            ORDER BY created_at DESC
            LIMIT {$limit}
        ");

        return array_map(function($log) {
            if ($log->context) {
                $log->context = json_decode($log->context, true);
            }
            return $log;
        }, $logs);
    }

    /**
     * Clear old logs
     */
    public function cleanup(int $days = 30): int {
        global $wpdb;
        $table = $wpdb->prefix . 'aicra_logs';

        $deleted = $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table} WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));

        return $deleted ?: 0;
    }

    /**
     * Clear all logs
     */
    public function clear_all(): void {
        global $wpdb;
        $table = $wpdb->prefix . 'aicra_logs';
        $wpdb->query("TRUNCATE TABLE {$table}");
    }
}
