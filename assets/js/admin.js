/**
 * AI Content Renewal Agent - Admin JavaScript
 */

(function($) {
    'use strict';

    /**
     * Initialize the admin interface
     */
    $(document).ready(function() {
        // Analyze single post
        $('.analyze-post').on('click', function(e) {
            e.preventDefault();
            var button = $(this);
            var postId = button.data('post-id');

            analyzePost(postId, button);
        });

        // Analyze all posts
        $('#analyze-all-posts').on('click', function(e) {
            e.preventDefault();
            var button = $(this);

            if (!confirm('This will analyze all outdated posts. This may take some time. Continue?')) {
                return;
            }

            analyzeAllPosts(button);
        });

        // Apply content update
        $(document).on('click', '.apply-update', function(e) {
            e.preventDefault();
            var button = $(this);
            var postId = button.data('post-id');
            var newContent = button.data('content');

            if (!confirm('This will update the post with AI-generated content. Continue?')) {
                return;
            }

            applyUpdate(postId, newContent, button);
        });
    });

    /**
     * Analyze a single post
     */
    function analyzePost(postId, button) {
        var originalText = button.text();
        button.prop('disabled', true).html('Analyzing... <span class="ai-loading"></span>');

        $.ajax({
            url: aiContentRenewal.ajax_url,
            type: 'POST',
            data: {
                action: 'ai_content_renewal_analyze',
                post_id: postId,
                nonce: aiContentRenewal.nonce
            },
            success: function(response) {
                if (response.success) {
                    displayAnalysisResults(response.data);
                    button.prop('disabled', false).text('Re-analyze');
                    showNotice('Analysis complete!', 'success');
                } else {
                    showNotice('Error: ' + response.data, 'error');
                    button.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr, status, error) {
                showNotice('Ajax error: ' + error, 'error');
                button.prop('disabled', false).text(originalText);
            }
        });
    }

    /**
     * Analyze all posts
     */
    function analyzeAllPosts(button) {
        var originalText = button.text();
        button.prop('disabled', true).html('Analyzing all posts... <span class="ai-loading"></span>');

        var posts = [];
        $('.analyze-post').each(function() {
            posts.push($(this).data('post-id'));
        });

        var currentIndex = 0;
        var results = [];

        function analyzeNext() {
            if (currentIndex >= posts.length) {
                button.prop('disabled', false).text(originalText);
                showNotice('All posts analyzed! Check the Activity Log for details.', 'success');
                return;
            }

            var postId = posts[currentIndex];
            button.html('Analyzing post ' + (currentIndex + 1) + ' of ' + posts.length + '... <span class="ai-loading"></span>');

            $.ajax({
                url: aiContentRenewal.ajax_url,
                type: 'POST',
                data: {
                    action: 'ai_content_renewal_analyze',
                    post_id: postId,
                    nonce: aiContentRenewal.nonce
                },
                success: function(response) {
                    if (response.success) {
                        results.push({postId: postId, status: 'success'});
                    } else {
                        results.push({postId: postId, status: 'error', message: response.data});
                    }
                    currentIndex++;
                    analyzeNext();
                },
                error: function() {
                    results.push({postId: postId, status: 'error', message: 'Ajax error'});
                    currentIndex++;
                    analyzeNext();
                }
            });
        }

        analyzeNext();
    }

    /**
     * Apply content update
     */
    function applyUpdate(postId, newContent, button) {
        var originalText = button.text();
        button.prop('disabled', true).html('Updating... <span class="ai-loading"></span>');

        $.ajax({
            url: aiContentRenewal.ajax_url,
            type: 'POST',
            data: {
                action: 'ai_content_renewal_apply_update',
                post_id: postId,
                new_content: newContent,
                nonce: aiContentRenewal.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotice('Post updated successfully!', 'success');
                    button.prop('disabled', false).text('Updated ✓');
                } else {
                    showNotice('Error: ' + response.data, 'error');
                    button.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr, status, error) {
                showNotice('Ajax error: ' + error, 'error');
                button.prop('disabled', false).text(originalText);
            }
        });
    }

    /**
     * Display analysis results
     */
    function displayAnalysisResults(data) {
        var resultsDiv = $('#analysis-results');
        var contentDiv = $('#analysis-content');

        var html = '<div class="analysis-card">';
        html += '<h3>Analysis for: ' + data.post_title + '</h3>';
        html += '<p><strong>Word Count:</strong> ' + data.word_count + '</p>';
        html += '<p><strong>Age:</strong> ' + data.age_days + ' days</p>';
        html += '<div class="analysis-details">';
        html += '<h4>Analysis Results:</h4>';
        html += '<pre>' + data.analysis + '</pre>';
        html += '</div>';

        if (data.usage) {
            html += '<p class="description">API Usage - Input Tokens: ' + data.usage.input_tokens +
                    ', Output Tokens: ' + data.usage.output_tokens + '</p>';
        }

        html += '<button class="button button-primary generate-update" data-post-id="' + data.post_id +
                '" data-analysis="' + encodeURIComponent(data.analysis) + '">Generate Updated Content</button>';
        html += '</div>';

        contentDiv.html(html);
        resultsDiv.show();

        // Scroll to results
        $('html, body').animate({
            scrollTop: resultsDiv.offset().top - 100
        }, 500);

        // Add event listener for generate update button
        $('.generate-update').on('click', function(e) {
            e.preventDefault();
            var button = $(this);
            var postId = button.data('post-id');
            var analysis = decodeURIComponent(button.data('analysis'));

            generateUpdate(postId, analysis, button);
        });
    }

    /**
     * Generate updated content
     */
    function generateUpdate(postId, analysis, button) {
        var originalText = button.text();
        button.prop('disabled', true).html('Generating update... <span class="ai-loading"></span>');

        $.ajax({
            url: aiContentRenewal.ajax_url,
            type: 'POST',
            data: {
                action: 'ai_content_renewal_generate_update',
                post_id: postId,
                analysis: analysis,
                nonce: aiContentRenewal.nonce
            },
            success: function(response) {
                if (response.success) {
                    displayUpdateResults(response.data, postId);
                    button.prop('disabled', false).text('Re-generate');
                    showNotice('Update generated!', 'success');
                } else {
                    showNotice('Error: ' + response.data, 'error');
                    button.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr, status, error) {
                showNotice('Ajax error: ' + error, 'error');
                button.prop('disabled', false).text(originalText);
            }
        });
    }

    /**
     * Display update results
     */
    function displayUpdateResults(data, postId) {
        var html = '<div class="analysis-card" style="border-left-color: #00a32a;">';
        html += '<h3>Generated Update</h3>';
        html += '<div class="update-content">';
        html += '<pre>' + data.updated_content + '</pre>';
        html += '</div>';

        if (data.usage) {
            html += '<p class="description">API Usage - Input Tokens: ' + data.usage.input_tokens +
                    ', Output Tokens: ' + data.usage.output_tokens + '</p>';
        }

        html += '<button class="button button-primary apply-update" data-post-id="' + postId +
                '" data-content="' + encodeURIComponent(data.updated_content) + '">Apply This Update</button>';
        html += '</div>';

        $('#analysis-content').append(html);
    }

    /**
     * Show admin notice
     */
    function showNotice(message, type) {
        var noticeClass = type === 'error' ? 'notice-error' : 'notice-success';
        var notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');

        $('.wrap h1').first().after(notice);

        setTimeout(function() {
            notice.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }

})(jQuery);
