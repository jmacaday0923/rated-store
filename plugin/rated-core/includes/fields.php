<?php
// Product details that are shown but not filtered on.
defined( 'ABSPATH' ) || exit;

add_action(
	'acf/include_fields',
	function () {
		acf_add_local_field_group(
			array(
				'key'                   => 'group_rated_product',
				'title'                 => 'Rated details',
				'fields'                => array(
					array(
						'key'          => 'field_rated_rating',
						'name'         => 'rating',
						'label'        => 'Rating',
						'type'         => 'text',
						'instructions' => 'The short rating printed on the label, such as "Class D/N" or "Cut level C".',
					),
					array(
						'key'          => 'field_rated_specs',
						'name'         => 'specs',
						'label'        => 'Specifications',
						'type'         => 'textarea',
						'rows'         => 6,
						'instructions' => 'One per line, as "Label: value".',
					),
					array(
						'key'          => 'field_rated_illustration',
						'name'         => 'illustration',
						'label'        => 'Illustration',
						'type'         => 'text',
						'instructions' => 'The file name of the drawing in the plugin, without .svg.',
					),
					array(
						'key'          => 'field_rated_trade_discount',
						'name'         => 'trade_discount',
						'label'        => 'Trade discount (%)',
						'type'         => 'number',
						'min'          => 0,
						'max'          => 60,
						'instructions' => 'Leave empty to use the store-wide trade discount.',
					),
				),
				'location'              => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'product',
						),
					),
				),
				'position'              => 'normal',
				'show_in_rest'          => 1,
			)
		);
	}
);

/** Specs as label => value pairs. */
function rated_specs( WC_Product $product ): array {
	$id    = $product->get_parent_id() ?: $product->get_id();
	$specs = array();
	foreach ( preg_split( '/\R/', (string) get_post_meta( $id, 'specs', true ) ) as $line ) {
		if ( str_contains( $line, ':' ) ) {
			[ $label, $value ]              = array_map( 'trim', explode( ':', $line, 2 ) );
			$specs[ $label ] = $value;
		}
	}
	return $specs;
}

// A photo for each job, shown at the top of its kit in the job finder.
add_action(
	'acf/include_fields',
	function () {
		acf_add_local_field_group(
			array(
				'key'      => 'group_rated_job',
				'title'    => 'Job photo',
				'fields'   => array(
					array(
						'key'           => 'field_rated_job_photo',
						'name'          => 'photo',
						'label'         => 'Photo',
						'type'          => 'image',
						'return_format' => 'id',
						'preview_size'  => 'medium',
						'instructions'  => 'A wide photo of the work, at least 960 pixels across. No brand logos.',
					),
				),
				'location' => array(
					array(
						array(
							'param'    => 'taxonomy',
							'operator' => '==',
							'value'    => 'rated_job',
						),
					),
				),
			)
		);
	}
);

