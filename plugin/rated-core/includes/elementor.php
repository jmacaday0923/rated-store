<?php
defined( 'ABSPATH' ) || exit;

add_action(
	'elementor/elements/categories_registered',
	function ( $elements ) {
		$elements->add_category( 'rated', array( 'title' => 'Rated', 'icon' => 'eicon-woocommerce' ) );
	}
);

add_action(
	'elementor/widgets/register',
	function ( $widgets ) {
		require_once RATED_DIR . 'widgets/job-finder.php';
		require_once RATED_DIR . 'widgets/gear-types.php';
		$widgets->register( new Rated\Widgets\Job_Finder() );
		$widgets->register( new Rated\Widgets\Gear_Types() );
	}
);

// Starts the hero photo downloading early, since it's the largest thing on the
// home page. Reads the photo from the first section's Elementor background.
add_action(
	'wp_head',
	function () {
		if ( ! is_front_page() ) {
			return;
		}
		$data     = json_decode( (string) get_post_meta( get_queried_object_id(), '_elementor_data', true ), true );
		$settings = $data[0]['settings'] ?? array();
		$desktop  = $settings['background_image']['url'] ?? '';
		$mobile   = $settings['background_image_mobile']['url'] ?? '';
		if ( $mobile && $desktop ) {
			printf( '<link rel="preload" as="image" href="%s" media="(max-width: 767px)" fetchpriority="high">' . "\n", esc_url( $mobile ) );
			printf( '<link rel="preload" as="image" href="%s" media="(min-width: 768px)" fetchpriority="high">' . "\n", esc_url( $desktop ) );
		} elseif ( $desktop ) {
			printf( '<link rel="preload" as="image" href="%s" fetchpriority="high">' . "\n", esc_url( $desktop ) );
		}
	},
	2
);
