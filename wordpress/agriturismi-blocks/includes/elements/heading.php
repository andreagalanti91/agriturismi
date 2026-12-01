<?php
/**
 * TITOLO DI SEZIONE  [agb_heading]
 * ================================
 * Occhiello, titolo e introduzione, da mettere sopra elementi nativi di
 * WPBakery o per aprire un capitolo della pagina.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'agb_heading', 'agb_render_heading' );

function agb_render_heading( $atts ) {
	$atts = shortcode_atts(
		array_merge(
			array(
				'kicker'    => '',
				'title'     => '',
				'text'      => '',
				'align'     => 'left',
				'size'      => 'normal',
				'title_tag' => 'h2',
				'link'      => '',
			),
			agb_common_defaults()
		),
		$atts,
		'agb_heading'
	);
	$classes = array(
		'agb-heading--' . sanitize_html_class( $atts['size'] ),
	);
	return agb_section_open( 'heading', $atts, $classes )
		. agb_header( $atts['kicker'], $atts['title'], $atts['text'], $atts['title_tag'], 'agb-head--' . sanitize_html_class( $atts['align'] ) )
		. agb_actions( array( agb_link_html( $atts['link'], 'text' ) ) )
		. agb_section_close();
}

add_action(
	'vc_before_init',
	function () {
		vc_map(
			agb_vc_defaults(
				array(
					'name'        => 'Titolo di sezione',
					'base'        => 'agb_heading',
					'description' => 'Occhiello, titolo e introduzione',
					'params'      => array_merge(
						array(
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
								'heading'    => 'Introduzione',
								'param_name' => 'text',
							),
							array(
								'type'       => 'vc_link',
								'heading'    => 'Link (facoltativo)',
								'param_name' => 'link',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Allineamento',
								'param_name' => 'align',
								'value'      => array(
									'A sinistra' => 'left',
									'Centrato'   => 'center',
								),
								'std'        => 'left',
								'group'      => 'Stile',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Dimensione del titolo',
								'param_name' => 'size',
								'value'      => array(
									'Normale'   => 'normal',
									'Grande'    => 'large',
									'Piccola'   => 'small',
								),
								'std'        => 'normal',
								'group'      => 'Stile',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Livello del titolo',
								'param_name' => 'title_tag',
								'value'      => array(
									'H2' => 'h2',
									'H3' => 'h3',
									'H1 (solo se la pagina non ha un\'apertura)' => 'h1',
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
