# AI Content Renewal Agent

**A powerful WordPress plugin that uses AI to automatically refresh, optimize, and enhance your blog content.**

[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-blue)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4)](https://php.net/)

## 🚀 Features

### Core Functionality
- **Multi-AI Provider Support** - OpenAI GPT-4, Anthropic Claude, and Google Gemini
- **Intelligent Content Renewal** - Automatically refresh, expand, and modernize old content
- **Smart Scheduling** - Automated content renewal based on age, traffic, and quality metrics
- **Advanced Analytics** - Track renewals, success rates, and performance metrics
- **Version Control** - Full backup and restore capabilities for all content changes

### AI-Powered Features
- **Content Analysis** - AI analyzes content quality, readability, and SEO
- **Multiple Renewal Modes**:
  - **Refresh** - Update outdated information and improve clarity
  - **Expand** - Add more details, examples, and insights
  - **SEO Optimize** - Enhance for search engines while maintaining quality
  - **Modernize** - Update tone, language, and best practices

### SEO Enhancement
- **Auto-generate meta descriptions** using AI
- **Smart title optimization** with multiple variations
- **Keyword extraction** and integration
- **Schema markup** generation
- **Image alt text** optimization
- Compatible with Yoast SEO, Rank Math, and All in One SEO

### Developer Features
- **REST API** - Full programmatic access to all features
- **React Dashboard** - Modern, responsive admin interface
- **Comprehensive Logging** - Track all operations and errors
- **Caching System** - Optimize performance
- **Webhook Support** - Integrate with external systems
- **OOP Architecture** - Clean, maintainable, PSR-4 compliant code

## 📋 Requirements

- **WordPress:** 6.0 or higher
- **PHP:** 8.0 or higher
- **MySQL:** 5.7 or higher
- **Node.js:** 16+ (for building assets)
- **Composer:** 2.0+ (for dependencies)

## 🔧 Installation

### 1. Clone the Repository

```bash
git clone https://github.com/ncreighton/ai-content-renewal-agent.git
cd ai-content-renewal-agent
```

### 2. Install PHP Dependencies

```bash
composer install --no-dev
```

### 3. Install Node Dependencies

```bash
npm install
```

### 4. Build Assets

```bash
npm run build
```

### 5. Configure Environment

```bash
cp .env.example .env
# Edit .env and add your API keys
```

### 6. Activate Plugin

Upload to your WordPress plugins directory or symlink the folder, then activate from WordPress admin.

## ⚙️ Configuration

### AI Provider Setup

1. Navigate to **Content Renewal → Settings**
2. Choose your preferred AI provider
3. Enter your API key:
   - **OpenAI**: Get from [platform.openai.com](https://platform.openai.com/api-keys)
   - **Anthropic**: Get from [console.anthropic.com](https://console.anthropic.com/)
   - **Google**: Get from [makersuite.google.com](https://makersuite.google.com/app/apikey)

### Renewal Settings

- **Renewal Mode**: Choose default behavior (Refresh, Expand, SEO, Modernize)
- **Auto-Publish**: Automatically publish or save as draft
- **Preserve Options**: Keep images, links, and formatting
- **SEO Updates**: Enable automatic SEO metadata generation

### Scheduling

- **Enable Scheduling**: Turn on automatic renewals
- **Min Post Age**: Only renew posts older than X days (default: 180)
- **Batch Size**: Number of posts to process per run (default: 5)
- **Interval**: How often to check for posts to renew

## 📖 Usage

### Manual Renewal

**From Post Editor:**
1. Edit any post
2. Find the "AI Content Renewal" meta box
3. Click "Renew Content Now"
4. Review and publish

**From Dashboard:**
1. Go to **Content Renewal → Dashboard**
2. View posts in the priority queue
3. Click "Renew Now" on any post

**Bulk Renewal:**
1. Go to **Content Renewal → Queue**
2. Select multiple posts
3. Click "Renew Selected"

### API Usage

```javascript
// Renew a single post
POST /wp-json/aicra/v1/renew/123
{
  "mode": "refresh",
  "auto_publish": false
}

// Analyze a post
GET /wp-json/aicra/v1/analyze/123

// Get renewal queue
GET /wp-json/aicra/v1/analyze/queue?limit=10&priority=high

// Get statistics
GET /wp-json/aicra/v1/stats

// Restore a version
POST /wp-json/aicra/v1/versions/restore
{
  "post_id": 123,
  "version_id": 456
}
```

### Programmatic Usage

```php
use AIContentRenewal\Core\ContentRenewer;
use AIContentRenewal\Core\ContentAnalyzer;

// Renew a post
$renewer = new ContentRenewer();
$result = $renewer->renew_post(123, [
    'mode' => 'refresh',
    'auto_publish' => false,
]);

// Analyze content
$analyzer = new ContentAnalyzer();
$analysis = $analyzer->analyze_post(123);

// Get posts needing renewal
$queue = $analyzer->get_posts_needing_renewal(10, 'high');
```

## 📊 Analytics & Reporting

The plugin provides comprehensive analytics:

- **Total renewals** performed
- **Success/failure rates**
- **Token usage** tracking
- **Post-specific metrics** (age, traffic, SEO scores)
- **Provider performance** comparison
- **Cost tracking** (estimated based on tokens)

Access analytics at **Content Renewal → Analytics**

## 🔄 Version Control

Every renewal creates a backup:

- **Automatic backups** before any changes
- **Full content history** with metadata
- **One-click restore** to any previous version
- **Compare versions** side-by-side
- **Configurable retention** policy

## 🎨 Customization

### Custom Renewal Modes

```php
add_filter('aicra_renewal_modes', function($modes) {
    $modes['custom_mode'] = [
        'name' => 'Custom Mode',
        'prompt' => 'Your custom instructions here...',
    ];
    return $modes;
});
```

### Custom Prompts

```php
add_filter('aicra_system_prompt', function($prompt, $mode, $post) {
    if ($post->post_type === 'custom_post_type') {
        return 'Custom prompt for this post type...';
    }
    return $prompt;
}, 10, 3);
```

### Modify Renewed Content

```php
add_filter('aicra_renewed_content', function($content, $post, $options) {
    // Add custom processing
    return $content;
}, 10, 3);
```

## 🛠️ Development

### Project Structure

```
ai-content-renewal-agent/
├── ai-content-renewal-agent.php  # Main plugin file
├── composer.json                 # PHP dependencies
├── package.json                  # Node dependencies
├── includes/                     # Core plugin classes
│   ├── class-plugin.php
│   ├── class-loader.php
│   ├── ai-providers/            # AI integrations
│   ├── core/                    # Core functionality
│   ├── database/                # Database management
│   ├── admin/                   # Admin interface
│   ├── api/                     # REST API
│   └── utils/                   # Utilities
├── admin/                       # Admin assets
│   ├── css/
│   ├── js/
│   └── views/
├── assets/                      # React dashboard
│   └── src/
│       ├── components/
│       └── styles/
└── build/                       # Compiled assets
```

### Building Assets

```bash
# Development mode with hot reload
npm run start

# Production build
npm run build

# Lint JavaScript
npm run lint:js

# Lint CSS
npm run lint:css
```

### Running Tests

```bash
# PHP tests
composer test

# PHP code standards
composer phpcs

# Static analysis
composer phpstan
```

## 🔒 Security

- **API keys encrypted** in database
- **Nonce verification** for all AJAX requests
- **Capability checks** for all operations
- **SQL injection protection** via prepared statements
- **XSS prevention** through proper escaping
- **CSRF protection** on all forms
- **Rate limiting** on API endpoints

## 🐛 Troubleshooting

### Common Issues

**"No AI provider configured"**
- Add API key in Settings
- Verify key is valid with provider

**"Renewal failed"**
- Check error logs at Content Renewal → Logs
- Verify API key has sufficient credits
- Check post content isn't too long

**"React dashboard not loading"**
- Run `npm run build` to compile assets
- Clear browser cache
- Check browser console for errors

**"Database errors"**
- Deactivate and reactivate plugin
- Check database user permissions
- Verify WordPress database connectivity

### Debug Mode

Enable debug logging in `.env`:

```env
AICRA_DEBUG=true
AICRA_LOG_LEVEL=debug
```

Or in WordPress `wp-config.php`:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

View logs at **Content Renewal → Logs** or in `/wp-content/debug.log`

## 📝 Changelog

### Version 1.0.0 (2025-01-09)

**Initial Release**
- Multi-provider AI support (OpenAI, Claude, Gemini)
- Content renewal engine with 4 modes
- Intelligent scheduling system
- Advanced analytics dashboard
- Version control and backups
- SEO optimization
- REST API
- React admin dashboard
- Comprehensive logging

## 🤝 Contributing

This is a personal project, but suggestions and feedback are welcome!

See [CONTRIBUTING.md](CONTRIBUTING.md) for details.

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🙏 Acknowledgments

- **OpenAI** for GPT-4 API
- **Anthropic** for Claude API
- **Google** for Gemini API
- **WordPress** community

## 📧 Support

For issues and questions:
- GitHub Issues: [Create an issue](https://github.com/ncreighton/ai-content-renewal-agent/issues)

## 🔮 Roadmap

Potential future enhancements:
- [ ] Multi-language content renewal
- [ ] Integration with page builders
- [ ] A/B testing for renewed content
- [ ] Content performance tracking
- [ ] Automatic internal linking suggestions
- [ ] Image generation/replacement
- [ ] Video content summaries
- [ ] WP-CLI commands

---

**Made with ❤️ for better content management**

