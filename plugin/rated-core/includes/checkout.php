<?php
// Cart and checkout: product drawings in the cart, and the demo payment.
defined( 'ABSPATH' ) || exit;

// The cart block asks the Store API for pictures; it gets the drawings.
add_filter(
	'woocommerce_store_api_cart_item_images',
	function ( $images, $cart_item ) {
		$product = $cart_item['data'] ?? null;
		if ( ! $product instanceof WC_Product ) {
			return $images;
		}
		$url = rated_art_url( $product );
		return array(
			(object) array(
				'id'        => 0,
				'src'       => $url,
				'thumbnail' => $url,
				'srcset'    => '',
				'sizes'     => '',
				'name'      => $product->get_name(),
				'alt'       => '',
			),
		);
	},
	10,
	2
);

// The empty cart lists new products in a block that skips the theme's product card.
add_filter(
	'woocommerce_blocks_product_grid_item_html',
	fn( $html, $data, $product ) => $data->image
		? str_replace(
			$data->image,
			sprintf( '<div class="wc-block-grid__product-image"><img src="%s" alt="" width="400" height="300"></div>', esc_url( rated_art_url( $product ) ) ),
			$html
		)
		: $html,
	10,
	3
);

// Order emails and the account pages use the classic thumbnail.
add_filter(
	'woocommerce_cart_item_thumbnail',
	fn( $html, $cart_item ) => isset( $cart_item['data'] ) && $cart_item['data'] instanceof WC_Product
		? sprintf( '<img src="%s" alt="" width="80" height="60">', esc_url( rated_art_url( $cart_item['data'] ) ) )
		: $html,
	10,
	2
);

add_filter(
	'woocommerce_order_item_thumbnail',
	fn( $html, $item ) => $item instanceof WC_Order_Item_Product && $item->get_product()
		? sprintf( '<img src="%s" alt="" width="80" height="60">', esc_url( rated_art_url( $item->get_product() ) ) )
		: $html,
	10,
	2
);
