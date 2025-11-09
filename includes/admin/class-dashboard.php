<?php
/**
 * Dashboard Page
 *
 * @package AIContentRenewal\Admin
 */

namespace AIContentRenewal\Admin;

use AIContentRenewal\Core\ContentAnalyzer;
use AIContentRenewal\AIProviders\ProviderFactory;

/**
 * Dashboard page
 */
class Dashboard {
    /**
     * Render dashboard
     */
    public function render_dashboard(): void {
        if (!current_user_can('manage_options')) {
            return;
        }

        $stats = $this->get_dashboard_stats();
        $recent_activity = $this->get_recent_activity();
        $provider = ProviderFactory::get_provider();
        $configured = $provider && $provider->is_configured();

        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('AI Content Renewal Dashboard', 'ai-content-renewal-agent'); ?></h1>

            <?php if (!$configured): ?>
                <div class="notice notice-warning">
                    <p>
                        <?php esc_html_e('No AI provider is configured. Please configure an API key in', 'ai-content-renewal-agent'); ?>
                        <a href="<?php echo admin_url('admin.php?page=aicra-settings'); ?>">
                            <?php esc_html_e('Settings', 'ai-content-renewal-agent'); ?>
                        </a>
                    </p>
                </div>
            <?php endif; ?>

            <div id="aicra-react-dashboard"
                 data-stats='<?php echo wp_json_encode($stats); ?>'
                 data-configured="<?php echo $configured ? '1' : '0'; ?>">
                <!-- React dashboard will mount here -->
                <div class="aicra-loading">Loading dashboard...</div>
            </div>

            <!-- Fallback for non-React -->
            <noscript>
                <?php $this->render_fallback_dashboard($stats); ?>
            </noscript>
        </div>
        <?php
    }

    /**
     * Get dashboard statistics
     */
    private function get_dashboard_stats(): array {
        global $wpdb;

        $analyzer = new ContentAnalyzer();
        $posts_needing_renewal = $analyzer->get_posts_needing_renewal(5);

        $stats = get_option('aicra_analytics_stats', [
            'total_renewals' => 0,
            'successful_renewals' => 0,
            'failed_renewals' => 0,
            'total_tokens_used' => 0,
        ]);

        $total_posts = wp_count_posts('post')->publish;

        $recent_renewals = $wpdb->get_results("
            SELECT p.ID, p.post_title, pm.meta_value
            FROM {$wpdb->posts} p
            JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE pm.meta_key = '_aicra_last_renewal'
            ORDER BY pm.meta_value DESC
            LIMIT 5
        ");

        return [
            'total_posts' => $total_posts,
            'posts_needing_renewal' => count($posts_needing_renewal),
            'total_renewals' => $stats['total_renewals'],
            'successful_renewals' => $stats['successful_renewals'],
            'failed_renewals' => $stats['failed_renewals'],
            'success_rate' => $stats['total_renewals'] > 0
                ? round(($stats['successful_renewals'] / $stats['total_renewals']) * 100, 2)
                : 0,
            'total_tokens_used' => $stats['total_tokens_used'],
            'posts_to_renew' => $posts_needing_renewal,
            'recent_renewals' => $recent_renewals,
        ];
    }

    /**
     * Get recent activity
     */
    private function get_recent_activity(): array {
        global $wpdb;
        $logs_table = $wpdb->prefix . 'aicra_logs';

        return $wpdb->get_results("
            SELECT * FROM {$logs_table}
            ORDER BY created_at DESC
            LIMIT 10
        ");
    }

    /**
     * Render fallback dashboard (without React)
     */
    private function render_fallback_dashboard(array $stats): void {
        ?>
        <div class="aicra-stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 20px 0;">
            <div class="stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <h3>Total Posts</h3>
                <p style="font-size: 36px; font-weight: bold; margin: 10px 0;"><?php echo esc_html($stats['total_posts']); ?></p>
            </div>
            <div class="stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <h3>Need Renewal</h3>
                <p style="font-size: 36px; font-weight: bold; margin: 10px 0; color: #f39c12;"><?php echo esc_html($stats['posts_needing_renewal']); ?></p>
            </div>
            <div class="stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <h3>Total Renewals</h3>
                <p style="font-size: 36px; font-weight: bold; margin: 10px 0; color: #27ae60;"><?php echo esc_html($stats['total_renewals']); ?></p>
            </div>
            <div class="stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <h3>Success Rate</h3>
                <p style="font-size: 36px; font-weight: bold; margin: 10px 0; color: #3498db;"><?php echo esc_html($stats['success_rate']); ?>%</p>
            </div>
        </div>

        <div class="aicra-posts-to-renew" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin: 20px 0;">
            <h2>Posts Needing Renewal</h2>
            <?php if (!empty($stats['posts_to_renew'])): ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Priority</th>
                            <th>Score</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['posts_to_renew'] as $post): ?>
                            <tr>
                                <td><a href="<?php echo get_edit_post_link($post['post_id']); ?>"><?php echo esc_html($post['title']); ?></a></td>
                                <td><span class="priority-<?php echo esc_attr($post['priority']); ?>"><?php echo esc_html(ucfirst($post['priority'])); ?></span></td>
                                <td><?php echo esc_html($post['score']); ?></td>
                                <td>
                                    <button class="button button-primary" onclick="aicraRenewPost(<?php echo esc_attr($post['post_id']); ?>)">
                                        Renew Now
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No posts currently need renewal.</p>
            <?php endif; ?>
        </div>
        <?php
    }
}
