<?php
// The home page as Elementor data. Layout and type come from the theme's
// classes; the words, links and order are normal Elementor settings.
defined( 'ABSPATH' ) || exit;

$rd_id = 0;
$id    = function () use ( &$rd_id ) {
	return substr( md5( 'rated-' . ( ++$rd_id ) ), 0, 7 );
};

// Containers take css_classes; widgets take _css_classes.
$box = fn( array $settings, array $children, bool $inner = true ) => array(
	'id'       => $id(),
	'elType'   => 'container',
	'isInner'  => $inner,
	'settings' => array_merge( array( 'content_width' => 'full' ), $settings ),
	'elements' => $children,
);

$section = fn( string $title, string $anchor, string $classes, array $children, array $extra = array() ) => $box(
	array_merge(
		array_filter(
			array(
				'_title'      => $title,
				'html_tag'    => 'section',
				'_element_id' => $anchor,
				'css_classes' => "rd-section {$classes}",
			)
		),
		$extra
	),
	array( $box( array( 'css_classes' => 'rd-page' ), $children ) ),
	false
);

$widget = fn( string $type, array $settings ) => array(
	'id'         => $id(),
	'elType'     => 'widget',
	'widgetType' => $type,
	'settings'   => $settings,
	'elements'   => array(),
);

$heading = fn( string $title, string $tag, string $classes ) => $widget(
	'heading',
	array(
		'title'        => $title,
		'header_size'  => $tag,
		'_css_classes' => $classes,
	)
);

$text = fn( string $html, string $classes ) => $widget(
	'text-editor',
	array(
		'editor'       => $html,
		'_css_classes' => $classes,
	)
);

$button = fn( string $label, string $url, string $variant = 'primary' ) => $widget(
	'button',
	array(
		'text'         => $label,
		'link'         => array( 'url' => $url, 'is_external' => '', 'nofollow' => '' ),
		'size'         => 'sm',
		'_css_classes' => "rd-btn rd-btn-{$variant}",
	)
);

$eyebrow = fn( string $label ) => $text( "<p>{$label}</p>", 'rd-eyebrow' );

$section_heading = fn( string $label, string $title, string $intro ) => $box(
	array( 'css_classes' => 'rd-heading-row' ),
	array(
		$eyebrow( $label ),
		$heading( $title, 'h2', 'rd-section-title' ),
		$text( "<p>{$intro}</p>", 'rd-intro' ),
	)
);

$point = fn( string $label, string $title, string $body ) => $box(
	array( 'css_classes' => 'rd-point' ),
	array(
		$text( "<p><span class=\"rd-label\">{$label}</span></p>", 'rd-point-label' ),
		$heading( $title, 'h3', 'rd-point-title' ),
		$text( "<p>{$body}</p>", 'rd-point-text' ),
	)
);

$shop  = '/shop/';
$photo = (int) ( get_option( 'rated_photos' )['hero'] ?? 0 );

// The hero photo is an Elementor background, so it can be changed in the editor.
$hero_background = $photo ? array(
	'background_background'                  => 'classic',
	'background_image'                       => array( 'id' => $photo, 'url' => wp_get_attachment_image_url( $photo, 'full' ) ),
	'background_image_mobile'                => array( 'id' => $photo, 'size' => 'medium_large', 'url' => wp_get_attachment_image_url( $photo, 'medium_large' ) ),
	'background_position'                    => 'center right',
	'background_size'                        => 'cover',
	'background_repeat'                      => 'no-repeat',
	'background_overlay_background'          => 'gradient',
	'background_overlay_color'               => '#17191b',
	'background_overlay_color_stop'          => array( 'unit' => '%', 'size' => 35 ),
	'background_overlay_color_b'             => 'rgba(23, 25, 27, 0.35)',
	'background_overlay_color_b_stop'        => array( 'unit' => '%', 'size' => 100 ),
	'background_overlay_gradient_type'       => 'linear',
	'background_overlay_gradient_angle'      => array( 'unit' => 'deg', 'size' => 90 ),
	'background_overlay_gradient_angle_mobile' => array( 'unit' => 'deg', 'size' => 180 ),
) : array();

return array(
	$section(
		'Hero',
		'',
		'rd-hero',
		array(
			$box(
				array( 'css_classes' => 'rd-hero-copy' ),
				array(
					$eyebrow( 'Safety gear and workwear for New Zealand and Australia' ),
					$heading( 'Gear rated for the job you\'re doing.', 'h1', 'rd-hero-title' ),
					$text( '<p>Tell us the job and we\'ll show you the kit for it. Every product shows the standard it\'s tested to, so you know it\'ll pass on site.</p>', 'rd-hero-text' ),
					$box(
						array( 'css_classes' => 'rd-actions' ),
						array(
							$button( 'Find your kit', '#jobs' ),
							$button( 'Browse all gear', $shop, 'light' ),
						)
					),
				)
			),
		),
		$hero_background
	),
	$section(
		'Job finder',
		'jobs',
		'',
		array(
			$section_heading( 'Shop by job', 'Pick the job. Get the kit.', 'Each kit is the gear a site would expect for that kind of work. The main items are ticked for you.' ),
			$widget( 'rated-job-finder', array() ),
		)
	),
	$section(
		'Labels',
		'labels',
		'rd-section-paper',
		array(
			$section_heading( 'How to read a product', 'Every label means something.', 'No vague claims. Three things on every product tell you if it\'s right for you.' ),
			$box(
				array( 'css_classes' => 'rd-points' ),
				array(
					$point( 'AS/NZS 1801', 'The standard', 'The Australian and New Zealand standard the product is tested to. Site managers check for it.' ),
					$point( 'Class 5', 'The rating', 'How much protection it gives within that standard, such as the noise class of earmuffs or the cut level of gloves.' ),
					$point( 'Roadwork', 'The jobs', 'The kinds of work it\'s rated for. Filter the shop by job and you only see gear that fits.' ),
				)
			),
		)
	),
	$section(
		'Types of gear',
		'gear',
		'',
		array(
			$section_heading( 'Shop by type', 'Or go straight to the gear.', 'Seven kinds of protection, from hard hats to harnesses.' ),
			$widget( 'rated-gear-types', array() ),
		)
	),
	$section(
		'Trade',
		'trade',
		'rd-section-yellow',
		array(
			$box(
				array( 'css_classes' => 'rd-trade' ),
				array(
					$box(
						array( 'css_classes' => 'rd-trade-copy' ),
						array(
							$heading( 'Buying for a crew?', 'h2', 'rd-section-title' ),
							$text( '<p>Trade accounts see trade prices on every product, 15% off most gear, and can ask for a quote on a full order before they pay.</p>', 'rd-intro' ),
						)
					),
					$button( 'About trade accounts', '/trade-accounts/', 'dark' ),
				)
			),
		)
	),
);
