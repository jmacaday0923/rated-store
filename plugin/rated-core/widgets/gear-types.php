<?php
namespace Rated\Widgets;

use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

/** Links to each type of gear, drawn from the shop's categories. */
class Gear_Types extends Widget_Base {
	public function get_name() {
		return 'rated-gear-types';
	}

	public function get_title() {
		return 'Types of gear';
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_categories() {
		return array( 'rated' );
	}

	protected function render() {
		$categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
		if ( is_wp_error( $categories ) || ! $categories ) {
			return;
		}
		usort( $categories, fn( $a, $b ) => $a->term_id <=> $b->term_id );
		?>
		<ul class="rd-types">
			<?php foreach ( $categories as $category ) : ?>
				<?php $first = wc_get_products( array( 'category' => array( $category->slug ), 'limit' => 1, 'orderby' => 'menu_order', 'order' => 'ASC' ) ); ?>
				<li>
					<a class="rd-type" href="<?php echo esc_url( add_query_arg( 'gear', $category->slug, wc_get_page_permalink( 'shop' ) ) ); ?>">
						<?php if ( $first ) : ?>
							<img src="<?php echo esc_url( rated_art_url( $first[0] ) ); ?>" alt="" width="160" height="120" loading="lazy">
						<?php endif; ?>
						<span class="rd-type-name"><?php echo esc_html( $category->name ); ?></span>
						<span class="text-[15px] text-muted"><?php echo esc_html( sprintf( _n( '%d product', '%d products', $category->count, 'rated' ), $category->count ) ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}
}
