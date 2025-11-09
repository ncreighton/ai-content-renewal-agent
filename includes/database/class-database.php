<?php
/**
 * Database Management
 *
 * @package AIContentRenewal\Database
 */

namespace AIContentRenewal\Database;

/**
 * Handle database operations
 */
class Database {
    /**
     * Create plugin tables
     */
    public function create_tables(): void {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Content versions table
        $versions_table = $wpdb->prefix . 'aicra_content_versions';
        $sql_versions = "CREATE TABLE {$versions_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            post_id bigint(20) UNSIGNED NOT NULL,
            content longtext NOT NULL,
            title text,
            excerpt text,
            version_type varchar(50) DEFAULT 'renewal',
            metadata longtext,
            created_at datetime NOT NULL,
            user_id bigint(20) UNSIGNED,
            PRIMARY KEY (id),
            KEY post_id (post_id),
            KEY created_at (created_at),
            KEY version_type (version_type)
        ) {$charset_collate};";

        // Renewal queue table
        $queue_table = $wpdb->prefix . 'aicra_renewal_queue';
        $sql_queue = "CREATE TABLE {$queue_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            post_id bigint(20) UNSIGNED NOT NULL,
            priority varchar(20) DEFAULT 'medium',
            status varchar(20) DEFAULT 'pending',
            scheduled_at datetime,
            started_at datetime,
            completed_at datetime,
            options longtext,
            result longtext,
            error_message text,
            attempts int DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY post_id (post_id),
            KEY status (status),
            KEY priority (priority),
            KEY scheduled_at (scheduled_at)
        ) {$charset_collate};";

        // Analytics table
        $analytics_table = $wpdb->prefix . 'aicra_analytics';
        $sql_analytics = "CREATE TABLE {$analytics_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            post_id bigint(20) UNSIGNED NOT NULL,
            event_type varchar(50) NOT NULL,
            event_data longtext,
            provider varchar(50),
            model varchar(100),
            tokens_used int DEFAULT 0,
            processing_time float,
            success tinyint(1) DEFAULT 1,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY post_id (post_id),
            KEY event_type (event_type),
            KEY created_at (created_at),
            KEY provider (provider)
        ) {$charset_collate};";

        // Logs table
        $logs_table = $wpdb->prefix . 'aicra_logs';
        $sql_logs = "CREATE TABLE {$logs_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            level varchar(20) NOT NULL,
            message text NOT NULL,
            context longtext,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY level (level),
            KEY created_at (created_at)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta($sql_versions);
        dbDelta($sql_queue);
        dbDelta($sql_analytics);
        dbDelta($sql_logs);

        // Store database version
        update_option('aicra_db_version', '1.0.0');
    }

    /**
     * Drop plugin tables
     */
    public function drop_tables(): void {
        global $wpdb;

        $tables = [
            $wpdb->prefix . 'aicra_content_versions',
            $wpdb->prefix . 'aicra_renewal_queue',
            $wpdb->prefix . 'aicra_analytics',
            $wpdb->prefix . 'aicra_logs',
        ];

        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS {$table}");
        }

        delete_option('aicra_db_version');
    }

    /**
     * Get table statistics
     */
    public function get_table_stats(): array {
        global $wpdb;

        $tables = [
            'versions' => $wpdb->prefix . 'aicra_content_versions',
            'queue' => $wpdb->prefix . 'aicra_renewal_queue',
            'analytics' => $wpdb->prefix . 'aicra_analytics',
            'logs' => $wpdb->prefix . 'aicra_logs',
        ];

        $stats = [];

        foreach ($tables as $key => $table) {
            $count = $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
            $size = $wpdb->get_var("SELECT
                ROUND((data_length + index_length) / 1024 / 1024, 2) AS size_mb
                FROM information_schema.TABLES
                WHERE table_schema = DATABASE()
                AND table_name = '{$table}'
            ");

            $stats[$key] = [
                'name' => $table,
                'count' => (int) $count,
                'size_mb' => (float) $size,
            ];
        }

        return $stats;
    }

    /**
     * Optimize tables
     */
    public function optimize_tables(): void {
        global $wpdb;

        $tables = [
            $wpdb->prefix . 'aicra_content_versions',
            $wpdb->prefix . 'aicra_renewal_queue',
            $wpdb->prefix . 'aicra_analytics',
            $wpdb->prefix . 'aicra_logs',
        ];

        foreach ($tables as $table) {
            $wpdb->query("OPTIMIZE TABLE {$table}");
        }
    }
}
