<?php
/**
 * Plugin Constants
 *
 * @package Fancy_Product_Page
 * @since 1.0.0
 */

namespace Fancy_Product_Page;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Plugin name, shown untranslated in admin text and log messages.
 *
 * @since 1.6.0
 */
const PLUGIN_NAME = 'Fancy Product Page';

/**
 * WooCommerce product post type.
 *
 * @since 1.0.0
 */
const POST_TYPE_PRODUCT = 'product';

/**
 * Post types that can act as a fancy page unless the fancy_product_page_post_types filter changes them.
 *
 * @since 1.5.0
 */
const DEFAULT_FANCY_PAGE_POST_TYPES = array( 'page', 'post' );

/**
 * Product post-meta keys. Both predate the plugin-prefix rule and are stored
 * data, so they keep their names.
 *
 * META_SUPPRESS_FANCY_PAGE_PRODUCT_SCHEMA is set only when an administrator
 * opts out of writing product schema to the fancy page: absent means "write it",
 * so products saved before 1.3.0 keep their behaviour.
 *
 * @since 1.0.0
 */
const META_FANCY_PRODUCT_PAGE_ID              = '_fancy_product_page';
const META_SUPPRESS_FANCY_PAGE_PRODUCT_SCHEMA = '_suppress_fancy_page_product_schema';

/**
 * Meta box: the positively worded checkbox backing
 * META_SUPPRESS_FANCY_PAGE_PRODUCT_SCHEMA, and the nonce.
 *
 * META_BOX_ID is the 1.x class name, kept because WordPress stores each user's
 * meta box order and collapsed state under it.
 *
 * @since 1.3.0
 */
const FIELD_WRITE_FANCY_PAGE_PRODUCT_SCHEMA = 'fancy_product_page_write_product_schema';
const META_BOX_ID                           = 'Fancy_Product_Page\Product_Meta_Box';
const NONCE_META_BOX_ACTION                 = 'fancy_product_page_save_meta_box';
const NONCE_META_BOX_FIELD                  = 'fancy_product_page_meta_box_nonce';

/**
 * Admin stylesheet handle. A public contract: other code may list it as a dependency.
 *
 * @since 1.0.0
 */
const STYLE_HANDLE_ADMIN = 'fancy-product-page-admin';

/**
 * Add-to-cart button shortcode tag. A public contract: it is stored in page content.
 *
 * @since 1.6.0
 */
const SHORTCODE_ADD_TO_CART_BUTTON = 'add_to_cart_btn';

/**
 * Whether to convert a non-numeric `add-to-cart` request value (a SKU) to a
 * product ID before WooCommerce processes it.
 *
 * @since 1.0.0
 */
const CONVERT_ADD_TO_CART_SKU_TO_ID = true;

/**
 * Status used by the redirect from the product's own URL to its fancy page.
 *
 * @since 1.0.0
 */
const REDIRECT_HTTP_CODE = 301;

/**
 * Abilities API: category, ability names, capability and bounds.
 *
 * Names and input and output fields are public contracts; see docs/developers/abilities.md.
 *
 * @since 1.7.0
 */
const ABILITY_CATEGORY             = 'fancy-product-page';
const ABILITY_GET_CONFIGURATION    = 'fancy-product-page/get-configuration';
const ABILITY_LIST_LINKS           = 'fancy-product-page/list-links';
const ABILITY_LINK_PRODUCT         = 'fancy-product-page/link-product';
const ABILITY_UNLINK_PRODUCT       = 'fancy-product-page/unlink-product';
const ABILITIES_DEFAULT_CAPABILITY = 'edit_products';
const ABILITIES_LIST_LIMIT_DEFAULT = 50;
const ABILITIES_LIST_LIMIT_MAX     = 200;
const ABILITIES_LIST_SCAN_MAX      = 1000;

/**
 * Why a page can't act as a fancy page, as get_fancy_page_problem() and the abilities name it.
 *
 * @since 1.7.0
 */
const PAGE_PROBLEM_MISSING          = 'page_missing';
const PAGE_PROBLEM_TYPE_NOT_ALLOWED = 'page_type_not_allowed';
const PAGE_PROBLEM_NOT_PUBLISHED    = 'page_not_published';
const PAGE_PROBLEM_IS_LINKED        = 'page_is_linked_product';

/**
 * Things worth knowing about a link that works, as the abilities name them.
 *
 * @since 1.7.0
 */
const LINK_WARNING_PAGE_SHARED       = 'page_shared';
const LINK_WARNING_PRODUCT_PROTECTED = 'product_password_protected';

/**
 * GitHub updater: the repository checked for releases, and the filter passed to
 * Github_Updater. Other hooks are named literally at each call, so phpcs can
 * check their prefix.
 *
 * @since 1.2.0
 */
const UPDATER_GITHUB_REPO    = 'headwalluk/fancy-product-page';
const FILTER_UPDATER_ENABLED = 'fancy_product_page_updater_enabled';
