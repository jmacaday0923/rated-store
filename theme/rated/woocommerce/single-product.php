<?php
/**
 * A product page. The add to cart form is a plain form that WooCommerce
 * handles itself; the shop script only makes it quicker.
 */
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	global $product;

	$standard = rated_standard( $product );
	$rating   = rated_rating( $product );
	$jobs     = rated_product_jobs( $product );
	$specs    = rated_specs( $product );
	$category = get_the_terms( $product->get_id(), 'product_cat' );
	$category = is_array( $category ) ? $category[0] : null;
	$options  = array();

	if ( $product->is_type( 'variable' ) ) {
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation || ! $variation->is_purchasable() ) {
				continue;
			}
			$attributes = $variation->get_attributes();
			$taxonomy   = (string) array_key_first( $attributes );
			$term       = get_term_by( 'slug', $attributes[ $taxonomy ], $taxonomy );
			$options[]  = array(
				'id'       => $variation->get_id(),
				'name'     => $term ? $term->name : $attributes[ $taxonomy ],
				'field'    => 'attribute_' . $taxonomy,
				'slug'     => $attributes[ $taxonomy ],
				'stock'    => $variation->get_stock_quantity(),
				'in_stock' => $variation->is_in_stock(),
			);
		}
		$axis = $options ? wc_attribute_label( str_replace( 'attribute_', '', $options[0]['field'] ) ) : '';
	}
	?>
	<div class="container-page py-8 lg:py-12">
		<nav aria-label="Breadcrumb" class="text-[15px] text-muted">
			<ol class="flex flex-wrap gap-2">
				<li><a class="hover:text-ink" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">All gear</a> <span aria-hidden="true">/</span></li>
				<?php if ( $category ) : ?>
					<li><a class="hover:text-ink" href="<?php echo esc_url( add_query_arg( 'gear', $category->slug, wc_get_page_permalink( 'shop' ) ) ); ?>"><?php echo esc_html( $category->name ); ?></a> <span aria-hidden="true">/</span></li>
				<?php endif; ?>
				<li aria-current="page" class="text-ink"><?php the_title(); ?></li>
			</ol>
		</nav>

		<?php wc_print_notices(); ?>

		<article class="mt-6 grid gap-10 lg:grid-cols-[1.15fr_1fr] lg:gap-16">
			<div class="rd-product-art">
				<img src="<?php echo esc_url( rated_art_url( $product ) ); ?>" alt="<?php echo esc_attr( 'Drawing of the ' . strtolower( $product->get_name() ) ); ?>" width="800" height="600" fetchpriority="high">
			</div>

			<div>
				<p class="flex flex-wrap gap-2">
					<?php if ( $standard ) : ?>
						<span class="rd-label">Tested to <?php echo esc_html( $standard ); ?></span>
					<?php endif; ?>
					<?php if ( $rating ) : ?>
						<span class="rd-label rd-label-yellow"><?php echo esc_html( $rating ); ?></span>
					<?php endif; ?>
				</p>
				<h1 class="mt-4 text-section"><?php the_title(); ?></h1>
				<p class="mt-4 text-[26px] font-semibold" data-product-price><?php echo rated_price_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<p class="mt-1 text-[15px] text-muted">Includes GST. Free courier over $150 in New Zealand.</p>
				<div class="mt-5 max-w-[560px] text-[18px]"><?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?></div>

				<form class="rd-buy mt-8" method="post" action="<?php echo esc_url( $product->get_permalink() ); ?>" enctype="multipart/form-data" data-add-to-cart>
					<?php if ( $options ) : ?>
						<fieldset>
							<legend class="text-[17px] font-semibold"><?php echo esc_html( $axis ); ?></legend>
							<div class="rd-options mt-3">
								<?php foreach ( $options as $option ) : ?>
									<label class="rd-option">
										<input type="radio" name="variation_id" value="<?php echo esc_attr( $option['id'] ); ?>" data-field="<?php echo esc_attr( $option['field'] ); ?>" data-slug="<?php echo esc_attr( $option['slug'] ); ?>" data-stock="<?php echo esc_attr( (string) $option['stock'] ); ?>" <?php disabled( ! $option['in_stock'] ); ?> required>
										<span><?php echo esc_html( $option['name'] ); ?></span>
										<?php if ( ! $option['in_stock'] ) : ?>
											<span class="sr-only">, out of stock</span>
										<?php endif; ?>
									</label>
								<?php endforeach; ?>
							</div>
							<input type="hidden" name="<?php echo esc_attr( $options[0]['field'] ); ?>" value="" data-attribute>
						</fieldset>
						<p class="mt-3 min-h-6 text-[15px] text-muted" aria-live="polite" data-stock-note>Crossed out sizes are sold out.</p>
					<?php else : ?>
						<p class="text-[15px] font-semibold <?php echo $product->is_in_stock() ? 'text-ok' : 'text-alert'; ?>">
							<?php echo esc_html( $product->is_in_stock() ? sprintf( '%d in stock', $product->get_stock_quantity() ) : 'Out of stock' ); ?>
						</p>
					<?php endif; ?>

					<div class="mt-6 flex flex-wrap items-end gap-3">
						<div>
							<label for="rd-qty" class="block text-[15px] font-semibold">Quantity</label>
							<input id="rd-qty" class="rd-qty mt-1.5" type="number" name="quantity" value="1" min="1" max="999" inputmode="numeric">
						</div>
						<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>">
						<button type="submit" class="rd-button rd-button-primary" <?php disabled( ! $product->is_in_stock() ); ?>>Add to cart</button>
					</div>
					<p class="mt-3 min-h-6 text-[15px] font-semibold" role="status" data-cart-status></p>
				</form>

				<?php if ( $jobs ) : ?>
					<section class="mt-10 border-t border-line pt-6" aria-labelledby="jobs-title">
						<h2 id="jobs-title" class="text-[24px]">Rated for these jobs</h2>
						<ul class="mt-3 flex flex-wrap gap-2">
							<?php foreach ( $jobs as $job ) : ?>
								<li><a class="rd-job-link" href="<?php echo esc_url( rated_job_url( $job ) ); ?>"><?php echo esc_html( $job->name ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<?php if ( $specs ) : ?>
					<section class="mt-8 border-t border-line pt-6" aria-labelledby="specs-title">
						<h2 id="specs-title" class="text-[24px]">Specifications</h2>
						<dl class="rd-specs mt-3">
							<?php if ( $standard ) : ?>
								<div><dt>Standard</dt><dd><?php echo esc_html( $standard ); ?></dd></div>
							<?php endif; ?>
							<?php foreach ( $specs as $label => $value ) : ?>
								<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
							<?php endforeach; ?>
						</dl>
					</section>
				<?php endif; ?>
			</div>
		</article>

		<?php
		$related = $jobs ? wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => 4,
				'exclude' => array( $product->get_id() ),
				'orderby' => 'menu_order',
				'order'   => 'ASC',
				'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'rated_job',
						'field'    => 'term_id',
						'terms'    => wp_list_pluck( $jobs, 'term_id' ),
					),
				),
			)
		) : array();
		if ( $related ) :
			?>
			<section class="mt-16 border-t border-line pt-10 lg:mt-24" aria-labelledby="related-title">
				<h2 id="related-title" class="text-[36px]">Also for <?php echo esc_html( $jobs[0]->name ); ?></h2>
				<ul class="rd-grid rd-grid-4 mt-6">
					<?php
					foreach ( $related as $related_product ) {
						$GLOBALS['product'] = $related_product;
						$post_object        = get_post( $related_product->get_id() );
						setup_postdata( $GLOBALS['post'] = $post_object ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
						wc_get_template_part( 'content', 'product' );
					}
					wp_reset_postdata();
					?>
				</ul>
			</section>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
