<?php
/**
 * Plugin Name:       MTF Radio
 * Description:       Live radio player with several servers: if one fails it switches to another one that is broadcasting, reconnects on its own and shows the song that is playing. No cookies and no data collection.
 * Version:           1.6.6
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Milton Triviño Fuquen
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mtf-radio
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'MTF_RADIO_VERSION', '1.6.6' );
define( 'MTF_RADIO_FILE', __FILE__ );
define( 'MTF_RADIO_DIR', plugin_dir_path( __FILE__ ) );
define( 'MTF_RADIO_URL', plugin_dir_url( __FILE__ ) );

require_once MTF_RADIO_DIR . 'includes/class-mtf-radio-settings.php';
require_once MTF_RADIO_DIR . 'includes/class-mtf-radio-config.php';
require_once MTF_RADIO_DIR . 'includes/class-mtf-radio-status.php';
require_once MTF_RADIO_DIR . 'includes/class-mtf-radio-rest.php';
require_once MTF_RADIO_DIR . 'includes/class-mtf-radio-player.php';
require_once MTF_RADIO_DIR . 'includes/class-mtf-radio-widget.php';
require_once MTF_RADIO_DIR . 'includes/class-mtf-radio-stats.php';

/**
 * Traducción al español incluida en el plugin.
 *
 * Si WordPress ya tiene una traducción descargada de WordPress.org para el idioma
 * del sitio, se usa esa. Si no, cualquier variante de español (es_CO, es_ES,
 * es_MX…) usa la traducción incluida en languages/.
 */
function mtf_radio_bundled_es( $locale = '' ) {
	$locale = $locale ? $locale : determine_locale();
	if ( 'es' !== $locale && 0 !== strpos( $locale, 'es_' ) ) {
		return false;
	}
	return ! is_readable( WP_LANG_DIR . '/plugins/mtf-radio-' . $locale . '.mo' );
}

add_action(
	'init',
	function () {
		if ( mtf_radio_bundled_es() ) {
			load_textdomain( 'mtf-radio', MTF_RADIO_DIR . 'languages/mtf-radio-es.mo' );
		}
	},
	0
);

add_filter(
	'load_script_translation_file',
	function ( $file, $handle, $domain ) {
		if ( 'mtf-radio' !== $domain || ( $file && is_readable( $file ) ) || ! mtf_radio_bundled_es() ) {
			return $file;
		}
		$es = MTF_RADIO_DIR . 'languages/mtf-radio-es-' . md5( 'blocks/player/index.js' ) . '.json';
		return is_readable( $es ) ? $es : $file;
	},
	10,
	3
);

MTF_Radio_Settings::init();
MTF_Radio_Rest::init();
MTF_Radio_Player::init();
MTF_Radio_Stats::init();
register_deactivation_hook( __FILE__, array( 'MTF_Radio_Stats', 'deactivate' ) );

/** Enlace "Ajustes" y "Manual" en la lista de plugins. */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( MTF_Radio_Settings::url() ) . '">' . esc_html__( 'Settings', 'mtf-radio' ) . '</a>',
			'<a href="' . esc_url( MTF_Radio_Settings::url( 'manual' ) ) . '">' . esc_html__( 'Guide', 'mtf-radio' ) . '</a>'
		);
		return $links;
	}
);
