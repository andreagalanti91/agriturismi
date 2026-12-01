<?php
/**
 * NUMERI  [agb_stats]
 * ===================
 * Pochi numeri grandi che raccontano la struttura: "600 ettari", "1904",
 * "20 alloggi", "35 km da Siena".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'agb_stats', 'agb_render_stats' );

function agb_render_stats( $atts ) {
	$atts = shortcode_atts(
		array_merge(
			array(
				'kicker' => '',
				'title'  => '',
				'items'  => '',
			),
			agb_common_defaults( 'dark' )
		),
		$atts,
		'agb_stats'
	);
	$items = agb_items( $atts['items'] );
	if ( ! $items ) {
		return '';
	}
	$list = '<dl class="agb-stats__list agb-stats--n' . min( count( $items ), 4 ) . '">';
	foreach ( $items as $item ) {
		$item  = wp_parse_args( $item, array( 'value' => '', 'label' => '', 'note' => '' ) );
		$list .= '<div class="agb-stat"><dt class="agb-stat__label">' . esc_html( $item['label'] ) . '</dt>';
		$list .= '<dd class="agb-stat__value">' . agb_title( $item['value'] ) . '</dd>';
		if ( trim( $item['note'] ) ) {
			$list .= '<dd class="agb-stat__note">' . esc_html( $item['note'] ) . '</dd>';
		}
		$list .= '</div>';
	}
	$list .= '</dl>';
	return agb_section_open( 'stats', $atts )
		. agb_header( $atts['kicker'], $atts['title'] )
		. $list
		. agb_section_close();
}

add_action(
	'vc_before_init',
	function () {
		vc_map(
			agb_vc_defaults(
				array(
					'name'        => 'Numeri',
					'base'        => 'agb_stats',
					'description' => 'Numeri grandi con una didascalia',
					'params'      => array_merge(
						array(
							array( 'type' => 'textfield', 'heading' => 'Occhiello', 'param_name' => 'kicker' ),
							array( 'type' => 'textfield', 'heading' => 'Titolo (facoltativo)', 'param_name' => 'title', 'admin_label' => true ),
							array(
								'type'       => 'param_group',
								'heading'    => 'Numeri',
								'param_name' => 'items',
								'value'      => rawurlencode( wp_json_encode( array( array( 'value' => '600', 'label' => 'Ettari' ), array( 'value' => '20', 'label' => 'Alloggi' ), array( 'value' => '35 km', 'label' => 'Da Siena' ) ) ) ),
								'params'     => array(
									array( 'type' => 'textfield', 'heading' => 'Numero', 'param_name' => 'value', 'admin_label' => true, 'description' => 'Es. "600", "1904", "35 km".' ),
									array( 'type' => 'textfield', 'heading' => 'Didascalia', 'param_name' => 'label', 'description' => 'Es. "Ettari di campagna".' ),
									array( 'type' => 'textfield', 'heading' => 'Nota (facoltativa)', 'param_name' => 'note' ),
								),
							),
						),
						agb_common_params( 'dark' )
					),
				)
			)
		);
	}
);
