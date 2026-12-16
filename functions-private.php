<?php
/**
 * Private helper functions. Internal to the plugin: sites should use the hooks
 * and helpers in docs/developers/hooks-and-filters.md instead.
 *
 * @package Fancy_Product_Page
 * @since 1.0.0
 */

namespace Fancy_Product_Page;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Resolve the fancy page/post ID associated with a product.
 *
 * With no product ID, uses the current product on a singular product request.
 * Returns 0 when WooCommerce is unavailable, the product is invalid, no mapping
 * exists, the mapped post isn't an eligible type, or it isn't published.
 *
 * @since 1.0.0
 *
 * @param int $product_id WooCommerce product ID. Defaults to the current product.
 * @return int The associated page/post ID, or 0 if none.
 */
function get_fancy_product_page_id( int $product_id = 0 ): int {
	$post_id = 0;

	if ( 0 === $product_id && is_singular( POST_TYPE_PRODUCT ) ) {
		$product_id = (int) get_the_ID();
	}

	$fancy_product_page_id = $product_id > 0 ? (int) get_post_meta( $product_id, META_FANCY_PRODUCT_PAGE_ID, true ) : 0;

	if ( ! is_woocommerce_available() ) {
		// WooCommerce is not active.
	} elseif ( $product_id <= 0 ) {
		// No product to look up.
	} elseif ( POST_TYPE_PRODUCT !== get_post_type( $product_id ) ) {
		// Not a product.
	} elseif ( $fancy_product_page_id <= 0 ) {
		// No fancy page mapped.
	} elseif ( '' !== get_fancy_page_problem( $fancy_product_page_id ) ) {
		// The mapped post can't act as a fancy page.
	} else {
		$post_id = $fancy_product_page_id;
	}

	return $post_id;
}

/**
 * Find why a post can't act as a fancy page.
 *
 * @since 1.7.0
 *
 * @param int $page_id Post ID.
 * @return string One of the PAGE_PROBLEM_* constants, or '' when it can.
 */
function get_fancy_page_problem( int $page_id ): string {
	$post_type = $page_id > 0 ? get_post_type( $page_id ) : false;
	$problem   = '';

	if ( false === $post_type ) {
		$problem = PAGE_PROBLEM_MISSING;
	} elseif ( ! in_array( $post_type, get_fancy_page_post_types(), true ) ) {
		$problem = PAGE_PROBLEM_TYPE_NOT_ALLOWED;
	} elseif ( 'publish' !== get_post_status( $page_id ) ) {
		// A draft, private or trashed page would send visitors to a page they can't see.
		$problem = PAGE_PROBLEM_NOT_PUBLISHED;
	} elseif ( POST_TYPE_PRODUCT === $post_type && (int) get_post_meta( $page_id, META_FANCY_PRODUCT_PAGE_ID, true ) > 0 ) {
		// The filter can allow products as fancy pages; one with its own mapping could lead back here in a loop.
		$problem = PAGE_PROBLEM_IS_LINKED;
	} else {
		// The post can act as a fancy page.
	}

	return $problem;
}

/**
 * Store a product's choice of fancy page, or remove it.
 *
 * @since 1.7.0
 *
 * @param int $product_id WooCommerce product ID.
 * @param int $page_id    Page or post ID, or 0 for the standard product page.
 */
function save_fancy_product_page_id( int $product_id, int $page_id ): void {
	if ( $page_id > 0 ) {
		update_post_meta( $product_id, META_FANCY_PRODUCT_PAGE_ID, $page_id );
	} else {
		delete_post_meta( $product_id, META_FANCY_PRODUCT_PAGE_ID );
	}
}

/**
 * Store whether a product's structured data is written to its fancy page.
 *
 * @since 1.7.0
 *
 * @param int  $product_id WooCommerce product ID.
 * @param bool $is_written Whether to write it.
 */
function save_fancy_page_product_schema_choice( int $product_id, bool $is_written ): void {
	if ( $is_written ) {
		delete_post_meta( $product_id, META_SUPPRESS_FANCY_PAGE_PRODUCT_SCHEMA );
	} else {
		update_post_meta( $product_id, META_SUPPRESS_FANCY_PAGE_PRODUCT_SCHEMA, 'yes' );
	}
}

/**
 * Check whether product structured data should be kept off this product's fancy page.
 *
 * @since 1.3.0
 *
 * @param int $product_id WooCommerce product ID.
 * @return bool True when the schema should be suppressed.
 */
function is_fancy_page_product_schema_suppressed( int $product_id ): bool {
	$is_suppressed = false;

	if ( $product_id > 0 ) {
		$is_suppressed = ! empty( get_post_meta( $product_id, META_SUPPRESS_FANCY_PAGE_PRODUCT_SCHEMA, true ) );
	}

	return $is_suppressed;
}

/**
 * Check whether the current visitor can buy a product, and so may see its price and button.
 *
 * @since 1.6.0
 *
 * @param \WC_Product $product Product or variation.
 * @return bool True when WooCommerce would sell it to this visitor.
 */
function is_product_purchasable( \WC_Product $product ): bool {
	$is_parent_viewable = true;

	// Before WooCommerce 11.1, a variation's is_purchasable() ignores its parent's status.
	if ( $product->is_type( 'variation' ) ) {
		$parent_id          = $product->get_parent_id();
		$is_parent_viewable = 'publish' === get_post_status( $parent_id ) || current_user_can( 'edit_post', $parent_id );
	}

	return $is_parent_viewable && $product->is_purchasable();
}

/**
 * Get the post types eligible to act as a fancy product page.
 *
 * Passed through the fancy_product_page_post_types filter once per request.
 * Non-string entries are dropped; an empty or non-array result falls back to the defaults.
 *
 * @since 1.0.0
 *
 * @return string[] Post type slugs.
 */
function get_fancy_page_post_types(): array {
	static $post_types = null;

	if ( null === $post_types ) {
		/**
		 * Filter the post types that can be chosen as a product's fancy page.
		 *
		 * @since 1.0.0
		 *
		 * @param string[] $post_types Post type slugs. Default array( 'page', 'post' ).
		 */
		$filtered = apply_filters( 'fancy_product_page_post_types', DEFAULT_FANCY_PAGE_POST_TYPES );

		// 1.x cast the result to an array, so a single post type name as a string still works.
		$post_types = is_string( $filtered ) ? array( $filtered ) : $filtered;
		$post_types = is_array( $post_types ) ? array_values( array_filter( $post_types, 'is_string' ) ) : array();

		if ( empty( $post_types ) ) {
			log_error( 'fancy_product_page_post_types returned no post type names; using page and post.' );
			$post_types = DEFAULT_FANCY_PAGE_POST_TYPES;
		}
	}

	return $post_types;
}

/**
 * Check the nonce submitted with the product meta box.
 *
 * A function, not a method, so the NonceVerification sniff recognises it (phpcs.xml).
 *
 * @since 1.6.0
 *
 * @return bool True when the meta box was submitted with a valid nonce.
 */
function verify_meta_box_nonce(): bool {
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised on the same line.
	$nonce = isset( $_POST[ NONCE_META_BOX_FIELD ] ) && is_string( $_POST[ NONCE_META_BOX_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ NONCE_META_BOX_FIELD ] ) ) : '';

	return '' !== $nonce && false !== wp_verify_nonce( $nonce, NONCE_META_BOX_ACTION );
}

/**
 * Log a genuine failure. Always logs, whatever WP_DEBUG says.
 *
 * @since 1.5.0
 *
 * @param string $message Message to log.
 */
function log_error( string $message ): void {
	error_log( PLUGIN_NAME . ': ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Errors must reach the server log without WP_DEBUG.
}
