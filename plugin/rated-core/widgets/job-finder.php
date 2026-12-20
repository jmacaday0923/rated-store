<?php
namespace Rated\Widgets;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

/**
 * Pick a job, see the kit rated for it, add the kit in one go.
 * Switching jobs is plain radio buttons and CSS; adding works as a form post too.
 */
class Job_Finder extends Widget_Base {
	public function get_name() {
		return 'rated-job-finder';
	}

	public function get_title() {
		return 'Job finder';
	}

	public function get_icon() {
		return 'eicon-tabs';
	}

	public function get_categories() {
		return array( 'rated' );
	}

	public function get_script_depends() {
		return array( 'rated-shop' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => 'Wording' ) );
		$this->add_control( 'question', array( 'label' => 'Question', 'type' => Controls_Manager::TEXT, 'default' => 'What\'s the job?' ) );
		$this->add_control( 'kit_title', array( 'label' => 'Kit heading', 'type' => Controls_Manager::TEXT, 'default' => 'The kit for {job}', 'description' => '{job} is replaced with the job\'s name.' ) );
		$this->add_control( 'button', array( 'label' => 'Button', 'type' => Controls_Manager::TEXT, 'default' => 'Add the kit to cart' ) );
		$this->add_control( 'note', array( 'label' => 'Note', 'type' => Controls_Manager::TEXT, 'default' => 'Untick anything you already have.' ) );
		$this->end_controls_section();
	}

	/** Products for a job, with the first of each type of gear ticked. */
	private function kit( \WP_Term $job ): array {
		$products = wc_get_products(
			array(
				'status'    => 'publish',
				'limit'     => -1,
				'orderby'   => 'menu_order',
				'order'     => 'ASC',
				'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'taxonomy' => 'rated_job', 'field' => 'term_id', 'terms' => $job->term_id ),
				),
			)
		);
		$seen = array();
		$kit  = array();
		foreach ( $products as $product ) {
			$category = $product->get_category_ids()[0] ?? 0;
			$kit[]    = array( 'product' => $product, 'ticked' => ! isset( $seen[ $category ] ) && $product->is_in_stock() );
			$seen[ $category ] = true;
		}
		return $kit;
	}

	protected function render() {
		$jobs = get_terms( array( 'taxonomy' => 'rated_job', 'hide_empty' => true, 'orderby' => 'term_id' ) );
		if ( is_wp_error( $jobs ) || ! $jobs ) {
			return;
		}
		$settings = $this->get_settings_for_display();
		$uid      = 'finder-' . $this->get_id();
		?>
		<div class="rd-finder" id="<?php echo esc_attr( $uid ); ?>">
			<style>
				<?php foreach ( $jobs as $job ) : ?>
					#<?php echo esc_attr( $uid ); ?>:has(input[value="<?php echo esc_attr( $job->slug ); ?>"]:checked) [data-kit="<?php echo esc_attr( $job->slug ); ?>"] { display: block; }
				<?php endforeach; ?>
			</style>
			<fieldset class="rd-finder-jobs">
				<legend class="rd-finder-question"><?php echo esc_html( $settings['question'] ); ?></legend>
				<?php foreach ( $jobs as $index => $job ) : ?>
					<label class="rd-finder-job">
						<input type="radio" name="<?php echo esc_attr( $uid ); ?>-job" value="<?php echo esc_attr( $job->slug ); ?>" <?php checked( 0 === $index ); ?>>
						<span class="rd-finder-job-name"><?php echo esc_html( $job->name ); ?></span>
						<span class="rd-finder-job-text"><?php echo esc_html( $job->description ); ?></span>
					</label>
				<?php endforeach; ?>
			</fieldset>

			<div class="rd-finder-kits">
				<?php foreach ( $jobs as $job ) : ?>
					<?php $kit = $this->kit( $job ); ?>
					<form class="rd-kit" method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>" data-kit="<?php echo esc_attr( $job->slug ); ?>">
						<?php wp_nonce_field( 'rated_kit', 'rated_kit_nonce' ); ?>
						<?php
						$photo = (int) get_term_meta( $job->term_id, 'photo', true );
						if ( $photo ) {
							echo wp_get_attachment_image( $photo, 'large', false, array( 'class' => 'rd-kit-photo', 'loading' => 'lazy', 'sizes' => '(min-width: 1024px) 760px, calc(100vw - 40px)' ) );
						}
						?>
						<div class="rd-kit-head">
							<h3 class="rd-kit-title"><?php echo esc_html( str_replace( '{job}', $job->name, $settings['kit_title'] ) ); ?></h3>
							<p class="text-[15px] text-muted"><?php echo esc_html( $settings['note'] ); ?></p>
						</div>
						<ul class="rd-kit-list">
							<?php foreach ( $kit as $item ) : ?>
								<?php
								$product = $item['product'];
								$field   = 'kit-' . $job->slug . '-' . $product->get_id();
								?>
								<li class="rd-kit-item">
									<input id="<?php echo esc_attr( $field ); ?>" type="checkbox" name="items[]" value="<?php echo esc_attr( $product->get_id() ); ?>" <?php checked( $item['ticked'] ); ?> <?php disabled( ! $product->is_in_stock() ); ?> data-kit-item>
									<img src="<?php echo esc_url( rated_art_url( $product ) ); ?>" alt="" width="80" height="60" loading="lazy">
									<div class="min-w-0">
										<label for="<?php echo esc_attr( $field ); ?>" class="rd-kit-name"><?php echo esc_html( $product->get_name() ); ?></label>
										<p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
											<span class="rd-label"><?php echo esc_html( rated_standard( $product ) ); ?></span>
											<span class="text-[16px] font-semibold"><?php echo rated_price_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
										</p>
									</div>
									<?php if ( $product->is_type( 'variable' ) ) : ?>
										<?php
										$axis = (string) array_key_first( $product->get_variation_attributes() );
										?>
										<div class="rd-kit-size">
											<label class="sr-only" for="<?php echo esc_attr( $field ); ?>-size"><?php echo esc_html( wc_attribute_label( $axis ) . ' for ' . $product->get_name() ); ?></label>
											<select id="<?php echo esc_attr( $field ); ?>-size" class="rd-select" name="variation[<?php echo esc_attr( $product->get_id() ); ?>]" data-kit-size="<?php echo esc_attr( strtolower( wc_attribute_label( $axis ) ) ); ?>">
												<option value=""><?php echo esc_html( wc_attribute_label( $axis ) ); ?></option>
												<?php foreach ( $product->get_children() as $child_id ) : ?>
													<?php
													$variation = wc_get_product( $child_id );
													$slug      = $variation ? (string) current( $variation->get_attributes() ) : '';
													$term      = get_term_by( 'slug', $slug, $axis );
													?>
													<?php if ( $variation && $variation->is_in_stock() ) : ?>
														<option value="<?php echo esc_attr( $child_id ); ?>"><?php echo esc_html( $term ? $term->name : $slug ); ?></option>
													<?php endif; ?>
												<?php endforeach; ?>
											</select>
										</div>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
						<div class="rd-kit-foot">
							<button type="submit" class="rd-button rd-button-primary" name="rated_kit" value="1" data-kit-button><?php echo esc_html( $settings['button'] ); ?></button>
							<a class="rd-text-link" href="<?php echo esc_url( rated_job_url( $job ) ); ?>">See all gear for this job</a>
							<p class="w-full text-[15px] font-semibold" role="status" data-kit-status></p>
						</div>
					</form>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
