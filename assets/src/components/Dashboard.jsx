/**
 * React Dashboard Component
 */

import { useState, useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import AnalyticsChart from './AnalyticsChart';
import ContentQueue from './ContentQueue';

const Dashboard = ({ stats: initialStats, configured }) => {
    const [stats, setStats] = useState(initialStats);
    const [loading, setLoading] = useState(false);
    const [refreshing, setRefreshing] = useState(false);

    const refreshStats = async () => {
        setRefreshing(true);
        try {
            const response = await apiFetch({ path: '/aicra/v1/stats' });
            if (response.success) {
                setStats(response.stats);
            }
        } catch (error) {
            console.error('Failed to refresh stats:', error);
        } finally {
            setRefreshing(false);
        }
    };

    useEffect(() => {
        // Auto-refresh every 30 seconds
        const interval = setInterval(refreshStats, 30000);
        return () => clearInterval(interval);
    }, []);

    if (!configured) {
        return (
            <div className="aicra-notice aicra-notice-warning">
                <h2>{__('Configuration Required', 'ai-content-renewal-agent')}</h2>
                <p>{__('Please configure an AI provider API key in Settings to start using this plugin.', 'ai-content-renewal-agent')}</p>
                <a href="?page=aicra-settings" className="button button-primary">
                    {__('Go to Settings', 'ai-content-renewal-agent')}
                </a>
            </div>
        );
    }

    return (
        <div className="aicra-dashboard">
            <div className="aicra-dashboard-header">
                <h2>{__('Dashboard Overview', 'ai-content-renewal-agent')}</h2>
                <button
                    className="button"
                    onClick={refreshStats}
                    disabled={refreshing}
                >
                    {refreshing ? __('Refreshing...', 'ai-content-renewal-agent') : __('Refresh', 'ai-content-renewal-agent')}
                </button>
            </div>

            <div className="aicra-stats-grid">
                <StatCard
                    title={__('Total Posts', 'ai-content-renewal-agent')}
                    value={stats.total_posts || 0}
                    color="#3498db"
                />
                <StatCard
                    title={__('Need Renewal', 'ai-content-renewal-agent')}
                    value={stats.posts_needing_renewal || 0}
                    color="#f39c12"
                />
                <StatCard
                    title={__('Total Renewals', 'ai-content-renewal-agent')}
                    value={stats.total_renewals || 0}
                    color="#27ae60"
                />
                <StatCard
                    title={__('Success Rate', 'ai-content-renewal-agent')}
                    value={`${stats.success_rate || 0}%`}
                    color="#9b59b6"
                />
            </div>

            <div className="aicra-dashboard-grid">
                <div className="aicra-card">
                    <h3>{__('Renewal Activity', 'ai-content-renewal-agent')}</h3>
                    <AnalyticsChart data={stats} />
                </div>

                <div className="aicra-card">
                    <h3>{__('Priority Queue', 'ai-content-renewal-agent')}</h3>
                    <ContentQueue posts={stats.posts_to_renew || []} />
                </div>
            </div>
        </div>
    );
};

const StatCard = ({ title, value, color }) => (
    <div className="aicra-stat-card">
        <h3>{title}</h3>
        <div className="stat-value" style={{ color }}>{value}</div>
    </div>
);

export default Dashboard;
