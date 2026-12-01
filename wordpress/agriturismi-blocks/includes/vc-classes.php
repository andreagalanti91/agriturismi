<?php
/**
 * CLASSI PER WPBAKERY
 * ===================
 * WPBakery mostra gli elementi figli dentro il contenitore, nell'editor,
 * solo se esiste una classe con il nome dello shortcode. Questo file viene
 * caricato soltanto quando WPBakery è attivo.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'WPBakeryShortCodesContainer' ) && ! class_exists( 'WPBakeryShortCode_agb_cards' ) ) {
	class WPBakeryShortCode_agb_cards extends WPBakeryShortCodesContainer {}
}
if ( class_exists( 'WPBakeryShortCode' ) && ! class_exists( 'WPBakeryShortCode_agb_card' ) ) {
	class WPBakeryShortCode_agb_card extends WPBakeryShortCode {}
}
