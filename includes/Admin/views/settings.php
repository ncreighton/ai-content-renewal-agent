<?php
/**
 * Settings view.
 *
 * @package AIContentRenewal\Admin
 */

if (!defined('ABSPATH')) {
    exit;
}

// Handle form submission
if (isset($_POST['submit']) && check_admin_referer('ai_content_renewal_settings')) {
    update_option('ai_content_renewal_api_key', sanitize_text_field($_POST['api_key']));
    update_option('ai_content_renewal_model', sanitize_text_field($_POST['model']));
    update_option('ai_content_renewal_content_age_threshold', intval($_POST['age_threshold']));
    update_option('ai_content_renewal_auto_update', sanitize_text_field($_POST['auto_update']));
    update_option('ai_content_renewal_min_word_count', intval($_POST['min_word_count']));

    if (isset($_POST['post_types'])) {
        update_option('ai_content_renewal_post_types', array_map('sanitize_text_field', $_POST['post_types']));
    }

    echo '<div class="notice notice-success"><p>' . __('Settings saved successfully!', 'ai-content-renewal-agent') . '</p></div>';
}

$api_key = get_option('ai_content_renewal_api_key', '');
$model = get_option('ai_content_renewal_model', 'claude-3-5-sonnet-20241022');
$age_threshold = get_option('ai_content_renewal_content_age_threshold', 180);
$auto_update = get_option('ai_content_renewal_auto_update', 'no');
$min_word_count = get_option('ai_content_renewal_min_word_count', 300);
$selected_post_types = get_option('ai_content_renewal_post_types', array('post'));
$available_post_types = get_post_types(array('public' => true), 'objects');
?>

<div class="wrap ai-content-renewal-settings">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <form method="post" action="">
        <?php wp_nonce_field('ai_content_renewal_settings'); ?>

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="api_key"><?php _e('Anthropic API Key', 'ai-content-renewal-agent'); ?></label>
                </th>
                <td>
                    <input type="password"
                           id="api_key"
                           name="api_key"
                           value="<?php echo esc_attr($api_key); ?>"
                           class="regular-text"
                           placeholder="sk-ant-api03-...">
                    <p class="description">
                        <?php _e('Enter your Anthropic API key. Get one at', 'ai-content-renewal-agent'); ?>
                        <a href="https://console.anthropic.com/" target="_blank">console.anthropic.com</a>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="model"><?php _e('Claude Model', 'ai-content-renewal-agent'); ?></label>
                </th>
                <td>
                    <select id="model" name="model" class="regular-text">
                        <option value="claude-3-5-sonnet-20241022" <?php selected($model, 'claude-3-5-sonnet-20241022'); ?>>
                            Claude 3.5 Sonnet (Recommended)
                        </option>
                        <option value="claude-3-5-haiku-20241022" <?php selected($model, 'claude-3-5-haiku-20241022'); ?>>
                            Claude 3.5 Haiku (Faster, Lower Cost)
                        </option>
                        <option value="claude-3-opus-20240229" <?php selected($model, 'claude-3-opus-20240229'); ?>>
                            Claude 3 Opus (Most Capable)
                        </option>
                    </select>
                    <p class="description">
                        <?php _e('Select the Claude model to use for content analysis and generation.', 'ai-content-renewal-agent'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="age_threshold"><?php _e('Content Age Threshold (days)', 'ai-content-renewal-agent'); ?></label>
                </th>
                <td>
                    <input type="number"
                           id="age_threshold"
                           name="age_threshold"
                           value="<?php echo esc_attr($age_threshold); ?>"
                           min="1"
                           class="small-text">
                    <p class="description">
                        <?php _e('Posts older than this many days will be flagged for review (default: 180 = 6 months).', 'ai-content-renewal-agent'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="min_word_count"><?php _e('Minimum Word Count', 'ai-content-renewal-agent'); ?></label>
                </th>
                <td>
                    <input type="number"
                           id="min_word_count"
                           name="min_word_count"
                           value="<?php echo esc_attr($min_word_count); ?>"
                           min="0"
                           class="small-text">
                    <p class="description">
                        <?php _e('Only analyze posts with at least this many words (default: 300).', 'ai-content-renewal-agent'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label><?php _e('Post Types to Analyze', 'ai-content-renewal-agent'); ?></label>
                </th>
                <td>
                    <?php foreach ($available_post_types as $post_type): ?>
                        <label style="display: block; margin-bottom: 5px;">
                            <input type="checkbox"
                                   name="post_types[]"
                                   value="<?php echo esc_attr($post_type->name); ?>"
                                   <?php checked(in_array($post_type->name, $selected_post_types)); ?>>
                            <?php echo esc_html($post_type->label); ?>
                        </label>
                    <?php endforeach; ?>
                    <p class="description">
                        <?php _e('Select which post types should be analyzed for content renewal.', 'ai-content-renewal-agent'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="auto_update"><?php _e('Automatic Updates', 'ai-content-renewal-agent'); ?></label>
                </th>
                <td>
                    <select id="auto_update" name="auto_update">
                        <option value="no" <?php selected($auto_update, 'no'); ?>><?php _e('No - Manual Review Required', 'ai-content-renewal-agent'); ?></option>
                        <option value="draft" <?php selected($auto_update, 'draft'); ?>><?php _e('Save as Draft', 'ai-content-renewal-agent'); ?></option>
                        <option value="yes" <?php selected($auto_update, 'yes'); ?>><?php _e('Yes - Auto Publish (Use with Caution)', 'ai-content-renewal-agent'); ?></option>
                    </select>
                    <p class="description">
                        <?php _e('How should AI-generated content updates be handled?', 'ai-content-renewal-agent'); ?>
                    </p>
                </td>
            </tr>
        </table>

        <?php submit_button(__('Save Settings', 'ai-content-renewal-agent')); ?>
    </form>

    <hr>

    <div class="ai-content-renewal-info">
        <h2><?php _e('About AI Content Renewal Agent', 'ai-content-renewal-agent'); ?></h2>
        <p>
            <?php _e('This plugin uses Anthropic\'s Claude AI to analyze and refresh your WordPress content. It identifies outdated posts, suggests improvements, and can automatically generate updated content to keep your site fresh and relevant.', 'ai-content-renewal-agent'); ?>
        </p>
        <p>
            <strong><?php _e('Version:', 'ai-content-renewal-agent'); ?></strong> <?php echo AI_CONTENT_RENEWAL_VERSION; ?><br>
            <strong><?php _e('Documentation:', 'ai-content-renewal-agent'); ?></strong>
            <a href="https://github.com/ncreighton/ai-content-renewal-agent" target="_blank">GitHub Repository</a>
        </p>
    </div>
</div>
