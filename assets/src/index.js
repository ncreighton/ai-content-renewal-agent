/**
 * React Dashboard Entry Point
 */

import { render } from '@wordpress/element';
import Dashboard from './components/Dashboard';
import './styles/main.scss';

const rootElement = document.getElementById('aicra-react-dashboard');

if (rootElement) {
    const stats = JSON.parse(rootElement.dataset.stats || '{}');
    const configured = rootElement.dataset.configured === '1';

    render(
        <Dashboard stats={stats} configured={configured} />,
        rootElement
    );
}
