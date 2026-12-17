<?php
/**
 * Endpoints públicos de solo lectura (sin datos personales):
 *   GET /wp-json/mtf-radio/v1/config → servidores y aviso (caché 5 min).
 *   GET /wp-json/mtf-radio/v1/estado → estado de cada servidor (caché 30 s).
 *   GET /wp-json/mtf-radio/v1/titulo → canción que suena (caché 15 s).
 * Las respuestas nunca se guardan en la caché de página.
 *
 * @package MTF_Radio
 */

defined( 'ABSPATH' ) || exit;

/**
 * API REST del reproductor.
 */
class MTF_Radio_Rest {

	const NS        = 'mtf-radio/v1';
	const MAX_AGE   = 3600; // Un título de más de 60 minutos ya no es válido.
	const TITLE_TTL = 15;

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'no_cache' ), 10, 3 );
	}

	public static function routes() {
		// Datos públicos de solo lectura: los mismos que necesita cualquier visitante para escuchar.
		foreach ( array( 'config', 'estado', 'titulo' ) as $route ) {
			register_rest_route(
				self::NS,
				'/' . $route,
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, $route ),
					'permission_callback' => '__return_true',
				)
			);
		}
	}

	/**
	 * Que ningún plugin de caché guarde estas respuestas.
	 *
	 * @param WP_REST_Response $response Respuesta.
	 * @param WP_REST_Server   $server   Servidor.
	 * @param WP_REST_Request  $request  Petición.
	 * @return WP_REST_Response
	 */
	public static function no_cache( $response, $server, $request ) {
		if ( 0 === strpos( $request->get_route(), '/' . self::NS ) ) {
			$response->header( 'Cache-Control', 'no-store, max-age=0' );
			$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
			do_action( 'litespeed_control_set_nocache', 'mtf-radio' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Gancho de LiteSpeed Cache.
		}
		return $response;
	}

	public static function config() {
		$c = MTF_Radio_Config::get();
		return rest_ensure_response(
			array(
				'servers' => array_values( $c['servers'] ),
				'notice'  => MTF_Radio_Settings::get( 'show_notice' ) ? (string) $c['notice'] : '',
			)
		);
	}

	public static function estado() {
		$c    = MTF_Radio_Config::get();
		$list = array();
		foreach ( MTF_Radio_Status::all( $c['servers'] ) as $r ) {
			$list[] = array(
				'url'          => $r['url'],
				'state'        => $r['state'],
				'stream_start' => $r['stream_start'],
			);
		}
		return rest_ensure_response( $list );
	}

	public static function titulo() {
		$source = MTF_Radio_Settings::get( 'show_title' ) ? MTF_Radio_Settings::get( 'titles_source' ) : 'none';
		if ( 'none' === $source ) {
			return rest_ensure_response( array( 'titulo' => '' ) );
		}
		$conf = MTF_Radio_Config::get();
		if ( in_array( $source, array( 'auto', 'url' ), true ) && MTF_Radio_Config::is_https( $conf['titles_url'] ) ) {
			return rest_ensure_response( self::title_from_url( $conf['titles_url'] ) );
		}
		if ( in_array( $source, array( 'auto', 'icecast' ), true ) ) {
			foreach ( MTF_Radio_Status::all( $conf['servers'] ) as $r ) {
				if ( 'live' === $r['state'] && '' !== $r['title'] ) {
					return rest_ensure_response( array( 'titulo' => $r['title'] ) );
				}
			}
		}
		return rest_ensure_response( array( 'titulo' => '' ) );
	}

	/**
	 * Título desde un JSON { "titulo": "...", "actualizado": segundos_unix }.
	 * La edad se calcula con la hora del servidor (el reloj del oyente puede estar mal).
	 *
	 * @param string $url Dirección.
	 * @return array
	 */
	private static function title_from_url( $url ) {
		$cached = get_transient( 'mtf_radio_title' );
		if ( ! is_array( $cached ) || ( $cached['url'] ?? '' ) !== $url ) {
			$cached = array(
				'url'     => $url,
				'title'   => '',
				'updated' => 0,
			);
			$res    = MTF_Radio_Config::remote_get( $url, 5 );
			if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
				$j = json_decode( wp_remote_retrieve_body( $res ), true );
				if ( is_array( $j ) ) {
					$cached['title']   = trim( wp_strip_all_tags( (string) ( $j['titulo'] ?? ( $j['title'] ?? '' ) ) ) );
					$cached['updated'] = (int) ( $j['actualizado'] ?? ( $j['updated'] ?? 0 ) );
				}
			}
			set_transient( 'mtf_radio_title', $cached, self::TITLE_TTL );
		}
		$age = $cached['updated'] > 0 ? max( 0, time() - $cached['updated'] ) : null;
		if ( '' === $cached['title'] || null === $age || $age > self::MAX_AGE ) {
			return array( 'titulo' => '' );
		}
		return array(
			'titulo'   => $cached['title'],
			'edad_seg' => $age,
		);
	}
}
