/**
 * Content Queue Component
 */

import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

const ContentQueue = ({ posts }) => {
    const [processing, setProcessing] = useState(null);

    const renewPost = async (postId) => {
        if (!confirm(__('Renew this post now?', 'ai-content-renewal-agent'))) {
            return;
        }

        setProcessing(postId);

        try {
            const response = await apiFetch({
                path: `/aicra/v1/renew/${postId}`,
                method: 'POST',
            });

            if (response.success) {
                alert(__('Content renewed successfully!', 'ai-content-renewal-agent'));
                window.location.reload();
            } else {
                alert(__('Renewal failed: ', 'ai-content-renewal-agent') + (response.error || 'Unknown error'));
            }
        } catch (error) {
            alert(__('Request failed: ', 'ai-content-renewal-agent') + error.message);
        } finally {
            setProcessing(null);
        }
    };

    if (!posts || posts.length === 0) {
        return (
            <p className="aicra-empty-message">
                {__('No posts in queue. All content is up to date!', 'ai-content-renewal-agent')}
            </p>
        );
    }

    return (
        <div className="aicra-queue-list">
            {posts.map((post) => (
                <div key={post.post_id} className="aicra-queue-item">
                    <div className="queue-item-header">
                        <h4>{post.title}</h4>
                        <span className={`priority-badge priority-${post.priority}`}>
                            {post.priority}
                        </span>
                    </div>
                    <div className="queue-item-meta">
                        <span>{__('Score:', 'ai-content-renewal-agent')} {post.score}/100</span>
                    </div>
                    <div className="queue-item-actions">
                        <button
                            className="button button-primary button-small"
                            onClick={() => renewPost(post.post_id)}
                            disabled={processing === post.post_id}
                        >
                            {processing === post.post_id
                                ? __('Processing...', 'ai-content-renewal-agent')
                                : __('Renew Now', 'ai-content-renewal-agent')}
                        </button>
                    </div>
                </div>
            ))}
        </div>
    );
};

export default ContentQueue;
