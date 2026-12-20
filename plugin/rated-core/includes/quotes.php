<?php
// Request a quote: the cart is saved as an order marked "Quote requested",
// so the shop can check stock and delivery, then send a link to pay.
defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_status(
			'wc-quote-requested',
			array(
				'label'                     => 'Quote requested',
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: number of orders */
				'label_count'               => _n_noop( 'Quote requested <span class="count">(%s)</span>', 'Quote requested <span class="count">(%s)</span>', 'rated' ),
			)
		);
	}
);

add_filter(
	'wc_order_statuses',
	function ( $statuses ) {
		$statuses['wc-quote-requested'] = 'Quote requested';
		return $statuses;
	}
);

// Once the quote is agreed, the customer can pay it from the order's payment link.
add_filter(
	'woocommerce_valid_order_statuses_for_payment',
	fn( $statuses ) => array_merge( $statuses, array( 'quote-requested' ) )
);

add_action(
	'wp_loaded',
	function () {
		if ( ! isset( $_POST['rated_quote'], $_POST['_wpnonce'] ) || ! WC()->cart ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'rated_quote' ) ) {
			return;
		}
		$cart_url = wc_get_cart_url();
		$name     = sanitize_text_field( wp_unslash( $_POST['quote_name'] ?? '' ) );
		$email    = sanitize_email( wp_unslash( $_POST['quote_email'] ?? '' ) );
		$company  = sanitize_text_field( wp_unslash( $_POST['quote_company'] ?? '' ) );
		$note     = sanitize_textarea_field( wp_unslash( $_POST['quote_note'] ?? '' ) );

		if ( WC()->cart->is_empty() ) {
			wc_add_notice( 'Your cart is empty, so there\'s nothing to quote yet.', 'error' );
			wp_safe_redirect( $cart_url );
			exit;
		}
		if ( ! $name || ! is_email( $email ) ) {
			wc_add_notice( 'Add your name and a working email so we can send the quote.', 'error' );
			wp_safe_redirect( $cart_url . '#quote' );
			exit;
		}

		WC()->cart->calculate_totals();
		$order = wc_create_order( array( 'customer_id' => get_current_user_id() ) );
		foreach ( WC()->cart->get_cart() as $item ) {
			$order->add_product( $item['data'], $item['quantity'], array( 'variation' => $item['variation'] ) );
		}
		$parts = explode( ' ', $name, 2 );
		$order->set_billing_first_name( $parts[0] );
		$order->set_billing_last_name( $parts[1] ?? '' );
		$order->set_billing_email( $email );
		$order->set_billing_company( $company );
		$order->set_billing_country( WC()->customer->get_billing_country() ?: 'NZ' );
		$order->set_customer_note( $note );
		$order->set_created_via( 'rated_quote' );
		$order->calculate_totals();
		$order->set_status( 'quote-requested', 'Asked for a quote from the cart.' );
		$order->save();

		WC()->cart->empty_cart();

		wp_mail(
			get_option( 'admin_email' ),
			sprintf( 'Quote requested: order #%s', $order->get_order_number() ),
			sprintf( "%s (%s) asked for a quote on %d items, %s.\n\n%s\n\nOpen the order: %s", $name, $company ?: $email, $order->get_item_count(), wp_strip_all_tags( wc_price( $order->get_total() ) ), $note, $order->get_edit_order_url() )
		);

		wp_safe_redirect( add_query_arg( array( 'quote' => $order->get_id(), 'key' => $order->get_order_key() ), $cart_url ) );
		exit;
	}
);

/** The order a "quote sent" message is about, if the link's key matches. */
function rated_quote_order(): ?WC_Order {
	// phpcs:disable WordPress.Security.NonceVerification
	if ( empty( $_GET['quote'] ) || empty( $_GET['key'] ) ) {
		return null;
	}
	$order = wc_get_order( absint( $_GET['quote'] ) );
	return $order && hash_equals( $order->get_order_key(), sanitize_text_field( wp_unslash( $_GET['key'] ) ) ) ? $order : null;
	// phpcs:enable
}

// The form sits under the cart, and the thank-you message above it. The
// cart block doesn't show messages saved by plain forms, such as the job
// finder's, so they're printed here too.
add_filter(
	'render_block_woocommerce/cart',
	function ( $html ) {
		if ( wc_notice_count() ) {
			$html = '<div class="rd-notices">' . wc_print_notices( true ) . '</div>' . $html;
		}
		$quote = rated_quote_order();
		if ( $quote ) {
			$thanks = sprintf(
				'<div class="rd-panel rd-quote-sent" role="status"><h2 class="rd-panel-title">Quote requested</h2><p>Thanks, %s. Your quote is number %s. We\'ll email %s within one working day with stock, delivery and a link to pay.</p></div>',
				esc_html( $quote->get_billing_first_name() ),
				esc_html( $quote->get_order_number() ),
				esc_html( $quote->get_billing_email() )
			);
			$html = $thanks . $html;
		}
		if ( WC()->cart && ! WC()->cart->is_empty() ) {
			$html .= rated_quote_form();
		}
		return $html;
	}
);

function rated_quote_form(): string {
	$user = wp_get_current_user();
	ob_start();
	?>
	<details class="rd-panel rd-quote" id="quote">
		<summary>
			<span class="rd-panel-title">Ordering for a crew? Get a quote first.</span>
			<span class="block text-[16px] text-muted">We'll check stock and delivery, then send a quote you can pay online.</span>
		</summary>
		<form method="post" class="rd-form mt-6">
			<?php wp_nonce_field( 'rated_quote' ); ?>
			<p class="rd-field">
				<label for="quote-name">Your name</label>
				<input class="rd-input" id="quote-name" name="quote_name" autocomplete="name" required value="<?php echo esc_attr( $user->display_name ?? '' ); ?>">
			</p>
			<p class="rd-field">
				<label for="quote-email">Email</label>
				<input class="rd-input" id="quote-email" name="quote_email" type="email" autocomplete="email" required value="<?php echo esc_attr( $user->user_email ?? '' ); ?>">
			</p>
			<p class="rd-field">
				<label for="quote-company">Business <span class="text-muted">(optional)</span></label>
				<input class="rd-input" id="quote-company" name="quote_company" autocomplete="organization" value="<?php echo esc_attr( $user->ID ? get_user_meta( $user->ID, 'billing_company', true ) : '' ); ?>">
			</p>
			<p class="rd-field rd-field-wide">
				<label for="quote-note">Anything we should know? <span class="text-muted">(optional)</span></label>
				<textarea class="rd-input" id="quote-note" name="quote_note" rows="3" placeholder="Delivery date, site address, sizes still to confirm"></textarea>
			</p>
			<p class="rd-field-wide"><button type="submit" class="rd-button rd-button-dark" name="rated_quote" value="1">Request a quote</button></p>
		</form>
	</details>
	<?php
	return (string) ob_get_clean();
}
