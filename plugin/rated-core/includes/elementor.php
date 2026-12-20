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
