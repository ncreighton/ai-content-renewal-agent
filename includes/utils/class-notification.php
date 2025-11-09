<?php
/**
 * Notification Manager
 *
 * @package AIContentRenewal\Utils
 */

namespace AIContentRenewal\Utils;

/**
 * Handle notifications
 */
class Notification {
    /**
     * Send email notification
     */
    public function send_email(string $to, string $subject, string $message, array $headers = []): bool {
        if (!get_option('aicra_notification_enabled', true)) {
            return false;
        }

        $from_name = get_bloginfo('name');
        $from_email = get_option('admin_email');

        $default_headers = [
            'Content-Type: text/html; charset=UTF-8',
            "From: {$from_name} <{$from_email}>",
        ];

        $headers = array_merge($default_headers, $headers);

        return wp_mail($to, $subject, $this->format_email($message), $headers);
    }

    /**
     * Send admin notification
     */
    public function notify_admin(string $subject, string $message): bool {
        $admin_email = get_option('aicra_notification_email', get_option('admin_email'));

        return $this->send_email($admin_email, $subject, $message);
    }

    /**
     * Add admin notice
     */
    public function add_admin_notice(string $message, string $type = 'info'): void {
        add_action('admin_notices', function() use ($message, $type) {
            $class = 'notice notice-' . $type;
            printf('<div class="%1$s"><p>%2$s</p></div>', esc_attr($class), esc_html($message));
        });
    }

    /**
     * Format email with HTML template
     */
    private function format_email(string $message): string {
        $site_name = get_bloginfo('name');
        $site_url = get_site_url();

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #0073aa; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background: #f9f9f9; }
        .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>AI Content Renewal Agent</h1>
        </div>
        <div class="content">
            {$message}
        </div>
        <div class="footer">
            <p>Sent from <a href="{$site_url}">{$site_name}</a></p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Send renewal completion notification
     */
    public function notify_renewal_complete(int $post_id, array $result): void {
        if (!get_option('aicra_notify_on_renewal', false)) {
            return;
        }

        $post = get_post($post_id);
        if (!$post) return;

        $subject = sprintf('[%s] Content Renewed: %s', get_bloginfo('name'), $post->post_title);

        $message = sprintf(
            '<h2>Content Renewal Complete</h2>
            <p><strong>Post:</strong> %s</p>
            <p><strong>Status:</strong> %s</p>
            <p><strong>Provider:</strong> %s</p>
            <p><strong>Model:</strong> %s</p>
            <p><a href="%s">View Post</a></p>',
            $post->post_title,
            $result['success'] ? 'Success' : 'Failed',
            $result['provider'] ?? 'Unknown',
            $result['model'] ?? 'Unknown',
            get_edit_post_link($post_id)
        );

        $this->notify_admin($subject, $message);
    }

    /**
     * Send error notification
     */
    public function notify_error(string $error, array $context = []): void {
        if (!get_option('aicra_notify_on_error', true)) {
            return;
        }

        $subject = sprintf('[%s] AI Content Renewal Error', get_bloginfo('name'));

        $message = sprintf(
            '<h2>Error Occurred</h2>
            <p><strong>Error:</strong> %s</p>
            <p><strong>Context:</strong></p>
            <pre>%s</pre>',
            esc_html($error),
            esc_html(print_r($context, true))
        );

        $this->notify_admin($subject, $message);
    }
}
