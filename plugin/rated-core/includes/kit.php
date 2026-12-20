<?php
// Adds a job's kit to the cart when the finder's form is posted without the script.
defined( 'ABSPATH' ) || exit;

add_action(
	'wp_loaded',
	function () {
		if ( empty( $_POST['rated_kit'] ) || ! isset( $_POST['rated_kit_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['rated_kit_nonce'] ) ), 'rated_kit' ) || ! WC()->cart ) {
			return;
		}
		$items      = array_map( 'absint', (array) wp_unslash( $_POST['items'] ?? array() ) );
		$variations = array_map( 'absint', (array) wp_unslash( $_POST['variation'] ?? array() ) );
		$added      = 0;

		foreach ( $items as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( ! $product ) {
				continue;
			}
			if ( $product->is_type( 'variable' ) ) {
				$variation_id = $variations[ $product_id ] ?? 0;
				if ( ! $variation_id ) {
					wc_add_notice( sprintf( 'Choose a %1$s for the %2$s, then add it from its page.', strtolower( wc_attribute_label( (string) array_key_first( $product->get_variation_attributes() ) ) ), strtolower( $product->get_name() ) ), 'error' );
					continue;
				}
				$variation = wc_get_product( $variation_id );
				$added    += WC()->cart->add_to_cart( $product_id, 1, $variation_id, $variation ? $variation->get_variation_attributes() : array() ) ? 1 : 0;
			} else {
				$added += WC()->cart->add_to_cart( $product_id, 1 ) ? 1 : 0;
			}
		}
		if ( $added ) {
			wc_add_notice( sprintf( _n( '%d item added to your cart.', '%d items added to your cart.', $added, 'rated' ), $added ) );
		}
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	},
	30
);
