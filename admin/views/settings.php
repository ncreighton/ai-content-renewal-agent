<?php
/**
 * Settings Page Template
 *
 * @package AIContentRenewal
 */

if (!defined('WPINC')) {
    die;
}
?>

<div class="wrap">
    <h1><?php esc_html_e('AI Content Renewal Settings', 'ai-content-renewal-agent'); ?></h1>

    <form method="post" action="">
        <?php wp_nonce_field('aicra_settings'); ?>

        <!-- AI Provider Settings -->
        <div class="aicra-settings-section">
            <h2><?php esc_html_e('AI Provider Configuration', 'ai-content-renewal-agent'); ?></h2>

            <div class="aicra-form-field">
                <label for="aicra_ai_provider"><?php esc_html_e('AI Provider', 'ai-content-renewal-agent'); ?></label>
                <select name="aicra_ai_provider" id="aicra_ai_provider">
                    <option value="openai" <?php selected(get_option('aicra_ai_provider'), 'openai'); ?>>OpenAI</option>
                    <option value="claude" <?php selected(get_option('aicra_ai_provider'), 'claude'); ?>>Anthropic Claude</option>
                    <option value="gemini" <?php selected(get_option('aicra_ai_provider'), 'gemini'); ?>>Google Gemini</option>
                </select>
            </div>

            <div class="aicra-form-field">
                <label for="aicra_openai_api_key"><?php esc_html_e('OpenAI API Key', 'ai-content-renewal-agent'); ?></label>
                <input type="text" name="aicra_openai_api_key" id="aicra_openai_api_key"
                       value="<?php echo esc_attr(get_option('aicra_openai_api_key')); ?>"
                       placeholder="sk-...">
                <p class="description"><?php esc_html_e('Get your API key from platform.openai.com', 'ai-content-renewal-agent'); ?></p>
            </div>

            <div class="aicra-form-field">
                <label for="aicra_anthropic_api_key"><?php esc_html_e('Anthropic API Key', 'ai-content-renewal-agent'); ?></label>
                <input type="text" name="aicra_anthropic_api_key" id="aicra_anthropic_api_key"
                       value="<?php echo esc_attr(get_option('aicra_anthropic_api_key')); ?>"
                       placeholder="sk-ant-...">
                <p class="description"><?php esc_html_e('Get your API key from console.anthropic.com', 'ai-content-renewal-agent'); ?></p>
            </div>

            <div class="aicra-form-field">
                <label for="aicra_google_api_key"><?php esc_html_e('Google API Key', 'ai-content-renewal-agent'); ?></label>
                <input type="text" name="aicra_google_api_key" id="aicra_google_api_key"
                       value="<?php echo esc_attr(get_option('aicra_google_api_key')); ?>"
                       placeholder="AI...">
                <p class="description"><?php esc_html_e('Get your API key from makersuite.google.com', 'ai-content-renewal-agent'); ?></p>
            </div>
        </div>

        <!-- Renewal Settings -->
        <div class="aicra-settings-section">
            <h2><?php esc_html_e('Renewal Settings', 'ai-content-renewal-agent'); ?></h2>

            <div class="aicra-form-field">
                <label for="aicra_renewal_mode"><?php esc_html_e('Default Renewal Mode', 'ai-content-renewal-agent'); ?></label>
                <select name="aicra_renewal_mode" id="aicra_renewal_mode">
                    <option value="refresh" <?php selected(get_option('aicra_renewal_mode'), 'refresh'); ?>><?php esc_html_e('Refresh', 'ai-content-renewal-agent'); ?></option>
                    <option value="expand" <?php selected(get_option('aicra_renewal_mode'), 'expand'); ?>><?php esc_html_e('Expand', 'ai-content-renewal-agent'); ?></option>
                    <option value="improve_seo" <?php selected(get_option('aicra_renewal_mode'), 'improve_seo'); ?>><?php esc_html_e('Improve SEO', 'ai-content-renewal-agent'); ?></option>
                    <option value="modernize" <?php selected(get_option('aicra_renewal_mode'), 'modernize'); ?>><?php esc_html_e('Modernize', 'ai-content-renewal-agent'); ?></option>
                </select>
            </div>

            <div class="aicra-form-field">
                <label>
                    <input type="checkbox" name="aicra_auto_publish" value="1"
                           <?php checked(get_option('aicra_auto_publish'), true); ?>>
                    <?php esc_html_e('Auto-publish renewed content', 'ai-content-renewal-agent'); ?>
                </label>
                <p class="description"><?php esc_html_e('If unchecked, renewed content will be saved as draft for review', 'ai-content-renewal-agent'); ?></p>
            </div>

            <div class="aicra-form-field">
                <label>
                    <input type="checkbox" name="aicra_preserve_images" value="1"
                           <?php checked(get_option('aicra_preserve_images'), true); ?>>
                    <?php esc_html_e('Preserve images', 'ai-content-renewal-agent'); ?>
                </label>
            </div>

            <div class="aicra-form-field">
                <label>
                    <input type="checkbox" name="aicra_preserve_links" value="1"
                           <?php checked(get_option('aicra_preserve_links'), true); ?>>
                    <?php esc_html_e('Preserve internal links', 'ai-content-renewal-agent'); ?>
                </label>
            </div>

            <div class="aicra-form-field">
                <label>
                    <input type="checkbox" name="aicra_update_seo" value="1"
                           <?php checked(get_option('aicra_update_seo'), true); ?>>
                    <?php esc_html_e('Update SEO metadata', 'ai-content-renewal-agent'); ?>
                </label>
            </div>
        </div>

        <!-- Schedule Settings -->
        <div class="aicra-settings-section">
            <h2><?php esc_html_e('Schedule Settings', 'ai-content-renewal-agent'); ?></h2>

            <div class="aicra-form-field">
                <label>
                    <input type="checkbox" name="aicra_schedule_enabled" value="1"
                           <?php checked(get_option('aicra_schedule_enabled'), true); ?>>
                    <?php esc_html_e('Enable automatic scheduling', 'ai-content-renewal-agent'); ?>
                </label>
            </div>

            <div class="aicra-form-field">
                <label for="aicra_min_post_age"><?php esc_html_e('Minimum Post Age (days)', 'ai-content-renewal-agent'); ?></label>
                <input type="number" name="aicra_min_post_age" id="aicra_min_post_age"
                       value="<?php echo esc_attr(get_option('aicra_min_post_age', 180)); ?>"
                       min="1" step="1">
                <p class="description"><?php esc_html_e('Only renew posts older than this many days', 'ai-content-renewal-agent'); ?></p>
            </div>

            <div class="aicra-form-field">
                <label for="aicra_batch_size"><?php esc_html_e('Batch Size', 'ai-content-renewal-agent'); ?></label>
                <input type="number" name="aicra_batch_size" id="aicra_batch_size"
                       value="<?php echo esc_attr(get_option('aicra_batch_size', 5)); ?>"
                       min="1" max="50" step="1">
                <p class="description"><?php esc_html_e('Number of posts to renew per batch', 'ai-content-renewal-agent'); ?></p>
            </div>
        </div>

        <!-- Notification Settings -->
        <div class="aicra-settings-section">
            <h2><?php esc_html_e('Notification Settings', 'ai-content-renewal-agent'); ?></h2>

            <div class="aicra-form-field">
                <label>
                    <input type="checkbox" name="aicra_notification_enabled" value="1"
                           <?php checked(get_option('aicra_notification_enabled'), true); ?>>
                    <?php esc_html_e('Enable notifications', 'ai-content-renewal-agent'); ?>
                </label>
            </div>

            <div class="aicra-form-field">
                <label for="aicra_notification_email"><?php esc_html_e('Notification Email', 'ai-content-renewal-agent'); ?></label>
                <input type="email" name="aicra_notification_email" id="aicra_notification_email"
                       value="<?php echo esc_attr(get_option('aicra_notification_email', get_option('admin_email'))); ?>">
            </div>

            <div class="aicra-form-field">
                <label>
                    <input type="checkbox" name="aicra_notify_on_error" value="1"
                           <?php checked(get_option('aicra_notify_on_error'), true); ?>>
                    <?php esc_html_e('Notify on errors', 'ai-content-renewal-agent'); ?>
                </label>
            </div>
        </div>

        <p class="submit">
            <button type="submit" name="aicra_save_settings" class="button button-primary button-large">
                <?php esc_html_e('Save Settings', 'ai-content-renewal-agent'); ?>
            </button>
        </p>
    </form>
</div>
