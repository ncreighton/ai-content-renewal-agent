<?php
/**
 * Activity Logs view.
 *
 * @package AIContentRenewal\Admin
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;
$table_name = $wpdb->prefix . 'ai_content_renewal_logs';

// Get pagination
$per_page = 50;
$page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$offset = ($page - 1) * $per_page;

// Get total count
$total_items = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
$total_pages = ceil($total_items / $per_page);

// Get logs
$logs = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM $table_name ORDER BY created_at DESC LIMIT %d OFFSET %d",
    $per_page,
    $offset
));
?>

<div class="wrap ai-content-renewal-logs">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <div class="tablenav top">
        <div class="alignleft actions">
            <p class="description">
                <?php printf(__('Total entries: %s', 'ai-content-renewal-agent'), number_format($total_items)); ?>
            </p>
        </div>
        <?php if ($total_pages > 1): ?>
            <div class="tablenav-pages">
                <span class="displaying-num">
                    <?php printf(__('%s items', 'ai-content-renewal-agent'), number_format($total_items)); ?>
                </span>
                <?php
                echo paginate_links(array(
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'prev_text' => __('&laquo;'),
                    'next_text' => __('&raquo;'),
                    'total' => $total_pages,
                    'current' => $page,
                ));
                ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($logs)): ?>
        <p><?php _e('No activity logs found.', 'ai-content-renewal-agent'); ?></p>
    <?php else: ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th style="width: 50px;"><?php _e('ID', 'ai-content-renewal-agent'); ?></th>
                    <th><?php _e('Post', 'ai-content-renewal-agent'); ?></th>
                    <th><?php _e('Action', 'ai-content-renewal-agent'); ?></th>
                    <th><?php _e('Status', 'ai-content-renewal-agent'); ?></th>
                    <th><?php _e('Details', 'ai-content-renewal-agent'); ?></th>
                    <th><?php _e('Date', 'ai-content-renewal-agent'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo esc_html($log->id); ?></td>
                        <td>
                            <?php
                            $post = get_post($log->post_id);
                            if ($post) {
                                echo '<a href="' . get_edit_post_link($log->post_id) . '">' .
                                     esc_html($post->post_title) . '</a>';
                            } else {
                                echo '<em>' . __('Post deleted', 'ai-content-renewal-agent') . '</em>';
                            }
                            ?>
                        </td>
                        <td><?php echo esc_html(ucfirst($log->action)); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo esc_attr($log->status); ?>">
                                <?php echo esc_html(ucfirst($log->status)); ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($log->details)): ?>
                                <details>
                                    <summary><?php _e('View Details', 'ai-content-renewal-agent'); ?></summary>
                                    <pre><?php echo esc_html($log->details); ?></pre>
                                </details>
                            <?php else: ?>
                                <em><?php _e('No details', 'ai-content-renewal-agent'); ?></em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            echo esc_html(get_date_from_gmt($log->created_at, 'Y-m-d H:i:s'));
                            echo '<br><small>' . esc_html(human_time_diff(strtotime($log->created_at), current_time('timestamp')) . ' ago') . '</small>';
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="tablenav bottom">
        <?php if ($total_pages > 1): ?>
            <div class="tablenav-pages">
                <?php
                echo paginate_links(array(
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'prev_text' => __('&laquo;'),
                    'next_text' => __('&raquo;'),
                    'total' => $total_pages,
                    'current' => $page,
                ));
                ?>
            </div>
        <?php endif; ?>
    </div>
</div>
