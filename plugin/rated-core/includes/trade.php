<?php
// Trade accounts: a customer type that sees trade prices.
defined( 'ABSPATH' ) || exit;

const RATED_TRADE_DISCOUNT = 15;

function rated_add_trade_role() {
	if ( ! get_role( 'trade' ) ) {
		add_role( 'trade', 'Trade customer', array( 'read' => true ) );
	}
}
add_action( 'init', 'rated_add_trade_role' );

function rated_is_trade( ?int $user_id = null ): bool {
	$user = $user_id ? get_userdata( $user_id ) : wp_get_current_user();
	return $user && in_array( 'trade', (array) $user->roles, true );
}

/** The trade discount for a product, as a percentage. */
function rated_trade_discount( WC_Product $product ): float {
	$id    = $product->get_parent_id() ?: $product->get_id();
	$value = get_post_meta( $id, 'trade_discount', true );
	return '' === $value ? (float) RATED_TRADE_DISCOUNT : (float) $value;
}

function rated_trade_price( WC_Product $product ): float {
	$price = (float) $product->get_regular_price( 'edit' );
	return round( $price * ( 1 - rated_trade_discount( $product ) / 100 ), 2 );
}
