<?php
/**
 * Estado de cada servidor según su página de estado de Icecast (status-json.xsl).
 *
 * Estados:
 * - live:    transmitiendo.
 * - offAir:  sin señal, o "relleno" (montaje publicado sin stream_start).
 * - down:    no responde.
 * - unknown: respondió algo que no se puede interpretar; no se juzga y manda el audio.
 *
 * @package MTF_Radio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lectura de las páginas de estado.
 */
class MTF_Radio_Status {

	const CACHE   = 'mtf_radio_status';
	const TTL     = 30;
	const WHERE   = 'mtf_radio_status_pages'; // Dónde se encontró la página de estado de cada servidor.
	const TIMEOUT = 3;
	const LIMITE  = 10; // Segundos máximos para revisar todos los servidores en una actualización.

	/** Olvida la caché de estados. */
	public static function flush() {
		delete_transient( self::CACHE );
	}

	/**
	 * Estado de los servidores, en el mismo orden.
	 *
	 * @param string[] $servers Direcciones de los streams.
	 * @return array[] { url, state, stream_start, listeners, title }
	 */
	public static function all( $servers ) {
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) && isset( $cached['key'], $cached['data'] ) && md5( implode( '|', $servers ) ) === $cached['key'] ) {
			return $cached['data'];
		}
		$where   = (array) get_option( self::WHERE, array() );
		$pending = array();
		foreach ( $servers as $i => $url ) {
			$cands         = self::candidates( $url );
			$first         = ( isset( $where[ $url ] ) && in_array( $where[ $url ], $cands, true ) ) ? $where[ $url ] : $cands[0];
			$pending[ $i ] = array(
				'url'   => $url,
				'cands' => $cands,
				'try'   => $first,
			);
		}
		// Uno tras otro por la API HTTP de WordPress (modo seguro). El resultado se guarda TTL segundos.
		$inicio  = microtime( true );
		$results = array();
		foreach ( $pending as $p ) {
			$r = self::interpret( $p['url'], self::fetch_one( $p['try'] ) );
			// Si no hubo una página de Icecast válida, probar las otras direcciones (si queda tiempo).
			if ( ! $r['icecast'] ) {
				foreach ( $p['cands'] as $c ) {
					if ( $c === $p['try'] || microtime( true ) - $inicio > self::LIMITE ) {
						continue;
					}
					$alt = self::interpret( $p['url'], self::fetch_one( $c ) );
					if ( $alt['icecast'] ) {
						$r        = $alt;
						$p['try'] = $c;
						break;
					}
					if ( 'down' === $r['state'] && 'unknown' === $alt['state'] ) {
						$r = $alt;
					}
				}
			}
			if ( $r['icecast'] ) {
				$where[ $p['url'] ] = $p['try'];
			}
			unset( $r['icecast'] );
			$results[] = $r;
		}
		update_option( self::WHERE, $where, false );
		set_transient(
			self::CACHE,
			array(
				'key'  => md5( implode( '|', $servers ) ),
				'data' => $results,
			),
			self::TTL
		);
		return $results;
	}

	/**
	 * Dónde puede estar la página de estado: junto al stream y en la raíz del servidor.
	 *
	 * @param string $stream Dirección del stream.
	 * @return string[]
	 */
	public static function candidates( $stream ) {
		$p    = wp_parse_url( $stream );
		$base = $p['scheme'] . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
		$path = $p['path'] ?? '/';
		$dir  = rtrim( substr( $path, 0, (int) strrpos( $path, '/' ) ), '/' );
		$out  = array( $base . $dir . '/status-json.xsl' );
		if ( '' !== $dir ) {
			$out[] = $base . '/status-json.xsl';
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Una petición.
	 *
	 * @param string $url Dirección.
	 * @return array|null
	 */
	private static function fetch_one( $url ) {
		$res = MTF_Radio_Config::remote_get( $url, self::TIMEOUT );
		if ( is_wp_error( $res ) ) {
			return null;
		}
		return array(
			'code' => (int) wp_remote_retrieve_response_code( $res ),
			'body' => (string) wp_remote_retrieve_body( $res ),
		);
	}

	/**
	 * Convierte la respuesta de la página de estado en un estado.
	 *
	 * @param string     $stream Dirección del stream.
	 * @param array|null $resp   Respuesta.
	 * @return array
	 */
	private static function interpret( $stream, $resp ) {
		$r = array(
			'url'          => $stream,
			'state'        => 'down',
			'stream_start' => '',
			'listeners'    => null,
			'title'        => '',
			'icecast'      => false,
		);
		if ( ! $resp || $resp['code'] <= 0 ) {
			return $r;
		}
		$r['state'] = 'unknown';
		if ( 200 !== $resp['code'] ) {
			return $r;
		}
		$json = json_decode( $resp['body'], true );
		if ( ! is_array( $json ) || ! isset( $json['icestats'] ) || ! is_array( $json['icestats'] ) ) {
			return $r;
		}
		$r['icecast'] = true;
		$src          = $json['icestats']['source'] ?? null;
		if ( empty( $src ) ) {
			$r['state'] = 'offAir';
			return $r;
		}
		$sources = ( is_array( $src ) && array_keys( $src ) === range( 0, count( $src ) - 1 ) ) ? $src : array( $src );
		$want    = self::tail( $stream );
		$mount   = null;
		foreach ( $sources as $s ) {
			if ( is_array( $s ) && self::tail( (string) ( $s['listenurl'] ?? '' ) ) === $want ) {
				$mount = $s;
				break;
			}
		}
		if ( ! $mount && 1 === count( $sources ) && is_array( $sources[0] ) ) {
			$mount = $sources[0]; // Un solo montaje: es ese aunque el nombre no coincida.
		}
		if ( ! $mount ) {
			return $r; // Varios montajes y ninguno coincide.
		}
		$start             = (string) ( $mount['stream_start_iso8601'] ?? ( $mount['stream_start'] ?? '' ) );
		$r['stream_start'] = $start;
		$r['listeners']    = isset( $mount['listeners'] ) ? (int) $mount['listeners'] : null;
		$r['title']        = trim( wp_strip_all_tags( (string) ( $mount['title'] ?? ( $mount['yp_currently_playing'] ?? '' ) ) ) );
		// Sin stream_start es relleno. No se usa el campo "dummy": Icecast 2.4.4 lo envía vacío aunque transmita.
		$r['state'] = '' === trim( $start ) ? 'offAir' : 'live';
		return $r;
	}

	/**
	 * Nombre final de una dirección: ".../stream" → "stream", ".../radio.mp3" → "radio.mp3".
	 *
	 * @param string $url Dirección.
	 * @return string
	 */
	private static function tail( $url ) {
		return strtolower( basename( rtrim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' ) ) );
	}
}
