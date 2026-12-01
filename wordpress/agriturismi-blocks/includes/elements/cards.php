<?php
/**
 * GRIGLIA DI CARD  [agb_cards] + [agb_card]
 * =========================================
 * Un contenitore con titolo e impostazioni della griglia (colonne, layout,
 * proporzioni delle foto), e dentro tante card: immagine, testo, link.
 * Le card non hanno impostazioni di aspetto proprie: le prendono tutte dal
 * contenitore, così una griglia resta sempre ordinata.
 *
 * Layout:
 *   classic     immagine sopra, testo sotto
 *   overlay     testo sopra l'immagine, su velatura scura
 *   horizontal  immagine a sinistra, testo a destra, una card per riga o due
 *   featured    la prima card grande, le altre più piccole accanto
 *   minimal     solo testo con filetto, senza immagine (servizi, vantaggi)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'agb_cards', 'agb_render_cards' );
add_shortcode( 'agb_card', 'agb_render_card' );

function agb_render_cards( $atts, $content = '' ) {
	$atts = shortcode_atts(
		array_merge(
			array(
				'kicker'      => '',
				'title'       => '',
				'intro'       => '',
				'header_align' => 'left',
				'columns'     => '3',
				'layout'      => 'classic',
				'image_ratio' => '4-3',
				'card_style'  => 'plain',
				'text_align'  => 'left',
				'link_style'  => 'text',
				'link'        => '',
			),
			agb_common_defaults()
		),
		$atts,
		'agb_cards'
	);

	agb_context(
		array(
			'layout'      => $atts['layout'],
			'image_ratio' => $atts['image_ratio'],
			'link_style'  => $atts['link_style'],
		)
	);
	$cards = do_shortcode( shortcode_unautop( trim( $content ) ) );
	agb_context( false );

	$classes = array(
		'agb-cards--' . sanitize_html_class( $atts['layout'] ),
		'agb-cards--cols-' . absint( $atts['columns'] ),
		'agb-cards--' . sanitize_html_class( $atts['card_style'] ),
		'agb-align--' . sanitize_html_class( $atts['text_align'] ),
	);

	return agb_section_open( 'cards', $atts, $classes )
		. agb_header( $atts['kicker'], $atts['title'], $atts['intro'], 'h2', 'agb-head--' . sanitize_html_class( $atts['header_align'] ) )
		. '<div class="agb-cards__grid">' . $cards . '</div>'
		. agb_actions( array( agb_link_html( $atts['link'], 'ghost' ) ) )
		. agb_section_close();
}

function agb_render_card( $atts, $content = '' ) {
	$atts = shortcode_atts(
		array(
			'image'   => '',
			'meta'    => '',
			'badge'   => '',
			'title'   => '',
			'text'    => '',
			'details' => '',
			'link'    => '',
		),
		$atts,
		'agb_card'
	);
	$ctx        = wp_parse_args( agb_context(), array( 'layout' => 'classic', 'image_ratio' => '4-3', 'link_style' => 'text' ) );
	$link       = agb_parse_link( $atts['link'] );
	$whole_card = 'card' === $ctx['link_style'] && $link['url'];
	$show_image = 'minimal' !== $ctx['layout'] && $atts['image'];

	/* Il testo può arrivare dal campo "Testo" o, per chi scrive lo shortcode
	   a mano, dal contenuto fra apertura e chiusura. */
	$text = '' !== trim( $atts['text'] ) ? agb_plain_text( $atts['text'] ) : wp_kses_post( trim( $content ) );

	$html = '<article class="agb-card' . ( $whole_card ? ' agb-card--linked' : '' ) . '">';
	if ( $show_image ) {
		$html .= '<div class="agb-card__media agb-frame agb-ratio--' . sanitize_html_class( $ctx['image_ratio'] ) . '">' . agb_image( $atts['image'], 'large' );
		if ( trim( $atts['badge'] ) ) {
			$html .= '<span class="agb-badge">' . esc_html( $atts['badge'] ) . '</span>';
		}
		$html .= '</div>';
	}
	$html .= '<div class="agb-card__body">';
	if ( trim( $atts['meta'] ) ) {
		$html .= '<p class="agb-card__meta">' . esc_html( $atts['meta'] ) . '</p>';
	}
	if ( trim( $atts['title'] ) ) {
		$title = agb_title( $atts['title'] );
		if ( $whole_card ) {
			/* Il link copre tutta la card (vedi CSS), ma resta sul titolo
			   per chi usa lettori di schermo e tastiera. */
			$target = $link['target'] ? ' target="' . esc_attr( trim( $link['target'] ) ) . '" rel="noopener"' : '';
			$title  = '<a class="agb-card__cover" href="' . esc_url( $link['url'] ) . '"' . $target . '>' . $title . '</a>';
		}
		$html .= '<h3 class="agb-card__title">' . $title . '</h3>';
	}
	if ( $text ) {
		$html .= '<div class="agb-card__text">' . $text . '</div>';
	}
	$html .= agb_details( $atts['details'] );
	if ( ! $whole_card ) {
		$style = 'card' === $ctx['link_style'] ? 'text' : $ctx['link_style'];
		$html .= agb_link_html( $atts['link'], $style );
	} elseif ( $link['title'] ) {
		$html .= '<span class="agb-link" aria-hidden="true"><span>' . esc_html( $link['title'] ) . '</span>' . agb_arrow() . '</span>';
	}
	$html .= '</div></article>';
	return $html;
}

add_action(
	'vc_before_init',
	function () {
		vc_map(
			agb_vc_defaults(
				array(
					'name'                    => 'Griglia di card',
					'base'                    => 'agb_cards',
					'description'             => 'Card con immagine, testo e link, in 2, 3 o 4 colonne',
					'as_parent'               => array( 'only' => 'agb_card' ),
					'content_element'         => true,
					'is_container'            => true,
					'js_view'                 => 'VcColumnView',
					'default_content'         => '[agb_card title="Prima card"][agb_card title="Seconda card"][agb_card title="Terza card"]',
					'params'                  => array_merge(
						array(
							array(
								'type'       => 'textfield',
								'heading'    => 'Occhiello',
								'param_name' => 'kicker',
							),
							array(
								'type'        => 'textfield',
								'heading'     => 'Titolo della sezione',
								'param_name'  => 'title',
								'admin_label' => true,
								'description' => 'Una parola fra asterischi diventa corsiva.',
							),
							array(
								'type'       => 'textarea',
								'heading'    => 'Introduzione',
								'param_name' => 'intro',
							),
							array(
								'type'        => 'vc_link',
								'heading'     => 'Link in fondo alla griglia (facoltativo)',
								'param_name'  => 'link',
								'description' => 'Es. "Tutte le camere".',
							),
							/* Scheda Griglia */
							array(
								'type'        => 'dropdown',
								'heading'     => 'Colonne',
								'param_name'  => 'columns',
								'value'       => array(
									'2' => '2',
									'3' => '3',
									'4' => '4',
								),
								'std'         => '3',
								'description' => 'Su telefono diventano sempre una colonna (due per la griglia da 4).',
								'group'       => 'Griglia',
								'admin_label' => true,
							),
							array(
								'type'        => 'dropdown',
								'heading'     => 'Layout',
								'param_name'  => 'layout',
								'value'       => array(
									'Classico: immagine sopra, testo sotto' => 'classic',
									'Testo sopra l\'immagine'               => 'overlay',
									'Orizzontale: immagine accanto al testo' => 'horizontal',
									'In evidenza: la prima più grande'      => 'featured',
									'Solo testo, senza immagine'            => 'minimal',
								),
								'std'         => 'classic',
								'group'       => 'Griglia',
								'admin_label' => true,
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Proporzioni delle immagini',
								'param_name' => 'image_ratio',
								'value'      => agb_ratio_options(),
								'std'        => '4-3',
								'group'      => 'Griglia',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Aspetto delle card',
								'param_name' => 'card_style',
								'value'      => array(
									'Senza bordo'   => 'plain',
									'Con bordo'     => 'bordered',
									'Su fondo pieno' => 'filled',
								),
								'std'        => 'plain',
								'group'      => 'Griglia',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Link delle card',
								'param_name' => 'link_style',
								'value'      => array(
									'Link testuale con freccia' => 'text',
									'Pulsante pieno'            => 'button',
									'Pulsante con contorno'     => 'ghost',
									'Tutta la card cliccabile'  => 'card',
								),
								'std'        => 'text',
								'group'      => 'Griglia',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Allineamento del testo',
								'param_name' => 'text_align',
								'value'      => array(
									'A sinistra' => 'left',
									'Centrato'   => 'center',
								),
								'std'        => 'left',
								'group'      => 'Griglia',
							),
							array(
								'type'       => 'dropdown',
								'heading'    => 'Allineamento del titolo della sezione',
								'param_name' => 'header_align',
								'value'      => array(
									'A sinistra' => 'left',
									'Centrato'   => 'center',
								),
								'std'        => 'left',
								'group'      => 'Stile',
							),
						),
						agb_common_params()
					),
				)
			)
		);

		vc_map(
			agb_vc_defaults(
				array(
					'name'        => 'Card',
					'base'        => 'agb_card',
					'description' => 'Immagine, testo e link',
					'as_child'    => array( 'only' => 'agb_cards' ),
					'params'      => array(
						array(
							'type'       => 'attach_image',
							'heading'    => 'Immagine',
							'param_name' => 'image',
						),
						array(
							'type'        => 'textfield',
							'heading'     => 'Riga sopra il titolo',
							'param_name'  => 'meta',
							'description' => 'Es. "Fino a 4 ospiti" o "Da 95 € a notte".',
						),
						array(
							'type'        => 'textfield',
							'heading'     => 'Titolo',
							'param_name'  => 'title',
							'admin_label' => true,
						),
						array(
							'type'       => 'textarea',
							'heading'    => 'Testo',
							'param_name' => 'text',
						),
						array(
							'type'        => 'textarea',
							'heading'     => 'Dettagli (facoltativo)',
							'param_name'  => 'details',
							'description' => 'Uno per riga, es. "2 camere", "Vista piscina".',
						),
						array(
							'type'       => 'vc_link',
							'heading'    => 'Link',
							'param_name' => 'link',
						),
						array(
							'type'        => 'textfield',
							'heading'     => 'Etichetta sull\'immagine (facoltativa)',
							'param_name'  => 'badge',
							'description' => 'Es. "Novità", "Offerta".',
						),
					),
				)
			)
		);
	}
);
