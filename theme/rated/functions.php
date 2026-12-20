<?php
defined( 'ABSPATH' ) || exit;

const RATED_THEME_VERSION = '1.0.0';

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'html5', array( 'script', 'style', 'navigation-widgets', 'search-form' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'woocommerce' );
		register_nav_menus( array( 'footer' => 'Footer menu' ) );
	}
);

// The theme styles every WooCommerce screen itself.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

add_action(
	'wp_enqueue_scripts',
	function () {
		$css = get_theme_file_path( 'assets/site.css' );
		// After Elementor's stylesheet, so equal rules resolve in the theme's favor.
		$deps = wp_style_is( 'elementor-frontend', 'registered' ) ? array( 'elementor-frontend' ) : array();
		wp_enqueue_style( 'rated', get_theme_file_uri( 'assets/site.css' ), $deps, RATED_THEME_VERSION . '.' . filemtime( $css ) );

		if ( ! is_cart() && ! is_checkout() && ! is_account_page() ) {
			// Only the cart and checkout blocks need these.
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'wc-blocks-style' );
			wp_dequeue_style( 'global-styles' );
		}
		wp_dequeue_style( 'classic-theme-styles' );
		// The header's cart count is updated by the shop's own script instead.
		wp_dequeue_script( 'wc-cart-fragments' );
	},
	20
);

add_action(
	'wp_head',
	function () {
		foreach ( array( 'barlow-condensed-700', 'barlow-400' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_theme_file_uri( "assets/fonts/{$font}.woff2" ) ) );
		}
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( get_theme_file_uri( 'assets/img/icon.svg' ) ) );
		echo '<meta name="theme-color" content="#17191b">' . "\n";
		if ( is_front_page() ) {
			echo '<meta name="description" content="' . esc_attr( 'A demo store for safety gear and workwear. Pick the job and see the gear rated for it.' ) . '">' . "\n";
		}
	},
	1
);

// Belt and braces with the "Discourage search engines" setting.
add_filter( 'wp_robots', fn( $robots ) => array_merge( $robots, array( 'noindex' => true, 'nofollow' => true ) ) );
add_action( 'send_headers', fn() => header( 'X-Robots-Tag: noindex, nofollow' ) );

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'feed_links', 2 );
remove_action( 'wp_head', 'feed_links_extra', 3 );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_generator' );

// Straight quotes and apostrophes, as written.
add_filter( 'run_wptexturize', '__return_false' );

add_filter( 'document_title_separator', fn() => '|' );
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( is_front_page() ) {
			return array( 'title' => 'Rated', 'tagline' => 'Safety gear, sorted by the job' );
		}
		return array( 'title' => $parts['title'] ?? '', 'site' => 'Rated' );
	}
);

function rated_case_study_url() {
	return 'https://johnmacaday.com/work/rated/';
}

/** @return array<int, array{label: string, url: string}> */
function rated_main_links() {
	return array(
		array( 'label' => 'Shop by job', 'url' => home_url( '/#jobs' ) ),
		array( 'label' => 'All gear', 'url' => wc_get_page_permalink( 'shop' ) ),
		array( 'label' => 'Trade accounts', 'url' => home_url( '/trade-accounts/' ) ),
	);
}

function rated_cart_count() {
	return WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
}

/** An inline icon from assets/img/icons. */
function rated_icon( string $name, int $size = 22 ) {
	$file = get_theme_file_path( "assets/img/icons/{$name}.svg" );
	if ( ! is_readable( $file ) ) {
		return '';
	}
	$svg = file_get_contents( $file );
	return str_replace( '<svg ', sprintf( '<svg width="%1$d" height="%1$d" aria-hidden="true" focusable="false" ', $size ), $svg );
}
