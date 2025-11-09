<?php
/**
 * Post Meta Boxes
 *
 * @package AIContentRenewal\Admin
 */

namespace AIContentRenewal\Admin;

use AIContentRenewal\Core\ContentRenewer;
use AIContentRenewal\Core\ContentAnalyzer;
use AIContentRenewal\Core\VersionControl;

/**
 * Meta boxes for post editor
 */
class MetaBoxes {
    /**
     * Register meta boxes
     */
    public function register(): void {
        add_meta_box(
            'aicra_renewal_box',
            __('AI Content Renewal', 'ai-content-renewal-agent'),
            [$this, 'render_renewal_box'],
            'post',
            'side',
            'high'
        );

        add_meta_box(
            'aicra_history_box',
            __('Renewal History', 'ai-content-renewal-agent'),
            [$this, 'render_history_box'],
            'post',
            'normal',
            'default'
        );
    }

    /**
     * Render renewal meta box
     */
    public function render_renewal_box($post): void {
        wp_nonce_field('aicra_meta_box', 'aicra_meta_box_nonce');

        $analyzer = new ContentAnalyzer();
        $analysis = $analyzer->analyze_post($post->ID);

        $last_renewal = get_post_meta($post->ID, '_aicra_last_renewal', true);
        $renewal_count = get_post_meta($post->ID, '_aicra_renewal_count', true) ?: 0;

        ?>
        <div class="aicra-renewal-meta-box">
            <p><strong>Overall Score:</strong> <?php echo esc_html($analysis['overall_score']); ?>/100</p>
            <p><strong>Priority:</strong> <span class="priority-badge priority-<?php echo esc_attr($analysis['priority']); ?>">
                <?php echo esc_html(ucfirst($analysis['priority'])); ?>
            </span></p>

            <div class="aicra-scores" style="margin: 15px 0;">
                <div class="score-item">
                    <span>Age:</span>
                    <span><?php echo esc_html($analysis['age_score']); ?>/100</span>
                </div>
                <div class="score-item">
                    <span>SEO:</span>
                    <span><?php echo esc_html($analysis['seo_score']); ?>/100</span>
                </div>
                <div class="score-item">
                    <span>Readability:</span>
                    <span><?php echo esc_html($analysis['readability_score']); ?>/100</span>
                </div>
            </div>

            <?php if ($last_renewal): ?>
                <p><strong>Last Renewed:</strong><br>
                <?php echo esc_html($last_renewal['renewed_at']); ?></p>
                <p><strong>Total Renewals:</strong> <?php echo esc_html($renewal_count); ?></p>
            <?php else: ?>
                <p><em>Never renewed</em></p>
            <?php endif; ?>

            <div class="aicra-actions" style="margin-top: 15px;">
                <button type="button" class="button button-primary button-large" id="aicra-renew-now" data-post-id="<?php echo esc_attr($post->ID); ?>">
                    Renew Content Now
                </button>

                <button type="button" class="button button-secondary" id="aicra-analyze" data-post-id="<?php echo esc_attr($post->ID); ?>">
                    Re-analyze
                </button>
            </div>

            <div id="aicra-renewal-progress" style="display: none; margin-top: 15px;">
                <div class="spinner is-active" style="float: none;"></div>
                <p>Renewing content...</p>
            </div>
        </div>

        <style>
            .score-item {
                display: flex;
                justify-content: space-between;
                padding: 5px 0;
                border-bottom: 1px solid #ddd;
            }
            .priority-badge {
                padding: 3px 8px;
                border-radius: 3px;
                font-weight: bold;
            }
            .priority-critical { background: #e74c3c; color: white; }
            .priority-high { background: #f39c12; color: white; }
            .priority-medium { background: #3498db; color: white; }
            .priority-low { background: #95a5a6; color: white; }
        </style>
        <?php
    }

    /**
     * Render history meta box
     */
    public function render_history_box($post): void {
        $version_control = new VersionControl();
        $versions = $version_control->get_versions($post->ID);

        ?>
        <div class="aicra-history-meta-box">
            <?php if (!empty($versions)): ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Provider</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($versions as $version): ?>
                            <tr>
                                <td><?php echo esc_html($version->created_at); ?></td>
                                <td><?php echo esc_html(ucfirst($version->version_type)); ?></td>
                                <td><?php echo esc_html($version->metadata['provider'] ?? 'N/A'); ?></td>
                                <td>
                                    <button type="button" class="button button-small aicra-view-version"
                                            data-version-id="<?php echo esc_attr($version->id); ?>">
                                        View
                                    </button>
                                    <?php if ($version->version_type !== 'current'): ?>
                                        <button type="button" class="button button-small aicra-restore-version"
                                                data-version-id="<?php echo esc_attr($version->id); ?>"
                                                data-post-id="<?php echo esc_attr($post->ID); ?>">
                                            Restore
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p><em>No renewal history available.</em></p>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Save meta box data
     */
    public function save(int $post_id): void {
        // Verify nonce
        if (!isset($_POST['aicra_meta_box_nonce']) ||
            !wp_verify_nonce($_POST['aicra_meta_box_nonce'], 'aicra_meta_box')) {
            return;
        }

        // Check autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Save custom meta data if needed
    }
}
