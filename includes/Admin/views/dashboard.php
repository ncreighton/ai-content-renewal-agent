<?php
/**
 * Dashboard view.
 *
 * @package AIContentRenewal\Admin
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;
$table_name = $wpdb->prefix . 'ai_content_renewal_logs';

// Get statistics
$total_posts_analyzed = $wpdb->get_var("SELECT COUNT(DISTINCT post_id) FROM $table_name WHERE action = 'analyzed'");
$total_posts_updated = $wpdb->get_var("SELECT COUNT(DISTINCT post_id) FROM $table_name WHERE action = 'updated'");
$recent_activity = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC LIMIT 10");

// Get posts that need updating
$age_threshold = get_option('ai_content_renewal_content_age_threshold', 180);
$threshold_date = date('Y-m-d', strtotime("-{$age_threshold} days"));
$outdated_posts = $wpdb->get_var(
    $wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type = 'post' AND post_modified < %s",
        $threshold_date
    )
);
?>

<div class="wrap ai-content-renewal-dashboard">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <?php if (empty(get_option('ai_content_renewal_api_key'))): ?>
        <div class="notice notice-warning">
            <p>
                <strong><?php _e('API Key Required:', 'ai-content-renewal-agent'); ?></strong>
                <?php _e('Please configure your Anthropic API key in the', 'ai-content-renewal-agent'); ?>
                <a href="<?php echo admin_url('admin.php?page=ai-content-renewal-settings'); ?>">
                    <?php _e('settings page', 'ai-content-renewal-agent'); ?>
                </a>
                <?php _e('to start using this plugin.', 'ai-content-renewal-agent'); ?>
            </p>
        </div>
    <?php endif; ?>

    <div class="ai-content-renewal-stats">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-content">
                    <h3><?php echo number_format($total_posts_analyzed); ?></h3>
                    <p><?php _e('Posts Analyzed', 'ai-content-renewal-agent'); ?></p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-content">
                    <h3><?php echo number_format($total_posts_updated); ?></h3>
                    <p><?php _e('Posts Updated', 'ai-content-renewal-agent'); ?></p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">⚠️</div>
                <div class="stat-content">
                    <h3><?php echo number_format($outdated_posts); ?></h3>
                    <p><?php _e('Posts Need Review', 'ai-content-renewal-agent'); ?></p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🤖</div>
                <div class="stat-content">
                    <h3><?php echo esc_html(get_option('ai_content_renewal_model', 'Claude')); ?></h3>
                    <p><?php _e('AI Model', 'ai-content-renewal-agent'); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="ai-content-renewal-actions">
        <h2><?php _e('Quick Actions', 'ai-content-renewal-agent'); ?></h2>
        <div class="button-group">
            <a href="<?php echo admin_url('admin.php?page=ai-content-renewal-analysis'); ?>" class="button button-primary button-large">
                <?php _e('Analyze Content', 'ai-content-renewal-agent'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=ai-content-renewal-settings'); ?>" class="button button-large">
                <?php _e('Configure Settings', 'ai-content-renewal-agent'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=ai-content-renewal-logs'); ?>" class="button button-large">
                <?php _e('View Activity Log', 'ai-content-renewal-agent'); ?>
            </a>
        </div>
    </div>

    <?php if (!empty($recent_activity)): ?>
        <div class="ai-content-renewal-recent">
            <h2><?php _e('Recent Activity', 'ai-content-renewal-agent'); ?></h2>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Post', 'ai-content-renewal-agent'); ?></th>
                        <th><?php _e('Action', 'ai-content-renewal-agent'); ?></th>
                        <th><?php _e('Status', 'ai-content-renewal-agent'); ?></th>
                        <th><?php _e('Date', 'ai-content-renewal-agent'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_activity as $activity): ?>
                        <tr>
                            <td>
                                <a href="<?php echo get_edit_post_link($activity->post_id); ?>">
                                    <?php echo esc_html(get_the_title($activity->post_id)); ?>
                                </a>
                            </td>
                            <td><?php echo esc_html(ucfirst($activity->action)); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo esc_attr($activity->status); ?>">
                                    <?php echo esc_html(ucfirst($activity->status)); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html(human_time_diff(strtotime($activity->created_at), current_time('timestamp')) . ' ago'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="ai-content-renewal-help">
        <h2><?php _e('Getting Started', 'ai-content-renewal-agent'); ?></h2>
        <ol>
            <li><?php _e('Configure your Anthropic API key in the Settings page', 'ai-content-renewal-agent'); ?></li>
            <li><?php _e('Set your content age threshold (default: 6 months)', 'ai-content-renewal-agent'); ?></li>
            <li><?php _e('Run content analysis to identify posts that need updating', 'ai-content-renewal-agent'); ?></li>
            <li><?php _e('Review AI suggestions and apply updates to your content', 'ai-content-renewal-agent'); ?></li>
        </ol>
    </div>
</div>
