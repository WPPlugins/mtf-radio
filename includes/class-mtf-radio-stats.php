<?php
/**
 * Estadísticas de audiencia.
 *
 * Fuente principal: el propio reproductor. Cada escucha queda como un registro (inicio, duración,
 * servidor, desde dónde y cambios de servidor): el navegador avisa al empezar, cada 2 minutos
 * mientras suena ("sigo escuchando"), al cambiar de servidor y al pausar o cerrar. Además se
 * suman contadores por franja de 5 minutos para las gráficas. Funciona con cualquier servidor.
 *
 * Privacidad: no se usan cookies y no se guarda la dirección IP ni nada del navegador. Cada
 * escucha se reconoce con un código al azar que solo existe en esa pestaña mientras suena.
 *
 * Opcional: anotar también los oyentes que reportan los servidores Icecast en su página de
 * estado (incluye apps y otros reproductores que escuchan esos servidores).
 *
 * @package MTF_Radio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registro, consultas y pestaña "Estadísticas".
 */
class MTF_Radio_Stats {

	const HOOK       = 'mtf_radio_collect_stats';
	const SCHEDULE   = 'mtf_radio_5min';
	const DB_VERSION = '3';
	const DB_OPTION  = 'mtf_radio_db_version';
	const KEEP_DAYS  = 400;
	const SLOT       = 300; // 5 minutos.
	const VIAS       = array( 'barra', 'bloque', 'ventana', 'auto' );
	const LATIDO     = 120; // Segundos entre avisos "sigo escuchando".
	const TOPE       = 1500; // Escuchas nuevas aceptadas por franja de 5 minutos (evita inflar cifras).

	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- 5 minutos es el intervalo pedido.
		add_action( self::HOOK, array( __CLASS__, 'collect' ) );
		add_action( 'init', array( __CLASS__, 'setup' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_post_mtf_radio_csv', array( __CLASS__, 'csv' ) );
	}

	/** Nombre de la tabla de contadores. */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'mtf_radio_stats';
	}

	/** Nombre de la tabla de escuchas (un registro por escucha). */
	public static function sessions() {
		global $wpdb;
		return $wpdb->prefix . 'mtf_radio_escuchas';
	}

	/**
	 * Intervalo de 5 minutos.
	 *
	 * @param array $s Intervalos.
	 * @return array
	 */
	public static function schedules( $s ) {
		$s[ self::SCHEDULE ] = array(
			'interval' => self::SLOT,
			'display'  => __( 'Every 5 minutes (MTF Radio)', 'mtf-radio' ),
		);
		return $s;
	}

	/** Crea o actualiza la tabla; programa la lectura de Icecast solo si está activada. */
	public static function setup() {
		if ( self::DB_VERSION !== get_option( self::DB_OPTION ) ) {
			self::install();
		}
		$want = (bool) MTF_Radio_Settings::get( 'stats_icecast' );
		$next = wp_next_scheduled( self::HOOK );
		if ( $want && ! $next ) {
			wp_schedule_event( time() + 60, self::SCHEDULE, self::HOOK );
		} elseif ( ! $want && $next ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	/** Tablas: contadores por franja de 5 minutos y un registro por escucha. */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table = self::table();
		// La versión 1 (de prueba) tenía otras columnas: se reemplaza.
		if ( '1' === get_option( self::DB_OPTION ) ) {
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange
		}
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				slot datetime NOT NULL,
				metric varchar(100) NOT NULL,
				value int(10) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY  (slot,metric),
				KEY metric (metric)
			) {$charset};"
		);
		$escuchas = self::sessions();
		dbDelta(
			"CREATE TABLE {$escuchas} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				sesion char(16) NOT NULL,
				inicio datetime NOT NULL,
				ultimo datetime NOT NULL,
				segundos int(10) unsigned NOT NULL DEFAULT 0,
				servidor varchar(100) NOT NULL DEFAULT '',
				lugar varchar(10) NOT NULL DEFAULT '',
				cambios smallint(5) unsigned NOT NULL DEFAULT 0,
				franja datetime DEFAULT NULL,
				abierta tinyint(1) unsigned NOT NULL DEFAULT 1,
				PRIMARY KEY  (id),
				UNIQUE KEY sesion (sesion),
				KEY inicio (inicio),
				KEY ultimo (ultimo)
			) {$charset};"
		);
		update_option( self::DB_OPTION, self::DB_VERSION, false );
	}

	/** Al desactivar el plugin se detiene la lectura programada (los datos se conservan). */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Nombre corto de un servidor: "servidor.com" o "servidor.com:8000".
	 *
	 * @param string $url Dirección del stream.
	 * @return string
	 */
	public static function label( $url ) {
		$p = wp_parse_url( $url );
		return substr( strtolower( ( $p['host'] ?? (string) $url ) . ( isset( $p['port'] ) ? ':' . $p['port'] : '' ) ), 0, 90 );
	}

	/** Franja actual (UTC). */
	private static function slot_now() {
		return gmdate( 'Y-m-d H:i:00', (int) ( floor( time() / self::SLOT ) * self::SLOT ) );
	}

	/**
	 * Suma a un contador de la franja actual.
	 *
	 * @param string $metric Medida.
	 * @param int    $add    Cantidad.
	 * @param bool   $set    Reemplazar en vez de sumar.
	 */
	private static function bump( $metric, $add = 1, $set = false ) {
		global $wpdb;
		$tbl = self::table();
		if ( $set ) {
			$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (slot, metric, value) VALUES (%s, %s, %d) ON DUPLICATE KEY UPDATE value = VALUES(value)', $tbl, self::slot_now(), $metric, $add ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} else {
			$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (slot, metric, value) VALUES (%s, %s, %d) ON DUPLICATE KEY UPDATE value = value + VALUES(value)', $tbl, self::slot_now(), $metric, $add ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	/** Borra datos de más de 400 días (una vez al día). */
	private static function cleanup() {
		if ( get_transient( 'mtf_radio_stats_cleanup' ) ) {
			return;
		}
		set_transient( 'mtf_radio_stats_cleanup', 1, DAY_IN_SECONDS );
		global $wpdb;
		$tbl = self::table();
		$limite = gmdate( 'Y-m-d H:i:s', time() - self::KEEP_DAYS * DAY_IN_SECONDS );
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE slot < %s", $tbl, $limite ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$ses = self::sessions();
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE inicio < %s", $ses, $limite ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Ruta para los avisos del reproductor.
	 *
	 * Es pública a propósito: la llama el reproductor de cada visitante (sin sesión iniciada) para
	 * anotar escuchas anónimas. No devuelve datos ni guarda nada del visitante. Protecciones:
	 * - todos los valores se validan contra listas cerradas (tipo de aviso, servidores configurados
	 *   y lugares conocidos) y el código de escucha debe tener el formato exacto;
	 * - solo se aceptan TOPE escuchas nuevas por franja de 5 minutos;
	 * - los avisos de duración solo cuentan si corresponden a una escucha abierta, y nunca suman
	 *   más tiempo del que pasó de verdad desde el aviso anterior.
	 */
	public static function routes() {
		register_rest_route(
			MTF_Radio_Rest::NS,
			'/evento',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'event' ),
				'args'                => array(
					'e'  => array(
						'type'     => 'string',
						'enum'     => array( 'inicio', 'latido', 'cambio', 'fin' ),
						'required' => true,
					),
					'id' => array(
						'type'    => 'string',
						'pattern' => '^([a-f0-9]{16})?$',
						'default' => '',
					),
					's'  => array(
						'type'    => 'string',
						'default' => '',
					),
					'v'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Aviso del reproductor: suma 1 al contador que corresponda.
	 *
	 * @param WP_REST_Request $req Petición.
	 * @return WP_REST_Response
	 */
	public static function event( $req ) {
		if ( ! MTF_Radio_Settings::get( 'stats_player' ) ) {
			return new WP_REST_Response( null, 204 );
		}
		$e = (string) $req['e'];
		// Solo se aceptan servidores de la configuración actual y lugares conocidos.
		$cfg    = MTF_Radio_Config::get();
		$labels = array_map( array( __CLASS__, 'label' ), (array) ( $cfg['servers'] ?? array() ) );
		$s      = in_array( (string) $req['s'], $labels, true ) ? (string) $req['s'] : '';
		$v      = in_array( (string) $req['v'], self::VIAS, true ) ? (string) $req['v'] : '';
		$id     = (string) $req['id'];

		if ( '' !== $id ) {
			self::session_event( $e, $id, $s, $v );
			self::cleanup();
			return new WP_REST_Response( null, 204 );
		}

		// Reproductores de versiones anteriores (aún en la caché de algún visitante).
		if ( 'fin' === $e ) {
			return new WP_REST_Response( null, 204 );
		}
		if ( 'inicio' === $e ) {
			self::bump( 'inicios' );
		} elseif ( 'cambio' === $e ) {
			self::bump( 'cambios' );
		} else {
			self::bump( 'oyentes' );
			if ( $s ) {
				self::bump( 's:' . $s );
			}
			if ( $v ) {
				self::bump( 'v:' . $v );
			}
		}
		self::cleanup();
		return new WP_REST_Response( null, 204 );
	}

	/**
	 * Aviso de una escucha con código: crea o actualiza su registro.
	 *
	 * @param string $e  inicio | latido | cambio | fin.
	 * @param string $id Código al azar de la escucha.
	 * @param string $s  Servidor (ya validado).
	 * @param string $v  Lugar (ya validado).
	 */
	private static function session_event( $e, $id, $s, $v ) {
		global $wpdb;
		$ses   = self::sessions();
		$now   = time();
		$ahora = gmdate( 'Y-m-d H:i:s', $now );
		$slot  = self::slot_now();

		if ( 'inicio' === $e ) {
			$tbl     = self::table();
			$nuevas  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT value FROM %i WHERE slot = %s AND metric = 'inicios'", $tbl, $slot ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $nuevas >= self::TOPE ) {
				return;
			}
			$ok = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO %i (sesion, inicio, ultimo, servidor, lugar, franja) VALUES (%s, %s, %s, %s, %s, %s)", $ses, $id, $ahora, $ahora, $s, $v, $slot ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $ok ) {
				self::bump( 'inicios' );
				self::count_slot( $s, $v );
			}
			return;
		}

		$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, ultimo, servidor, lugar, franja FROM %i WHERE sesion = %s AND abierta = 1", $ses, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! $row ) {
			return;
		}
		// Solo se suma el tiempo que pasó de verdad, con un tope de un aviso y medio.
		$paso = max( 0, min( $now - strtotime( $row['ultimo'] . ' UTC' ), (int) ( self::LATIDO * 1.5 ) ) );
		$srv  = $s ? $s : $row['servidor'];
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"UPDATE %i SET ultimo = %s, segundos = segundos + %d, servidor = %s, cambios = cambios + %d, abierta = %d, franja = %s WHERE id = %d",
				$ses,
				$ahora,
				$paso,
				$srv,
				'cambio' === $e ? 1 : 0,
				'fin' === $e ? 0 : 1,
				$slot,
				(int) $row['id']
			)
		);
		if ( 'cambio' === $e ) {
			self::bump( 'cambios' );
		}
		// Primera vez que esta escucha llega a esta franja de 5 minutos: cuenta como oyente.
		if ( 'fin' !== $e && $row['franja'] !== $slot ) {
			self::count_slot( $srv, $row['lugar'] );
		}
	}

	/**
	 * Suma un oyente a la franja actual (con su servidor y lugar).
	 *
	 * @param string $s Servidor.
	 * @param string $v Lugar.
	 */
	private static function count_slot( $s, $v ) {
		self::bump( 'oyentes' );
		if ( $s ) {
			self::bump( 's:' . $s );
		}
		if ( $v ) {
			self::bump( 'v:' . $v );
		}
	}

	/**
	 * Oyentes que reportan los servidores Icecast. Si dos direcciones llevan al mismo servidor
	 * (el puerto directo y un proxy, por ejemplo), dan la misma transmisión y el mismo número:
	 * se cuentan una vez.
	 *
	 * @return int|null Total, o null si ningún servidor dio el dato.
	 */
	public static function icecast_total() {
		$cfg     = MTF_Radio_Config::get();
		$servers = (array) ( $cfg['servers'] ?? array() );
		if ( ! $servers ) {
			return null;
		}
		$total = null;
		$seen  = array();
		foreach ( MTF_Radio_Status::all( $servers ) as $st ) {
			if ( null === $st['listeners'] || ! in_array( $st['state'], array( 'live', 'offAir' ), true ) ) {
				continue;
			}
			$same = '' !== $st['stream_start'] ? $st['stream_start'] . '|' . $st['listeners'] : '';
			if ( '' !== $same && isset( $seen[ $same ] ) ) {
				continue;
			}
			if ( '' !== $same ) {
				$seen[ $same ] = true;
			}
			$total = (int) $total + max( 0, (int) $st['listeners'] );
		}
		return $total;
	}

	/** Lectura programada de Icecast (solo si está activada). */
	public static function collect() {
		if ( ! MTF_Radio_Settings::get( 'stats_icecast' ) ) {
			return;
		}
		MTF_Radio_Status::flush(); // Dato fresco, no el de la caché de 30 s.
		$n = self::icecast_total();
		if ( null !== $n ) {
			self::bump( 'icecast', $n, true );
		}
		self::cleanup();
	}

	/* ===================== Consultas ===================== */

	/**
	 * Valores de una medida por franja.
	 *
	 * @param string $metric Medida.
	 * @param int    $days   Días hacia atrás.
	 * @return array timestamp => valor
	 */
	private static function series( $metric, $days ) {
		global $wpdb;
		$tbl  = self::table();
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT slot, value FROM %i WHERE metric = %s AND slot >= %s ORDER BY slot", $tbl, $metric, gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ strtotime( $r['slot'] . ' UTC' ) ] = (int) $r['value'];
		}
		return $out;
	}

	/**
	 * Oyentes del reproductor por franja, con ceros donde nadie escuchaba
	 * (desde que empezaron las estadísticas).
	 *
	 * @param int $days  Días.
	 * @param int $since Primera franja con datos.
	 * @return array timestamp => oyentes
	 */
	private static function listeners( $days, $since ) {
		$raw   = self::series( 'oyentes', $days );
		$start = (int) max( $since, floor( ( time() - $days * DAY_IN_SECONDS ) / self::SLOT ) * self::SLOT );
		$now   = (int) ( floor( time() / self::SLOT ) * self::SLOT );
		$out   = array();
		for ( $t = $start; $t <= $now; $t += self::SLOT ) {
			$out[ $t ] = $raw[ $t ] ?? 0;
		}
		return $out;
	}

	/**
	 * Sumas por medida con un prefijo (servidores "s:" o lugares "v:").
	 *
	 * @param string $prefix Prefijo.
	 * @param int    $days   Días.
	 * @return array nombre => suma
	 */
	private static function sums( $prefix, $days ) {
		global $wpdb;
		$tbl  = self::table();
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT metric, SUM(value) AS total FROM %i WHERE metric LIKE %s AND slot >= %s GROUP BY metric ORDER BY total DESC", $tbl, $wpdb->esc_like( $prefix ) . '%', gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ substr( $r['metric'], strlen( $prefix ) ) ] = (int) $r['total'];
		}
		return $out;
	}

	/**
	 * Suma de una medida desde un momento.
	 *
	 * @param string $metric Medida.
	 * @param int    $from   Marca de tiempo.
	 * @return int
	 */
	private static function sum_since( $metric, $from ) {
		global $wpdb;
		$tbl = self::table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(value) FROM %i WHERE metric = %s AND slot >= %s", $tbl, $metric, gmdate( 'Y-m-d H:i:s', $from ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Horas escuchadas a partir de los avisos (cada uno vale 5 minutos).
	 *
	 * @param int $beats Avisos.
	 * @return string
	 */
	private static function hours( $beats ) {
		return number_format_i18n( $beats * self::SLOT / HOUR_IN_SECONDS, 1 );
	}

	/**
	 * Duración legible: "45 s", "12 min", "1 h 05 min".
	 *
	 * @param int $sec Segundos.
	 * @return string
	 */
	private static function duration( $sec ) {
		if ( $sec < 60 ) {
			/* translators: %d: seconds */
			return sprintf( __( '%d s', 'mtf-radio' ), $sec );
		}
		if ( $sec < HOUR_IN_SECONDS ) {
			/* translators: %d: minutes */
			return sprintf( __( '%d min', 'mtf-radio' ), (int) round( $sec / 60 ) );
		}
		/* translators: 1: hours, 2: minutes */
		return sprintf( __( '%1$d h %2$02d min', 'mtf-radio' ), (int) floor( $sec / HOUR_IN_SECONDS ), (int) round( ( $sec % HOUR_IN_SECONDS ) / 60 ) );
	}

	/** Inicio del día de hoy en la zona del sitio. */
	private static function today_start() {
		$d = new DateTime( 'now', wp_timezone() );
		$d->setTime( 0, 0 );
		return $d->getTimestamp();
	}

	/* ===================== Pestaña ===================== */

	/** Pestaña "Estadísticas". */
	public static function page() {
		global $wpdb;
		$tbl   = self::table();
		$first = $wpdb->get_var( $wpdb->prepare( 'SELECT MIN(slot) FROM %i', $tbl ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$o     = MTF_Radio_Settings::get();
		?>
		<div class="mtfr-stats">
			<form method="post" action="options.php" class="mtfr-stats-options">
				<?php settings_fields( 'mtf_radio' ); ?>
				<input type="hidden" name="<?php echo esc_attr( MTF_Radio_Settings::OPTION ); ?>[_tab]" value="estadisticas">
				<label class="mtfr-radio-line"><input type="checkbox" name="<?php echo esc_attr( MTF_Radio_Settings::OPTION ); ?>[stats_player]" value="1" <?php checked( $o['stats_player'] ); ?>> <strong><?php esc_html_e( 'Save player statistics', 'mtf-radio' ); ?></strong> — <?php esc_html_e( 'how many listen from this site, when, through which server and from where (bar, block, separate window). Works with any server.', 'mtf-radio' ); ?></label>
				<label class="mtfr-radio-line"><input type="checkbox" name="<?php echo esc_attr( MTF_Radio_Settings::OPTION ); ?>[stats_icecast]" value="1" <?php checked( $o['stats_icecast'] ); ?>> <strong><?php esc_html_e( 'Also record the listeners reported by the servers', 'mtf-radio' ); ?></strong> — <?php esc_html_e( 'only for Icecast/AzuraCast servers with a status page; includes people listening through the app or other players.', 'mtf-radio' ); ?></label>
				<p class="description"><?php esc_html_e( 'No cookies, no IP addresses and nobody is identified: each listen is saved anonymously (start, duration, server and where from) in your site\'s database, with counters every 5 minutes for the charts. Kept for 400 days.', 'mtf-radio' ); ?></p>
				<?php submit_button( __( 'Save', 'mtf-radio' ), 'secondary', 'submit', false ); ?>
			</form>
			<?php if ( ! $first ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'No data yet. It appears as soon as someone listens to the radio from the site.', 'mtf-radio' ); ?></p></div>
				</div>
				<?php
				return;
			endif;
			$since = strtotime( $first . ' UTC' );
			$web   = self::listeners( 30, $since );
			$ice   = $o['stats_icecast'] ? self::series( 'icecast', 30 ) : array();
			self::now_section( $web, $ice );
			self::day_section( $web, $ice );
			self::month_section( $web, $since );
			self::heat_section( $web );
			self::split_section();
			self::sessions_section();
			self::csv_section( $first );
			?>
		</div>
		<?php
	}

	/**
	 * Ahora y hoy.
	 *
	 * @param array $web Oyentes del reproductor por franja.
	 * @param array $ice Oyentes según los servidores.
	 */
	private static function now_section( $web, $ice ) {
		$now   = (int) ( floor( time() / self::SLOT ) * self::SLOT );
		// La franja actual todavía se está llenando: se toma la mayor entre esta y la anterior.
		$live  = max( $web[ $now ] ?? 0, $web[ $now - self::SLOT ] ?? 0 );
		$today = self::today_start();
		$peak  = 0;
		foreach ( $web as $ts => $v ) {
			if ( $ts >= $today ) {
				$peak = max( $peak, $v );
			}
		}
		// Con registros por escucha: escuchando ahora = avisaron en los últimos 2 minutos y medio.
		global $wpdb;
		$ses  = self::sessions();
		$hoy  = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS n, SUM(segundos) AS seg, AVG(segundos) AS media FROM %i WHERE inicio >= %s", $ses, gmdate( 'Y-m-d H:i:s', $today ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$vivo = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE abierta = 1 AND ultimo >= %s", $ses, gmdate( 'Y-m-d H:i:s', time() - (int) ( self::LATIDO * 1.25 ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$con  = $hoy && (int) $hoy['n'] > 0;
		$tiles = array(
			array( __( 'Listening now from the site', 'mtf-radio' ), number_format_i18n( $con ? $vivo : $live ), true ),
			array( __( 'Today\'s peak', 'mtf-radio' ), number_format_i18n( $peak ), false ),
			array( __( 'Listens started today', 'mtf-radio' ), number_format_i18n( self::sum_since( 'inicios', $today ) ), false ),
			array( __( 'Hours listened today', 'mtf-radio' ), $con ? number_format_i18n( (int) $hoy['seg'] / HOUR_IN_SECONDS, 1 ) : self::hours( self::sum_since( 'oyentes', $today ) ), false ),
		);
		if ( $con ) {
			$tiles[] = array( __( 'Average listen today', 'mtf-radio' ), self::duration( (int) round( (float) $hoy['media'] ) ), false );
		}
		if ( $ice ) {
			$last    = max( array_keys( $ice ) );
			$tiles[] = array( __( 'According to the servers (includes app)', 'mtf-radio' ), time() - $last < 20 * MINUTE_IN_SECONDS ? number_format_i18n( $ice[ $last ] ) : '—', false );
		}
		?>
		<h2><?php esc_html_e( 'Now and today', 'mtf-radio' ); ?></h2>
		<div class="mtfr-tiles">
			<?php foreach ( $tiles as $t ) : ?>
				<div class="mtfr-tile<?php echo $t[2] ? ' mtfr-tile--hero' : ''; ?>">
					<span class="mtfr-tile__label"><?php echo esc_html( $t[0] ); ?></span>
					<span class="mtfr-tile__value"><?php echo esc_html( $t[1] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Escala "bonita" para el eje.
	 *
	 * @param float $max Valor máximo.
	 * @return int
	 */
	private static function nice( $max ) {
		if ( $max <= 4 ) {
			return 4;
		}
		$p = pow( 10, floor( log10( $max ) ) );
		foreach ( array( 1, 2, 2.5, 5, 10 ) as $m ) {
			if ( $m * $p >= $max ) {
				return (int) ceil( $m * $p );
			}
		}
		return (int) ( 10 * $p );
	}

	/**
	 * Rejilla y eje Y.
	 *
	 * @param int $top Máximo de la escala.
	 * @param int $x0  Margen izquierdo.
	 * @param int $x1  Borde derecho.
	 * @param int $y0  Arriba.
	 * @param int $y1  Línea base.
	 * @return string SVG.
	 */
	private static function grid( $top, $x0, $x1, $y0, $y1 ) {
		$svg = '';
		for ( $i = 0; $i <= 4; $i++ ) {
			$y    = $y1 - ( $y1 - $y0 ) * $i / 4;
			$svg .= sprintf( '<line x1="%d" x2="%d" y1="%.1f" y2="%.1f" class="%s"/>', $x0, $x1, $y, $y, 0 === $i ? 'mtfr-axis' : 'mtfr-gridline' );
			$svg .= sprintf( '<text x="%d" y="%.1f" class="mtfr-tick" text-anchor="end" dy=".32em">%s</text>', $x0 - 6, $y, esc_html( number_format_i18n( $top * $i / 4 ) ) );
		}
		return $svg;
	}

	/**
	 * Línea (con cortes donde faltan datos de más de 15 minutos).
	 *
	 * @param array    $pts   timestamp => valor.
	 * @param callable $fx    Escala X.
	 * @param callable $fy    Escala Y.
	 * @param string   $class Clase CSS.
	 * @return string SVG.
	 */
	private static function line( $pts, $fx, $fy, $class ) {
		$svg  = '';
		$segs = array();
		$cur  = array();
		$prev = 0;
		foreach ( $pts as $ts => $v ) {
			if ( $cur && $ts - $prev > 15 * MINUTE_IN_SECONDS ) {
				$segs[] = $cur;
				$cur    = array();
			}
			$cur[ $ts ] = $v;
			$prev       = $ts;
		}
		if ( $cur ) {
			$segs[] = $cur;
		}
		foreach ( $segs as $seg ) {
			$d = '';
			foreach ( $seg as $ts => $v ) {
				$d .= ( '' === $d ? 'M' : 'L' ) . sprintf( '%.1f %.1f', $fx( $ts ), $fy( $v ) );
			}
			$svg .= '<path class="mtfr-line ' . esc_attr( $class ) . '" d="' . esc_attr( $d ) . '"/>';
			if ( 1 === count( $seg ) ) {
				$k    = array_keys( $seg );
				$svg .= sprintf( '<circle class="mtfr-dot %s" cx="%.1f" cy="%.1f" r="4"/>', esc_attr( $class ), $fx( $k[0] ), $fy( $seg[ $k[0] ] ) );
			}
		}
		return $svg;
	}

	/**
	 * Últimas 24 horas.
	 *
	 * @param array $web Oyentes del reproductor.
	 * @param array $ice Oyentes según los servidores.
	 */
	private static function day_section( $web, $ice ) {
		$end   = time();
		$start = $end - DAY_IN_SECONDS;
		$cut   = function ( $arr ) use ( $start ) {
			return array_filter(
				$arr,
				function ( $ts ) use ( $start ) {
					return $ts >= $start;
				},
				ARRAY_FILTER_USE_KEY
			);
		};
		$web  = $cut( $web );
		$ice  = $cut( $ice );
		$w    = 760;
		$h    = 240;
		$x0   = 44;
		$x1   = $w - 10;
		$y0   = 12;
		$y1   = $h - 28;
		$top  = self::nice( max( $web ? max( $web ) : 0, $ice ? max( $ice ) : 0 ) );
		$fx   = function ( $ts ) use ( $start, $end, $x0, $x1 ) {
			return $x0 + ( $x1 - $x0 ) * ( $ts - $start ) / ( $end - $start );
		};
		$fy   = function ( $v ) use ( $top, $y0, $y1 ) {
			return $y1 - ( $y1 - $y0 ) * $v / $top;
		};
		$svg  = self::grid( $top, $x0, $x1, $y0, $y1 );
		$tz   = wp_timezone();
		$d    = new DateTime( '@' . $start );
		$d->setTimezone( $tz );
		$d->setTime( (int) $d->format( 'H' ) - ( (int) $d->format( 'H' ) % 3 ) + 3, 0 );
		for ( $t = $d->getTimestamp(); $t < $end; $t += 3 * HOUR_IN_SECONDS ) {
			$svg .= sprintf( '<text x="%.1f" y="%d" class="mtfr-tick" text-anchor="middle">%s</text>', $fx( $t ), $y1 + 18, esc_html( wp_date( 'H:i', $t ) ) );
		}
		if ( $web ) {
			$keys = array_keys( $web );
			$area = 'M' . sprintf( '%.1f %.1f', $fx( $keys[0] ), $y1 );
			foreach ( $web as $ts => $v ) {
				$area .= sprintf( 'L%.1f %.1f', $fx( $ts ), $fy( $v ) );
			}
			$area .= sprintf( 'L%.1f %.1fZ', $fx( end( $keys ) ), $y1 );
			$svg  .= '<path class="mtfr-area" d="' . esc_attr( $area ) . '"/>';
		}
		$svg .= self::line( $ice, $fx, $fy, 'mtfr-s2' );
		$svg .= self::line( $web, $fx, $fy, 'mtfr-s1' );

		// Zonas para el cursor.
		$step = ( $x1 - $x0 ) / ( DAY_IN_SECONDS / self::SLOT );
		foreach ( array_unique( array_merge( array_keys( $web ), array_keys( $ice ) ) ) as $ts ) {
			$tip = wp_date( 'H:i', $ts ) . ' · ' . sprintf(
				/* translators: %s: number of listeners */
				__( 'site: %s', 'mtf-radio' ),
				number_format_i18n( $web[ $ts ] ?? 0 )
			);
			if ( isset( $ice[ $ts ] ) ) {
				/* translators: %s: number of listeners */
				$tip .= ' · ' . sprintf( __( 'servers: %s', 'mtf-radio' ), number_format_i18n( $ice[ $ts ] ) );
			}
			$svg .= sprintf(
				'<g class="mtfr-hit"><rect x="%.1f" y="%d" width="%.1f" height="%d"/><line x1="%.1f" x2="%.1f" y1="%d" y2="%d"/><circle cx="%.1f" cy="%.1f" r="4"/><title>%s</title></g>',
				$fx( $ts ) - $step / 2,
				$y0,
				$step,
				$y1 - $y0,
				$fx( $ts ),
				$fx( $ts ),
				$y0,
				$y1,
				$fx( $ts ),
				$fy( $web[ $ts ] ?? 0 ),
				esc_html( $tip )
			);
		}
		$peak = $web ? max( $web ) : 0;
		$avg  = $web ? array_sum( $web ) / count( $web ) : 0;
		?>
		<h2><?php esc_html_e( 'Last 24 hours', 'mtf-radio' ); ?></h2>
		<p class="mtfr-kpis">
			<?php
			/* translators: 1: peak, 2: average */
			echo esc_html( sprintf( __( 'From the site — peak: %1$s · average: %2$s', 'mtf-radio' ), number_format_i18n( $peak ), number_format_i18n( $avg, 1 ) ) );
			?>
		</p>
		<figure class="mtfr-chart">
			<?php if ( $ice ) : ?>
				<div class="mtfr-legend">
					<span><i class="mtfr-key mtfr-s1"></i><?php esc_html_e( 'From the site (player)', 'mtf-radio' ); ?></span>
					<span><i class="mtfr-key mtfr-s2"></i><?php esc_html_e( 'According to the servers (includes app)', 'mtf-radio' ); ?></span>
				</div>
			<?php endif; ?>
			<svg viewBox="0 0 <?php echo (int) $w; ?> <?php echo (int) $h; ?>" role="img" aria-label="<?php esc_attr_e( 'Listeners over the last 24 hours, every 5 minutes', 'mtf-radio' ); ?>"><?php echo wp_kses( $svg, self::svg_tags() ); ?></svg>
			<figcaption><?php esc_html_e( 'Listeners every 5 minutes. Hover over the chart to see each moment.', 'mtf-radio' ); ?></figcaption>
		</figure>
		<?php
	}

	/**
	 * Últimos 30 días.
	 *
	 * @param array $web   Oyentes del reproductor.
	 * @param int   $since Primera franja con datos.
	 */
	private static function month_section( $web, $since ) {
		global $wpdb;
		$tbl  = self::table();
		$from = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT slot, metric, value FROM %i WHERE metric IN ('inicios','cambios') AND slot >= %s", $tbl, $from ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$extra = array();
		foreach ( (array) $rows as $r ) {
			$k = wp_date( 'Y-m-d', strtotime( $r['slot'] . ' UTC' ) );
			$extra[ $k ][ $r['metric'] ] = ( $extra[ $k ][ $r['metric'] ] ?? 0 ) + (int) $r['value'];
		}
		$days = array();
		foreach ( $web as $ts => $v ) {
			$k = wp_date( 'Y-m-d', $ts );
			if ( ! isset( $days[ $k ] ) ) {
				$days[ $k ] = array(
					'peak'    => -1,
					'sum'     => 0,
					'n'       => 0,
					'peak_at' => $ts,
				);
			}
			$days[ $k ]['sum'] += $v;
			++$days[ $k ]['n'];
			if ( $v > $days[ $k ]['peak'] ) {
				$days[ $k ]['peak']    = $v;
				$days[ $k ]['peak_at'] = $ts;
			}
		}
		$list   = array();
		$labels = array();
		for ( $i = 29; $i >= 0; $i-- ) {
			$ts           = time() - $i * DAY_IN_SECONDS;
			$k            = wp_date( 'Y-m-d', $ts );
			$list[ $k ]   = $days[ $k ] ?? null;
			$labels[ $k ] = wp_date( 'j M', $ts );
		}
		$w    = 760;
		$h    = 240;
		$x0   = 44;
		$x1   = $w - 10;
		$y0   = 12;
		$y1   = $h - 28;
		$max  = 0;
		foreach ( $list as $d ) {
			$max = $d ? max( $max, $d['peak'] ) : $max;
		}
		$top  = self::nice( $max );
		$slot = ( $x1 - $x0 ) / 30;
		$bw   = max( 4, $slot - 4 );
		$svg  = self::grid( $top, $x0, $x1, $y0, $y1 );
		$i    = 0;
		foreach ( $list as $k => $d ) {
			$x = $x0 + $slot * $i + ( $slot - $bw ) / 2;
			if ( 0 === $i % 5 || 29 === $i ) {
				$svg .= sprintf( '<text x="%.1f" y="%d" class="mtfr-tick" text-anchor="middle">%s</text>', $x + $bw / 2, $y1 + 18, esc_html( $labels[ $k ] ) );
			}
			if ( $d && $d['peak'] > 0 ) {
				$bh   = max( 1, ( $y1 - $y0 ) * $d['peak'] / $top );
				$r    = min( 4, $bw / 2, $bh );
				$yt   = $y1 - $bh;
				$path = sprintf( 'M%.1f %.1fV%.1fQ%.1f %.1f %.1f %.1fH%.1fQ%.1f %.1f %.1f %.1fV%.1fZ', $x, $y1, $yt + $r, $x, $yt, $x + $r, $yt, $x + $bw - $r, $x + $bw, $yt, $x + $bw, $yt + $r, $y1 );
				$tip  = sprintf(
					/* translators: 1: date, 2: peak, 3: peak time, 4: listens, 5: hours */
					__( '%1$s — peak %2$s at %3$s · %4$s listens · %5$s hours', 'mtf-radio' ),
					$labels[ $k ],
					number_format_i18n( $d['peak'] ),
					wp_date( 'H:i', $d['peak_at'] ),
					number_format_i18n( $extra[ $k ]['inicios'] ?? 0 ),
					self::hours( $d['sum'] )
				);
				$svg .= sprintf( '<g class="mtfr-bar-g"><rect class="mtfr-bar-hit" x="%.1f" y="%d" width="%.1f" height="%d"/><path class="mtfr-bar" d="%s"/><title>%s</title></g>', $x0 + $slot * $i, $y0, $slot, $y1 - $y0, esc_attr( $path ), esc_html( $tip ) );
			}
			++$i;
		}
		?>
		<h2><?php esc_html_e( 'Last 30 days', 'mtf-radio' ); ?></h2>
		<figure class="mtfr-chart">
			<svg viewBox="0 0 <?php echo (int) $w; ?> <?php echo (int) $h; ?>" role="img" aria-label="<?php esc_attr_e( 'Daily peak listeners from the site, last 30 days', 'mtf-radio' ); ?>"><?php echo wp_kses( $svg, self::svg_tags() ); ?></svg>
			<figcaption><?php esc_html_e( 'Daily peak listeners. Hover over a bar to see the peak time, listens and hours.', 'mtf-radio' ); ?></figcaption>
		</figure>
		<details class="mtfr-table-toggle">
			<summary><?php esc_html_e( 'View as table', 'mtf-radio' ); ?></summary>
			<table class="widefat striped">
				<thead><tr>
					<th><?php esc_html_e( 'Day', 'mtf-radio' ); ?></th>
					<th><?php esc_html_e( 'Peak', 'mtf-radio' ); ?></th>
					<th><?php esc_html_e( 'Peak time', 'mtf-radio' ); ?></th>
					<th><?php esc_html_e( 'Average', 'mtf-radio' ); ?></th>
					<th><?php esc_html_e( 'Listens started', 'mtf-radio' ); ?></th>
					<th><?php esc_html_e( 'Hours listened', 'mtf-radio' ); ?></th>
					<th><?php esc_html_e( 'Server changes', 'mtf-radio' ); ?></th>
				</tr></thead>
				<tbody>
					<?php foreach ( array_reverse( $list, true ) as $k => $d ) : ?>
						<?php
						if ( ! $d ) {
							continue;
						}
						?>
						<tr>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $k . ' 12:00 UTC' ) ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $d['peak'] ) ); ?></td>
							<td><?php echo esc_html( $d['peak'] > 0 ? wp_date( 'H:i', $d['peak_at'] ) : '—' ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $d['n'] ? $d['sum'] / $d['n'] : 0, 1 ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $extra[ $k ]['inicios'] ?? 0 ) ); ?></td>
							<td><?php echo esc_html( self::hours( $d['sum'] ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $extra[ $k ]['cambios'] ?? 0 ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</details>
		<?php
	}

	/**
	 * Mapa de calor: promedio de oyentes por día de la semana y hora.
	 *
	 * @param array $web Oyentes del reproductor por franja.
	 */
	private static function heat_section( $web ) {
		$sum = array();
		$n   = array();
		foreach ( $web as $ts => $v ) {
			$dw                = (int) wp_date( 'N', $ts ); // 1 = lunes.
			$hr                = (int) wp_date( 'G', $ts );
			$sum[ $dw ][ $hr ] = ( $sum[ $dw ][ $hr ] ?? 0 ) + $v;
			$n[ $dw ][ $hr ]   = ( $n[ $dw ][ $hr ] ?? 0 ) + 1;
		}
		$avg = array();
		$max = 0;
		foreach ( $sum as $dw => $hours ) {
			foreach ( $hours as $hr => $s ) {
				$avg[ $dw ][ $hr ] = $s / $n[ $dw ][ $hr ];
				$max               = max( $max, $avg[ $dw ][ $hr ] );
			}
		}
		$days = array(
			1 => __( 'Mon', 'mtf-radio' ),
			2 => __( 'Tue', 'mtf-radio' ),
			3 => __( 'Wed', 'mtf-radio' ),
			4 => __( 'Thu', 'mtf-radio' ),
			5 => __( 'Fri', 'mtf-radio' ),
			6 => __( 'Sat', 'mtf-radio' ),
			7 => __( 'Sun', 'mtf-radio' ),
		);
		$cw  = 28;
		$ch  = 24;
		$x0  = 40;
		$y0  = 20;
		$w   = $x0 + 24 * $cw + 4;
		$h   = $y0 + 7 * $ch + 4;
		$svg = '';
		for ( $hr = 0; $hr < 24; $hr += 3 ) {
			$svg .= sprintf( '<text x="%.1f" y="%d" class="mtfr-tick" text-anchor="middle">%02d h</text>', $x0 + $hr * $cw + $cw / 2, $y0 - 7, $hr );
		}
		$row = 0;
		foreach ( $days as $dw => $name ) {
			$y    = $y0 + $row * $ch;
			$svg .= sprintf( '<text x="%d" y="%.1f" class="mtfr-tick" text-anchor="end" dy=".32em">%s</text>', $x0 - 6, $y + $ch / 2, esc_html( $name ) );
			for ( $hr = 0; $hr < 24; $hr++ ) {
				$x = $x0 + $hr * $cw;
				if ( isset( $avg[ $dw ][ $hr ] ) ) {
					$v    = $avg[ $dw ][ $hr ];
					$pct  = $max > 0 ? (int) round( 6 + 94 * $v / $max ) : 6;
					$tip  = sprintf(
						/* translators: 1: day, 2: hour, 3: average */
						__( '%1$s %2$s – average %3$s listeners', 'mtf-radio' ),
						$name,
						sprintf( '%02d:00', $hr ),
						number_format_i18n( $v, 1 )
					);
					$svg .= sprintf( '<rect class="mtfr-cell" x="%d" y="%d" width="%d" height="%d" rx="3" fill="%s"><title>%s</title></rect>', $x + 1, $y + 1, $cw - 2, $ch - 2, esc_attr( self::mix( '#135e96', '#f0f6fc', $pct ) ), esc_html( $tip ) );
				} else {
					$svg .= sprintf( '<rect class="mtfr-cell mtfr-cell--empty" x="%d" y="%d" width="%d" height="%d" rx="3"><title>%s</title></rect>', $x + 1, $y + 1, $cw - 2, $ch - 2, esc_html__( 'No data yet', 'mtf-radio' ) );
				}
			}
			++$row;
		}
		?>
		<h2><?php esc_html_e( 'When people listen most', 'mtf-radio' ); ?></h2>
		<figure class="mtfr-chart mtfr-chart--heat">
			<svg viewBox="0 0 <?php echo (int) $w; ?> <?php echo (int) $h; ?>" role="img" aria-label="<?php esc_attr_e( 'Average listeners by weekday and hour, last 30 days', 'mtf-radio' ); ?>"><?php echo wp_kses( $svg, self::svg_tags() ); ?></svg>
			<figcaption>
				<span class="mtfr-heat-legend"><?php esc_html_e( 'Less', 'mtf-radio' ); ?> <span class="mtfr-heat-ramp" aria-hidden="true"></span> <?php esc_html_e( 'More', 'mtf-radio' ); ?></span>
				<?php
				/* translators: %s: highest average */
				echo esc_html( sprintf( __( 'Average listeners from the site by day and hour (last 30 days, site time). The darkest shade is %s.', 'mtf-radio' ), number_format_i18n( $max, 1 ) ) );
				?>
			</figcaption>
		</figure>
		<?php
	}

	/**
	 * Lista con barras horizontales (parte de un total).
	 *
	 * @param array $items Nombre => valor.
	 * @param int   $total Total.
	 */
	private static function share_list( $items, $total ) {
		if ( ! $items || ! $total ) {
			echo '<p class="description">' . esc_html__( 'No data yet.', 'mtf-radio' ) . '</p>';
			return;
		}
		echo '<table class="mtfr-share"><tbody>';
		foreach ( $items as $name => $v ) {
			$pct = 100 * $v / $total;
			printf(
				'<tr><th scope="row">%1$s</th><td><span class="mtfr-share__bar" style="width:%2$s%%"></span></td><td class="mtfr-share__num">%3$s %%</td><td class="mtfr-share__num">%4$s h</td></tr>',
				esc_html( $name ),
				esc_attr( (string) round( max( 1, $pct ), 1 ) ),
				esc_html( number_format_i18n( $pct, 0 ) ),
				esc_html( self::hours( $v ) )
			);
		}
		echo '</tbody></table>';
	}

	/** Por servidor y por lugar (últimos 7 días). */
	private static function split_section() {
		$week  = time() - 7 * DAY_IN_SECONDS;
		$total = self::sum_since( 'oyentes', $week );
		$srv   = self::sums( 's:', 7 );
		$vias  = self::sums( 'v:', 7 );
		$names = self::place_names();
		$v2    = array();
		foreach ( $vias as $k => $v ) {
			$v2[ $names[ $k ] ?? $k ] = $v;
		}
		$changes = self::sum_since( 'cambios', $week );
		?>
		<div class="mtfr-split">
			<section>
				<h2><?php esc_html_e( 'By server (7 days)', 'mtf-radio' ); ?></h2>
				<?php self::share_list( $srv, $total ); ?>
				<p class="description">
					<?php
					/* translators: %s: number of changes */
					echo esc_html( sprintf( _n( 'The player switched servers %s time due to failures.', 'The player switched servers %s times due to failures.', $changes, 'mtf-radio' ), number_format_i18n( $changes ) ) );
					?>
				</p>
			</section>
			<section>
				<h2><?php esc_html_e( 'Where they listen from (7 days)', 'mtf-radio' ); ?></h2>
				<?php self::share_list( $v2, $total ); ?>
			</section>
		</div>
		<?php
	}

	/** Últimas escuchas (un registro por escucha). */
	private static function sessions_section() {
		global $wpdb;
		$ses  = self::sessions();
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT inicio, ultimo, segundos, servidor, lugar, cambios, abierta FROM %i ORDER BY inicio DESC LIMIT 30', $ses ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! $rows ) {
			return;
		}
		$names = self::place_names();
		$vivo  = time() - (int) ( self::LATIDO * 1.25 );
		?>
		<h2><?php esc_html_e( 'Latest listens', 'mtf-radio' ); ?></h2>
		<table class="widefat striped mtfr-escuchas">
			<thead><tr>
				<th><?php esc_html_e( 'Started', 'mtf-radio' ); ?></th>
				<th><?php esc_html_e( 'Duration', 'mtf-radio' ); ?></th>
				<th><?php esc_html_e( 'Server', 'mtf-radio' ); ?></th>
				<th><?php esc_html_e( 'From', 'mtf-radio' ); ?></th>
				<th><?php esc_html_e( 'Server changes', 'mtf-radio' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $rows as $r ) : ?>
				<?php $activa = $r['abierta'] && strtotime( $r['ultimo'] . ' UTC' ) >= $vivo; ?>
				<tr>
					<td><?php echo esc_html( wp_date( 'j M, g:i a', strtotime( $r['inicio'] . ' UTC' ) ) ); ?></td>
					<td><?php echo esc_html( self::duration( (int) $r['segundos'] ) ); ?><?php echo $activa ? ' <span class="mtfr-en-vivo">● ' . esc_html__( 'listening now', 'mtf-radio' ) . '</span>' : ''; ?></td>
					<td><?php echo esc_html( $r['servidor'] ? $r['servidor'] : '—' ); ?></td>
					<td><?php echo esc_html( $names[ $r['lugar'] ] ?? '—' ); ?></td>
					<td><?php echo esc_html( number_format_i18n( (int) $r['cambios'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'The last 30 listens from the site. Each one is anonymous: no cookies, no IP address and no data about the person.', 'mtf-radio' ); ?></p>
		<?php
	}

	/** Nombres de los lugares desde donde se escucha. */
	private static function place_names() {
		return array(
			'barra'   => __( 'Sticky bar', 'mtf-radio' ),
			'bloque'  => __( 'Player on a page (block, shortcode or widget)', 'mtf-radio' ),
			'ventana' => __( 'Separate window', 'mtf-radio' ),
			'auto'    => __( 'Autoplay', 'mtf-radio' ),
		);
	}

	/**
	 * Valor seguro para una celda de CSV: si empieza como una fórmula de Excel, se antepone un
	 * apóstrofo para que se lea como texto.
	 *
	 * @param mixed $v Valor.
	 * @return mixed
	 */
	private static function cell( $v ) {
		if ( is_string( $v ) && '' !== $v && in_array( $v[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $v;
		}
		return $v;
	}

	/**
	 * Descarga en CSV.
	 *
	 * @param string $first Primera franja guardada.
	 */
	private static function csv_section( $first ) {
		?>
		<h2><?php esc_html_e( 'Download data', 'mtf-radio' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mtfr-csv">
			<input type="hidden" name="action" value="mtf_radio_csv">
			<?php wp_nonce_field( 'mtf_radio_csv' ); ?>
			<label for="mtfr-csv-days"><?php esc_html_e( 'Period', 'mtf-radio' ); ?></label>
			<select id="mtfr-csv-days" name="dias">
				<option value="7"><?php esc_html_e( 'Last 7 days', 'mtf-radio' ); ?></option>
				<option value="30" selected><?php esc_html_e( 'Last 30 days', 'mtf-radio' ); ?></option>
				<option value="90"><?php esc_html_e( 'Last 90 days', 'mtf-radio' ); ?></option>
				<option value="400"><?php esc_html_e( 'All', 'mtf-radio' ); ?></option>
			</select>
			<label for="mtfr-csv-tipo"><?php esc_html_e( 'Content', 'mtf-radio' ); ?></label>
			<select id="mtfr-csv-tipo" name="tipo">
				<option value="resumen"><?php esc_html_e( 'Summary every 5 minutes', 'mtf-radio' ); ?></option>
				<option value="escuchas"><?php esc_html_e( 'One row per listen', 'mtf-radio' ); ?></option>
			</select>
			<?php submit_button( __( 'Download CSV (Excel)', 'mtf-radio' ), 'secondary', 'submit', false ); ?>
		</form>
		<p class="description">
			<?php
			/* translators: %s: date */
			echo esc_html( sprintf( __( 'Summary: one row per 5 minutes with listeners from the site, listens started, server changes, listeners per server and, if enabled, what the servers report. One row per listen: start, end, duration, server, where from and server changes. Data since %s.', 'mtf-radio' ), wp_date( get_option( 'date_format' ), strtotime( $first . ' UTC' ) ) ) );
			?>
		</p>
		<?php
	}

	/** Genera el CSV. */
	public static function csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You don\'t have permission to do this.', 'mtf-radio' ), 403 );
		}
		check_admin_referer( 'mtf_radio_csv' );
		global $wpdb;
		$days = isset( $_POST['dias'] ) ? min( self::KEEP_DAYS, max( 1, absint( $_POST['dias'] ) ) ) : 30;
		$tipo = isset( $_POST['tipo'] ) ? sanitize_key( wp_unslash( $_POST['tipo'] ) ) : 'resumen';
		if ( 'escuchas' === $tipo ) {
			self::csv_sessions( $days );
		}
		$tbl  = self::table();
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT slot, metric, value FROM %i WHERE slot >= %s ORDER BY slot", $tbl, gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$by   = array();
		$cols = array();
		foreach ( (array) $rows as $r ) {
			$by[ $r['slot'] ][ $r['metric'] ] = (int) $r['value'];
			$cols[ $r['metric'] ]             = true;
		}
		$fixed = array(
			'oyentes' => __( 'Listeners from the site', 'mtf-radio' ),
			'inicios' => __( 'Listens started', 'mtf-radio' ),
			'cambios' => __( 'Server changes', 'mtf-radio' ),
			'icecast' => __( 'Listeners according to the servers', 'mtf-radio' ),
		);
		$order = array();
		$head  = array( __( 'Date and time', 'mtf-radio' ) );
		foreach ( $fixed as $k => $label ) {
			if ( isset( $cols[ $k ] ) || 'icecast' !== $k ) {
				$order[] = $k;
				$head[]  = $label;
			}
		}
		foreach ( array_keys( $cols ) as $k ) {
			if ( 0 === strpos( $k, 's:' ) || 0 === strpos( $k, 'v:' ) ) {
				$order[] = $k;
				if ( 0 === strpos( $k, 's:' ) ) {
					/* translators: %s: server name */
					$head[] = sprintf( __( 'Server %s', 'mtf-radio' ), substr( $k, 2 ) );
				} else {
					/* translators: %s: where the player was (bar, page, window, autoplay) */
					$head[] = sprintf( __( 'From %s', 'mtf-radio' ), substr( $k, 2 ) );
				}
			}
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="mtf-radio-estadisticas-' . wp_date( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Para que Excel lea las tildes.
		fputcsv( $out, array_map( array( __CLASS__, 'cell' ), $head ), ';' );
		foreach ( $by as $slot => $vals ) {
			$line = array( wp_date( 'Y-m-d H:i', strtotime( $slot . ' UTC' ) ) );
			foreach ( $order as $k ) {
				$line[] = $vals[ $k ] ?? ( 'icecast' === $k ? '' : 0 );
			}
			fputcsv( $out, array_map( array( __CLASS__, 'cell' ), $line ), ';' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * CSV con una fila por escucha.
	 *
	 * @param int $days Días hacia atrás.
	 */
	private static function csv_sessions( $days ) {
		global $wpdb;
		$ses   = self::sessions();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT inicio, ultimo, segundos, servidor, lugar, cambios FROM %i WHERE inicio >= %s ORDER BY inicio", $ses, gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$names = self::place_names();
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="mtf-radio-escuchas-' . wp_date( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Para que Excel lea las tildes.
		$head = array( __( 'Started', 'mtf-radio' ), __( 'Last signal', 'mtf-radio' ), __( 'Minutes', 'mtf-radio' ), __( 'Server', 'mtf-radio' ), __( 'From', 'mtf-radio' ), __( 'Server changes', 'mtf-radio' ) );
		fputcsv( $out, array_map( array( __CLASS__, 'cell' ), $head ), ';' );
		foreach ( (array) $rows as $r ) {
			$line = array(
				wp_date( 'Y-m-d H:i:s', strtotime( $r['inicio'] . ' UTC' ) ),
				wp_date( 'Y-m-d H:i:s', strtotime( $r['ultimo'] . ' UTC' ) ),
				number_format( (int) $r['segundos'] / 60, 1, ',', '' ),
				$r['servidor'],
				$names[ $r['lugar'] ] ?? '',
				(int) $r['cambios'],
			);
			fputcsv( $out, array_map( array( __CLASS__, 'cell' ), $line ), ';' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/** Etiquetas SVG permitidas en las gráficas (para wp_kses). */
	private static function svg_tags() {
		$base = array(
			'class' => true,
			'x'     => true,
			'y'     => true,
			'dy'    => true,
			'fill'  => true,
		);
		return array(
			'g'      => array( 'class' => true ),
			'title'  => array(),
			'line'   => $base + array( 'x1' => true, 'x2' => true, 'y1' => true, 'y2' => true ),
			'path'   => $base + array( 'd' => true ),
			'rect'   => $base + array( 'width' => true, 'height' => true, 'rx' => true ),
			'circle' => $base + array( 'cx' => true, 'cy' => true, 'r' => true ),
			'text'   => $base + array( 'text-anchor' => true ),
		);
	}

	/**
	 * Mezcla dos colores hexadecimales.
	 *
	 * @param string $a   Color con peso $pct.
	 * @param string $b   Otro color.
	 * @param int    $pct Porcentaje de $a (0-100).
	 * @return string
	 */
	private static function mix( $a, $b, $pct ) {
		$out = '#';
		for ( $i = 1; $i <= 5; $i += 2 ) {
			$out .= sprintf( '%02x', (int) round( hexdec( substr( $a, $i, 2 ) ) * $pct / 100 + hexdec( substr( $b, $i, 2 ) ) * ( 100 - $pct ) / 100 ) );
		}
		return $out;
	}
}
