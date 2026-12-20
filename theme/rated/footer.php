<?php defined( 'ABSPATH' ) || exit; ?>
</main>
<footer class="bg-ink text-white">
	<div class="container-page grid gap-10 py-14 md:grid-cols-[1.4fr_1fr_1fr] lg:py-18">
		<div>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="rd-logo" aria-label="Rated, home">
				<span class="rd-logo-mark" aria-hidden="true">R</span>
				<span aria-hidden="true">Rated</span>
			</a>
			<p class="mt-5 max-w-[380px] text-white/75">Safety gear and workwear, sorted by the job. A demo store with made-up products, built to show how a real one could work.</p>
		</div>
		<nav aria-label="Shop">
			<h2 class="rd-footer-title">Shop</h2>
			<ul class="mt-4 space-y-2.5">
				<?php foreach ( rated_main_links() as $link ) : ?>
					<li><a href="<?php echo esc_url( $link['url'] ); ?>" class="rd-footer-link"><?php echo esc_html( $link['label'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<div>
			<h2 class="rd-footer-title">About this demo</h2>
			<ul class="mt-4 space-y-2.5">
				<li><a href="<?php echo esc_url( rated_case_study_url() ); ?>" class="rd-footer-link">How it was built</a></li>
				<li><a href="https://github.com/jmacaday0923/rated-store" class="rd-footer-link">Code on GitHub</a></li>
				<li><a href="https://johnmacaday.com" class="rd-footer-link">John Macaday, web developer</a></li>
			</ul>
		</div>
	</div>
	<p class="container-page border-t border-white/15 py-6 text-[14px] text-white/60">Rated is a concept. Products, prices and stock are made up, and no orders are filled.</p>
</footer>
<?php wp_footer(); ?>
</body>
</html>
