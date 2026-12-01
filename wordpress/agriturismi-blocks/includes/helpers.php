<?php
/**
 * FUNZIONI COMUNI A TUTTI GLI ELEMENTI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ */
/* Collegamenti                                                        */
/* ------------------------------------------------------------------ */

/**
 * Legge un campo "link" di WPBakery (url:...|title:...|target:...|rel:...).
 * Funziona anche senza WPBakery attivo.
 */
function agb_parse_link( $raw ) {
	$link = array( 'url' => '', 'title' => '', 'target' => '', 'rel' => '' );
	if ( ! is_string( $raw ) || '' === $raw ) {
		return $link;
	}
	/* Un indirizzo scritto a mano, senza il formato di WPBakery. */
	if ( false === strpos( $raw, 'url:' ) ) {
		$link['url'] = $raw;
		return $link;
	}
	foreach ( explode( '|', $raw ) as $pair ) {
		$parts = explode( ':', $pair, 2 );
		if ( 2 === count( $parts ) && array_key_exists( $parts[0], $link ) ) {
			$link[ $parts[0] ] = rawurldecode( $parts[1] );
		}
	}
	return $link;
}

/**
 * Un collegamento pronto, o stringa vuota se manca l'indirizzo.
 *
 * @param string $raw     Campo link di WPBakery.
 * @param string $style   button | ghost | text
 * @param string $default Testo se il link non ne ha uno.
 */
function agb_link_html( $raw, $style = 'button', $default = '' ) {
	$link = agb_parse_link( $raw );
	if ( '' === trim( $link['url'] ) ) {
		return '';
	}
	$label = '' !== trim( $link['title'] ) ? $link['title'] : $default;
	if ( '' === $label ) {
		$label = __( 'Scopri', 'agriturismi-blocks' );
	}
	$attrs = ' href="' . esc_url( $link['url'] ) . '"';
	if ( $link['target'] ) {
		$attrs .= ' target="' . esc_attr( trim( $link['target'] ) ) . '"';
		$rel    = trim( $link['rel'] . ' noopener' );
		$attrs .= ' rel="' . esc_attr( $rel ) . '"';
	} elseif ( $link['rel'] ) {
		$attrs .= ' rel="' . esc_attr( $link['rel'] ) . '"';
	}
	$class = 'text' === $style ? 'agb-link' : 'agb-btn agb-btn--' . sanitize_html_class( $style );
	return '<a class="' . $class . '"' . $attrs . '><span>' . esc_html( $label ) . '</span>' . agb_arrow() . '</a>';
}

/** La freccia dei pulsanti. */
function agb_arrow() {
	return '<svg class="agb-arrow" viewBox="0 0 20 10" aria-hidden="true" focusable="false"><path d="M0 5h18M14 1l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>';
}

/** Più pulsanti affiancati; restituisce stringa vuota se nessuno ha un link. */
function agb_actions( array $buttons ) {
	$html = implode( '', array_filter( $buttons ) );
	return $html ? '<div class="agb-actions">' . $html . '</div>' : '';
}

/* ------------------------------------------------------------------ */
/* Immagini                                                            */
/* ------------------------------------------------------------------ */

/**
 * Un'immagine della Libreria media. Il testo alternativo è quello scritto
 * nella Libreria: si compila una volta sola per immagine.
 */
function agb_image( $id, $size = 'large', $class = '', $lazy = true ) {
	$id = (int) $id;
	if ( ! $id ) {
		return '';
	}
	$attrs = array( 'class' => trim( 'agb-img ' . $class ) );
	if ( ! $lazy ) {
		$attrs['loading']       = 'eager';
		$attrs['fetchpriority'] = 'high';
	}
	return wp_get_attachment_image( $id, $size, false, $attrs );
}

/** Indirizzo di un'immagine, per gli sfondi. */
function agb_image_url( $id, $size = 'full' ) {
	$src = wp_get_attachment_image_src( (int) $id, $size );
	return $src ? $src[0] : '';
}

/** Proporzioni disponibili per foto e card. */
function agb_ratio_options() {
	return array(
		'4:3 (classica)'      => '4-3',
		'3:2 (fotografica)'   => '3-2',
		'1:1 (quadrata)'      => '1-1',
		'4:5 (verticale)'     => '4-5',
		'3:4 (verticale alta)' => '3-4',
		'16:9 (panoramica)'   => '16-9',
		'Originale'           => 'auto',
	);
}

/* ------------------------------------------------------------------ */
/* Testi                                                               */
/* ------------------------------------------------------------------ */

/** Testo lungo dall'editor di WPBakery, con paragrafi. */
function agb_rich_text( $content ) {
	if ( '' === trim( (string) $content ) ) {
		return '';
	}
	if ( function_exists( 'wpb_js_remove_wpautop' ) ) {
		return wpb_js_remove_wpautop( $content, true );
	}
	return wpautop( do_shortcode( shortcode_unautop( $content ) ) );
}

/** Testo semplice su più righe (campo textarea): a capo mantenuti. */
function agb_plain_text( $text ) {
	$text = trim( (string) $text );
	return '' === $text ? '' : nl2br( esc_html( $text ) );
}

/**
 * Titolo: una parola fra asterischi diventa corsiva e colorata.
 * Es. "Quattro ville, *quattro vitigni*."
 */
function agb_title( $text ) {
	$text = esc_html( trim( (string) $text ) );
	return preg_replace( '/\*(.+?)\*/', '<em>$1</em>', $text );
}

/** Occhiello + titolo + introduzione, uguali in tutti gli elementi. */
function agb_header( $kicker, $title, $intro = '', $tag = 'h2', $class = '' ) {
	if ( '' === trim( $kicker . $title . $intro ) ) {
		return '';
	}
	$tag  = in_array( $tag, array( 'h1', 'h2', 'h3', 'p' ), true ) ? $tag : 'h2';
	$html = '<header class="agb-head ' . esc_attr( $class ) . '">';
	if ( trim( $kicker ) ) {
		$html .= '<p class="agb-kicker">' . esc_html( $kicker ) . '</p>';
	}
	if ( trim( $title ) ) {
		$html .= '<' . $tag . ' class="agb-title">' . agb_title( $title ) . '</' . $tag . '>';
	}
	if ( trim( $intro ) ) {
		$html .= '<div class="agb-intro">' . agb_plain_text( $intro ) . '</div>';
	}
	return $html . '</header>';
}

/* ------------------------------------------------------------------ */
/* Sezione: sfondo, spaziatura, ancora                                 */
/* ------------------------------------------------------------------ */

/** Campi comuni a tutti gli elementi, nella scheda "Stile". */
function agb_common_params( $default_bg = 'none' ) {
	return array(
		array(
			'type'        => 'dropdown',
			'heading'     => 'Sfondo',
			'param_name'  => 'background',
			'value'       => array(
				'Nessuno (quello della pagina)' => 'none',
				'Chiaro'                        => 'light',
				'Carta'                         => 'paper',
				'Scuro'                         => 'dark',
				'Colore d\'accento'             => 'accent',
			),
			'std'         => $default_bg,
			'group'       => 'Stile',
		),
		array(
			'type'       => 'dropdown',
			'heading'    => 'Spazio sopra e sotto',
			'param_name' => 'spacing',
			'value'      => array(
				'Normale'  => 'normal',
				'Ampio'    => 'large',
				'Ridotto'  => 'small',
				'Nessuno'  => 'none',
			),
			'std'        => 'normal',
			'group'      => 'Stile',
		),
		array(
			'type'        => 'textfield',
			'heading'     => 'Ancora (ID)',
			'param_name'  => 'el_id',
			'description' => 'Per i link interni alla pagina: scrivi "camere" e collega un pulsante a "#camere". Solo lettere minuscole, numeri e trattini.',
			'group'       => 'Stile',
		),
		array(
			'type'        => 'textfield',
			'heading'     => 'Classe CSS aggiuntiva',
			'param_name'  => 'el_class',
			'group'       => 'Stile',
		),
	);
}

/** Valori predefiniti dei campi comuni. */
function agb_common_defaults( $default_bg = 'none' ) {
	return array(
		'background' => $default_bg,
		'spacing'    => 'normal',
		'el_id'      => '',
		'el_class'   => '',
	);
}

/** Apre la sezione con le classi di sfondo e spaziatura. */
function agb_section_open( $name, array $atts, array $extra_classes = array(), $style = '' ) {
	$classes = array_merge(
		array(
			'agb',
			'agb-' . $name,
			'agb-bg--' . sanitize_html_class( $atts['background'] ),
			'agb-space--' . sanitize_html_class( $atts['spacing'] ),
		),
		$extra_classes
	);
	if ( $atts['el_class'] ) {
		$classes[] = $atts['el_class'];
	}
	$id = $atts['el_id'] ? ' id="' . esc_attr( sanitize_title( $atts['el_id'] ) ) . '"' : '';
	$st = $style ? ' style="' . esc_attr( $style ) . '"' : '';
	return '<section class="' . esc_attr( implode( ' ', array_filter( $classes ) ) ) . '"' . $id . $st . '><div class="agb-wrap">';
}

function agb_section_close() {
	return '</div></section>';
}

/* ------------------------------------------------------------------ */
/* Elenchi ripetibili e elementi annidati                              */
/* ------------------------------------------------------------------ */

/** Elenco di voci ripetibili (campo param_group di WPBakery). */
function agb_items( $raw ) {
	if ( function_exists( 'vc_param_group_parse_atts' ) ) {
		$items = vc_param_group_parse_atts( $raw );
	} else {
		$items = json_decode( rawurldecode( (string) $raw ), true );
	}
	return is_array( $items ) ? $items : array();
}

/**
 * Impostazioni del contenitore lette dagli elementi figli: la griglia di
 * card dice alle card come mostrarsi.
 */
function agb_context( $set = null ) {
	static $stack = array();
	if ( false === $set ) {
		array_pop( $stack );
		return null;
	}
	if ( is_array( $set ) ) {
		$stack[] = $set;
		return null;
	}
	return $stack ? end( $stack ) : array();
}
