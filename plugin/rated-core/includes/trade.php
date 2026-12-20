<?php
// Trade accounts: a customer type that sees trade prices, an application
// form, and a one-click approval in the admin.
defined( 'ABSPATH' ) || exit;

const RATED_TRADE_DISCOUNT = 15;

function rated_add_trade_role() {
	if ( ! get_role( 'trade' ) ) {
		add_role( 'trade', 'Trade customer', array( 'read' => true ) );
	}
}
add_action( 'init', 'rated_add_trade_role' );

/** True for trade customers, and for visitors trying trade prices in the demo. */
function rated_is_trade( ?int $user_id = null ): bool {
	$user = $user_id ? get_userdata( $user_id ) : wp_get_current_user();
	if ( $user && in_array( 'trade', (array) $user->roles, true ) ) {
		return true;
	}
	return ! $user_id && rated_trade_preview();
}

function rated_trade_preview(): bool {
	return function_exists( 'WC' ) && WC()->session && WC()->session->get( 'rated_trade_preview' );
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

// Trade prices carry through to the cart, checkout and quotes.
add_action(
	'woocommerce_before_calculate_totals',
	function ( WC_Cart $cart ) {
		if ( ! rated_is_trade() ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			$item['data']->set_price( rated_trade_price( $item['data'] ) );
		}
	}
);

// Demo only: any visitor can switch trade prices on for their own visit.
add_action(
	'wp_loaded',
	function () {
		if ( ! isset( $_POST['rated_trade_preview'], $_POST['_wpnonce'] ) || ! WC()->session ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'rated_trade_preview' ) ) {
			return;
		}
		$on = '1' === $_POST['rated_trade_preview'];
		if ( ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		WC()->session->set( 'rated_trade_preview', $on );
		wc_add_notice( $on ? 'Trade prices are on for this visit.' : 'Trade prices are off.' );
		wp_safe_redirect( wp_get_referer() ?: home_url( '/' ) );
		exit;
	},
	20
);

function rated_trade_preview_button( string $classes = 'rd-button rd-button-primary' ): string {
	$on = rated_trade_preview();
	ob_start();
	?>
	<form method="post" class="inline">
		<?php wp_nonce_field( 'rated_trade_preview' ); ?>
		<input type="hidden" name="rated_trade_preview" value="<?php echo $on ? '0' : '1'; ?>">
		<button type="submit" class="<?php echo esc_attr( $classes ); ?>"><?php echo $on ? 'Switch trade prices off' : 'Try trade prices'; ?></button>
	</form>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'rated_trade_preview', fn() => rated_trade_preview_button() );

// Applications ---------------------------------------------------------

add_action(
	'init',
	function () {
		register_post_type(
			'rated_trade_app',
			array(
				'labels'          => array(
					'name'          => 'Trade applications',
					'singular_name' => 'Trade application',
					'menu_name'     => 'Trade applications',
					'edit_item'     => 'Trade application',
					'not_found'     => 'No applications yet.',
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'woocommerce',
				'supports'        => array( 'title' ),
				'capability_type' => 'shop_order',
				'map_meta_cap'    => true,
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			)
		);
	}
);

/** The fields on the application form: name => [label, type, required]. */
function rated_trade_fields(): array {
	return array(
		'business' => array( 'Business name', 'text', true ),
		'name'     => array( 'Your name', 'text', true ),
		'email'    => array( 'Email', 'email', true ),
		'phone'    => array( 'Phone', 'tel', false ),
		'crew'     => array( 'How many people do you buy for?', 'select', true ),
	);
}

function rated_trade_crew_sizes(): array {
	return array( '1-5', '6-20', '21-50', 'More than 50' );
}

add_action(
	'wp_loaded',
	function () {
		if ( ! isset( $_POST['rated_trade_apply'], $_POST['_wpnonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'rated_trade_apply' ) ) {
			return;
		}
		$back = wp_get_referer() ?: home_url( '/trade-accounts/' );

		// Bots fill in the hidden field; people never see it.
		if ( ! empty( $_POST['website'] ) ) {
			wp_safe_redirect( add_query_arg( 'applied', '1', $back ) . '#apply' );
			exit;
		}

		$values = array();
		foreach ( rated_trade_fields() as $key => [ $label, $type, $required ] ) {
			$value          = sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) );
			$values[ $key ] = 'email' === $type ? sanitize_email( $value ) : $value;
			if ( $required && '' === $values[ $key ] ) {
				wp_safe_redirect( add_query_arg( 'missing', $key, $back ) . '#apply' );
				exit;
			}
		}
		if ( ! is_email( $values['email'] ) || ! in_array( $values['crew'], rated_trade_crew_sizes(), true ) ) {
			wp_safe_redirect( add_query_arg( 'missing', 'email', $back ) . '#apply' );
			exit;
		}

		$app = wp_insert_post(
			array(
				'post_type'   => 'rated_trade_app',
				'post_status' => 'publish',
				'post_title'  => $values['business'],
			)
		);
		foreach ( $values as $key => $value ) {
			update_post_meta( $app, $key, $value );
		}
		update_post_meta( $app, 'status', 'pending' );

		wp_mail(
			get_option( 'admin_email' ),
			'New trade application: ' . $values['business'],
			sprintf( "%s from %s applied for a trade account.\n\nReview it: %s", $values['name'], $values['business'], admin_url( 'edit.php?post_type=rated_trade_app' ) )
		);

		wp_safe_redirect( add_query_arg( 'applied', '1', remove_query_arg( 'missing', $back ) ) . '#apply' );
		exit;
	}
);

function rated_trade_form(): string {
	$missing = sanitize_key( $_GET['missing'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	ob_start();
	if ( isset( $_GET['applied'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<div class="rd-panel" id="apply" role="status">
			<h2 class="rd-panel-title">Thanks, we've got your application.</h2>
			<p>We'll check your details and email you within one working day. Once you're approved, you'll see trade prices whenever you're logged in.</p>
		</div>
		<?php
	else :
		?>
		<form class="rd-panel rd-form" id="apply" method="post">
			<h2 class="rd-panel-title">Apply for a trade account</h2>
			<?php if ( $missing ) : ?>
				<p class="rd-form-error" role="alert">Please check the <?php echo esc_html( strtolower( rated_trade_fields()[ $missing ][0] ?? 'form' ) ); ?> field.</p>
			<?php endif; ?>
			<?php wp_nonce_field( 'rated_trade_apply' ); ?>
			<?php foreach ( rated_trade_fields() as $key => [ $label, $type, $required ] ) : ?>
				<p class="rd-field">
					<label for="trade-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?><?php echo $required ? '' : ' <span class="text-muted">(optional)</span>'; ?></label>
					<?php if ( 'select' === $type ) : ?>
						<select class="rd-select" id="trade-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" required>
							<option value="">Choose one</option>
							<?php foreach ( rated_trade_crew_sizes() as $size ) : ?>
								<option><?php echo esc_html( $size ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input class="rd-input" id="trade-<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $key ); ?>" <?php echo $required ? 'required' : ''; ?> autocomplete="<?php echo esc_attr( array( 'business' => 'organization', 'name' => 'name', 'email' => 'email', 'phone' => 'tel' )[ $key ] ?? 'off' ); ?>" <?php echo $key === $missing ? 'aria-invalid="true"' : ''; ?>>
					<?php endif; ?>
				</p>
			<?php endforeach; ?>
			<p class="rd-honeypot" aria-hidden="true">
				<label for="trade-website">Leave this empty</label>
				<input id="trade-website" type="text" name="website" tabindex="-1" autocomplete="off">
			</p>
			<p><button type="submit" class="rd-button rd-button-primary" name="rated_trade_apply" value="1">Send application</button></p>
		</form>
		<?php
	endif;
	return (string) ob_get_clean();
}
add_shortcode( 'rated_trade_form', 'rated_trade_form' );

// Admin: the application's details, and approving it in one click.
add_filter(
	'manage_rated_trade_app_posts_columns',
	fn( $columns ) => array(
		'cb'     => $columns['cb'],
		'title'  => 'Business',
		'person' => 'Contact',
		'crew'   => 'Buys for',
		'status' => 'Status',
		'date'   => 'Applied',
	)
);

add_action(
	'manage_rated_trade_app_posts_custom_column',
	function ( $column, $post_id ) {
		if ( 'person' === $column ) {
			printf( '%s<br><a href="mailto:%2$s">%2$s</a> %3$s', esc_html( get_post_meta( $post_id, 'name', true ) ), esc_attr( get_post_meta( $post_id, 'email', true ) ), esc_html( get_post_meta( $post_id, 'phone', true ) ) );
		} elseif ( 'crew' === $column ) {
			echo esc_html( get_post_meta( $post_id, 'crew', true ) . ' people' );
		} elseif ( 'status' === $column ) {
			echo 'approved' === get_post_meta( $post_id, 'status', true ) ? '<strong>Approved</strong>' : 'Waiting for review';
		}
	},
	10,
	2
);

add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		if ( 'rated_trade_app' !== $post->post_type ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'] );
		if ( 'approved' !== get_post_meta( $post->ID, 'status', true ) ) {
			$url                = wp_nonce_url( admin_url( 'admin-post.php?action=rated_approve_trade&app=' . $post->ID ), 'rated_approve_trade_' . $post->ID );
			$actions['approve'] = '<a href="' . esc_url( $url ) . '">Approve</a>';
		}
		return $actions;
	},
	10,
	2
);

/** Gives the applicant a trade login, or upgrades the account they have. */
function rated_approve_trade( int $app ): int {
	$email = get_post_meta( $app, 'email', true );
	$user  = get_user_by( 'email', $email );
	if ( $user ) {
		$user->add_role( 'trade' );
		$user_id = $user->ID;
	} else {
		$user_id = wc_create_new_customer( $email, '', '', array( 'first_name' => get_post_meta( $app, 'name', true ) ) );
		if ( is_wp_error( $user_id ) ) {
			return 0;
		}
		( new WP_User( $user_id ) )->set_role( 'trade' );
	}
	update_user_meta( $user_id, 'billing_company', get_post_meta( $app, 'business', true ) );
	update_post_meta( $app, 'status', 'approved' );
	return $user_id;
}

add_action(
	'admin_post_rated_approve_trade',
	function () {
		$app = absint( $_GET['app'] ?? 0 );
		check_admin_referer( 'rated_approve_trade_' . $app );
		if ( ! current_user_can( 'edit_shop_orders' ) || 'rated_trade_app' !== get_post_type( $app ) ) {
			wp_die( 'You can\'t approve trade applications.' );
		}
		rated_approve_trade( $app );
		wp_safe_redirect( admin_url( 'edit.php?post_type=rated_trade_app' ) );
		exit;
	}
);
