<?php
/**
 * Version Control
 *
 * @package AIContentRenewal\Core
 */

namespace AIContentRenewal\Core;

/**
 * Manage content versions and backups
 */
class VersionControl {
    private const TABLE_NAME = 'aicra_content_versions';

    /**
     * Create backup of original content
     *
     * @param int $post_id Post ID
     * @param \WP_Post $post Post object
     * @return int Version ID
     */
    public function create_backup(int $post_id, \WP_Post $post): int {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $wpdb->insert($table, [
            'post_id' => $post_id,
            'content' => $post->post_content,
            'title' => $post->post_title,
            'excerpt' => $post->post_excerpt,
            'version_type' => 'backup',
            'created_at' => current_time('mysql'),
            'user_id' => get_current_user_id(),
        ]);

        return $wpdb->insert_id;
    }

    /**
     * Create version after renewal
     *
     * @param int $post_id Post ID
     * @param string $content Renewed content
     * @param array $metadata Renewal metadata
     * @return int Version ID
     */
    public function create_version(int $post_id, string $content, array $metadata): int {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $post = get_post($post_id);

        $wpdb->insert($table, [
            'post_id' => $post_id,
            'content' => $content,
            'title' => $post->post_title,
            'excerpt' => $post->post_excerpt,
            'version_type' => 'renewal',
            'metadata' => json_encode($metadata),
            'created_at' => current_time('mysql'),
            'user_id' => get_current_user_id(),
        ]);

        return $wpdb->insert_id;
    }

    /**
     * Get all versions for a post
     *
     * @param int $post_id Post ID
     * @return array Versions
     */
    public function get_versions(int $post_id): array {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $versions = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE post_id = %d ORDER BY created_at DESC",
            $post_id
        ));

        return array_map(function($version) {
            if ($version->metadata) {
                $version->metadata = json_decode($version->metadata, true);
            }
            return $version;
        }, $versions);
    }

    /**
     * Get a specific version
     *
     * @param int $version_id Version ID
     * @return object|null Version
     */
    public function get_version(int $version_id): ?object {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $version = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d",
            $version_id
        ));

        if ($version && $version->metadata) {
            $version->metadata = json_decode($version->metadata, true);
        }

        return $version;
    }

    /**
     * Restore a version
     *
     * @param int $post_id Post ID
     * @param int $version_id Version ID
     * @return bool Success
     */
    public function restore_version(int $post_id, int $version_id): bool {
        $version = $this->get_version($version_id);

        if (!$version || $version->post_id !== $post_id) {
            return false;
        }

        // Backup current version before restoring
        $current_post = get_post($post_id);
        $this->create_backup($post_id, $current_post);

        // Restore version
        $result = wp_update_post([
            'ID' => $post_id,
            'post_content' => $version->content,
            'post_title' => $version->title,
            'post_excerpt' => $version->excerpt,
        ]);

        if (!is_wp_error($result)) {
            update_post_meta($post_id, '_aicra_restored_from_version', $version_id);
            return true;
        }

        return false;
    }

    /**
     * Compare two versions
     *
     * @param int $version_id_1 First version ID
     * @param int $version_id_2 Second version ID
     * @return array Diff data
     */
    public function compare_versions(int $version_id_1, int $version_id_2): array {
        $v1 = $this->get_version($version_id_1);
        $v2 = $this->get_version($version_id_2);

        if (!$v1 || !$v2) {
            return [];
        }

        return [
            'version_1' => $v1,
            'version_2' => $v2,
            'content_length_diff' => strlen($v2->content) - strlen($v1->content),
            'word_count_diff' => str_word_count($v2->content) - str_word_count($v1->content),
            'created_diff' => strtotime($v2->created_at) - strtotime($v1->created_at),
        ];
    }

    /**
     * Delete old versions (cleanup)
     *
     * @param int $days Keep versions newer than this many days
     * @return int Number of deleted versions
     */
    public function cleanup_old_versions(int $days = 90): int {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $deleted = $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table} WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));

        return $deleted ?: 0;
    }

    /**
     * Get version count for post
     *
     * @param int $post_id Post ID
     * @return int Count
     */
    public function get_version_count(int $post_id): int {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE post_id = %d",
            $post_id
        ));
    }

    /**
     * Delete version
     *
     * @param int $version_id Version ID
     * @return bool Success
     */
    public function delete_version(int $version_id): bool {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $result = $wpdb->delete($table, ['id' => $version_id], ['%d']);

        return $result !== false;
    }
}
