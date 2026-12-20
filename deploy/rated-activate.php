<?php
/**
 * Plugin Name: Rated first run
 * Description: Turns on the Rated theme and plugin once, then deletes itself.
 *
 * Upload to wp-content/mu-plugins/ after the theme and plugin files are in place,
 * when there is no shell or wp-admin access to activate them by hand.
 */

defined( 'ABSPATH' ) || exit;

// After rewrite rules exist and before the theme loads.
add_action(
	'setup_theme',
	function () {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$needed = array( 'woocommerce/woocommerce.php', 'elementor/elementor.php', 'advanced-custom-fields/acf.php', 'rated-core/rated-core.php' );
		foreach ( $needed as $plugin ) {
			if ( ! file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ) {
				return;
			}
		}

		foreach ( $needed as $plugin ) {
			if ( ! is_plugin_active( $plugin ) ) {
				activate_plugin( $plugin );
			}
		}

		if ( 'rated' !== get_stylesheet() && wp_get_theme( 'rated' )->exists() ) {
			switch_theme( 'rated' );
		}

		// The setup in rated-core runs on the next request, once it is loaded.
		wp_delete_file( __FILE__ );
	},
	1
);
