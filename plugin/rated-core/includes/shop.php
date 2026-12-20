<?php
// The shop filter: job, type of gear, standard and size, combined.
// Choices live in the address, as comma-separated slugs, so any view can be linked to.
defined( 'ABSPATH' ) || exit;

/**
 * The filter groups, in the order they're shown.
 *
 * @return array<string, array{label: string, taxonomy: string}>
 */
function rated_filter_groups(): array {
	return array(
		'job'      => array( 'label' => 'Job', 'taxonomy' => 'rated_job' ),
		'gear'     => array( 'label' => 'Type of gear', 'taxonomy' => 'product_cat' ),
		'standard' => array( 'label' => 'Standard', 'taxonomy' => 'pa_standard' ),
		'size'     => array( 'label' => 'Size', 'taxonomy' => 'pa_size' ),
	);
}

/** The slugs chosen in one group, from the address. */
function rated_chosen( string $group ): array {
	$value = isset( $_GET[ $group ] ) ? sanitize_text_field( wp_unslash( $_GET[ $group ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return array_values( array_filter( array_map( 'sanitize_title', explode( ',', $value ) ) ) );
}

/** Terms in a group, in their set order, skipping any with no products. */
function rated_filter_terms( string $taxonomy ): array {
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
			'orderby'    => str_starts_with( $taxonomy, 'pa_' ) ? 'meta_value_num' : 'term_order',
			'meta_key'   => str_starts_with( $taxonomy, 'pa_' ) ? 'order' : '', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return is_wp_error( $terms ) ? array() : array_values( array_filter( $terms, fn( $term ) => 'uncategorized' !== $term->slug ) );
}

function rated_has_filters(): bool {
	foreach ( array_keys( rated_filter_groups() ) as $group ) {
		if ( rated_chosen( $group ) ) {
			return true;
		}
	}
	return false;
}

/** Address of the shop with one choice added or removed. */
function rated_filter_url( string $group, string $slug ): string {
	$chosen = rated_chosen( $group );
	$chosen = in_array( $slug, $chosen, true ) ? array_diff( $chosen, array( $slug ) ) : array_merge( $chosen, array( $slug ) );
	$url    = remove_query_arg( array( $group, 'paged' ) );
	return $chosen ? add_query_arg( $group, implode( ',', $chosen ), $url ) : $url;
}

add_action(
	'init',
	function () {
		// Jobs are browsed through the shop filter, so they need no pages of their own.
		global $wp_taxonomies;
		if ( isset( $wp_taxonomies['rated_job'] ) ) {
			$wp_taxonomies['rated_job']->query_var = false;
			$wp_taxonomies['rated_job']->rewrite   = false;
		}
	},
	11
);

add_action(
	'pre_get_posts',
	function ( WP_Query $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! ( $query->is_post_type_archive( 'product' ) || $query->is_tax( get_object_taxonomies( 'product' ) ) ) ) {
			return;
		}
		$tax_query = (array) $query->get( 'tax_query' );
		foreach ( rated_filter_groups() as $group => $config ) {
			$chosen = rated_chosen( $group );
			if ( $chosen ) {
				$tax_query[] = array(
					'taxonomy' => $config['taxonomy'],
					'field'    => 'slug',
					'terms'    => $chosen,
					'operator' => 'IN',
				);
			}
		}
		$tax_query['relation'] = 'AND';
		$query->set( 'tax_query', $tax_query );
	}
);

add_filter( 'loop_shop_per_page', fn() => 24 );

/** The drawing for a product, as an image address. */
function rated_art_url( WC_Product $product ): string {
	$id   = $product->get_parent_id() ?: $product->get_id();
	$name = sanitize_file_name( (string) get_post_meta( $id, 'illustration', true ) );
	$file = $name && is_readable( RATED_DIR . "assets/art/{$name}.svg" ) ? $name : 'placeholder';
	return RATED_URL . "assets/art/{$file}.svg";
}

/** The jobs a product is for, as terms. */
function rated_product_jobs( WC_Product $product ): array {
	$terms = get_the_terms( $product->get_parent_id() ?: $product->get_id(), 'rated_job' );
	return is_array( $terms ) ? $terms : array();
}

function rated_job_url( WP_Term $job ): string {
	return add_query_arg( 'job', $job->slug, wc_get_page_permalink( 'shop' ) );
}

/**
 * Price markup: the normal price, and the trade price for trade customers.
 */
function rated_price_html( WC_Product $product ): string {
	$normal = $product->is_type( 'variable' ) ? (float) $product->get_variation_regular_price( 'min' ) : (float) $product->get_regular_price();
	$range  = $product->is_type( 'variable' ) && $product->get_variation_regular_price( 'min' ) !== $product->get_variation_regular_price( 'max' );
	$from   = $range ? '<span class="rd-price-from">From</span> ' : '';

	if ( ! rated_is_trade() ) {
		return '<span class="rd-price">' . $from . wc_price( $normal ) . '</span>';
	}
	$sample = $product->is_type( 'variable' ) && $product->get_children() ? wc_get_product( $product->get_children()[0] ) : $product;
	return sprintf(
		'<span class="rd-price rd-price-trade"><span class="rd-trade-tag">Trade</span> %1$s%2$s</span> <span class="rd-price-rrp">RRP <s>%3$s</s></span>',
		$from,
		wc_price( rated_trade_price( $sample ) ),
		wc_price( $normal )
	);
}

// Registered everywhere so Elementor widgets can ask for it; enqueued here on shop pages.
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_register_script( 'rated-shop', RATED_URL . 'assets/shop.js', array(), RATED_VERSION . '.' . filemtime( RATED_DIR . 'assets/shop.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script(
			'rated-shop',
			'window.ratedShop = ' . wp_json_encode(
				array(
					'store' => esc_url_raw( rest_url( 'wc/store/v1/' ) ),
					'cart'  => esc_url_raw( wc_get_cart_url() ),
				)
			) . ';',
			'before'
		);
		if ( is_shop() || is_product_taxonomy() || is_product() ) {
			wp_enqueue_script( 'rated-shop' );
		}
	}
);

// WooCommerce's own add to cart and variation scripts aren't used.
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_cart() || is_checkout() ) {
			return;
		}
		foreach ( array( 'woocommerce', 'wc-add-to-cart', 'wc-add-to-cart-variation', 'wc-single-product', 'sourcebuster-js', 'wc-order-attribution', 'zoom', 'flexslider', 'photoswipe-ui-default' ) as $handle ) {
			wp_dequeue_script( $handle );
		}
	},
	99
);
