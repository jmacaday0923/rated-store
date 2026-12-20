<?php
/**
 * Plugin Name: Rated Core
 * Description: The catalogue, job finder, shop filter, trade accounts and quote requests for the Rated demo store.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce, elementor, advanced-custom-fields
 * Author: John Macaday
 * Author URI: https://johnmacaday.com
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

define( 'RATED_VERSION', '1.0.0' );
define( 'RATED_DIR', plugin_dir_path( __FILE__ ) );
define( 'RATED_URL', plugin_dir_url( __FILE__ ) );

require RATED_DIR . 'includes/catalogue.php';
require RATED_DIR . 'includes/fields.php';
require RATED_DIR . 'includes/trade.php';
require RATED_DIR . 'includes/quotes.php';
require RATED_DIR . 'includes/checkout.php';
require RATED_DIR . 'includes/shop.php';
require RATED_DIR . 'includes/kit.php';
require RATED_DIR . 'includes/elementor.php';
require RATED_DIR . 'includes/setup.php';

register_activation_hook(
	__FILE__,
	function () {
		rated_register_jobs();
		rated_add_trade_role();
		flush_rewrite_rules();
	}
);
