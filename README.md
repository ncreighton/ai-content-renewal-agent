# AI Content Renewal Agent

> Automatically analyze, update, and refresh your WordPress content using Claude AI to keep it relevant, accurate, and SEO-optimized.

[![License: GPL v2](https://img.shields.io/badge/License-GPL%20v2-blue.svg)](https://www.gnu.org/licenses/gpl-2.0)
[![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-blue)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple)](https://php.net/)

## Overview

AI Content Renewal Agent is a powerful WordPress plugin that leverages Anthropic's Claude AI to automatically identify outdated content, analyze posts for freshness and relevance, and generate intelligent content updates. Keep your website's content current without manual effort, improving SEO rankings and user engagement.

## Features

### 🤖 AI-Powered Analysis
- **Automated Content Analysis**: Claude AI analyzes your posts to identify outdated information, statistics, and references
- **Content Quality Scoring**: Get a 1-10 quality score for each post with detailed breakdown
- **SEO Optimization**: Identify and fix SEO opportunities automatically
- **Content Gap Detection**: Discover missing information and topics that should be covered

### 📊 Smart Content Management
- **Age-Based Detection**: Automatically flag posts older than your configured threshold (default: 6 months)
- **Batch Processing**: Analyze multiple posts at once with intelligent queuing
- **Customizable Filtering**: Filter by post type, word count, categories, and more
- **Detailed Activity Logs**: Track all analysis and update activities

### ✍️ Content Generation
- **AI-Generated Updates**: Automatically generate fresh, updated content based on analysis
- **Multiple Update Modes**:
  - Manual review (recommended)
  - Save as draft for review
  - Auto-publish (use with caution)
- **Title Optimization**: AI suggests improved titles when needed
- **Style Preservation**: Maintains your original voice and writing style

### 📈 Dashboard & Analytics
- **Comprehensive Dashboard**: View statistics on analyzed and updated posts at a glance
- **Real-Time Monitoring**: Track posts that need review in real-time
- **Visual Reports**: Beautiful, easy-to-understand analytics
- **Activity Timeline**: Complete history of all AI operations

## Requirements

- **WordPress**: 5.8 or higher
- **PHP**: 7.4 or higher
- **Anthropic API Key**: [Get one here](https://console.anthropic.com/)

## Installation

### Method 1: Upload via WordPress Admin

1. Download the latest release as a ZIP file
2. Log in to your WordPress admin panel
3. Navigate to `Plugins` → `Add New` → `Upload Plugin`
4. Choose the downloaded ZIP file and click `Install Now`
5. Activate the plugin through the 'Plugins' menu

### Method 2: Manual Installation

1. Download and extract the plugin files
2. Upload the `ai-content-renewal-agent` folder to `/wp-content/plugins/`
3. Activate the plugin through the 'Plugins' menu in WordPress

### Method 3: Git Clone (For Developers)

```bash
cd /path/to/wordpress/wp-content/plugins/
git clone https://github.com/ncreighton/ai-content-renewal-agent.git
```

Then activate the plugin in WordPress admin.

## Configuration

### Initial Setup

1. After activation, navigate to **AI Content Renewal** in your WordPress admin menu
2. Click on **Settings**
3. Enter your Anthropic API key (required)
4. Configure your preferences:

#### API Settings
- **Anthropic API Key**: Your Claude API key from console.anthropic.com
- **Claude Model**: Choose your preferred model
  - `claude-3-5-sonnet-20241022` (Recommended - balanced performance)
  - `claude-3-5-haiku-20241022` (Faster, lower cost)
  - `claude-3-opus-20240229` (Most capable, higher cost)

#### Content Settings
- **Content Age Threshold**: Number of days before content is considered outdated (default: 180)
- **Minimum Word Count**: Only analyze posts with at least this many words (default: 300)
- **Post Types**: Select which post types to analyze (Posts, Pages, Custom Post Types)

#### Update Settings
- **Automatic Updates**: Choose how to handle AI-generated updates
  - `No - Manual Review Required` (Safest, recommended)
  - `Save as Draft` (Saves updates as drafts for review)
  - `Yes - Auto Publish` (Use with extreme caution)

## Usage

### Analyzing Content

#### Single Post Analysis

1. Go to **AI Content Renewal** → **Content Analysis**
2. Find the post you want to analyze
3. Click the **Analyze with AI** button
4. Review the analysis results including:
   - Content quality score
   - Outdated information identified
   - SEO opportunities
   - Content gaps
   - Specific improvement suggestions

#### Bulk Analysis

1. Go to **AI Content Renewal** → **Content Analysis**
2. Click **Analyze All Posts**
3. The plugin will process all outdated posts sequentially
4. Review results in the Activity Log

### Generating Updates

1. After analyzing a post, click **Generate Updated Content**
2. Claude AI will create a fresh version of your content
3. Review the generated content carefully
4. Click **Apply This Update** to implement changes

### Monitoring Activity

- Navigate to **AI Content Renewal** → **Activity Log**
- View complete history of all operations
- Filter by post, action, status, or date
- Export logs for reporting (coming soon)

## Best Practices

### 1. Start with Manual Review
Always review AI-generated content before publishing. While Claude is highly capable, human oversight ensures quality and accuracy.

### 2. Configure Appropriate Thresholds
- Set content age threshold based on your niche:
  - News/Tech: 30-90 days
  - Evergreen content: 180-365 days
  - Reference material: 365+ days

### 3. Monitor API Usage
Claude API usage is billed per token. Monitor your usage in the analysis results to manage costs effectively.

### 4. Test with Low-Risk Content First
Start by analyzing and updating less critical posts to familiarize yourself with the workflow.

### 5. Backup Regularly
Always maintain regular backups of your WordPress site before making bulk changes.

## API Costs

AI Content Renewal Agent uses Anthropic's Claude API, which charges per token:

- **Input tokens**: Text sent to Claude (your post content)
- **Output tokens**: Text generated by Claude (analysis and updates)

Estimated costs per post (using Claude 3.5 Sonnet):
- **Analysis**: ~$0.02-$0.10 per post
- **Update Generation**: ~$0.05-$0.20 per post

Costs vary based on:
- Post length
- Model selection
- Complexity of updates needed

For current pricing, visit [Anthropic Pricing](https://www.anthropic.com/pricing)

## Troubleshooting

### "API Key Required" Error
**Solution**: Navigate to Settings and enter a valid Anthropic API key.

### "Invalid API response format" Error
**Possible causes**:
- Insufficient API credits
- Network connectivity issues
- API endpoint changes

**Solution**: Check your Anthropic account status and verify your API key.

### Posts Not Appearing in Analysis
**Check**:
- Post type is selected in Settings
- Post meets minimum word count requirement
- Post is older than age threshold
- Post status is "Published"

### AJAX Errors
**Solution**:
- Clear browser cache
- Disable conflicting plugins
- Check browser console for JavaScript errors

## Development

### File Structure

```
ai-content-renewal-agent/
├── ai-content-renewal-agent.php    # Main plugin file
├── includes/
│   ├── Core/
│   │   ├── Plugin.php              # Core plugin class
│   │   ├── Loader.php              # Hook loader
│   │   ├── Activator.php           # Activation handler
│   │   └── Deactivator.php         # Deactivation handler
│   ├── Admin/
│   │   ├── AdminInterface.php      # Admin UI
│   │   ├── AjaxHandlers.php        # AJAX endpoints
│   │   └── views/                  # Admin templates
│   ├── API/
│   │   └── AnthropicClient.php     # Claude API client
│   └── Analysis/
│       └── ContentAnalyzer.php     # Content analysis engine
├── assets/
│   ├── css/
│   │   └── admin.css               # Admin styles
│   └── js/
│       └── admin.js                # Admin JavaScript
├── uninstall.php                   # Uninstall cleanup
├── LICENSE                         # GPL v2 License
└── README.md                       # This file
```

### Coding Standards

This plugin follows:
- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/)
- [WordPress Plugin Best Practices](https://developer.wordpress.org/plugins/plugin-basics/best-practices/)
- PSR-4 Autoloading for classes

### Hooks & Filters

#### Actions

```php
// Run before daily content scan
do_action('ai_content_renewal_before_daily_scan');

// Run after daily content scan
do_action('ai_content_renewal_after_daily_scan');

// Run after post analysis
do_action('ai_content_renewal_after_analysis', $post_id, $results);

// Run after post update
do_action('ai_content_renewal_after_update', $post_id, $new_content);
```

#### Filters

```php
// Filter API request parameters
apply_filters('ai_content_renewal_api_params', $params, $post_id);

// Filter analysis results
apply_filters('ai_content_renewal_analysis_results', $results, $post_id);

// Filter generated content before applying
apply_filters('ai_content_renewal_new_content', $content, $post_id);
```

## Roadmap

### Version 1.1
- [ ] Scheduled automatic content renewal
- [ ] Email notifications for outdated content
- [ ] Export analysis reports
- [ ] Custom prompt templates

### Version 1.2
- [ ] Multi-language support
- [ ] Integration with popular SEO plugins
- [ ] Content version comparison
- [ ] Rollback functionality

### Version 2.0
- [ ] Support for other AI providers (OpenAI, Google Gemini)
- [ ] Image analysis and optimization
- [ ] Advanced analytics dashboard
- [ ] Team collaboration features

## Contributing

Contributions are welcome! Please follow these steps:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## Security

If you discover a security vulnerability, please email security@example.com. All security vulnerabilities will be promptly addressed.

## License

This plugin is licensed under the GPL v2 or later.

```
AI Content Renewal Agent
Copyright (C) 2024 Nick Creighton

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
```

## Support

- **Documentation**: [GitHub Wiki](https://github.com/ncreighton/ai-content-renewal-agent/wiki)
- **Issues**: [GitHub Issues](https://github.com/ncreighton/ai-content-renewal-agent/issues)
- **Discussions**: [GitHub Discussions](https://github.com/ncreighton/ai-content-renewal-agent/discussions)

## Acknowledgments

- Powered by [Anthropic Claude](https://www.anthropic.com/)
- Built for [WordPress](https://wordpress.org/)
- Inspired by the need for automated content management

## Changelog

### Version 1.0.0 (2024-11-09)
- Initial release
- Claude AI integration for content analysis
- Automated outdated content detection
- AI-powered content generation
- Comprehensive admin dashboard
- Activity logging and reporting
- Customizable settings and thresholds

---

**Made with ❤️ for the WordPress community**

For more information, visit [GitHub Repository](https://github.com/ncreighton/ai-content-renewal-agent)
