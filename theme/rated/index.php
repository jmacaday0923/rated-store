<?php
defined( 'ABSPATH' ) || exit;
get_header();

if ( have_posts() ) :
	while ( have_posts() ) :
		the_post();
		$is_elementor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->documents->get( get_the_ID() )?->is_built_with_elementor();
		if ( $is_elementor ) :
			the_content();
		elseif ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) :
			?>
			<article class="container-page rd-store-page py-12 lg:py-16">
				<h1 class="rd-page-title"><?php the_title(); ?></h1>
				<div class="mt-8"><?php the_content(); ?></div>
			</article>
			<?php
		else :
			?>
			<article class="container-page py-14 lg:py-20">
				<h1 class="rd-page-title"><?php the_title(); ?></h1>
				<div class="rd-prose mt-8"><?php the_content(); ?></div>
			</article>
			<?php
		endif;
	endwhile;
else :
	?>
	<section class="container-page py-20">
		<h1 class="rd-page-title">This page isn't here.</h1>
		<p class="mt-5 text-lg">The link may be old or mistyped.</p>
		<p class="mt-8"><a class="rd-button rd-button-primary" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Browse all gear</a></p>
	</section>
	<?php
endif;

get_footer();
