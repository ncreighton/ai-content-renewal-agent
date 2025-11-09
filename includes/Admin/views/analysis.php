<?php
/**
 * Content Analysis view.
 *
 * @package AIContentRenewal\Admin
 */

if (!defined('ABSPATH')) {
    exit;
}

use AIContentRenewal\Analysis\ContentAnalyzer;

$analyzer = new ContentAnalyzer();
$age_threshold = get_option('ai_content_renewal_content_age_threshold', 180);
$threshold_date = date('Y-m-d', strtotime("-{$age_threshold} days"));
$selected_post_types = get_option('ai_content_renewal_post_types', array('post'));

// Get posts that need review
$args = array(
    'post_type' => $selected_post_types,
    'post_status' => 'publish',
    'posts_per_page' => 50,
    'orderby' => 'modified',
    'order' => 'ASC',
    'date_query' => array(
        array(
            'column' => 'post_modified',
            'before' => $threshold_date,
        ),
    ),
);

$outdated_posts = get_posts($args);
?>

<div class="wrap ai-content-renewal-analysis">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <?php if (empty(get_option('ai_content_renewal_api_key'))): ?>
        <div class="notice notice-error">
            <p>
                <strong><?php _e('Configuration Required:', 'ai-content-renewal-agent'); ?></strong>
                <?php _e('Please configure your API key in the', 'ai-content-renewal-agent'); ?>
                <a href="<?php echo admin_url('admin.php?page=ai-content-renewal-settings'); ?>">
                    <?php _e('settings page', 'ai-content-renewal-agent'); ?>
                </a>
            </p>
        </div>
    <?php endif; ?>

    <div class="ai-content-renewal-filters">
        <p class="description">
            <?php printf(
                __('Showing posts older than %d days that may need content renewal.', 'ai-content-renewal-agent'),
                $age_threshold
            ); ?>
        </p>
    </div>

    <?php if (empty($outdated_posts)): ?>
        <div class="notice notice-success">
            <p><?php _e('Great! All your content appears to be up to date.', 'ai-content-renewal-agent'); ?></p>
        </div>
    <?php else: ?>
        <p><?php printf(__('Found %d posts that may need updating:', 'ai-content-renewal-agent'), count($outdated_posts)); ?></p>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php _e('Title', 'ai-content-renewal-agent'); ?></th>
                    <th><?php _e('Post Type', 'ai-content-renewal-agent'); ?></th>
                    <th><?php _e('Last Modified', 'ai-content-renewal-agent'); ?></th>
                    <th><?php _e('Word Count', 'ai-content-renewal-agent'); ?></th>
                    <th><?php _e('Age (Days)', 'ai-content-renewal-agent'); ?></th>
                    <th><?php _e('Actions', 'ai-content-renewal-agent'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($outdated_posts as $post): ?>
                    <?php
                    $word_count = str_word_count(strip_tags($post->post_content));
                    $days_old = floor((time() - strtotime($post->post_modified)) / 86400);
                    ?>
                    <tr>
                        <td>
                            <strong>
                                <a href="<?php echo get_permalink($post->ID); ?>" target="_blank">
                                    <?php echo esc_html($post->post_title); ?>
                                </a>
                            </strong>
                        </td>
                        <td><?php echo esc_html(get_post_type_object($post->post_type)->labels->singular_name); ?></td>
                        <td><?php echo esc_html(get_the_modified_date('', $post->ID)); ?></td>
                        <td><?php echo number_format($word_count); ?></td>
                        <td>
                            <span class="age-indicator age-<?php echo $days_old > 365 ? 'critical' : ($days_old > 270 ? 'warning' : 'ok'); ?>">
                                <?php echo number_format($days_old); ?>
                            </span>
                        </td>
                        <td>
                            <a href="<?php echo get_edit_post_link($post->ID); ?>" class="button button-small">
                                <?php _e('Edit', 'ai-content-renewal-agent'); ?>
                            </a>
                            <button class="button button-small button-primary analyze-post"
                                    data-post-id="<?php echo $post->ID; ?>">
                                <?php _e('Analyze with AI', 'ai-content-renewal-agent'); ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="ai-content-renewal-bulk-actions">
            <button id="analyze-all-posts" class="button button-primary button-large">
                <?php _e('Analyze All Posts', 'ai-content-renewal-agent'); ?>
            </button>
        </div>
    <?php endif; ?>

    <div id="analysis-results" style="display: none;">
        <h2><?php _e('Analysis Results', 'ai-content-renewal-agent'); ?></h2>
        <div id="analysis-content"></div>
    </div>
</div>
