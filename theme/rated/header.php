<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:bg-yellow focus:px-4 focus:py-2 focus:text-ink">Skip to content</a>
<p class="bg-yellow px-4 py-2 text-center text-[14px] leading-5 text-ink">
	Demo store by John Macaday. Nothing here is for sale and no payment is taken.
	<a href="<?php echo esc_url( rated_case_study_url() ); ?>" class="font-semibold underline underline-offset-2">How it was built</a>
</p>
<?php if ( function_exists( 'rated_trade_preview' ) && rated_trade_preview() ) : ?>
	<div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 bg-steel px-4 py-2 text-center text-[14px] leading-5 text-white">
		<span><span class="rd-trade-tag">Trade</span> You're seeing trade prices for this visit.</span>
		<?php echo rated_trade_preview_button( 'font-semibold underline underline-offset-2' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
<?php endif; ?>
<header class="sticky top-0 z-40 bg-ink text-white">
	<div class="container-page flex h-16 items-center justify-between gap-6 lg:h-[72px]">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="rd-logo" aria-label="Rated, home">
			<span class="rd-logo-mark" aria-hidden="true">R</span>
			<span aria-hidden="true">Rated</span>
		</a>
		<nav aria-label="Main" class="hidden lg:block">
			<ul class="flex items-center gap-9">
				<?php foreach ( rated_main_links() as $link ) : ?>
					<li><a href="<?php echo esc_url( $link['url'] ); ?>" class="rd-nav-link"><?php echo esc_html( $link['label'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<div class="flex items-center gap-2">
			<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="rd-icon-link">
				<?php echo rated_icon( 'account' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="sr-only"><?php echo is_user_logged_in() ? 'Your account' : 'Log in'; ?></span>
			</a>
			<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="rd-cart-link" data-cart-link>
				<?php echo rated_icon( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="sr-only">Cart,</span>
				<span data-cart-count><?php echo esc_html( rated_cart_count() ); ?></span>
				<span class="sr-only">items</span>
			</a>
			<details class="rd-menu lg:hidden">
				<summary class="rd-icon-link">
					<?php echo rated_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="sr-only">Menu</span>
				</summary>
				<nav aria-label="Main" class="rd-menu-panel">
					<ul>
						<?php foreach ( rated_main_links() as $link ) : ?>
							<li><a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			</details>
		</div>
	</div>
</header>
<main id="main">
