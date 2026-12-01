<?php
/**
 * IMPOSTAZIONI DEL SITO
 * =====================
 * Colori, font e recapiti si scrivono una volta sola in Aspetto →
 * Personalizza → "Agriturismi". Tutti gli elementi li leggono da qui: per
 * cambiare il numero di telefono o il colore dei pulsanti non si tocca
 * nessuna pagina.
 *
 * Sono salvati come opzione del sito (non del tema), quindi restano anche
 * cambiando tema.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Valori di partenza: la palette di Fattoria Nerbona. */
function agb_defaults() {
	return array(
		/* Colori */
		'accent'        => '#dca66a',
		'on_accent'     => '#2a1f18',
		'dark'          => '#2c2018',
		'light'         => '#f3ebdf',
		'paper'         => '#fbf7f0',
		'ink'           => '#2a1f18',
		'muted'         => '#6a5a4d',
		/* Caratteri */
		'font_display'  => 'Georgia, "Times New Roman", serif',
		'font_body'     => 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif',
		'font_url'      => '',
		'radius'        => '0',
		/* Recapiti */
		'phone'         => '',
		'whatsapp'      => '',
		'email'         => '',
		'booking_url'   => '',
		'booking_label' => 'Prenota',
		'address'       => '',
		/* Pulsanti sempre visibili */
		'sticky_bar'    => '1',
		'wa_message'    => 'Buongiorno, vorrei informazioni sulla disponibilità.',
	);
}

/** Un'impostazione, con il suo valore di partenza. */
function agb_setting( $key ) {
	$saved    = get_option( 'agb_settings', array() );
	$defaults = agb_defaults();
	if ( is_array( $saved ) && isset( $saved[ $key ] ) && '' !== $saved[ $key ] ) {
		return $saved[ $key ];
	}
	return isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
}

/** Variabili CSS lette da blocks.css. */
function agb_css_variables() {
	$vars = array(
		'--agb-accent'       => agb_setting( 'accent' ),
		'--agb-on-accent'    => agb_setting( 'on_accent' ),
		'--agb-dark'         => agb_setting( 'dark' ),
		'--agb-light'        => agb_setting( 'light' ),
		'--agb-paper'        => agb_setting( 'paper' ),
		'--agb-ink'          => agb_setting( 'ink' ),
		'--agb-muted'        => agb_setting( 'muted' ),
		'--agb-font-display' => agb_setting( 'font_display' ),
		'--agb-font-body'    => agb_setting( 'font_body' ),
		'--agb-radius'       => absint( agb_setting( 'radius' ) ) . 'px',
	);
	$css = ':root{';
	foreach ( $vars as $name => $value ) {
		/* Niente caratteri che possano chiudere la regola. */
		$css .= $name . ':' . str_replace( array( '{', '}', ';', '<' ), '', $value ) . ';';
	}
	return $css . '}';
}

/** Collegamenti diretti a WhatsApp, telefono, email. */
function agb_whatsapp_url( $message = '' ) {
	$number = preg_replace( '/\D+/', '', agb_setting( 'whatsapp' ) );
	if ( ! $number ) {
		return '';
	}
	$url = 'https://wa.me/' . $number;
	return $message ? $url . '?text=' . rawurlencode( $message ) : $url;
}

function agb_tel_url() {
	$number = preg_replace( '/[^\d+]+/', '', agb_setting( 'phone' ) );
	return $number ? 'tel:' . $number : '';
}

function agb_mail_url() {
	$email = sanitize_email( agb_setting( 'email' ) );
	return $email ? 'mailto:' . $email : '';
}

/* ------------------------------------------------------------------ */
/* Aspetto → Personalizza                                              */
/* ------------------------------------------------------------------ */

add_action(
	'customize_register',
	function ( WP_Customize_Manager $wp_customize ) {
		$wp_customize->add_panel(
			'agb',
			array(
				'title'       => 'Agriturismi',
				'description' => 'Colori, caratteri e recapiti usati da tutti gli elementi Agriturismi di WPBakery.',
				'priority'    => 30,
			)
		);
		$wp_customize->add_section( 'agb_colors', array( 'title' => 'Colori', 'panel' => 'agb' ) );
		$wp_customize->add_section( 'agb_fonts', array( 'title' => 'Caratteri', 'panel' => 'agb' ) );
		$wp_customize->add_section( 'agb_contacts', array( 'title' => 'Recapiti e prenotazione', 'panel' => 'agb' ) );

		$defaults = agb_defaults();
		$add      = function ( $key, $section, $label, $type = 'text', $extra = array() ) use ( $wp_customize, $defaults ) {
			$id        = 'agb_settings[' . $key . ']';
			$sanitize  = 'sanitize_text_field';
			if ( 'color' === $type ) {
				$sanitize = 'sanitize_hex_color';
			} elseif ( 'url' === $type ) {
				$sanitize = 'esc_url_raw';
			} elseif ( 'email' === $type ) {
				$sanitize = 'sanitize_email';
			} elseif ( 'checkbox' === $type ) {
				$sanitize = function ( $v ) {
					return $v ? '1' : '';
				};
			}
			$wp_customize->add_setting(
				$id,
				array(
					'type'              => 'option',
					'default'           => $defaults[ $key ],
					'sanitize_callback' => $sanitize,
				)
			);
			$args = array_merge(
				array(
					'label'    => $label,
					'section'  => $section,
					'settings' => $id,
				),
				$extra
			);
			if ( 'color' === $type ) {
				$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, $args ) );
			} else {
				$args['type'] = $type;
				$wp_customize->add_control( $id, $args );
			}
		};

		$add( 'accent', 'agb_colors', 'Colore d\'accento (pulsanti, dettagli)', 'color' );
		$add( 'on_accent', 'agb_colors', 'Testo sopra il colore d\'accento', 'color' );
		$add( 'dark', 'agb_colors', 'Sfondo scuro', 'color' );
		$add( 'light', 'agb_colors', 'Sfondo chiaro', 'color' );
		$add( 'paper', 'agb_colors', 'Sfondo carta', 'color' );
		$add( 'ink', 'agb_colors', 'Testo', 'color' );
		$add( 'muted', 'agb_colors', 'Testo secondario', 'color' );

		$add( 'font_display', 'agb_fonts', 'Carattere dei titoli', 'text', array( 'description' => 'Nome del font, es. "Cormorant Garamond", Georgia, serif' ) );
		$add( 'font_body', 'agb_fonts', 'Carattere del testo', 'text', array( 'description' => 'Es. "Manrope", Arial, sans-serif' ) );
		$add( 'font_url', 'agb_fonts', 'Indirizzo del foglio dei font (facoltativo)', 'url', array( 'description' => 'Se i font non sono già caricati dal tema. Meglio ospitarli sul sito che caricarli da Google Fonts: è più rispettoso della privacy.' ) );
		$add(
			'radius',
			'agb_fonts',
			'Angoli di pulsanti e card',
			'select',
			array(
				'choices' => array(
					'0'   => 'Squadrati',
					'4'   => 'Appena arrotondati',
					'12'  => 'Arrotondati',
					'999' => 'Pulsanti a pillola',
				),
			)
		);

		$add( 'booking_url', 'agb_contacts', 'Indirizzo del motore di prenotazione', 'url' );
		$add( 'booking_label', 'agb_contacts', 'Testo del pulsante di prenotazione' );
		$add( 'phone', 'agb_contacts', 'Telefono', 'text', array( 'description' => 'Come va mostrato, es. +39 0577 123456' ) );
		$add( 'whatsapp', 'agb_contacts', 'Numero WhatsApp', 'text', array( 'description' => 'Un cellulare, con il prefisso: +39 333 1234567' ) );
		$add( 'email', 'agb_contacts', 'Email', 'email' );
		$add( 'address', 'agb_contacts', 'Indirizzo', 'textarea' );
		$add( 'sticky_bar', 'agb_contacts', 'Pulsanti Prenota e Contattaci sempre visibili', 'checkbox' );
		$add( 'wa_message', 'agb_contacts', 'Messaggio WhatsApp precompilato', 'textarea' );
	}
);

/* ------------------------------------------------------------------ */
/* Pulsanti sempre visibili                                            */
/* ------------------------------------------------------------------ */

add_action(
	'wp_footer',
	function () {
		if ( ! agb_setting( 'sticky_bar' ) || is_admin() ) {
			return;
		}
		$booking = agb_setting( 'booking_url' );
		$contact = agb_whatsapp_url( agb_setting( 'wa_message' ) );
		if ( ! $contact ) {
			$contact = agb_mail_url() ? agb_mail_url() : agb_tel_url();
		}
		if ( ! $booking && ! $contact ) {
			return;
		}
		echo '<div class="agb-sticky" data-agb-sticky>';
		if ( $contact ) {
			$external = 0 === strpos( $contact, 'http' ) ? ' target="_blank" rel="noopener"' : '';
			echo '<a class="agb-sticky__contact" href="' . esc_url( $contact ) . '"' . $external . '>' . esc_html__( 'Contattaci', 'agriturismi-blocks' ) . '</a>';
		}
		if ( $booking ) {
			echo '<a class="agb-sticky__book" href="' . esc_url( $booking ) . '" target="_blank" rel="noopener">' . esc_html( agb_setting( 'booking_label' ) ) . agb_arrow() . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
	}
);
