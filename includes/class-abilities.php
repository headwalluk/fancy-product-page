<?php
/**
 * Abilities API
 *
 * Abilities that let an authorised agent see which products have a fancy page,
 * and link or unlink them, over REST or MCP.
 *
 * @package Fancy_Product_Page
 * @since 1.7.0
 */

namespace Fancy_Product_Page;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Registers and runs the plugin's abilities. See docs/developers/abilities.md.
 *
 * @since 1.7.0
 */
class Abilities {

	/**
	 * Register the ability category.
	 *
	 * @since 1.7.0
	 */
	public function register_category(): void {
		wp_register_ability_category(
			ABILITY_CATEGORY,
			array(
				'label'       => PLUGIN_NAME,
				'description' => __( 'Use an ordinary page or post as a WooCommerce product\'s front end.', 'fancy-product-page' ),
			)
		);
	}

	/**
	 * Register every ability.
	 *
	 * @since 1.7.0
	 */
	public function register_abilities(): void {
		$product_id_schema = array(
			'type'        => 'integer',
			'minimum'     => 1,
			'description' => __( 'The WooCommerce product ID. For a variable product, the parent product.', 'fancy-product-page' ),
		);
		$dry_run_schema    = array(
			'type'        => 'boolean',
			'default'     => false,
			'description' => __( 'Check the change and return the result without saving it.', 'fancy-product-page' ),
		);

		$this->register(
			ABILITY_GET_CONFIGURATION,
			__( 'Get the fancy product page configuration', 'fancy-product-page' ),
			__( 'Returns which post types can be used as a product\'s page, and the add-to-cart shortcode and link parameter to use on it. The post types are set in code, with a filter, and can\'t be changed here.', 'fancy-product-page' ),
			null,
			$this->get_configuration_schema(),
			'get_configuration',
			$this->get_meta( true, false, true )
		);

		$this->register(
			ABILITY_LIST_LINKS,
			__( 'List products with a fancy page', 'fancy-product-page' ),
			__( 'Lists the products linked to a page or post, whether each link is working, and why not. Only products the current user can edit are listed. A product with no link is not listed.', 'fancy-product-page' ),
			array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'    => $product_id_schema,
					'page_id'       => array(
						'type'        => 'integer',
						'minimum'     => 1,
						'description' => __( 'Only products linked to this page or post.', 'fancy-product-page' ),
					),
					'inactive_only' => array(
						'type'        => 'boolean',
						'default'     => false,
						'description' => __( 'Only links that are not working.', 'fancy-product-page' ),
					),
					'limit'         => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => ABILITIES_LIST_LIMIT_MAX,
						'default' => ABILITIES_LIST_LIMIT_DEFAULT,
					),
					'offset'        => array(
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					),
				),
				'additionalProperties' => false,
				'default'              => array(),
			),
			array(
				'type'       => 'object',
				'properties' => array(
					'total'  => array(
						'type'        => 'integer',
						'description' => __( 'How many links matched, before limit and offset.', 'fancy-product-page' ),
					),
					'offset' => array( 'type' => 'integer' ),
					'links'  => array(
						'type'  => 'array',
						'items' => $this->get_link_schema(),
					),
				),
			),
			'list_links',
			$this->get_meta( true, false, true )
		);

		$this->register(
			ABILITY_LINK_PRODUCT,
			__( 'Link a product to a fancy page', 'fancy-product-page' ),
			__( 'Makes a published page or post the front end of a product, replacing any existing link. It takes effect on the live site at once: links to the product go to the page, and the product\'s own URL redirects there permanently (301), which browsers may remember after the link is removed. Try it with dry_run first. Publish the page first; a draft is refused.', 'fancy-product-page' ),
			array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'             => $product_id_schema,
					'page_id'                => array(
						'type'        => 'integer',
						'minimum'     => 1,
						'description' => __( 'The published page or post to use. Its post type must be one of those from fancy-product-page/get-configuration.', 'fancy-product-page' ),
					),
					'writes_structured_data' => array(
						'type'        => 'boolean',
						'description' => sprintf(
							/* translators: 1: the value false, 2: the value true */
							__( 'Whether to write the product\'s schema.org data to the page. Use %1$s only when something else on the page, such as an SEO plugin, already writes it. If this field is omitted, the product keeps its current setting. The setting for a new product is %2$s.', 'fancy-product-page' ),
							'false',
							'true'
						),
					),
					'dry_run'                => $dry_run_schema,
				),
				'required'             => array( 'product_id', 'page_id' ),
				'additionalProperties' => false,
			),
			$this->get_write_result_schema(),
			'link_product',
			$this->get_meta( false, false, true )
		);

		$this->register(
			ABILITY_UNLINK_PRODUCT,
			__( 'Unlink a product from its fancy page', 'fancy-product-page' ),
			__( 'Returns a product to its standard WooCommerce page, at once, on the live site. The page itself is not changed or deleted. The product\'s structured data choice is kept for the next time it is linked.', 'fancy-product-page' ),
			array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id' => $product_id_schema,
					'dry_run'    => $dry_run_schema,
				),
				'required'             => array( 'product_id' ),
				'additionalProperties' => false,
			),
			$this->get_write_result_schema(),
			'unlink_product',
			$this->get_meta( false, true, true )
		);
	}

	/**
	 * Allow a caller with the required capability who, when the input names a product, can edit it.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $input The ability input.
	 * @return bool|\WP_Error True if allowed, or why not.
	 */
	public function check_permission( mixed $input = null ): bool|\WP_Error {
		/**
		 * Filter the capability a user needs to run the plugin's abilities.
		 *
		 * @since 1.7.0
		 *
		 * @param string $capability Default 'edit_products'.
		 */
		$capability = apply_filters( 'fancy_product_page_abilities_capability', ABILITIES_DEFAULT_CAPABILITY );
		$capability = is_string( $capability ) && '' !== $capability ? $capability : ABILITIES_DEFAULT_CAPABILITY;
		$product_id = $this->get_input_id( $input, 'product_id' );

		if ( ! current_user_can( $capability ) ) {
			$result = new \WP_Error(
				'fancy_product_page_ability_forbidden',
				/* translators: %s is the plugin name */
				sprintf( __( 'You are not allowed to use %s.', 'fancy-product-page' ), PLUGIN_NAME ),
				array( 'status' => rest_authorization_required_code() )
			);
		} elseif ( $product_id > 0 && get_post( $product_id ) instanceof \WP_Post && ! current_user_can( 'edit_post', $product_id ) ) {
			$result = new \WP_Error(
				'fancy_product_page_ability_forbidden',
				__( 'You are not allowed to edit this product.', 'fancy-product-page' ),
				array( 'status' => rest_authorization_required_code() )
			);
		} else {
			$result = true;
		}

		return $result;
	}

	/**
	 * Run fancy-product-page/get-configuration.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $input Ability input; unused.
	 * @return array<string,mixed>
	 */
	public function get_configuration( mixed $input = null ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Required by the execute_callback signature.
		return array(
			'plugin_version'          => FANCY_PRODUCT_PAGE_VERSION,
			'post_types'              => get_fancy_page_post_types(),
			'shortcode_tag'           => SHORTCODE_ADD_TO_CART_BUTTON,
			'accepts_add_to_cart_sku' => CONVERT_ADD_TO_CART_SKU_TO_ID,
		);
	}

	/**
	 * Run fancy-product-page/list-links.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $input Validated filters, limit and offset.
	 * @return array<string,mixed>|\WP_Error The matching links, or an error if there are too many to check.
	 */
	public function list_links( mixed $input = null ): array|\WP_Error {
		$product_id       = $this->get_input_id( $input, 'product_id' );
		$page_id          = $this->get_input_id( $input, 'page_id' );
		$input            = is_array( $input ) ? $input : array();
		$is_inactive_only = (bool) filter_var( $input['inactive_only'] ?? false, FILTER_VALIDATE_BOOLEAN );
		$limit            = min( ABILITIES_LIST_LIMIT_MAX, max( 1, (int) ( $input['limit'] ?? ABILITIES_LIST_LIMIT_DEFAULT ) ) );
		$offset           = max( 0, (int) ( $input['offset'] ?? 0 ) );
		$product_ids      = $this->get_linked_product_ids( $page_id, $product_id );

		if ( count( $product_ids ) > ABILITIES_LIST_SCAN_MAX ) {
			$result = new \WP_Error(
				'fancy_product_page_too_many_links',
				sprintf(
					/* translators: %d is the maximum number of links one query may cover */
					__( 'More than %d products are linked. Narrow the query with product_id or page_id.', 'fancy-product-page' ),
					ABILITIES_LIST_SCAN_MAX
				),
				array( 'status' => 400 )
			);
		} else {
			$links = array();

			foreach ( $product_ids as $linked_product_id ) {
				$linked_page_id = (int) get_post_meta( $linked_product_id, META_FANCY_PRODUCT_PAGE_ID, true );
				$is_active      = '' === get_fancy_page_problem( $linked_page_id );

				if ( ( ! $is_inactive_only || ! $is_active ) && current_user_can( 'edit_post', $linked_product_id ) ) {
					$links[] = array( $linked_product_id, $linked_page_id );
				}
			}

			$records = array();
			foreach ( array_slice( $links, $offset, $limit ) as list( $linked_product_id, $linked_page_id ) ) {
				$records[] = $this->build_link_record( $linked_product_id, $linked_page_id, ! is_fancy_page_product_schema_suppressed( $linked_product_id ) );
			}

			$result = array(
				'total'  => count( $links ),
				'offset' => $offset,
				'links'  => $records,
			);
		}

		return $result;
	}

	/**
	 * Run fancy-product-page/link-product.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $input Validated input: product_id, page_id, and optional writes_structured_data and dry_run.
	 * @return array<string,mixed>|\WP_Error The write result, or why the product can't be linked.
	 */
	public function link_product( mixed $input = null ): array|\WP_Error {
		$product_id = $this->get_input_id( $input, 'product_id' );
		$page_id    = $this->get_input_id( $input, 'page_id' );
		$error      = $this->get_product_error( $product_id ) ?? $this->get_page_error( $product_id, $page_id );

		if ( $error instanceof \WP_Error ) {
			$result = $error;
		} else {
			$is_written = is_array( $input ) && isset( $input['writes_structured_data'] )
				? (bool) filter_var( $input['writes_structured_data'], FILTER_VALIDATE_BOOLEAN )
				: ! is_fancy_page_product_schema_suppressed( $product_id );

			$result = $this->save_and_report( $product_id, $page_id, $is_written, $this->is_dry_run( $input ) );
		}

		return $result;
	}

	/**
	 * Run fancy-product-page/unlink-product.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $input Validated input: product_id and optional dry_run.
	 * @return array<string,mixed>|\WP_Error The write result, or an error if there is no such product.
	 */
	public function unlink_product( mixed $input = null ): array|\WP_Error {
		$product_id = $this->get_input_id( $input, 'product_id' );
		$error      = $this->get_product_error( $product_id );

		return $error instanceof \WP_Error
			? $error
			: $this->save_and_report( $product_id, 0, ! is_fancy_page_product_schema_suppressed( $product_id ), $this->is_dry_run( $input ) );
	}

	/**
	 * Save a product's link, unless a dry run or unchanged, and report the outcome.
	 *
	 * @since 1.7.0
	 *
	 * @param int  $product_id Product ID.
	 * @param int  $page_id    Page ID, or 0 to unlink.
	 * @param bool $is_written Whether the product's structured data is written to the page.
	 * @param bool $is_dry_run Whether to skip saving.
	 * @return array<string,mixed>|\WP_Error The result, or an error if it wasn't stored.
	 */
	private function save_and_report( int $product_id, int $page_id, bool $is_written, bool $is_dry_run ): array|\WP_Error {
		$previous_page_id    = (int) get_post_meta( $product_id, META_FANCY_PRODUCT_PAGE_ID, true );
		$previous_is_written = ! is_fancy_page_product_schema_suppressed( $product_id );
		$is_changed          = $page_id !== $previous_page_id || $is_written !== $previous_is_written;
		$is_stored           = true;

		if ( $is_changed && ! $is_dry_run ) {
			save_fancy_product_page_id( $product_id, $page_id );
			save_fancy_page_product_schema_choice( $product_id, $is_written );

			// Meta changes alone don't tell page caches that these pages are out of date.
			foreach ( array_unique( array_filter( array( $product_id, $previous_page_id, $page_id ) ) ) as $changed_post_id ) {
				clean_post_cache( $changed_post_id );
			}

			$is_stored = (int) get_post_meta( $product_id, META_FANCY_PRODUCT_PAGE_ID, true ) === $page_id && ! is_fancy_page_product_schema_suppressed( $product_id ) === $is_written;
		}

		if ( ! $is_stored ) {
			log_error( sprintf( 'Abilities: saving the link from product %d to page %d failed.', $product_id, $page_id ) );
			$result = new \WP_Error( 'fancy_product_page_save_failed', __( 'The link could not be saved.', 'fancy-product-page' ), array( 'status' => 500 ) );
		} else {
			$result = array(
				'is_dry_run' => $is_dry_run,
				'is_changed' => $is_changed,
				'link'       => $this->build_link_record( $product_id, $page_id, $is_written ),
				'previous'   => array(
					'page_id'                => $previous_page_id > 0 ? $previous_page_id : null,
					'writes_structured_data' => $previous_is_written,
				),
			);
		}

		return $result;
	}

	/**
	 * Find why a product ID can't be linked or unlinked.
	 *
	 * @since 1.7.0
	 *
	 * @param int $product_id Product ID.
	 * @return ?\WP_Error The error, or null when the product can be changed.
	 */
	private function get_product_error( int $product_id ): ?\WP_Error {
		$error = null;

		if ( $product_id <= 0 || POST_TYPE_PRODUCT !== get_post_type( $product_id ) ) {
			$error = new \WP_Error( 'fancy_product_page_product_not_found', __( 'There is no product with this ID. For a variation, use its parent product.', 'fancy-product-page' ), array( 'status' => 404 ) );
		} elseif ( 'trash' === get_post_status( $product_id ) ) {
			$error = new \WP_Error( 'fancy_product_page_product_trashed', __( 'This product is in the bin. Restore it first.', 'fancy-product-page' ), array( 'status' => 400 ) );
		} else {
			// The product can be changed.
		}

		return $error;
	}

	/**
	 * Find why a page can't be linked to a product.
	 *
	 * @since 1.7.0
	 *
	 * @param int $product_id Product ID.
	 * @param int $page_id    Page ID.
	 * @return ?\WP_Error The error, or null when the page can be used.
	 */
	private function get_page_error( int $product_id, int $page_id ): ?\WP_Error {
		// A product linked to itself isn't a linked product until it is saved.
		$problem = $product_id === $page_id ? PAGE_PROBLEM_IS_LINKED : get_fancy_page_problem( $page_id );
		$status  = PAGE_PROBLEM_MISSING === $problem ? 404 : 400;

		$messages = array(
			PAGE_PROBLEM_MISSING          => __( 'There is no page or post with this ID.', 'fancy-product-page' ),
			PAGE_PROBLEM_TYPE_NOT_ALLOWED => sprintf(
				/* translators: %s is a comma-separated list of post type names, such as page, post */
				__( 'This content can\'t be used as a fancy page. The allowed post types are: %s.', 'fancy-product-page' ),
				implode( ', ', get_fancy_page_post_types() )
			),
			PAGE_PROBLEM_NOT_PUBLISHED    => __( 'This page isn\'t published, so visitors couldn\'t see it. Publish it first.', 'fancy-product-page' ),
			PAGE_PROBLEM_IS_LINKED        => __( 'Choose a different page. This one is the product itself, or another product that already has its own fancy page.', 'fancy-product-page' ),
		);

		return '' === $problem ? null : new \WP_Error( 'fancy_product_page_' . $problem, $messages[ $problem ], array( 'status' => $status ) );
	}

	/**
	 * Find the linked products, whatever state the product or its page is in.
	 *
	 * @since 1.7.0
	 *
	 * @param int $page_id    Only products linked to this page, or 0 for any.
	 * @param int $product_id Only this product, or 0 for any.
	 * @return int[] Product IDs, lowest first; at most one more than ABILITIES_LIST_SCAN_MAX.
	 */
	private function get_linked_product_ids( int $page_id = 0, int $product_id = 0 ): array {
		$meta_clause = array(
			'key'     => META_FANCY_PRODUCT_PAGE_ID,
			'value'   => $page_id,
			'compare' => $page_id > 0 ? '=' : '>',
			'type'    => 'NUMERIC',
		);

		$query_args = array(
			'post_type'   => POST_TYPE_PRODUCT,
			'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'numberposts' => ABILITIES_LIST_SCAN_MAX + 1,
			'orderby'     => 'ID',
			'order'       => 'ASC',
			'meta_query'  => array( $meta_clause ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Links are found by their meta; agent requests only, bounded.
		);

		if ( $product_id > 0 ) {
			$query_args['include'] = array( $product_id );
		}

		return array_map( 'intval', wp_list_pluck( get_posts( $query_args ), 'ID' ) );
	}

	/**
	 * Describe the link between a product and a page.
	 *
	 * @since 1.7.0
	 *
	 * @param int  $product_id Product ID.
	 * @param int  $page_id    Page ID, or 0 for none.
	 * @param bool $is_written Whether the product's structured data is written to the page.
	 * @return array<string,mixed>
	 */
	private function build_link_record( int $product_id, int $page_id, bool $is_written ): array {
		$product           = get_post( $product_id );
		$page              = $page_id > 0 ? get_post( $page_id ) : null;
		$problem           = $page_id > 0 ? get_fancy_page_problem( $page_id ) : '';
		$other_product_ids = $page_id > 0 ? array_values( array_diff( $this->get_linked_product_ids( $page_id ), array( $product_id ) ) ) : array();
		$warnings          = array();

		if ( ! empty( $other_product_ids ) ) {
			$warnings[] = LINK_WARNING_PAGE_SHARED;
		}

		if ( $page_id > 0 && $product instanceof \WP_Post && '' !== $product->post_password ) {
			$warnings[] = LINK_WARNING_PRODUCT_PROTECTED;
		}

		return array(
			'product_id'             => $product_id,
			'product_name'           => $product instanceof \WP_Post ? $product->post_title : '',
			'product_status'         => $product instanceof \WP_Post ? $product->post_status : '',
			'page_id'                => $page_id > 0 ? $page_id : null,
			'page_title'             => $page instanceof \WP_Post ? $page->post_title : null,
			'page_type'              => $page instanceof \WP_Post ? $page->post_type : null,
			'page_status'            => $page instanceof \WP_Post ? $page->post_status : null,
			'page_url'               => $page instanceof \WP_Post ? (string) get_permalink( $page ) : null,
			'is_active'              => $page_id > 0 && '' === $problem,
			'problem'                => '' === $problem ? null : $problem,
			'warnings'               => $warnings,
			'other_product_ids'      => $other_product_ids,
			'writes_structured_data' => $is_written,
		);
	}

	/**
	 * Read an ID from ability input.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed  $input Ability input.
	 * @param string $key   Field name.
	 * @return int The ID, or 0 when absent or not a positive number.
	 */
	private function get_input_id( mixed $input, string $key ): int {
		return is_array( $input ) && isset( $input[ $key ] ) && is_numeric( $input[ $key ] ) ? max( 0, (int) $input[ $key ] ) : 0;
	}

	/**
	 * Check whether ability input asks for a dry run.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $input Ability input.
	 * @return bool
	 */
	private function is_dry_run( mixed $input ): bool {
		return is_array( $input ) && filter_var( $input['dry_run'] ?? false, FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Build the output schema of get-configuration.
	 *
	 * @since 1.7.0
	 * @return array<string,mixed>
	 */
	private function get_configuration_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'plugin_version'          => array( 'type' => 'string' ),
				'post_types'              => array(
					'type'        => 'array',
					'items'       => array( 'type' => 'string' ),
					'description' => __( 'Post types that can be used as a product\'s page.', 'fancy-product-page' ),
				),
				'shortcode_tag'           => array(
					'type'        => 'string',
					'description' => sprintf(
						/* translators: 1: attribute name for the product ID, 2: attribute name for the SKU, 3: attribute name for the quantity */
						__( 'Shortcode for an add-to-cart button with the price. Its attributes are named %1$s, %2$s and %3$s. Identify the product with %1$s or %2$s. For a variable product, add one button for each variation.', 'fancy-product-page' ),
						'id',
						'sku',
						'qty'
					),
				),
				'accepts_add_to_cart_sku' => array(
					'type'        => 'boolean',
					'description' => __( 'Whether a link such as ?add-to-cart=SKU works, as well as a product ID. A SKU that is only digits is read as a product ID.', 'fancy-product-page' ),
				),
			),
		);
	}

	/**
	 * Build the schema of a link record.
	 *
	 * @since 1.7.0
	 * @return array<string,mixed>
	 */
	private function get_link_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'product_id'             => array( 'type' => 'integer' ),
				'product_name'           => array( 'type' => 'string' ),
				'product_status'         => array( 'type' => 'string' ),
				'page_id'                => array( 'type' => array( 'integer', 'null' ) ),
				'page_title'             => array( 'type' => array( 'string', 'null' ) ),
				'page_type'              => array( 'type' => array( 'string', 'null' ) ),
				'page_status'            => array( 'type' => array( 'string', 'null' ) ),
				'page_url'               => array( 'type' => array( 'string', 'null' ) ),
				'is_active'              => array(
					'type'        => 'boolean',
					'description' => __( 'Whether the product is using the page. When false, it uses its standard page.', 'fancy-product-page' ),
				),
				'problem'                => array(
					'type'        => array( 'string', 'null' ),
					'enum'        => array( PAGE_PROBLEM_MISSING, PAGE_PROBLEM_TYPE_NOT_ALLOWED, PAGE_PROBLEM_NOT_PUBLISHED, PAGE_PROBLEM_IS_LINKED, null ),
					'description' => __( 'Why the link is not working, or null.', 'fancy-product-page' ),
				),
				'warnings'               => array(
					'type'        => 'array',
					'items'       => array(
						'type' => 'string',
						'enum' => array( LINK_WARNING_PAGE_SHARED, LINK_WARNING_PRODUCT_PROTECTED ),
					),
					'description' => __( 'page_shared: other products use the page, and only the newest published one that writes structured data supplies it. product_password_protected: the page is public, and the product\'s structured data is withheld.', 'fancy-product-page' ),
				),
				'other_product_ids'      => array(
					'type'        => 'array',
					'items'       => array( 'type' => 'integer' ),
					'description' => __( 'Other products linked to the same page.', 'fancy-product-page' ),
				),
				'writes_structured_data' => array(
					'type'        => 'boolean',
					'description' => __( 'Whether the product is set to write its schema.org data to the page.', 'fancy-product-page' ),
				),
			),
		);
	}

	/**
	 * Build the output schema of link-product and unlink-product.
	 *
	 * @since 1.7.0
	 * @return array<string,mixed>
	 */
	private function get_write_result_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'is_dry_run' => array( 'type' => 'boolean' ),
				'is_changed' => array(
					'type'        => 'boolean',
					'description' => __( 'Whether anything changed, or would have in a dry run.', 'fancy-product-page' ),
				),
				'link'       => $this->get_link_schema(),
				'previous'   => array(
					'type'        => 'object',
					'description' => __( 'What the product was set to before. Keep it to undo the change: products have no revisions.', 'fancy-product-page' ),
					'properties'  => array(
						'page_id'                => array( 'type' => array( 'integer', 'null' ) ),
						'writes_structured_data' => array( 'type' => 'boolean' ),
					),
				),
			),
		);
	}

	/**
	 * Build ability meta: annotations, REST, and public for MCP.
	 *
	 * The `public` flag is read by WordPress 7.1+, `mcp` by the MCP Adapter on any version.
	 *
	 * @since 1.7.0
	 *
	 * @param bool $is_readonly    Whether it changes nothing.
	 * @param bool $is_destructive Whether it removes something.
	 * @param bool $is_idempotent  Whether repeating it has no further effect.
	 * @return array<string,mixed>
	 */
	private function get_meta( bool $is_readonly, bool $is_destructive, bool $is_idempotent ): array {
		return array(
			'annotations'  => array(
				'readonly'    => $is_readonly,
				'destructive' => $is_destructive,
				'idempotent'  => $is_idempotent,
			),
			'show_in_rest' => true,
			'public'       => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		);
	}

	/**
	 * Register one ability whose callback is a method of this class.
	 *
	 * @since 1.7.0
	 *
	 * @param string               $name          Ability name.
	 * @param string               $label         Label.
	 * @param string               $description   Description, written for the agent.
	 * @param ?array<string,mixed> $input_schema  Input schema, or null for none.
	 * @param array<string,mixed>  $output_schema Output schema.
	 * @param string               $method        Method that runs it.
	 * @param array<string,mixed>  $meta          Ability meta.
	 */
	private function register( string $name, string $label, string $description, ?array $input_schema, array $output_schema, string $method, array $meta ): void {
		$args = array(
			'label'               => $label,
			'description'         => $description,
			'category'            => ABILITY_CATEGORY,
			'output_schema'       => $output_schema,
			'execute_callback'    => array( $this, $method ),
			'permission_callback' => array( $this, 'check_permission' ),
			'meta'                => $meta,
		);

		if ( null !== $input_schema ) {
			$args['input_schema'] = $input_schema;
		}

		wp_register_ability( $name, $args );
	}
}
