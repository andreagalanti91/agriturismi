<?php
/**
 * GALLERIA  [agb_gallery]
 * =======================
 * Più foto insieme, in griglia regolare o a mosaico. Un clic apre la foto
 * grande (senza librerie esterne, con il visualizzatore in blocks.js).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'agb_gallery', 'agb_render_gallery' );

function agb_render_gallery( $atts ) {
	$atts = shortcode_atts(
		array_merge(
			array(
				'kicker'   => '',
				'title'    => '',
				'intro'    => '',
				'images'   => '',
				'columns'  => '3',
				'layout'   => 'grid',
				'image_ratio' => '4-3',
				'captions' => '',
				'lightbox' => 'yes',
			),
			agb_common_defaults()
		),
		$atts,
		'agb_gallery'
	);
	$ids = array_filter( array_map( 'absint', explode( ',', $atts['images'] ) ) );
	if ( ! $ids ) {
		return '';
	}
	$ratio = 'mosaic' === $atts['layout'] ? '' : ' agb-ratio--' . sanitize_html_class( $atts['image_ratio'] );
	$list  = '<ul class="agb-gallery__grid">';
	foreach ( $ids as $id ) {
		$img = agb_image( $id, 'large' );
		if ( ! $img ) {
			continue;
		}
		$full    = agb_image_url( $id, 'full' );
		$caption = $atts['captions'] ? wp_get_attachment_caption( $id ) : '';
		$inner   = '<div class="agb-frame' . $ratio . '">' . $img . '</div>';
		if ( 'yes' === $atts['lightbox'] && $full ) {
			$inner = '<a class="agb-gallery__open" href="' . esc_url( $full ) . '" data-agb-lightbox>' . $inner . '</a>';
		}
		$list .= '<li class="agb-gallery__item"><figure>' . $inner;
		if ( $caption ) {
			$list .= '<figcaption class="agb-caption">' . esc_html( $caption ) . '</figcaption>';
		}
		$list .= '</figure></li>';
	}
	$list .= '</ul>';

	return agb_section_open( 'gallery', $atts, array( 'agb-gallery--' . sanitize_html_class( $atts['layout'] ), 'agb-gallery--cols-' . absint( $atts['columns'] ) ) )
		. agb_header( $atts['kicker'], $atts['title'], $atts['intro'] )
		. $list
		. agb_section_close();
}

add_action(
	'vc_before_init',
	function () {
		vc_map(
			agb_vc_defaults(
				array(
					'name'        => 'Galleria',
					'base'        => 'agb_gallery',
					'description' => 'Foto in griglia o a mosaico, si ingrandiscono al clic',
					'params'      => array_merge(
						array(
							array( 'type' => 'textfield', 'heading' => 'Occhiello', 'param_name' => 'kicker' ),
							array( 'type' => 'textfield', 'heading' => 'Titolo', 'param_name' => 'title', 'admin_label' => true ),
							array( 'type' => 'textarea', 'heading' => 'Introduzione', 'param_name' => 'intro' ),
							array( 'type' => 'attach_images', 'heading' => 'Foto', 'param_name' => 'images', 'description' => 'Trascinale per cambiare l\'ordine.' ),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Disposizione',
								'param_name' => 'layout',
								'value'      => array(
									'Griglia regolare' => 'grid',
									'Mosaico (alcune foto più grandi)' => 'mosaic',
									'Striscia scorrevole' => 'strip',
								),
								'std'        => 'grid',
								'group'      => 'Stile',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Colonne',
								'param_name' => 'columns',
								'value'      => array( '2' => '2', '3' => '3', '4' => '4' ),
								'std'        => '3',
								'group'      => 'Stile',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Proporzioni (griglia e striscia)',
								'param_name' => 'image_ratio',
								'value'      => agb_ratio_options(),
								'std'        => '4-3',
								'group'      => 'Stile',
							),
							array(
								'type'        => 'checkbox',
								'heading'     => 'Mostra le didascalie',
								'param_name'  => 'captions',
								'value'       => array( 'Sì' => 'yes' ),
								'description' => 'Le didascalie si scrivono nella Libreria media.',
								'group'       => 'Stile',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Ingrandimento al clic',
								'param_name' => 'lightbox',
								'value'      => array( 'Sì' => 'yes', 'No' => 'no' ),
								'std'        => 'yes',
								'group'      => 'Stile',
							),
						),
						agb_common_params()
					),
				)
			)
		);
	}
);
