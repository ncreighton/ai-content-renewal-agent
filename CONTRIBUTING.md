# Contributing to AI Content Renewal Agent

Thank you for your interest in contributing to this project!

## Development Setup

1. Clone the repository
2. Run `composer install`
3. Run `npm install`
4. Run `npm run build`
5. Set up a local WordPress installation
6. Symlink or copy the plugin to `wp-content/plugins/`

## Coding Standards

- PHP: Follow WordPress Coding Standards
- JavaScript: ESLint with WordPress preset
- CSS/SCSS: stylelint with WordPress preset

## Testing

Before submitting a pull request:

```bash
# PHP tests
composer test

# Code standards
composer phpcs

# JavaScript lint
npm run lint:js

# CSS lint
npm run lint:css
```

## Pull Request Process

1. Create a feature branch from `main`
2. Make your changes
3. Ensure all tests pass
4. Update documentation if needed
5. Submit pull request with clear description

## Code of Conduct

- Be respectful and inclusive
- Provide constructive feedback
- Focus on what is best for the project

Thank you for contributing!
