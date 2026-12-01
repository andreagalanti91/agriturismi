<?php
/**
 * PUNTI DI FORZA  [agb_features]
 * ==============================
 * Un elenco di vantaggi o servizi: etichetta breve (un numero, un'icona di
 * testo come "km 0"), titolo e due righe di testo. Per "Perché sceglierci",
 * "I servizi", "Cosa è incluso".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'agb_features', 'agb_render_features' );

function agb_render_features( $atts ) {
	$atts = shortcode_atts(
		array_merge(
			array(
				'kicker'  => '',
				'title'   => '',
				'intro'   => '',
				'items'   => '',
				'columns' => '3',
				'style'   => 'numbered',
				'header_align' => 'left',
			),
			agb_common_defaults()
		),
		$atts,
		'agb_features'
	);
	$items = agb_items( $atts['items'] );
	if ( ! $items ) {
		return '';
	}
	$list = '<ol class="agb-features__list">';
	foreach ( $items as $i => $item ) {
		$item  = wp_parse_args( $item, array( 'label' => '', 'title' => '', 'text' => '' ) );
		$label = trim( $item['label'] ) ? $item['label'] : sprintf( '%02d', $i + 1 );
		$list .= '<li class="agb-feature">';
		if ( 'plain' !== $atts['style'] ) {
			$list .= '<span class="agb-feature__label" aria-hidden="true">' . esc_html( $label ) . '</span>';
		}
		$list .= '<h3 class="agb-feature__title">' . agb_title( $item['title'] ) . '</h3>';
		if ( trim( $item['text'] ) ) {
			$list .= '<p class="agb-feature__text">' . agb_plain_text( $item['text'] ) . '</p>';
		}
		$list .= '</li>';
	}
	$list .= '</ol>';

	return agb_section_open( 'features', $atts, array( 'agb-features--cols-' . absint( $atts['columns'] ), 'agb-features--' . sanitize_html_class( $atts['style'] ) ) )
		. agb_header( $atts['kicker'], $atts['title'], $atts['intro'], 'h2', 'agb-head--' . sanitize_html_class( $atts['header_align'] ) )
		. $list
		. agb_section_close();
}

add_action(
	'vc_before_init',
	function () {
		vc_map(
			agb_vc_defaults(
				array(
					'name'        => 'Punti di forza',
					'base'        => 'agb_features',
					'description' => 'Elenco di vantaggi o servizi, numerati',
					'params'      => array_merge(
						array(
							array( 'type' => 'textfield', 'heading' => 'Occhiello', 'param_name' => 'kicker' ),
							array( 'type' => 'textfield', 'heading' => 'Titolo', 'param_name' => 'title', 'admin_label' => true ),
							array( 'type' => 'textarea', 'heading' => 'Introduzione', 'param_name' => 'intro' ),
							array(
								'type'       => 'param_group',
								'heading'    => 'Punti',
								'param_name' => 'items',
								'value'      => rawurlencode( wp_json_encode( array( array( 'title' => 'Piscina panoramica' ), array( 'title' => 'Colazione con prodotti dell\'azienda' ), array( 'title' => 'Parcheggio gratuito' ) ) ) ),
								'params'     => array(
									array(
										'type'        => 'textfield',
										'heading'     => 'Etichetta (facoltativa)',
										'param_name'  => 'label',
										'description' => 'Vuota: si numera da sola (01, 02...). Oppure un testo breve: "km 0", "24h", "€".',
									),
									array( 'type' => 'textfield', 'heading' => 'Titolo', 'param_name' => 'title', 'admin_label' => true ),
									array( 'type' => 'textarea', 'heading' => 'Testo', 'param_name' => 'text' ),
								),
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
								'heading'    => 'Aspetto',
								'param_name' => 'style',
								'value'      => array(
									'Con numero o etichetta grande' => 'numbered',
									'Con filetto sopra'             => 'lined',
									'Solo testo'                    => 'plain',
								),
								'std'        => 'numbered',
								'group'      => 'Stile',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Allineamento del titolo',
								'param_name' => 'header_align',
								'value'      => array( 'A sinistra' => 'left', 'Centrato' => 'center' ),
								'std'        => 'left',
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
