<?php
/**
 * The shop: filter on the side, products on the right.
 * The filter is a plain form, so it works before the script loads.
 */
defined( 'ABSPATH' ) || exit;
get_header();

$chosen_jobs = rated_chosen( 'job' );
$single_job  = 1 === count( $chosen_jobs ) ? get_term_by( 'slug', $chosen_jobs[0], 'rated_job' ) : null;
$title       = $single_job ? $single_job->name : 'All gear';
$total       = (int) $GLOBALS['wp_query']->found_posts;
?>
<div class="container-page py-10 lg:py-14" data-shop>
	<header class="max-w-[760px]">
		<p class="font-mono text-[13px] tracking-[0.08em] text-muted uppercase">Shop</p>
		<h1 class="mt-2 text-section" data-shop-title><?php echo esc_html( $title ); ?></h1>
		<p class="mt-4 text-[18px] text-muted" data-shop-intro><?php echo esc_html( $single_job ? $single_job->description . ' Here\'s the gear rated for it.' : 'Every product shows the standard it\'s tested against. Pick a job to see only what you need.' ); ?></p>
	</header>

	<div class="mt-10 grid gap-10 lg:grid-cols-[260px_1fr] lg:gap-12">
		<form method="get" action="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="rd-filter" data-filter aria-label="Filter the gear">
			<details class="rd-filter-toggle" data-filter-toggle open>
				<summary class="rd-button rd-button-quiet w-full lg:hidden">Filter</summary>
				<div class="rd-filter-groups">
					<?php foreach ( rated_filter_groups() as $group => $config ) : ?>
						<?php
						$terms = rated_filter_terms( $config['taxonomy'] );
						if ( ! $terms ) {
							continue;
						}
						$chosen = rated_chosen( $group );
						?>
						<fieldset class="rd-filter-group">
							<legend><?php echo esc_html( $config['label'] ); ?></legend>
							<input type="hidden" name="<?php echo esc_attr( $group ); ?>" value="<?php echo esc_attr( implode( ',', $chosen ) ); ?>" data-filter-value>
							<div class="<?php echo 'size' === $group ? 'rd-filter-chips' : 'rd-filter-list'; ?>">
								<?php foreach ( $terms as $term ) : ?>
									<label class="<?php echo 'size' === $group ? 'rd-chip' : 'rd-check'; ?>">
										<input type="checkbox" value="<?php echo esc_attr( $term->slug ); ?>" data-group="<?php echo esc_attr( $group ); ?>" <?php checked( in_array( $term->slug, $chosen, true ) ); ?>>
										<span><?php echo esc_html( $term->name ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</fieldset>
					<?php endforeach; ?>
					<fieldset class="rd-filter-group">
						<legend>Sort</legend>
						<?php $orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'menu_order'; // phpcs:ignore WordPress.Security.NonceVerification ?>
						<label class="sr-only" for="rd-sort">Sort by</label>
						<select id="rd-sort" name="orderby" class="rd-select" data-filter-sort>
							<option value="menu_order" <?php selected( $orderby, 'menu_order' ); ?>>By type of gear</option>
							<option value="price" <?php selected( $orderby, 'price' ); ?>>Price, low to high</option>
							<option value="price-desc" <?php selected( $orderby, 'price-desc' ); ?>>Price, high to low</option>
						</select>
					</fieldset>
					<noscript><button type="submit" class="rd-button rd-button-dark mt-6 w-full">Show results</button></noscript>
				</div>
			</details>
		</form>

		<section aria-labelledby="results-title" data-results>
			<div class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
				<h2 id="results-title" class="font-sans text-[17px] font-semibold tracking-normal normal-case" aria-live="polite" data-results-count>
					<?php echo esc_html( sprintf( _n( '%d product', '%d products', $total, 'rated' ), $total ) ); ?>
				</h2>
				<?php if ( rated_has_filters() ) : ?>
					<ul class="flex flex-wrap gap-2" aria-label="Your choices">
						<?php foreach ( rated_filter_groups() as $group => $config ) : ?>
							<?php foreach ( rated_chosen( $group ) as $slug ) : ?>
								<?php $term = get_term_by( 'slug', $slug, $config['taxonomy'] ); ?>
								<?php if ( $term ) : ?>
									<li><a class="rd-chosen" href="<?php echo esc_url( rated_filter_url( $group, $slug ) ); ?>" data-remove="<?php echo esc_attr( $group . ':' . $slug ); ?>"><?php echo esc_html( $term->name ); ?> <span aria-hidden="true">&times;</span><span class="sr-only">, remove</span></a></li>
								<?php endif; ?>
							<?php endforeach; ?>
						<?php endforeach; ?>
						<li><a class="rd-clear" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" data-clear>Clear all</a></li>
					</ul>
				<?php endif; ?>
			</div>

			<?php if ( woocommerce_product_loop() ) : ?>
				<ul class="rd-grid mt-6">
					<?php
					while ( have_posts() ) :
						the_post();
						wc_get_template_part( 'content', 'product' );
					endwhile;
					?>
				</ul>
				<?php woocommerce_pagination(); ?>
			<?php else : ?>
				<div class="mt-10 rounded-card border border-line bg-card p-8">
					<p class="text-[19px] font-semibold">Nothing matches all of those.</p>
					<p class="mt-2 text-muted">Try removing a choice, or <a class="font-semibold underline underline-offset-2" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">see all gear</a>.</p>
				</div>
			<?php endif; ?>
		</section>
	</div>
</div>
<?php
get_footer();
