<?php
/**
 * A product card in the shop grid.
 */
defined( 'ABSPATH' ) || exit;

global $product;
if ( ! $product instanceof WC_Product || ! $product->is_visible() ) {
	return;
}
$standard = rated_standard( $product );
$rating   = rated_rating( $product );
?>
<li class="rd-card">
	<div class="rd-card-art">
		<img src="<?php echo esc_url( rated_art_url( $product ) ); ?>" alt="" width="400" height="300" loading="lazy" decoding="async">
	</div>
	<div class="rd-card-body">
		<p class="flex flex-wrap gap-1.5">
			<?php if ( $standard ) : ?>
				<span class="rd-label"><?php echo esc_html( $standard ); ?></span>
			<?php endif; ?>
			<?php if ( $rating ) : ?>
				<span class="rd-label rd-label-yellow"><?php echo esc_html( $rating ); ?></span>
			<?php endif; ?>
		</p>
		<h3 class="rd-card-title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h3>
		<p class="rd-card-price"><?php echo rated_price_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
		<?php if ( ! $product->is_in_stock() ) : ?>
			<p class="mt-1 text-[15px] font-semibold text-alert">Out of stock</p>
		<?php endif; ?>
	</div>
</li>
