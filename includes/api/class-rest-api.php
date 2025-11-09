<?php
/**
 * REST API
 *
 * @package AIContentRenewal\API
 */

namespace AIContentRenewal\API;

use WP_REST_Request;
use WP_REST_Response;
use AIContentRenewal\Core\ContentRenewer;
use AIContentRenewal\Core\ContentAnalyzer;
use AIContentRenewal\Core\Scheduler;
use AIContentRenewal\Core\VersionControl;

/**
 * REST API endpoints
 */
class RestAPI {
    private const NAMESPACE = 'aicra/v1';

    /**
     * Register routes
     */
    public function register_routes(): void {
        // Renewal endpoints
        register_rest_route(self::NAMESPACE, '/renew/(?P<id>\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'renew_post'],
            'permission_callback' => [$this, 'check_permissions'],
            'args' => [
                'id' => ['required' => true, 'validate_callback' => 'is_numeric'],
                'mode' => ['default' => 'refresh'],
                'auto_publish' => ['default' => false],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/renew/batch', [
            'methods' => 'POST',
            'callback' => [$this, 'renew_batch'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);

        // Analysis endpoints
        register_rest_route(self::NAMESPACE, '/analyze/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'analyze_post'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);

        register_rest_route(self::NAMESPACE, '/analyze/queue', [
            'methods' => 'GET',
            'callback' => [$this, 'get_renewal_queue'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);

        // Version endpoints
        register_rest_route(self::NAMESPACE, '/versions/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'get_versions'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);

        register_rest_route(self::NAMESPACE, '/versions/restore', [
            'methods' => 'POST',
            'callback' => [$this, 'restore_version'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);

        // Scheduler endpoints
        register_rest_route(self::NAMESPACE, '/scheduler/run', [
            'methods' => 'POST',
            'callback' => [$this, 'run_scheduler'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);

        register_rest_route(self::NAMESPACE, '/scheduler/status', [
            'methods' => 'GET',
            'callback' => [$this, 'get_scheduler_status'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);

        // Stats endpoints
        register_rest_route(self::NAMESPACE, '/stats', [
            'methods' => 'GET',
            'callback' => [$this, 'get_stats'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);

        // Settings endpoints
        register_rest_route(self::NAMESPACE, '/settings', [
            'methods' => 'GET',
            'callback' => [$this, 'get_settings'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);

        register_rest_route(self::NAMESPACE, '/settings', [
            'methods' => 'POST',
            'callback' => [$this, 'update_settings'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);
    }

    /**
     * Check permissions
     */
    public function check_permissions(): bool {
        return current_user_can('edit_posts');
    }

    /**
     * Renew a post
     */
    public function renew_post(WP_REST_Request $request): WP_REST_Response {
        $post_id = $request->get_param('id');
        $mode = $request->get_param('mode');
        $auto_publish = $request->get_param('auto_publish');

        $renewer = new ContentRenewer();

        $result = $renewer->renew_post($post_id, [
            'mode' => $mode,
            'auto_publish' => $auto_publish,
        ]);

        return new WP_REST_Response($result, $result['success'] ? 200 : 400);
    }

    /**
     * Renew batch of posts
     */
    public function renew_batch(WP_REST_Request $request): WP_REST_Response {
        $post_ids = $request->get_param('post_ids');

        if (!is_array($post_ids)) {
            return new WP_REST_Response([
                'success' => false,
                'error' => 'post_ids must be an array'
            ], 400);
        }

        $renewer = new ContentRenewer();
        $results = $renewer->renew_batch($post_ids);

        return new WP_REST_Response([
            'success' => true,
            'results' => $results,
        ], 200);
    }

    /**
     * Analyze a post
     */
    public function analyze_post(WP_REST_Request $request): WP_REST_Response {
        $post_id = $request->get_param('id');

        $analyzer = new ContentAnalyzer();
        $analysis = $analyzer->analyze_post($post_id);

        return new WP_REST_Response($analysis, 200);
    }

    /**
     * Get renewal queue
     */
    public function get_renewal_queue(WP_REST_Request $request): WP_REST_Response {
        $limit = $request->get_param('limit') ?? 10;
        $priority = $request->get_param('priority') ?? '';

        $analyzer = new ContentAnalyzer();
        $queue = $analyzer->get_posts_needing_renewal($limit, $priority);

        return new WP_REST_Response([
            'success' => true,
            'queue' => $queue,
            'count' => count($queue),
        ], 200);
    }

    /**
     * Get versions for a post
     */
    public function get_versions(WP_REST_Request $request): WP_REST_Response {
        $post_id = $request->get_param('id');

        $version_control = new VersionControl();
        $versions = $version_control->get_versions($post_id);

        return new WP_REST_Response([
            'success' => true,
            'versions' => $versions,
        ], 200);
    }

    /**
     * Restore a version
     */
    public function restore_version(WP_REST_Request $request): WP_REST_Response {
        $post_id = $request->get_param('post_id');
        $version_id = $request->get_param('version_id');

        $version_control = new VersionControl();
        $success = $version_control->restore_version($post_id, $version_id);

        return new WP_REST_Response([
            'success' => $success,
            'message' => $success ? 'Version restored successfully' : 'Failed to restore version',
        ], $success ? 200 : 400);
    }

    /**
     * Run scheduler
     */
    public function run_scheduler(WP_REST_Request $request): WP_REST_Response {
        $scheduler = new Scheduler();
        $scheduler->run_now();

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Scheduler executed successfully',
        ], 200);
    }

    /**
     * Get scheduler status
     */
    public function get_scheduler_status(WP_REST_Request $request): WP_REST_Response {
        $scheduler = new Scheduler();
        $next_run = $scheduler->get_next_scheduled_run();

        return new WP_REST_Response([
            'success' => true,
            'enabled' => get_option('aicra_schedule_enabled', false),
            'next_run' => $next_run,
            'time_until_next' => $next_run ? $next_run - time() : null,
        ], 200);
    }

    /**
     * Get statistics
     */
    public function get_stats(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;

        $stats = get_option('aicra_analytics_stats', [
            'total_renewals' => 0,
            'successful_renewals' => 0,
            'failed_renewals' => 0,
            'total_tokens_used' => 0,
        ]);

        $total_posts = wp_count_posts('post')->publish;

        $analyzer = new ContentAnalyzer();
        $posts_needing_renewal = $analyzer->get_posts_needing_renewal(100);

        $analytics_table = $wpdb->prefix . 'aicra_analytics';
        $recent_activity = $wpdb->get_results("
            SELECT * FROM {$analytics_table}
            ORDER BY created_at DESC
            LIMIT 10
        ");

        return new WP_REST_Response([
            'success' => true,
            'stats' => array_merge($stats, [
                'total_posts' => $total_posts,
                'posts_needing_renewal' => count($posts_needing_renewal),
                'success_rate' => $stats['total_renewals'] > 0
                    ? round(($stats['successful_renewals'] / $stats['total_renewals']) * 100, 2)
                    : 0,
            ]),
            'recent_activity' => $recent_activity,
        ], 200);
    }

    /**
     * Get settings
     */
    public function get_settings(WP_REST_Request $request): WP_REST_Response {
        $settings = [
            'ai_provider' => get_option('aicra_ai_provider'),
            'ai_model' => get_option('aicra_ai_model'),
            'renewal_mode' => get_option('aicra_renewal_mode'),
            'auto_publish' => get_option('aicra_auto_publish'),
            'schedule_enabled' => get_option('aicra_schedule_enabled'),
            'schedule_interval' => get_option('aicra_schedule_interval'),
            'batch_size' => get_option('aicra_batch_size'),
        ];

        return new WP_REST_Response($settings, 200);
    }

    /**
     * Update settings
     */
    public function update_settings(WP_REST_Request $request): WP_REST_Response {
        $settings = $request->get_json_params();

        foreach ($settings as $key => $value) {
            update_option('aicra_' . $key, $value);
        }

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Settings updated successfully',
        ], 200);
    }
}
