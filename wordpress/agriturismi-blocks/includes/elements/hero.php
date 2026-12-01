<?php
/**
 * APERTURA DI PAGINA  [agb_hero]
 * ==============================
 * Foto grande con titolo, testo e fino a due pulsanti. Va in cima alla
 * pagina; perché occupi tutta la larghezza, nella riga di WPBakery scegli
 * "Allunga riga e contenuto" (Stretch row and content).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'agb_hero', 'agb_render_hero' );

function agb_render_hero( $atts ) {
	$atts = shortcode_atts(
		array_merge(
			array(
				'image'   => '',
				'kicker'  => '',
				'title'   => '',
				'text'    => '',
				'link'    => '',
				'link2'   => '',
				'height'  => 'large',
				'align'   => 'left',
				'overlay' => 'medium',
				'title_tag' => 'h1',
			),
			agb_common_defaults( 'dark' )
		),
		$atts,
		'agb_hero'
	);
	$atts['spacing'] = 'none';

	$classes = array(
		'agb-hero--' . sanitize_html_class( $atts['height'] ),
		'agb-hero--' . sanitize_html_class( $atts['align'] ),
		'agb-hero--shade-' . sanitize_html_class( $atts['overlay'] ),
	);

	$html  = agb_section_open( 'hero', $atts, $classes );
	$html .= '<div class="agb-hero__media">' . agb_image( $atts['image'], 'full', '', false ) . '</div>';
	$html .= '<div class="agb-hero__body">';
	$html .= agb_header( $atts['kicker'], $atts['title'], $atts['text'], $atts['title_tag'] );
	$html .= agb_actions(
		array(
			agb_link_html( $atts['link'], 'button' ),
			agb_link_html( $atts['link2'], 'ghost' ),
		)
	);
	$html .= '</div>';
	return $html . agb_section_close();
}

add_action(
	'vc_before_init',
	function () {
		vc_map(
			agb_vc_defaults(
				array(
					'name'        => 'Apertura di pagina',
					'base'        => 'agb_hero',
					'description' => 'Foto grande con titolo e pulsanti',
					'params'      => array_merge(
						array(
							array(
								'type'       => 'attach_image',
								'heading'    => 'Foto',
								'param_name' => 'image',
								'description' => 'Orizzontale, almeno 2000 px di larghezza.',
							),
							array(
								'type'       => 'textfield',
								'heading'    => 'Occhiello',
								'param_name' => 'kicker',
							),
							array(
								'type'        => 'textfield',
								'heading'     => 'Titolo',
								'param_name'  => 'title',
								'admin_label' => true,
								'description' => 'Una parola fra asterischi diventa corsiva.',
							),
							array(
								'type'       => 'textarea',
								'heading'    => 'Testo',
								'param_name' => 'text',
							),
							array(
								'type'       => 'vc_link',
								'heading'    => 'Pulsante principale',
								'param_name' => 'link',
							),
							array(
								'type'       => 'vc_link',
								'heading'    => 'Pulsante secondario',
								'param_name' => 'link2',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Altezza',
								'param_name' => 'height',
								'value'      => array(
									'Tutto lo schermo' => 'full',
									'Grande'           => 'large',
									'Media'            => 'medium',
									'Bassa (pagine interne)' => 'small',
								),
								'std'        => 'large',
								'group'      => 'Stile',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Posizione del testo',
								'param_name' => 'align',
								'value'      => array(
									'In basso a sinistra' => 'left',
									'Al centro'           => 'center',
								),
								'std'        => 'left',
								'group'      => 'Stile',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Velatura sulla foto',
								'param_name' => 'overlay',
								'value'      => array(
									'Leggera' => 'light',
									'Media'   => 'medium',
									'Forte'   => 'strong',
								),
								'std'        => 'medium',
								'description' => 'Più la foto è chiara, più serve velatura per leggere il testo.',
								'group'      => 'Stile',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Livello del titolo',
								'param_name' => 'title_tag',
								'value'      => array(
									'H1 (una sola volta per pagina)' => 'h1',
									'H2'                             => 'h2',
								),
								'std'        => 'h1',
								'group'      => 'Stile',
							),
						),
						array_slice( agb_common_params(), 2 )
					),
				)
			)
		);
	}
);
