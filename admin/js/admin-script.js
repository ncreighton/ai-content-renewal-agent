/**
 * Admin JavaScript
 */

(function($) {
    'use strict';

    const AICRAAdmin = {
        init: function() {
            this.bindEvents();
            this.initializeDashboard();
        },

        bindEvents: function() {
            // Renew post button
            $(document).on('click', '#aicra-renew-now', this.renewPost.bind(this));

            // Analyze button
            $(document).on('click', '#aicra-analyze', this.analyzePost.bind(this));

            // Restore version
            $(document).on('click', '.aicra-restore-version', this.restoreVersion.bind(this));

            // View version
            $(document).on('click', '.aicra-view-version', this.viewVersion.bind(this));

            // Batch renew
            $(document).on('click', '.aicra-batch-renew', this.batchRenew.bind(this));

            // Run scheduler
            $(document).on('click', '#aicra-run-scheduler', this.runScheduler.bind(this));
        },

        initializeDashboard: function() {
            // Load real-time stats if on dashboard
            if ($('#aicra-react-dashboard').length) {
                this.loadDashboardStats();
            }
        },

        renewPost: function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const postId = $button.data('post-id');
            const $progress = $('#aicra-renewal-progress');

            if (!postId) {
                alert('Invalid post ID');
                return;
            }

            // Show progress
            $button.prop('disabled', true);
            $progress.show();

            // Call REST API
            $.ajax({
                url: aicraAdmin.rest_url + 'renew/' + postId,
                method: 'POST',
                headers: {
                    'X-WP-Nonce': aicraAdmin.rest_nonce
                },
                data: {
                    mode: 'refresh',
                    auto_publish: false
                },
                success: (response) => {
                    if (response.success) {
                        this.showNotice('Content renewed successfully!', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        this.showNotice('Renewal failed: ' + (response.error || 'Unknown error'), 'error');
                    }
                },
                error: (xhr) => {
                    this.showNotice('Request failed: ' + xhr.statusText, 'error');
                },
                complete: () => {
                    $button.prop('disabled', false);
                    $progress.hide();
                }
            });
        },

        analyzePost: function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const postId = $button.data('post-id');

            $button.prop('disabled', true).text('Analyzing...');

            $.ajax({
                url: aicraAdmin.rest_url + 'analyze/' + postId,
                method: 'GET',
                headers: {
                    'X-WP-Nonce': aicraAdmin.rest_nonce
                },
                success: (response) => {
                    this.showNotice('Analysis complete!', 'success');
                    setTimeout(() => location.reload(), 1000);
                },
                error: (xhr) => {
                    this.showNotice('Analysis failed: ' + xhr.statusText, 'error');
                },
                complete: () => {
                    $button.prop('disabled', false).text('Re-analyze');
                }
            });
        },

        restoreVersion: function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const postId = $button.data('post-id');
            const versionId = $button.data('version-id');

            if (!confirm('Are you sure you want to restore this version? Current content will be backed up.')) {
                return;
            }

            $button.prop('disabled', true);

            $.ajax({
                url: aicraAdmin.rest_url + 'versions/restore',
                method: 'POST',
                headers: {
                    'X-WP-Nonce': aicraAdmin.rest_nonce
                },
                data: {
                    post_id: postId,
                    version_id: versionId
                },
                success: (response) => {
                    if (response.success) {
                        this.showNotice('Version restored successfully!', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        this.showNotice('Restore failed: ' + response.message, 'error');
                    }
                },
                error: (xhr) => {
                    this.showNotice('Request failed: ' + xhr.statusText, 'error');
                },
                complete: () => {
                    $button.prop('disabled', false);
                }
            });
        },

        viewVersion: function(e) {
            e.preventDefault();

            const versionId = $(e.currentTarget).data('version-id');

            // TODO: Implement version viewer modal
            alert('Version viewer coming soon! Version ID: ' + versionId);
        },

        batchRenew: function(e) {
            e.preventDefault();

            const $checkboxes = $('.aicra-post-checkbox:checked');
            const postIds = $checkboxes.map(function() {
                return $(this).val();
            }).get();

            if (postIds.length === 0) {
                alert('Please select at least one post');
                return;
            }

            if (!confirm(`Renew ${postIds.length} posts? This may take a while.`)) {
                return;
            }

            const $button = $(e.currentTarget);
            $button.prop('disabled', true).text('Processing...');

            $.ajax({
                url: aicraAdmin.rest_url + 'renew/batch',
                method: 'POST',
                headers: {
                    'X-WP-Nonce': aicraAdmin.rest_nonce
                },
                data: {
                    post_ids: postIds
                },
                success: (response) => {
                    if (response.success) {
                        const successCount = Object.values(response.results)
                            .filter(r => r.success).length;
                        this.showNotice(
                            `Batch renewal complete! ${successCount}/${postIds.length} successful`,
                            'success'
                        );
                        setTimeout(() => location.reload(), 2000);
                    }
                },
                error: (xhr) => {
                    this.showNotice('Batch renewal failed: ' + xhr.statusText, 'error');
                },
                complete: () => {
                    $button.prop('disabled', false).text('Renew Selected');
                }
            });
        },

        runScheduler: function(e) {
            e.preventDefault();

            if (!confirm('Run the renewal scheduler now?')) {
                return;
            }

            const $button = $(e.currentTarget);
            $button.prop('disabled', true).text('Running...');

            $.ajax({
                url: aicraAdmin.rest_url + 'scheduler/run',
                method: 'POST',
                headers: {
                    'X-WP-Nonce': aicraAdmin.rest_nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.showNotice('Scheduler executed successfully!', 'success');
                        setTimeout(() => location.reload(), 2000);
                    }
                },
                error: (xhr) => {
                    this.showNotice('Scheduler execution failed: ' + xhr.statusText, 'error');
                },
                complete: () => {
                    $button.prop('disabled', false).text('Run Now');
                }
            });
        },

        loadDashboardStats: function() {
            $.ajax({
                url: aicraAdmin.rest_url + 'stats',
                method: 'GET',
                headers: {
                    'X-WP-Nonce': aicraAdmin.rest_nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.updateDashboardStats(response.stats);
                    }
                }
            });
        },

        updateDashboardStats: function(stats) {
            // Update stat values in dashboard
            $('.stat-total-posts').text(stats.total_posts || 0);
            $('.stat-needs-renewal').text(stats.posts_needing_renewal || 0);
            $('.stat-total-renewals').text(stats.total_renewals || 0);
            $('.stat-success-rate').text((stats.success_rate || 0) + '%');
        },

        showNotice: function(message, type = 'info') {
            const $notice = $('<div>')
                .addClass('notice notice-' + type + ' is-dismissible')
                .html('<p>' + message + '</p>');

            $('.wrap h1').after($notice);

            // Auto dismiss after 5 seconds
            setTimeout(() => {
                $notice.fadeOut(() => $notice.remove());
            }, 5000);
        }
    };

    // Global function for inline use
    window.aicraRenewPost = function(postId) {
        AICRAAdmin.renewPost({ currentTarget: $('<button>').data('post-id', postId) });
    };

    // Initialize when DOM is ready
    $(document).ready(() => {
        AICRAAdmin.init();
    });

})(jQuery);
