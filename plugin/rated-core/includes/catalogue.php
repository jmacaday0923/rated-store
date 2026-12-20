<?php
// Jobs: the main way to shop. A product can belong to several jobs.
defined( 'ABSPATH' ) || exit;

function rated_register_jobs() {
	register_taxonomy(
		'rated_job',
		'product',
		array(
			'labels'            => array(
				'name'          => 'Jobs',
				'singular_name' => 'Job',
				'menu_name'     => 'Jobs',
				'all_items'     => 'All jobs',
				'edit_item'     => 'Edit job',
				'add_new_item'  => 'Add new job',
				'search_items'  => 'Search jobs',
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'job' ),
		)
	);
}
add_action( 'init', 'rated_register_jobs' );

/** The standard each product is tested against, from its Standard attribute. */
function rated_standard( WC_Product $product ): string {
	$parent = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
	return $parent ? (string) $parent->get_attribute( 'pa_standard' ) : '';
}

/** Short rating text such as "Class D/N" or "Cut level C". */
function rated_rating( WC_Product $product ): string {
	$id = $product->get_parent_id() ?: $product->get_id();
	return (string) get_post_meta( $id, 'rating', true );
}
