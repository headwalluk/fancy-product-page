# Usage

How to give a product a fancy page. To install the plugin first, see [getting started](getting-started.md).

## Concept

A "fancy product page" is an ordinary WordPress **Page** (or Post) that you associate with a WooCommerce **product**. Once associated:

- links to the product across your site point at your page,
- search engines still see a product (structured data is injected),
- customers can still add the product to the cart from your page.

The product continues to exist in WooCommerce as normal — you are only replacing its **front-end presentation**.

## 1. Build the page

Create a normal Page (or Post) and design it however you like — the block editor or any page builder works, since it is just standard WordPress content. Publish it.

To add a buy button, use the shortcode (see [shortcode.md](shortcode.md)):

```text
[add_to_cart_btn id="123"]
```

or by SKU:

```text
[add_to_cart_btn sku="WIDGET-BLUE" qty="1"]
```

## 2. Associate the page with the product

1. Edit the WooCommerce **product**.
2. Find the **Fancy Product Page** meta box.
3. In the dropdown, choose the page you published. If the list is long, it has a search box: type part of the title. The default option, *Standard WooCommerce product page*, leaves the product using WooCommerce's normal template.
4. Leave **Write the structured data to the fancy product page?** ticked (the default). Only untick it if something else on that page — an SEO plugin, or hand-written markup — already outputs product schema.org data, in which case two sets of product JSON-LD would compete.
5. **Update** the product.

That's it. Links generated for the product (menus, related products, shop loop) now resolve to your page, and the page emits product structured data for SEO.

## 3. Verify

- Visit the shop or a place that links to the product — the link should land on your page.
- View the page source and confirm an `application/ld+json` block describing the product is present.
- Use the add-to-cart button on the page and confirm the product reaches the cart.

## Choosing which content types are allowed

By default you can pick **Pages** and **Posts**. Developers can broaden or narrow this with the `fancy_product_page_post_types` filter — see [hooks and filters](developers/hooks-and-filters.md).

## Notes and current limitations

- The original `/product/...` URL is **301-redirected** to the fancy page, so both visitors and search engines land on the fancy page rather than WooCommerce's default single-product template.
- **Previewing** a product shows the product itself, not its fancy page.
- **Several products can share one page.** Their links and URLs all go to it, but it carries the structured data of only one: the newest published product whose **Write the structured data** box is ticked. Untick the box on the others to choose which.
- A **password-protected** product still links and redirects to its fancy page, which visitors see without the password. Its structured data is left out, because it would include the product's description. Put a password on the page as well if it should be protected.
- The plugin has no settings page; configuration is per-product via the meta box.
- The fancy page must be **published**. If you move it to draft, make it private or bin it, the product goes back to its standard WooCommerce page until you publish it again; your choice in the meta box is kept, and the dropdown shows the page's status beside it.
- Deleting the plugin leaves each product's choice of page in place, so reinstalling restores it. Without the plugin it does nothing.

## Privacy

The plugin stores no personal data. It keeps two settings on each product you configure: the chosen page, and whether to write structured data to it.

Nothing about your customers or products is sent to an external service. The plugin's only outbound requests go to GitHub:

- **Checking for updates:** the latest release from `api.github.com`, and that release's `fancy-product-page.php` from `raw.githubusercontent.com` for its PHP and WordPress requirements. The result is kept for 12 hours, or one hour after a failure. Both requests send a plain `WordPress` user agent, so GitHub sees only the server's IP address
- **Installing an update:** WordPress downloads the zip from `github.com` itself, with its usual user agent, which includes your site's URL

Turn updates off with the `fancy_product_page_updater_enabled` [filter](developers/hooks-and-filters.md#fancy_product_page_updater_enabled).
