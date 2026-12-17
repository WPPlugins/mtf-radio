<?php
/**
 * Configuración vigente del reproductor.
 *
 * Fuentes, en orden (nunca quedarse sin servidores):
 * 1) Configuración central (opcional): documento de Firestore (API REST pública) o un JSON simple.
 *    Caché de 5 minutos.
 * 2) La última configuración central buena guardada.
 * 3) La lista de servidores escrita en los ajustes.
 *
 * @package MTF_Radio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lectura de la configuración.
 */
class MTF_Radio_Config {

	const CACHE     = 'mtf_radio_config';
	const LAST_GOOD = 'mtf_radio_config_last_good';
	const TTL       = 300;

	/**
	 * Dirección https válida. No se usa wp_http_validate_url() porque rechaza puertos como
	 * 8000, 8870 o 9036, habituales en servidores de streaming.
	 *
	 * @param mixed $url Dirección.
	 * @return bool
	 */
	public static function is_https( $url ) {
		if ( ! is_string( $url ) ) {
			return false;
		}
		$url = trim( $url );
		$p   = wp_parse_url( $url );
		return 0 === stripos( $url, 'https://' )
			&& false !== filter_var( $url, FILTER_VALIDATE_URL )
			&& ! empty( $p['host'] )
			&& ! isset( $p['user'] ) && ! isset( $p['pass'] )
			&& ! self::is_local_host( $p['host'] )
			&& ( empty( $p['port'] ) || ( $p['port'] > 0 && $p['port'] < 65536 ) );
	}

	/**
	 * Nombre o IP local o privada (localhost, 127.0.0.1, 10.x, 192.168.x, ::1...). Es una primera
	 * barrera al guardar; al hacer la petición, wp_safe_remote_get() vuelve a revisar a qué IP
	 * apunta realmente el nombre.
	 *
	 * @param string $host Host.
	 * @return bool
	 */
	private static function is_local_host( $host ) {
		$host = strtolower( trim( (string) $host, '[] ' ) );
		if ( 'localhost' === $host || '.localhost' === substr( $host, -10 ) || '.local' === substr( $host, -6 ) ) {
			return true;
		}
		if ( false !== filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return false === filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
		}
		return false;
	}

	/**
	 * Petición GET desde el servidor por la API HTTP de WordPress, en modo seguro.
	 *
	 * Usa wp_safe_remote_get(): rechaza direcciones locales o privadas y revisa cada redirección.
	 * Los servidores de streaming suelen usar puertos como 8000, 8870 o 9036, que el modo seguro no
	 * acepta por defecto; se permite solo el puerto de la dirección pedida, para ese mismo host y
	 * únicamente durante esta petición.
	 *
	 * @param string $url     Dirección (solo https).
	 * @param int    $timeout Segundos de espera.
	 * @return array|WP_Error Respuesta de la API HTTP de WordPress.
	 */
	public static function remote_get( $url, $timeout = 5 ) {
		if ( ! self::is_https( $url ) ) {
			return new WP_Error( 'mtf_radio_url', 'Only https addresses are allowed.' );
		}
		$url   = trim( $url );
		$host  = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$port  = (int) wp_parse_url( $url, PHP_URL_PORT );
		$allow = static function ( $ports, $h = '' ) use ( $host, $port ) {
			if ( $port && strtolower( (string) $h ) === $host ) {
				$ports[] = $port;
			}
			return $ports;
		};
		add_filter( 'http_allowed_safe_ports', $allow, 10, 2 );
		$res = wp_safe_remote_get(
			$url,
			array(
				'timeout'     => $timeout,
				'redirection' => 3,
				'user-agent'  => 'MTF-Radio/' . MTF_RADIO_VERSION,
				'headers'     => array( 'Accept' => 'application/json' ),
			)
		);
		remove_filter( 'http_allowed_safe_ports', $allow, 10 );
		return $res;
	}

	/**
	 * Configuración vigente.
	 *
	 * @return array { servers: string[], titles_url: string, notice: string, source: string }
	 */
	public static function get() {
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) && ! empty( $cached['servers'] ) ) {
			return $cached;
		}
		$conf = null;
		if ( MTF_Radio_Settings::get( 'remote_url' ) ) {
			$conf = self::fetch_remote( MTF_Radio_Settings::get( 'remote_url' ) );
			if ( $conf ) {
				update_option( self::LAST_GOOD, $conf, false );
				set_transient( self::CACHE, $conf, self::TTL );
				return $conf;
			}
			$last = get_option( self::LAST_GOOD );
			$conf = ( is_array( $last ) && ! empty( $last['servers'] ) ) ? $last : null;
		}
		if ( ! $conf ) {
			$conf = self::from_settings();
		}
		// Si la configuración central falló, reintentar en 1 minuto (no en cada visita).
		set_transient( self::CACHE, $conf, MINUTE_IN_SECONDS );
		return $conf;
	}

	/** Lista escrita en los ajustes. */
	public static function from_settings() {
		$servers = array_values( array_filter( array_map( 'trim', preg_split( '/[\r\n]+/', (string) MTF_Radio_Settings::get( 'servers' ) ) ), array( __CLASS__, 'is_https' ) ) );
		return array(
			'servers'    => $servers,
			'titles_url' => (string) MTF_Radio_Settings::get( 'titles_url' ),
			'notice'     => '',
			'source'     => 'ajustes',
		);
	}

	/**
	 * Lee la configuración central. Acepta:
	 * - Documento de Firestore (formato REST: { "fields": { ... } }).
	 * - JSON simple: { "servers": [...], "titles_url": "...", "notice": "..." }
	 *   (también "stream_urls", "stream_url", "titulos_url" y "aviso").
	 *
	 * @param string $url Dirección.
	 * @return array|null
	 */
	private static function fetch_remote( $url ) {
		$res = self::remote_get( $url, 5 );
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return null;
		}
		$doc = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $doc ) ) {
			return null;
		}
		$fields = isset( $doc['fields'] ) && is_array( $doc['fields'] ) ? self::from_firestore( $doc['fields'] ) : $doc;

		// Nombres tolerantes: sin mayúsculas ni espacios al inicio o al final ("aviso " → "aviso").
		$f = array();
		foreach ( $fields as $name => $value ) {
			$f[ strtolower( trim( (string) $name ) ) ] = $value;
		}
		$list = $f['servers'] ?? ( $f['stream_urls'] ?? array() );
		$list = is_array( $list ) ? $list : array();
		if ( ! $list && ! empty( $f['stream_url'] ) ) {
			$list = array( $f['stream_url'] );
		}
		$servers = array();
		foreach ( $list as $u ) {
			$u = is_string( $u ) ? trim( $u ) : '';
			if ( self::is_https( $u ) && ! in_array( $u, $servers, true ) ) {
				$servers[] = $u;
			}
		}
		if ( ! $servers ) {
			return null;
		}
		$titles = trim( (string) ( $f['titles_url'] ?? ( $f['titulos_url'] ?? '' ) ) );
		return array(
			'servers'    => $servers,
			'titles_url' => self::is_https( $titles ) ? $titles : (string) MTF_Radio_Settings::get( 'titles_url' ),
			'notice'     => sanitize_text_field( (string) ( $f['notice'] ?? ( $f['aviso'] ?? '' ) ) ),
			'source'     => 'central',
		);
	}

	/**
	 * Convierte los campos de Firestore ({ "x": { "stringValue": "..." } }) a valores simples.
	 *
	 * @param array $fields Campos de Firestore.
	 * @return array
	 */
	private static function from_firestore( $fields ) {
		$out = array();
		foreach ( $fields as $name => $v ) {
			$out[ $name ] = self::firestore_value( $v );
		}
		return $out;
	}

	private static function firestore_value( $v ) {
		if ( ! is_array( $v ) ) {
			return null;
		}
		if ( isset( $v['stringValue'] ) ) {
			return (string) $v['stringValue'];
		}
		if ( isset( $v['arrayValue'] ) ) {
			return array_map( array( __CLASS__, 'firestore_value' ), (array) ( $v['arrayValue']['values'] ?? array() ) );
		}
		if ( isset( $v['integerValue'] ) ) {
			return (int) $v['integerValue'];
		}
		if ( isset( $v['booleanValue'] ) ) {
			return (bool) $v['booleanValue'];
		}
		return null;
	}
}
