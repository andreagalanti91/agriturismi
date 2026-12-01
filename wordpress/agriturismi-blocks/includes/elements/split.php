<?php
/**
 * TESTO E IMMAGINE  [agb_split]
 * =============================
 * Immagine da una parte, testo dall'altra. La posizione si sceglie con un
 * menu: alternando sinistra e destra si costruiscono pagine come
 * "Il ristorante", "La spa", "La storia".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'agb_split', 'agb_render_split' );

function agb_render_split( $atts, $content = '' ) {
	$atts = shortcode_atts(
		array_merge(
			array(
				'image'          => '',
				'image_position' => 'left',
				'image_ratio'    => '4-3',
				'image_width'    => '50',
				'image_style'    => 'plain',
				'caption'        => '',
				'kicker'         => '',
				'title'          => '',
				'title_tag'      => 'h2',
				'details'        => '',
				'link'           => '',
				'link_style'     => 'button',
				'link2'          => '',
				'valign'         => 'center',
				'mobile_order'   => 'image-first',
			),
			agb_common_defaults()
		),
		$atts,
		'agb_split'
	);

	$classes = array(
		'agb-split--img-' . sanitize_html_class( $atts['image_position'] ),
		'agb-split--w' . absint( $atts['image_width'] ),
		'agb-split--' . sanitize_html_class( $atts['valign'] ),
		'agb-split--' . sanitize_html_class( $atts['mobile_order'] ),
		'agb-split--' . sanitize_html_class( $atts['image_style'] ),
	);

	$media = '';
	if ( $atts['image'] ) {
		$media  = '<figure class="agb-split__media">';
		$media .= '<div class="agb-frame agb-ratio--' . sanitize_html_class( $atts['image_ratio'] ) . '">' . agb_image( $atts['image'], 'large' ) . '</div>';
		if ( trim( $atts['caption'] ) ) {
			$media .= '<figcaption class="agb-caption">' . esc_html( $atts['caption'] ) . '</figcaption>';
		}
		$media .= '</figure>';
	}

	$body  = '<div class="agb-split__body">';
	$body .= agb_header( $atts['kicker'], $atts['title'], '', $atts['title_tag'] );
	$text  = agb_rich_text( $content );
	if ( $text ) {
		$body .= '<div class="agb-text">' . $text . '</div>';
	}
	$body .= agb_details( $atts['details'] );
	$body .= agb_actions(
		array(
			agb_link_html( $atts['link'], $atts['link_style'] ),
			agb_link_html( $atts['link2'], 'text' ),
		)
	);
	$body .= '</div>';

	return agb_section_open( 'split', $atts, $classes )
		. '<div class="agb-split__grid">' . $media . $body . '</div>'
		. agb_section_close();
}

/** Piccolo elenco di dettagli, uno per riga (es. "4 ospiti", "45 m²"). */
function agb_details( $raw ) {
	$lines = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n|,,/', (string) $raw ) ) );
	if ( ! $lines ) {
		return '';
	}
	$html = '<ul class="agb-details">';
	foreach ( $lines as $line ) {
		$html .= '<li>' . esc_html( $line ) . '</li>';
	}
	return $html . '</ul>';
}

add_action(
	'vc_before_init',
	function () {
		vc_map(
			agb_vc_defaults(
				array(
					'name'        => 'Testo e immagine',
					'base'        => 'agb_split',
					'description' => 'Foto a sinistra o a destra, testo accanto',
					'params'      => array_merge(
						array(
							array(
								'type'        => 'attach_image',
								'heading'     => 'Immagine',
								'param_name'  => 'image',
								'description' => 'Il testo alternativo si scrive nella Libreria media, una volta sola per foto.',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Posizione dell\'immagine',
								'param_name' => 'image_position',
								'value'      => array(
									'A sinistra' => 'left',
									'A destra'   => 'right',
								),
								'std'        => 'left',
								'admin_label' => true,
							),
							array(
								'type'       => 'textfield',
								'heading'    => 'Occhiello',
								'param_name' => 'kicker',
								'description' => 'La riga piccola sopra il titolo, es. "Il ristorante".',
							),
							array(
								'type'        => 'textfield',
								'heading'     => 'Titolo',
								'param_name'  => 'title',
								'description' => 'Una parola fra asterischi diventa corsiva: "La cucina *di casa*".',
								'admin_label' => true,
							),
							array(
								'type'       => 'textarea_html',
								'heading'    => 'Testo',
								'param_name' => 'content',
							),
							array(
								'type'        => 'textarea',
								'heading'     => 'Dettagli (facoltativo)',
								'param_name'  => 'details',
								'description' => 'Uno per riga: "4 ospiti", "45 m²", "Vista piscina".',
							),
							array(
								'type'       => 'vc_link',
								'heading'    => 'Pulsante',
								'param_name' => 'link',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Aspetto del pulsante',
								'param_name' => 'link_style',
								'value'      => array(
									'Pieno'           => 'button',
									'Con contorno'    => 'ghost',
									'Link testuale'   => 'text',
								),
								'std'        => 'button',
							),
							array(
								'type'        => 'vc_link',
								'heading'     => 'Secondo link (facoltativo)',
								'param_name'  => 'link2',
								'description' => 'Compare come link testuale accanto al pulsante.',
							),
							/* Scheda Immagine */
							array(
								'type'       => 'dropdown',
								'heading'    => 'Proporzioni dell\'immagine',
								'param_name' => 'image_ratio',
								'value'      => agb_ratio_options(),
								'std'        => '4-3',
								'group'      => 'Immagine',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Larghezza dell\'immagine',
								'param_name' => 'image_width',
								'value'      => array(
									'Metà'          => '50',
									'Più stretta (40%)' => '40',
									'Più larga (60%)'   => '60',
								),
								'std'        => '50',
								'group'      => 'Immagine',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Stile dell\'immagine',
								'param_name' => 'image_style',
								'value'      => array(
									'Semplice'                => 'plain',
									'Con cornice spostata'    => 'framed',
									'Che esce dalla sezione'  => 'bleed',
								),
								'std'        => 'plain',
								'group'      => 'Immagine',
							),
							array(
								'type'       => 'textfield',
								'heading'    => 'Didascalia',
								'param_name' => 'caption',
								'group'      => 'Immagine',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Allineamento verticale',
								'param_name' => 'valign',
								'value'      => array(
									'Al centro' => 'center',
									'In alto'   => 'top',
								),
								'std'        => 'center',
								'group'      => 'Immagine',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Su telefono',
								'param_name' => 'mobile_order',
								'value'      => array(
									'Prima l\'immagine' => 'image-first',
									'Prima il testo'    => 'text-first',
								),
								'std'        => 'image-first',
								'group'      => 'Immagine',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Livello del titolo',
								'param_name' => 'title_tag',
								'value'      => array(
									'H2 (sezione)'     => 'h2',
									'H3 (sottosezione)' => 'h3',
								),
								'std'        => 'h2',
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
