<?php
/**
 * Logs Page Template
 */

if (!defined('WPINC')) {
    die;
}
?>

<div class="wrap">
    <h1><?php esc_html_e('System Logs', 'ai-content-renewal-agent'); ?></h1>

    <div class="aicra-card">
        <div style="margin-bottom: 15px;">
            <label for="log-level-filter"><?php esc_html_e('Filter by level:', 'ai-content-renewal-agent'); ?></label>
            <select id="log-level-filter" onchange="window.location.href='?page=aicra-logs&level='+this.value">
                <option value=""><?php esc_html_e('All Levels', 'ai-content-renewal-agent'); ?></option>
                <option value="debug" <?php selected($level_filter, 'debug'); ?>><?php esc_html_e('Debug', 'ai-content-renewal-agent'); ?></option>
                <option value="info" <?php selected($level_filter, 'info'); ?>><?php esc_html_e('Info', 'ai-content-renewal-agent'); ?></option>
                <option value="warning" <?php selected($level_filter, 'warning'); ?>><?php esc_html_e('Warning', 'ai-content-renewal-agent'); ?></option>
                <option value="error" <?php selected($level_filter, 'error'); ?>><?php esc_html_e('Error', 'ai-content-renewal-agent'); ?></option>
            </select>
        </div>

        <?php if (!empty($logs)): ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th width="10%"><?php esc_html_e('Level', 'ai-content-renewal-agent'); ?></th>
                        <th width="15%"><?php esc_html_e('Time', 'ai-content-renewal-agent'); ?></th>
                        <th width="50%"><?php esc_html_e('Message', 'ai-content-renewal-agent'); ?></th>
                        <th width="25%"><?php esc_html_e('Context', 'ai-content-renewal-agent'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $level_colors = [
                            'debug' => '#95a5a6',
                            'info' => '#3498db',
                            'warning' => '#f39c12',
                            'error' => '#e74c3c',
                            'critical' => '#c0392b',
                        ];
                        $color = $level_colors[$log->level] ?? '#333';
                        ?>
                        <tr>
                            <td>
                                <span class="priority-badge" style="background: <?php echo esc_attr($color); ?>; color: white;">
                                    <?php echo esc_html(strtoupper($log->level)); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html($log->created_at); ?></td>
                            <td><?php echo esc_html($log->message); ?></td>
                            <td>
                                <?php if ($log->context): ?>
                                    <details>
                                        <summary><?php esc_html_e('View', 'ai-content-renewal-agent'); ?></summary>
                                        <pre style="font-size: 11px; max-height: 200px; overflow: auto;"><?php
                                            echo esc_html(print_r(json_decode($log->context, true), true));
                                        ?></pre>
                                    </details>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p><?php esc_html_e('No logs found.', 'ai-content-renewal-agent'); ?></p>
        <?php endif; ?>
    </div>
</div>
