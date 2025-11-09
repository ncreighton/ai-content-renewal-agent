<?php
/**
 * Analytics Page Template
 */

if (!defined('WPINC')) {
    die;
}
?>

<div class="wrap">
    <h1><?php esc_html_e('Analytics & Reports', 'ai-content-renewal-agent'); ?></h1>

    <div class="aicra-stats-grid">
        <div class="aicra-stat-card">
            <h3><?php esc_html_e('Total Renewals', 'ai-content-renewal-agent'); ?></h3>
            <div class="stat-value"><?php echo esc_html($stats['total_renewals'] ?? 0); ?></div>
        </div>

        <div class="aicra-stat-card">
            <h3><?php esc_html_e('Successful', 'ai-content-renewal-agent'); ?></h3>
            <div class="stat-value" style="color: #27ae60;"><?php echo esc_html($stats['successful_renewals'] ?? 0); ?></div>
        </div>

        <div class="aicra-stat-card">
            <h3><?php esc_html_e('Failed', 'ai-content-renewal-agent'); ?></h3>
            <div class="stat-value" style="color: #e74c3c;"><?php echo esc_html($stats['failed_renewals'] ?? 0); ?></div>
        </div>

        <div class="aicra-stat-card">
            <h3><?php esc_html_e('Success Rate', 'ai-content-renewal-agent'); ?></h3>
            <div class="stat-value" style="color: #3498db;">
                <?php
                $success_rate = $stats['total_renewals'] > 0
                    ? round(($stats['successful_renewals'] / $stats['total_renewals']) * 100, 1)
                    : 0;
                echo esc_html($success_rate);
                ?>%
            </div>
        </div>

        <div class="aicra-stat-card">
            <h3><?php esc_html_e('Total Tokens Used', 'ai-content-renewal-agent'); ?></h3>
            <div class="stat-value"><?php echo esc_html(number_format($stats['total_tokens_used'] ?? 0)); ?></div>
        </div>
    </div>

    <div class="aicra-card">
        <h2><?php esc_html_e('Recent Renewals', 'ai-content-renewal-agent'); ?></h2>

        <?php if (!empty($recent_renewals)): ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Post ID', 'ai-content-renewal-agent'); ?></th>
                        <th><?php esc_html_e('Provider', 'ai-content-renewal-agent'); ?></th>
                        <th><?php esc_html_e('Model', 'ai-content-renewal-agent'); ?></th>
                        <th><?php esc_html_e('Tokens', 'ai-content-renewal-agent'); ?></th>
                        <th><?php esc_html_e('Status', 'ai-content-renewal-agent'); ?></th>
                        <th><?php esc_html_e('Date', 'ai-content-renewal-agent'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_renewals as $renewal): ?>
                        <tr>
                            <td><a href="<?php echo get_edit_post_link($renewal->post_id); ?>"><?php echo esc_html($renewal->post_id); ?></a></td>
                            <td><?php echo esc_html($renewal->provider ?? 'N/A'); ?></td>
                            <td><?php echo esc_html($renewal->model ?? 'N/A'); ?></td>
                            <td><?php echo esc_html(number_format($renewal->tokens_used ?? 0)); ?></td>
                            <td>
                                <span style="color: <?php echo $renewal->success ? '#27ae60' : '#e74c3c'; ?>">
                                    <?php echo $renewal->success ? '✓ Success' : '✗ Failed'; ?>
                                </span>
                            </td>
                            <td><?php echo esc_html($renewal->created_at); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p><?php esc_html_e('No renewal data available yet.', 'ai-content-renewal-agent'); ?></p>
        <?php endif; ?>
    </div>
</div>
