<?php
/**
 * Queue Page Template
 */

if (!defined('WPINC')) {
    die;
}
?>

<div class="wrap">
    <h1><?php esc_html_e('Content Renewal Queue', 'ai-content-renewal-agent'); ?></h1>

    <?php if (!empty($posts)): ?>
        <div class="aicra-card">
            <p><?php echo sprintf(esc_html__('Found %d posts that need renewal', 'ai-content-renewal-agent'), count($posts)); ?></p>

            <button class="button button-primary aicra-batch-renew" style="margin-bottom: 15px;">
                <?php esc_html_e('Renew Selected', 'ai-content-renewal-agent'); ?>
            </button>

            <table class="wp-list-table widefat fixed striped aicra-queue-table">
                <thead>
                    <tr>
                        <th class="check-column"><input type="checkbox" id="select-all-posts"></th>
                        <th><?php esc_html_e('Post Title', 'ai-content-renewal-agent'); ?></th>
                        <th><?php esc_html_e('Priority', 'ai-content-renewal-agent'); ?></th>
                        <th><?php esc_html_e('Score', 'ai-content-renewal-agent'); ?></th>
                        <th><?php esc_html_e('Age', 'ai-content-renewal-agent'); ?></th>
                        <th><?php esc_html_e('Actions', 'ai-content-renewal-agent'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post_data): ?>
                        <?php
                        $post = get_post($post_data['post_id']);
                        $post_age = floor((time() - strtotime($post->post_date)) / DAY_IN_SECONDS);
                        ?>
                        <tr>
                            <td class="check-column">
                                <input type="checkbox" class="aicra-post-checkbox" value="<?php echo esc_attr($post_data['post_id']); ?>">
                            </td>
                            <td>
                                <strong><a href="<?php echo get_edit_post_link($post_data['post_id']); ?>">
                                    <?php echo esc_html($post_data['title']); ?>
                                </a></strong>
                            </td>
                            <td>
                                <span class="priority-badge priority-<?php echo esc_attr($post_data['priority']); ?>">
                                    <?php echo esc_html(ucfirst($post_data['priority'])); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html($post_data['score']); ?>/100</td>
                            <td><?php echo esc_html($post_age); ?> <?php esc_html_e('days', 'ai-content-renewal-agent'); ?></td>
                            <td>
                                <button class="button button-small" onclick="aicraRenewPost(<?php echo esc_attr($post_data['post_id']); ?>)">
                                    <?php esc_html_e('Renew', 'ai-content-renewal-agent'); ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <script>
        jQuery(document).ready(function($) {
            $('#select-all-posts').on('change', function() {
                $('.aicra-post-checkbox').prop('checked', $(this).prop('checked'));
            });
        });
        </script>
    <?php else: ?>
        <div class="aicra-card">
            <p><?php esc_html_e('No posts currently need renewal.', 'ai-content-renewal-agent'); ?></p>
        </div>
    <?php endif; ?>
</div>
