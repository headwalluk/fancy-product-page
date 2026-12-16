# Fancy Product Page

[![Version](https://img.shields.io/github/v/release/headwalluk/fancy-product-page?label=version&color=blue)](https://github.com/headwalluk/fancy-product-page/releases/latest)
[![PHP](https://img.shields.io/badge/PHP-8.2+-purple.svg)](https://www.php.net/)
[![WordPress](https://img.shields.io/badge/WordPress-6.2+-21759B.svg)](https://wordpress.org/)
[![License](https://img.shields.io/badge/license-GPL--2.0+-green.svg)](LICENSE)

Fancy Product Page lets a WooCommerce product use an ordinary WordPress Page or Post as its front end, in place of the standard product template. Choose the page on the product's edit screen, and the shop, menus and related-product links all go to it. The product's own URL redirects there too.

It is for shop owners and site builders who want a purpose-built landing page for a product, made in the block editor or a page builder, while WooCommerce carries on selling the product as normal. The page gets the product's structured data for search engines, and a shortcode adds an add-to-cart button anywhere on it. AI agents can link products to pages too, through the WordPress Abilities API.

## Documentation

### Site owners

- [Getting started](docs/getting-started.md): requirements, installing and updating
- [Usage](docs/usage.md): build a page, connect it to a product and check it works; privacy
- [The `[add_to_cart_btn]` shortcode](docs/shortcode.md): attributes, output and examples
- [AI agents](docs/ai-agents.md): let an AI agent link products to pages

### Developers

- [Architecture](docs/developers/architecture.md): bootstrap, classes, data model and request flows
- [Hooks and filters](docs/developers/hooks-and-filters.md): the public extension surface, and the hooks the plugin uses
- [Abilities API](docs/developers/abilities.md): every ability, with its input, output and errors
- [Changelog](CHANGELOG.md): every release
- [Security policy](SECURITY.md): how to report a vulnerability

## Licence

GPL v2 or later. See [LICENSE](LICENSE).
