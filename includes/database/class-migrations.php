<?php
/**
 * Database Migrations
 *
 * @package AIContentRenewal\Database
 */

namespace AIContentRenewal\Database;

/**
 * Handle database migrations
 */
class Migrations {
    /**
     * Run migrations
     */
    public function run(): void {
        $current_version = get_option('aicra_db_version', '0.0.0');

        // Run migrations in order
        if (version_compare($current_version, '1.0.0', '<')) {
            $this->migrate_to_1_0_0();
        }

        // Future migrations go here
        // if (version_compare($current_version, '1.1.0', '<')) {
        //     $this->migrate_to_1_1_0();
        // }
    }

    /**
     * Migrate to version 1.0.0
     */
    private function migrate_to_1_0_0(): void {
        // Initial migration - tables are created by Database::create_tables()
        update_option('aicra_db_version', '1.0.0');
    }

    /**
     * Rollback a migration
     */
    public function rollback(string $version): void {
        // Implement rollback logic if needed
    }
}
