# Hooks and filters

WordPress / WooCommerce hooks this plugin consumes, and the filters it provides for customisation. Callbacks are registered in `Plugin::run()` and `Plugin::boot()` (`includes/class-plugin.php`), the updater's in its constructor; see [architecture](architecture.md#where-hooks-are-registered).

The filters, the `has_fancy_product_page()` helper, the `[add_to_cart_btn]` shortcode, the `?add-to-cart=<SKU>` URL form and the [abilities](abilities.md) are public contracts: renaming or removing any of them breaks sites that use them.

## Hooks consumed

| Hook | Type | Callback | Purpose |
| --- | --- | --- | --- |
| `init` | action | `Plugin::load_textdomain()` | Load translations from the bundled `languages/` directory. |
| `before_woocommerce_init` | action | `Plugin::declare_woocommerce_compatibility()` | Declare HPOS and Checkout block compatibility. |
| `plugins_loaded` | action | `Plugin::boot()` | If WooCommerce is active, register the hooks from `post_type_link` to `wp_abilities_api_init` below; otherwise only the notice. |
| `admin_notices` | action | `Plugin::render_woocommerce_missing_notice()` | Say that WooCommerce is missing. Registered only when it is. |
| `post_type_link` | filter | `Plugin::override_product_permalink()` | Rewrite a product's permalink to its fancy page. |
| `template_redirect` | action | `Plugin::maybe_redirect_to_fancy_page()` | 301-redirect the product's own URL to its fancy page, except for a preview. |
| `wp` | action | `Plugin::late_init()` | On a fancy page (any post type in `get_fancy_page_post_types()`), generate WooCommerce's structured data for the newest published product mapped to it that hasn't opted out and has no password. |
| `woocommerce_structured_data_type_for_page` | filter | `Plugin::structured_data_types_for_page()` | Add `product` to the page's structured-data types so the JSON-LD is output. |
| `wp_loaded` (priority 19) | action | `Plugin::add_to_cart_action()` | Convert a non-numeric `add-to-cart` value (SKU) to a product ID. Registered only when `CONVERT_ADD_TO_CART_SKU_TO_ID` is `true`. |
| `add_meta_boxes_product` | action | `Product_Meta_Box::register_meta_box()` | Register the "Fancy Product Page" meta box. |
| `save_post_product` | action | `Product_Meta_Box::save()` | Save (or delete) the chosen page ID and the structured-data opt-out. |
| `admin_enqueue_scripts` | action | `Admin_Hooks::admin_enqueue_scripts()` | Enqueue `assets/css/product-meta-box.css` on the product add, edit and list screens. |
| `wp_abilities_api_categories_init` | action | `Abilities::register_category()` | Register the ability category. WordPress 6.9+. |
| `wp_abilities_api_init` | action | `Abilities::register_abilities()` | Register the [abilities](abilities.md). WordPress 6.9+. |
| `add_shortcode( 'add_to_cart_btn' )` | shortcode | `do_shortcode_add_to_cart_btn()` | The add-to-cart button, registered with or without WooCommerce (see [the shortcode reference](../shortcode.md)). |

`Github_Updater` is loaded on admin, cron and WP-CLI requests only:

| Hook | Type | Callback | Purpose |
| --- | --- | --- | --- |
| `pre_set_site_transient_update_plugins` | filter | `check_for_update()` | Offer a newer GitHub release as a plugin update. |
| `site_transient_update_plugins` | filter | `withdraw_offer_when_disabled()` | Hide a stored offer while updates are switched off. |
| `auto_update_plugin` | filter | `block_incompatible_auto_update()` | Refuse an auto-update that needs a newer WordPress or PHP. |
| `plugins_api` | filter | `plugin_info()` | Fill the "View details" modal. |
| `upgrader_post_install` | filter | `note_files_replaced()` | Note that this request replaced the plugin's files. |
| `upgrader_process_complete` | action | `clear_cache()` | Clear the cached release data after this plugin updates. |

## Filters provided

### `fancy_product_page_post_types`

Controls which post types may be used as a fancy product page (i.e. what appears in the meta box dropdown and what counts as a valid fancy page).

- **Default:** `[ 'page', 'post' ]`
- **Parameter:** `array $post_types`
- **Return:** `array` of post type names. If it holds none, pages and posts are used and an error is logged

The filter runs once per request. If you add `product`, a product can use another product's page, but not one that has a fancy page of its own: that mapping is ignored, because it could loop.

```php
// Allow a custom 'landing' post type to be used as a fancy product page.
add_filter( 'fancy_product_page_post_types', function ( $post_types ) {
    $post_types[] = 'landing';
    return $post_types;
} );
```

### `fancy_product_page_abilities_capability`

The capability a user needs to run the [abilities](abilities.md). They must also be able to edit the product concerned. Return `do_not_allow` to switch the abilities off.

- **Default:** `'edit_products'`
- **Parameter:** `string $capability`
- **Return:** `string`. Anything else falls back to the default

```php
add_filter( 'fancy_product_page_abilities_capability', fn() => 'manage_options' );
```

### `fancy_product_page_updater_enabled`

Controls whether the plugin checks its GitHub releases for updates. Return `false` to switch updates off for this plugin only, which is useful on staging or to pin a site to its current version. An update already on offer is hidden too.

- **Default:** `true`
- **Parameter:** `bool $enabled`
- **Return:** `bool`

```php
add_filter( 'fancy_product_page_updater_enabled', '__return_false' );
```

## Theme-facing helper

`has_fancy_product_page( int $product_id ): bool` (global namespace, `functions.php`) — returns `true` if the given product has a fancy page in use, which means a published one. Useful in theme templates.

```php
if ( has_fancy_product_page( get_the_ID() ) ) {
    // ...
}
```
