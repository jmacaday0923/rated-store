<?php
// One-time setup: store settings, jobs, standards and the demo products.
// Runs on the first page load after the plugin is active, or with
// `wp rated setup`. Products that already exist are left alone.
defined( 'ABSPATH' ) || exit;

const RATED_SETUP_VERSION = 5;

// Raised when the home page layout changes, so setup writes it again.
const RATED_HOME_VERSION = 2;

add_action(
	'wp_loaded',
	function () {
		if ( (int) get_option( 'rated_setup_version' ) >= RATED_SETUP_VERSION ) {
			return;
		}
		if ( ! function_exists( 'WC' ) || ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		rated_setup();
	}
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'rated setup',
		function () {
			rated_setup();
			WP_CLI::success( 'Rated is set up.' );
		},
		array( 'shortdesc' => 'Create the store settings, jobs, standards and demo products.' )
	);
}

function rated_setup() {
	// WooCommerce checks permissions when settings change, so the first
	// run, which happens on a visitor's request, acts as the site's admin.
	$previous = get_current_user_id();
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
		if ( ! $admins ) {
			return;
		}
		wp_set_current_user( (int) $admins[0] );
	}

	try {
		$content = require RATED_DIR . 'includes/content-products.php';
		rated_setup_settings();
		rated_setup_terms( $content );
		rated_setup_products( $content['products'], $content['size_order'] );
		rated_setup_photos();
		rated_setup_pages();

		// Marked done last, so a setup that fails part way runs again.
		update_option( 'rated_setup_version', RATED_SETUP_VERSION );
	} catch ( \Throwable $error ) {
		error_log( 'Rated setup stopped: ' . $error->getMessage() );
	} finally {
		wp_set_current_user( $previous );
	}
}

function rated_setup_settings() {
	$options = array(
		'blogname'                          => 'Rated',
		'blogdescription'                   => 'Safety gear, sorted by the job. A demo store.',
		'blog_public'                       => '0',
		'woocommerce_default_country'       => 'NZ:AUK',
		'woocommerce_currency'              => 'NZD',
		'woocommerce_price_num_decimals'    => '2',
		'woocommerce_calc_taxes'            => 'yes',
		'woocommerce_prices_include_tax'    => 'yes',
		'woocommerce_tax_display_shop'      => 'incl',
		'woocommerce_tax_display_cart'      => 'incl',
		'woocommerce_price_display_suffix'  => '',
		'woocommerce_allowed_countries'     => 'specific',
		'woocommerce_specific_allowed_countries' => array( 'NZ', 'AU' ),
		'woocommerce_ship_to_countries'     => '',
		'woocommerce_manage_stock'          => 'yes',
		'woocommerce_enable_reviews'        => 'no',
		'woocommerce_coming_soon'           => 'no',
		'woocommerce_store_pages_only'      => 'no',
		'woocommerce_onboarding_profile'    => array( 'skipped' => true ),
		'woocommerce_task_list_hidden'      => 'yes',
		'woocommerce_show_marketplace_suggestions' => 'no',
		'woocommerce_allow_tracking'        => 'no',
		'woocommerce_analytics_enabled'     => 'no',
		'woocommerce_feature_order_attribution_enabled' => 'no',
		'elementor_disable_color_schemes'   => 'yes',
		'elementor_disable_typography_schemes' => 'yes',
		'elementor_google_font'             => '0',
		'elementor_unfiltered_files_upload' => '0',
		// The hero photo is the only background image, and it should load straight away.
		'elementor_lazy_load_background_images' => '0',
	);
	foreach ( $options as $name => $value ) {
		update_option( $name, $value );
	}
	update_option( 'permalink_structure', '/%postname%/' );

	rated_setup_tax();
	rated_setup_shipping();
	rated_setup_payments();
}

function rated_setup_tax() {
	global $wpdb;
	$exists = $wpdb->get_var( $wpdb->prepare( "SELECT tax_rate_id FROM {$wpdb->prefix}woocommerce_tax_rates WHERE tax_rate_country = %s", 'NZ' ) );
	if ( $exists ) {
		return;
	}
	WC_Tax::_insert_tax_rate(
		array(
			'tax_rate_country'  => 'NZ',
			'tax_rate'          => '15.0000',
			'tax_rate_name'     => 'GST',
			'tax_rate_priority' => 1,
			'tax_rate_shipping' => 1,
			'tax_rate_order'    => 0,
			'tax_rate_class'    => '',
		)
	);
}

function rated_setup_shipping() {
	// Flat rate costs are entered before GST, so $9.50 in New Zealand is
	// stored as 9.50 / 1.15. Australia has no GST rate here.
	$zones = array(
		'New Zealand' => array( 'NZ', round( 9.5 / 1.15, 4 ), 150 ),
		'Australia'   => array( 'AU', 24, 300 ),
	);
	$existing = array_column( WC_Shipping_Zones::get_zones(), 'id', 'zone_name' );

	foreach ( $zones as $name => [ $country, $flat, $free_over ] ) {
		$zone = new WC_Shipping_Zone( $existing[ $name ] ?? null );
		if ( ! isset( $existing[ $name ] ) ) {
			$zone->set_zone_name( $name );
			$zone->add_location( $country, 'country' );
			$zone->save();
			$zone->add_shipping_method( 'flat_rate' );
			$zone->add_shipping_method( 'free_shipping' );
		}
		foreach ( $zone->get_shipping_methods() as $method ) {
			if ( 'flat_rate' === $method->id ) {
				update_option( "woocommerce_flat_rate_{$method->instance_id}_settings", array( 'title' => 'Courier', 'cost' => (string) $flat, 'tax_status' => 'taxable' ) );
			} elseif ( 'free_shipping' === $method->id ) {
				update_option( "woocommerce_free_shipping_{$method->instance_id}_settings", array( 'title' => 'Free courier', 'requires' => 'min_amount', 'min_amount' => (string) $free_over ) );
			}
		}
	}
}

/** Categories, jobs, and the Standard, Size and Colour attributes. */
function rated_setup_terms( array $content ) {
	foreach ( $content['categories'] as $slug => $name ) {
		if ( ! term_exists( $slug, 'product_cat' ) ) {
			wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
		}
	}

	rated_register_jobs();
	foreach ( $content['jobs'] as $slug => [ $name, $description ] ) {
		if ( ! term_exists( $slug, 'rated_job' ) ) {
			wp_insert_term( $name, 'rated_job', array( 'slug' => $slug, 'description' => $description ) );
		}
	}

	foreach ( array( 'standard' => 'Standard', 'size' => 'Size', 'colour' => 'Colour' ) as $slug => $name ) {
		if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
			wc_create_attribute( array( 'name' => $name, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order' ) );
		}
		// A new attribute's taxonomy is only registered on the next request.
		if ( ! taxonomy_exists( "pa_{$slug}" ) ) {
			register_taxonomy( "pa_{$slug}", 'product', array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true ) );
		}
	}
}

/** Adds a term to an attribute and returns its slug. */
function rated_attribute_term( string $taxonomy, string $name, int $order = 0 ): string {
	$term = get_term_by( 'name', $name, $taxonomy );
	if ( ! $term ) {
		$result = wp_insert_term( $name, $taxonomy );
		$term   = get_term( $result['term_id'], $taxonomy );
		update_term_meta( $term->term_id, 'order', $order );
	}
	return $term->slug;
}

function rated_product_attribute( string $taxonomy, array $names, bool $variation, array $order = array() ): WC_Product_Attribute {
	$ids = array();
	foreach ( $names as $index => $name ) {
		$position = array_search( $name, $order, true );
		rated_attribute_term( $taxonomy, $name, false === $position ? $index : $position );
		$ids[] = get_term_by( 'name', $name, $taxonomy )->term_id;
	}
	$attribute = new WC_Product_Attribute();
	$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
	$attribute->set_name( $taxonomy );
	$attribute->set_options( $ids );
	$attribute->set_visible( true );
	$attribute->set_variation( $variation );
	return $attribute;
}

function rated_setup_products( array $products, array $size_order ) {
	foreach ( $products as $position => $item ) {
		$slug = sanitize_title( $item['name'] );
		if ( get_page_by_path( $slug, OBJECT, 'product' ) ) {
			continue;
		}

		$options  = $item['size'] ?? $item['colour'] ?? array();
		$variable = (bool) $options;
		$axis     = isset( $item['size'] ) ? 'pa_size' : 'pa_colour';

		$product = $variable ? new WC_Product_Variable() : new WC_Product_Simple();
		$product->set_name( $item['name'] );
		$product->set_slug( $slug );
		$product->set_status( 'publish' );
		$product->set_menu_order( $position );
		$product->set_description( $item['text'] );
		$product->set_short_description( $item['text'] );
		$product->set_category_ids( array( get_term_by( 'slug', $item['cat'], 'product_cat' )->term_id ) );

		$attributes = array( rated_product_attribute( 'pa_standard', array( $item['std'] ), false ) );
		if ( $variable ) {
			$attributes[] = rated_product_attribute( $axis, $options, true, $size_order );
		} else {
			$product->set_regular_price( (string) $item['price'] );
			$product->set_manage_stock( true );
			$product->set_stock_quantity( 40 + $position );
		}
		$product->set_attributes( $attributes );
		$id = $product->save();

		wp_set_object_terms( $id, $item['jobs'], 'rated_job' );
		update_post_meta( $id, 'rating', $item['rating'] );
		update_post_meta( $id, 'specs', $item['specs'] );
		update_post_meta( $id, 'illustration', $item['art'] );

		foreach ( $variable ? $options : array() as $index => $option ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $id );
			$variation->set_attributes( array( $axis => rated_attribute_term( $axis, $option ) ) );
			$variation->set_regular_price( (string) $item['price'] );
			$variation->set_manage_stock( true );
			// A few sizes are sold out, to show how stock looks.
			$variation->set_stock_quantity( 0 === ( $index + $position ) % 5 ? 0 : 6 + ( $index * 3 + $position ) % 20 );
			$variation->save();
		}
		if ( $variable ) {
			WC_Product_Variable::sync( $id );
		}
	}
}

/** A page by its slug, created if it isn't there yet. */
function rated_page( string $slug, string $title, string $content = '' ): int {
	$page = get_page_by_path( $slug );
	if ( $page ) {
		return $page->ID;
	}
	return (int) wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
		)
	);
}

function rated_setup_pages() {
	// WordPress's sample content has no place in a shop.
	foreach ( array( get_page_by_path( 'sample-page' ), get_page_by_path( 'hello-world', OBJECT, 'post' ) ) as $sample ) {
		if ( $sample ) {
			wp_delete_post( $sample->ID, true );
		}
	}

	$home = rated_page( 'home', 'Home' );
	if ( (int) get_post_meta( $home, '_rated_home_version', true ) < RATED_HOME_VERSION ) {
		$data = require RATED_DIR . 'includes/content-home.php';
		update_post_meta( $home, '_elementor_edit_mode', 'builder' );
		update_post_meta( $home, '_elementor_template_type', 'wp-page' );
		update_post_meta( $home, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '' );
		update_post_meta( $home, '_wp_page_template', 'default' );
		update_post_meta( $home, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
		delete_post_meta( $home, '_elementor_css' );
		update_post_meta( $home, '_rated_home_version', RATED_HOME_VERSION );
	}
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );

	$trade = rated_page( 'trade-accounts', 'Trade accounts' );
	if ( ! str_contains( (string) get_post_field( 'post_content', $trade ), '[rated_trade_form]' ) ) {
		wp_update_post(
			array(
				'ID'           => $trade,
				'post_content' => implode(
					"\n\n",
					array(
						'<p class="rd-lead">For businesses buying gear for a crew. Once you\'re approved, you see trade prices whenever you\'re logged in.</p>',
						'<h2>What you get</h2>',
						'<ul><li>Trade prices on every product, 15% off most gear.</li><li>Quotes on a full order before you pay, from the cart.</li><li>Your business name on every order and quote.</li></ul>',
						'<h2>See it first</h2>',
						'<p>This is a demo, so you can switch trade prices on for this visit and look around the shop.</p>',
						'[rated_trade_preview]',
						'[rated_trade_form]',
					)
				),
			)
		);
	}
	rated_page(
		'about-this-demo',
		'About this demo',
		'<p>Rated is a concept store built by John Macaday to show a WooCommerce build from start to finish. The products, prices and stock are made up. Nothing here is for sale and no payment is taken.</p>'
		. '<p>It runs on WordPress, WooCommerce, the free version of Elementor and Advanced Custom Fields, with a custom theme. The shop filter, the job finder and the quick add to cart are custom code.</p>'
	);
}

/**
 * Adds the photos to the media library once, so WordPress makes the smaller
 * sizes and they can be swapped in the admin. Returns name => attachment ID.
 */
function rated_setup_photos(): array {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$photos = (array) get_option( 'rated_photos', array() );
	$alts   = array(
		'hero'              => 'Two workers in hi-vis vests and yellow hard hats tying steel reinforcing on a building site.',
		'working-at-height' => 'Workers in harnesses and hard hats on a scaffold.',
		'roadwork'          => 'A road worker in orange hi-vis using a jackhammer beside a traffic cone.',
		'cutting-grinding'  => 'A worker in a hard hat cutting steel with an angle grinder, sparks flying.',
		'wet-cold'          => 'A worker in waterproof gear laying pavers in the rain.',
		'noisy-sites'       => 'A worker in a yellow hard hat with earmuffs around his neck.',
	);

	foreach ( $alts as $name => $alt ) {
		if ( ! empty( $photos[ $name ] ) && get_post( $photos[ $name ] ) ) {
			continue;
		}
		$copy = wp_tempnam( $name . '.webp' );
		copy( RATED_DIR . "assets/photos/{$name}.webp", $copy );
		$id = media_handle_sideload( array( 'name' => "rated-{$name}.webp", 'tmp_name' => $copy ), 0, $alt );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $copy );
			continue;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		$photos[ $name ] = $id;
	}
	update_option( 'rated_photos', $photos, false );

	foreach ( $photos as $name => $id ) {
		$job = get_term_by( 'slug', $name, 'rated_job' );
		if ( $job && ! get_term_meta( $job->term_id, 'photo', true ) ) {
			update_term_meta( $job->term_id, 'photo', $id );
			update_term_meta( $job->term_id, '_photo', 'field_rated_job_photo' );
		}
	}
	return $photos;
}

/**
 * One payment method: WooCommerce's cheque payment, renamed. It takes no
 * money, so the checkout can be tried from start to finish. A real store
 * would switch this off and turn on Stripe or Windcave instead.
 */
function rated_setup_payments() {
	foreach ( array( 'bacs', 'cod' ) as $gateway ) {
		$settings            = (array) get_option( "woocommerce_{$gateway}_settings", array() );
		$settings['enabled'] = 'no';
		update_option( "woocommerce_{$gateway}_settings", $settings );
	}
	update_option(
		'woocommerce_cheque_settings',
		array(
			'enabled'      => 'yes',
			'title'        => 'Demo payment',
			'description'  => 'This is a demo store. No money is taken and nothing is sent.',
			'instructions' => 'This was a demo order. No money was taken and nothing will be sent.',
		)
	);
}

