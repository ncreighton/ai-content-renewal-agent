<?php
/**
 * Scheduler
 *
 * @package AIContentRenewal\Core
 */

namespace AIContentRenewal\Core;

use AIContentRenewal\Utils\Logger;

/**
 * Manage scheduled content renewals
 */
class Scheduler {
    private $logger;
    private $content_analyzer;
    private $content_renewer;

    public function __construct() {
        $this->logger = new Logger();
        $this->content_analyzer = new ContentAnalyzer();
        $this->content_renewer = new ContentRenewer();
    }

    /**
     * Add custom cron schedules
     */
    public function add_custom_cron_schedules($schedules): array {
        $schedules['aicra_every_six_hours'] = [
            'interval' => 6 * HOUR_IN_SECONDS,
            'display' => __('Every 6 Hours', 'ai-content-renewal-agent'),
        ];

        $schedules['aicra_weekly'] = [
            'interval' => WEEK_IN_SECONDS,
            'display' => __('Once Weekly', 'ai-content-renewal-agent'),
        ];

        $schedules['aicra_biweekly'] = [
            'interval' => 2 * WEEK_IN_SECONDS,
            'display' => __('Every 2 Weeks', 'ai-content-renewal-agent'),
        ];

        $schedules['aicra_monthly'] = [
            'interval' => 30 * DAY_IN_SECONDS,
            'display' => __('Once Monthly', 'ai-content-renewal-agent'),
        ];

        return $schedules;
    }

    /**
     * Process scheduled renewals
     */
    public function process_scheduled_renewals(): void {
        if (!get_option('aicra_schedule_enabled', false)) {
            return;
        }

        $this->logger->info('Processing scheduled renewals');

        // Get posts needing renewal
        $posts = $this->content_analyzer->get_posts_needing_renewal(
            get_option('aicra_batch_size', 5),
            'critical' // Start with critical priority
        );

        if (empty($posts)) {
            // Try high priority if no critical
            $posts = $this->content_analyzer->get_posts_needing_renewal(
                get_option('aicra_batch_size', 5),
                'high'
            );
        }

        if (empty($posts)) {
            $this->logger->info('No posts need renewal');
            return;
        }

        $post_ids = array_column($posts, 'post_id');

        // Process renewals
        $results = $this->content_renewer->renew_batch($post_ids, [
            'auto_publish' => get_option('aicra_auto_publish', false),
            'update_seo' => get_option('aicra_update_seo', true),
        ]);

        // Log results
        $success_count = count(array_filter($results, fn($r) => $r['success']));
        $this->logger->info("Scheduled renewal complete: {$success_count}/" . count($results) . " successful");

        // Send notification if enabled
        if (get_option('aicra_notification_enabled', true)) {
            $this->send_renewal_notification($results);
        }

        // Update analytics
        $this->update_analytics($results);
    }

    /**
     * Schedule a specific post for renewal
     *
     * @param int $post_id Post ID
     * @param string|\DateTime $when When to renew
     */
    public function schedule_post_renewal(int $post_id, $when = 'now'): bool {
        $timestamp = $when === 'now' ? time() : strtotime($when);

        if (!$timestamp) {
            return false;
        }

        $event = wp_schedule_single_event(
            $timestamp,
            'aicra_renew_single_post',
            [$post_id]
        );

        if ($event) {
            update_post_meta($post_id, '_aicra_scheduled_renewal', $timestamp);
            $this->logger->info("Scheduled renewal for post {$post_id}", ['timestamp' => $timestamp]);
        }

        return $event !== false;
    }

    /**
     * Cancel scheduled renewal for a post
     */
    public function cancel_post_renewal(int $post_id): bool {
        $timestamp = get_post_meta($post_id, '_aicra_scheduled_renewal', true);

        if (!$timestamp) {
            return false;
        }

        $cleared = wp_clear_scheduled_hook('aicra_renew_single_post', [$post_id]);
        delete_post_meta($post_id, '_aicra_scheduled_renewal');

        return $cleared !== false;
    }

    /**
     * Get renewal queue
     */
    public function get_renewal_queue(): array {
        global $wpdb;

        $posts = $wpdb->get_results(
            "SELECT post_id, meta_value as scheduled_time
             FROM {$wpdb->postmeta}
             WHERE meta_key = '_aicra_scheduled_renewal'
             ORDER BY meta_value ASC"
        );

        $queue = [];
        foreach ($posts as $item) {
            $post = get_post($item->post_id);
            if ($post) {
                $queue[] = [
                    'post_id' => $item->post_id,
                    'title' => $post->post_title,
                    'scheduled_time' => $item->scheduled_time,
                    'time_remaining' => $item->scheduled_time - time(),
                ];
            }
        }

        return $queue;
    }

    /**
     * Send renewal notification email
     */
    private function send_renewal_notification(array $results): void {
        $email = get_option('aicra_notification_email', get_option('admin_email'));
        if (!$email) return;

        $success_count = count(array_filter($results, fn($r) => $r['success']));
        $total_count = count($results);

        $subject = sprintf(
            __('[%s] Content Renewal Report: %d/%d Successful', 'ai-content-renewal-agent'),
            get_bloginfo('name'),
            $success_count,
            $total_count
        );

        $message = sprintf(
            __("Content renewal completed.\n\nSuccessful: %d\nFailed: %d\n\nDetails:\n", 'ai-content-renewal-agent'),
            $success_count,
            $total_count - $success_count
        );

        foreach ($results as $post_id => $result) {
            $post = get_post($post_id);
            $status = $result['success'] ? '✓' : '✗';
            $message .= sprintf(
                "\n%s %s (ID: %d)",
                $status,
                $post ? $post->post_title : 'Unknown',
                $post_id
            );

            if (!$result['success']) {
                $message .= "\n  Error: " . ($result['error'] ?? 'Unknown error');
            }
        }

        wp_mail($email, $subject, $message);
    }

    /**
     * Update analytics after renewal
     */
    private function update_analytics(array $results): void {
        $stats = get_option('aicra_analytics_stats', [
            'total_renewals' => 0,
            'successful_renewals' => 0,
            'failed_renewals' => 0,
            'total_tokens_used' => 0,
        ]);

        foreach ($results as $result) {
            $stats['total_renewals']++;

            if ($result['success']) {
                $stats['successful_renewals']++;
                $stats['total_tokens_used'] += $result['tokens_used'] ?? 0;
            } else {
                $stats['failed_renewals']++;
            }
        }

        update_option('aicra_analytics_stats', $stats);
    }

    /**
     * Get next scheduled run time
     */
    public function get_next_scheduled_run(): ?int {
        return wp_next_scheduled('aicra_scheduled_renewal');
    }

    /**
     * Force run scheduler now
     */
    public function run_now(): void {
        $this->logger->info('Manual scheduler run triggered');
        $this->process_scheduled_renewals();
    }
}
