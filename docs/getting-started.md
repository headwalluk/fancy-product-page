# Getting started

## What it does

- Uses any published Page or Post as a product's front end, chosen on the product's edit screen
- Points every link to the product at that page, and redirects the product's own URL to it
- Writes WooCommerce's product structured data (schema.org) to the page
- Accepts a SKU in add-to-cart links: `?add-to-cart=<SKU>`
- Adds the [`[add_to_cart_btn]` shortcode](shortcode.md), a buy button with the price
- Lets [AI agents](ai-agents.md) link products to pages, on WordPress 6.9 or later

## Requirements

- WordPress 6.2 or later (6.9 for AI agents)
- PHP 8.2 or later
- WooCommerce 6.0 or later, active. Without it the plugin shows administrators a notice, and its product features are off

## Install

1. Download `fancy-product-page.zip` from the [latest release](https://github.com/headwalluk/fancy-product-page/releases/latest)
2. WordPress admin → Plugins → Add New → Upload Plugin → choose the zip → Install Now → Activate

There is nothing to configure. Continue with [usage](usage.md).

## Updates

New versions appear in **Dashboard → Updates** like any other plugin's. The plugin checks its own GitHub releases for them; see [privacy](usage.md#privacy) for what that sends. A release that needs a newer WordPress or PHP than the site has is never installed automatically.

Update checks can be turned off with the [`fancy_product_page_updater_enabled` filter](developers/hooks-and-filters.md#fancy_product_page_updater_enabled).
