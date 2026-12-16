# Architecture

How the plugin is wired together. For the hooks it consumes and provides, see [hooks and filters](hooks-and-filters.md).

## Bootstrap

`fancy-product-page.php` is the only entry point. It:

1. Defines `FANCY_PRODUCT_PAGE_VERSION`, `FANCY_PRODUCT_PAGE_FILE`, `FANCY_PRODUCT_PAGE_PATH`, `FANCY_PRODUCT_PAGE_URL` and `FANCY_PRODUCT_PAGE_BASENAME`.
2. Defines the 1.x names as deprecated aliases (see below).
3. `require_once`s, in order: `constants.php`, `functions-private.php`, `functions.php`, `includes/form-helpers.php`, the classes, then `includes/shortcode-add-to-cart-button.php`.
4. On admin, cron and WP-CLI requests only, loads `includes/class-github-updater.php` and creates the `Github_Updater`.
5. Calls `Fancy_Product_Page\Plugin::instance()->run()`. The instance is also kept in the global `$pp_fpp_plugin`, for code that reads it.

There is no autoloader and no build step. Assets are plain CSS.

### Deprecated constants

1.5.0 renamed the global constants to match the plugin's hook prefix. The old names still work and are removed in 2.0.0:

- `PP_FPP_VERSION`, `PP_FPP_FILE`, `PP_FPP_BASENAME`, `PP_FPP_URL`: use the `FANCY_PRODUCT_PAGE_` versions
- `PP_FPP_DIR`: use `FANCY_PRODUCT_PAGE_PATH`
- `PP_FPP_NAME`, `PP_FPP_ADMIN_TEMPLATES_DIR`, `PP_FPP_ASSETS_DIR`, `PP_FPP_ASSETS_URL`, `PP_FPP_PUBLIC_TEMPLATES_DIR`: no replacement. Build paths from `FANCY_PRODUCT_PAGE_PATH` and `FANCY_PRODUCT_PAGE_URL`

## Where hooks are registered

All in `includes/class-plugin.php`:

- `Plugin::run()`, when the plugin loads: the text domain, the WooCommerce compatibility declaration, the shortcode, and `boot()` on `plugins_loaded`
- `Plugin::boot()`: everything else. If WooCommerce isn't active it registers only an admin notice

The shortcode is registered even without WooCommerce, when it outputs nothing; an unregistered tag would show as text on the page.

`Plugin` creates the other objects on first use: `get_product_meta_box()`, `get_admin_hooks()` and `get_abilities()`. They hold callbacks and register nothing themselves.

The one exception is `Github_Updater`, which registers the plugin-update hooks in its constructor, because the same file is shared between plugins.

## Files

```
fancy-product-page.php            header, constants, requires, updater, run
constants.php                     plugin name, meta keys, field and nonce names, style handle,
                                  shortcode tag, updater repo
functions.php                     global, theme-facing: has_fancy_product_page()
functions-private.php             get_fancy_product_page_id(), get_fancy_page_problem(), get_fancy_page_post_types(),
                                  save_fancy_product_page_id(), save_fancy_page_product_schema_choice(),
                                  is_fancy_page_product_schema_suppressed(), is_product_purchasable(),
                                  verify_meta_box_nonce(), log_error()
includes/class-plugin.php         Plugin: hooks, permalinks, redirect, structured data, SKU add-to-cart
includes/class-product-meta-box.php  Product_Meta_Box: render, save, save checks
includes/class-admin-hooks.php    Admin_Hooks: the meta box stylesheet
includes/class-abilities.php      Abilities: the four abilities for AI agents
includes/form-helpers.php         is_woocommerce_available(), get_select_list_html(), get_checkbox_html()
includes/shortcode-add-to-cart-button.php  [add_to_cart_btn]
includes/class-github-updater.php Github_Updater, copied from Quick 2FA
views/product-meta-box.php        the meta box markup
assets/css/product-meta-box.css   the meta box styles
uninstall.php                     deletes the updater cache
```

## GitHub updater

`Github_Updater` is a verbatim copy of the portable updater maintained in the Quick 2FA plugin; only its `namespace` and `@package` lines differ. Fix it there first, then copy it across; never edit it here alone.

It reads the latest GitHub release, and the released plugin header for its PHP and WordPress requirements. It offers the release through the WordPress update transient when it is newer than the version in the plugin header, fills the "View details" modal, and refuses a background auto-update the site is too old for. A successful lookup is cached for 12 hours (`fancy_product_page_github_release`); a failed one backs off for an hour (`fancy_product_page_github_failed`). To force a fresh check:

```bash
wp eval 'Fancy_Product_Page\Github_Updater::delete_cache( "fancy-product-page" ); wp_clean_plugins_cache(); wp_update_plugins();'
```

Each release must attach `fancy-product-page.zip`. `.github/workflows/release.yml` builds it when a `v*.*.*` tag is pushed, and refuses to build unless the tag is numeric (`vX.Y.Z`) and the plugin header `Version:` and `FANCY_PRODUCT_PAGE_VERSION` both match the tag.

## Data model

Two post-meta keys are stored on a `product` post.

`META_FANCY_PRODUCT_PAGE_ID` (`_fancy_product_page`) — the ID of the Page/Post to use as that product's front-end. Resolve it only through `get_fancy_product_page_id()`; do not read the meta key directly.

`META_SUPPRESS_FANCY_PAGE_PRODUCT_SCHEMA` (`_suppress_fancy_page_product_schema`) — set only when an administrator has opted *out* of writing product structured data to the fancy page. The logic is deliberately inverted: an absent or empty value means "write the schema", so products saved before this option existed keep emitting it, and the admin checkbox ("Write the structured data to the fancy product page?") reads as ticked by default. Read it through `is_fancy_page_product_schema_suppressed()`.

## Request flows

**Admin — choosing a page:** `Product_Meta_Box` renders a meta box on the `product` editor. `views/product-meta-box.php` renders a `<select>` (via `get_select_list_html()`, with the `wc-enhanced-select` class, which WooCommerce's product editor script turns into a SelectWoo) listing the published pages/posts of the eligible types (plus the current choice, whatever its status, so that saving the product doesn't clear it), and the structured-data checkbox. On save, `verify_meta_box_nonce()` checks the nonce, and `Product_Meta_Box` checks the post type, the user's `edit_post` capability, and that it isn't an autosave or revision; the chosen ID is then written to the meta key, or the meta is deleted when "Standard WooCommerce product page" (0) is selected.

**AI agents:** on WordPress 6.9 and later, `Abilities` registers four [abilities](abilities.md). They store links through the same functions as the meta box, and judge them with `get_fancy_page_problem()`, which the front end also uses. Unlike the meta box, they refuse a page that couldn't work.

**Front end — links:** the `post_type_link` filter rewrites every product permalink to its fancy page, so the whole site links to the page. Only a published fancy page counts: if the page is moved to draft, made private or trashed, the product's links and its own URL go back to the standard product page.

**Front end — the product's own URL:** on `template_redirect`, a request for a product that has a fancy page is 301-redirected (`REDIRECT_HTTP_CODE`) to that page, unless it is a preview or a `wp_redirect` filter cancels it. This catches direct hits and crawls that the permalink filter cannot.

**Front end — the fancy page itself:** on `wp`, if the current request is singular and its post type is one of `get_fancy_page_post_types()`, the plugin finds the newest published product mapped to it that hasn't opted out and isn't password-protected, and calls `WC()->structured_data->generate_product_data()`; the `woocommerce_structured_data_type_for_page` filter then adds `product` to the page's structured-data types so the JSON-LD is emitted. Both halves are skipped when no product qualifies.

**Front end — cart:** on `wp_loaded` (priority 19, before WooCommerce's handler at 20), a non-numeric `add-to-cart` request value is resolved from SKU to product ID.

## Conventions

The plugin follows Headwall's shared WordPress plugin conventions. What is specific to this plugin is in [CLAUDE.md](../../CLAUDE.md).

- Register hooks in `Plugin::run()` or `Plugin::boot()`; implement callbacks in the relevant class
- Keep magic strings in `constants.php`
- Theme-facing helpers go in the global namespace (`functions.php`); internals stay namespaced
