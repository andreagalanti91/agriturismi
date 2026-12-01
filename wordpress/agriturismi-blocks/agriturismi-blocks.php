<?php
/**
 * Plugin Name:       Agriturismi Blocks
 * Description:       Elementi pronti per WPBakery Page Builder: testo e immagine, griglie di card, hero, gallerie, numeri, recensioni, domande frequenti, fascia di invito e contatti. Colori, font e recapiti si impostano una volta sola da Aspetto → Personalizza.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Andrea Galanti
 * Author URI:        https://www.andreagalanti.it
 * License:           GPL-2.0-or-later
 * Text Domain:       agriturismi-blocks
 *
 * COME È FATTO
 * ============
 * Ogni elemento è uno shortcode (`[agb_split]`, `[agb_cards]`...) registrato
 * sempre, anche senza WPBakery: se il plugin del page builder viene
 * disattivato, le pagine continuano a mostrarsi. Quando WPBakery è attivo,
 * gli stessi shortcode compaiono nel suo pannello "Aggiungi elemento", nella
 * scheda "Agriturismi", con i campi da compilare.
 *
 *   includes/helpers.php        funzioni comuni (link, immagini, sezioni)
 *   includes/settings.php       colori, font e recapiti (Personalizza)
 *   includes/elements/*.php     un file per elemento
 *   assets/css/blocks.css       lo stile di tutti gli elementi
 *   assets/js/blocks.js         barra fissa e piccoli comportamenti
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AGB_VERSION', '1.0.0' );
define( 'AGB_DIR', plugin_dir_path( __FILE__ ) );
define( 'AGB_URL', plugin_dir_url( __FILE__ ) );

require_once AGB_DIR . 'includes/helpers.php';
require_once AGB_DIR . 'includes/settings.php';

/* Gli elementi. Per aggiungerne uno: un file nuovo in includes/elements/ e
   una riga qui. */
$agb_elements = array(
	'hero',
	'heading',
	'split',
	'cards',
	'features',
	'stats',
	'gallery',
	'reviews',
	'faq',
	'cta',
	'contact',
);
foreach ( $agb_elements as $agb_element ) {
	require_once AGB_DIR . 'includes/elements/' . $agb_element . '.php';
}
unset( $agb_elements, $agb_element );

/* Stile e script: caricati su tutte le pagine del sito. Sono piccoli (un
   solo file ciascuno) e così funzionano anche negli elementi inseriti in
   widget o modelli. */
add_action(
	'wp_enqueue_scripts',
	function () {
		$font_url = agb_setting( 'font_url' );
		if ( $font_url ) {
			wp_enqueue_style( 'agb-fonts', esc_url_raw( $font_url ), array(), null );
		}
		wp_enqueue_style( 'agb-blocks', AGB_URL . 'assets/css/blocks.css', array(), AGB_VERSION );
		wp_add_inline_style( 'agb-blocks', agb_css_variables() );
		wp_enqueue_script( 'agb-blocks', AGB_URL . 'assets/js/blocks.js', array(), AGB_VERSION, true );
	}
);

/* Categoria e icona comuni nel pannello di WPBakery. */
function agb_vc_defaults( array $element ) {
	return array_merge(
		array(
			'category'    => 'Agriturismi',
			'icon'        => AGB_URL . 'assets/img/icon.svg',
			'class'       => 'agb-vc-element',
			'show_settings_on_create' => true,
		),
		$element
	);
}

add_action(
	'vc_before_init',
	function () {
		require_once AGB_DIR . 'includes/vc-classes.php';
	},
	1
);
