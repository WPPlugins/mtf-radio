<?php
/**
 * Ajustes del plugin: Ajustes → MTF Radio (pestañas General, Apariencia y Manual).
 * Todo se guarda en una sola opción: "mtf_radio_settings".
 *
 * @package MTF_Radio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ajustes y página de administración.
 */
class MTF_Radio_Settings {

	const OPTION = 'mtf_radio_settings';
	const PAGE   = 'mtf-radio';

	/** Colores iniciales del modo "Personalizado". */
	const COLORS = array(
		'color_primary'   => '#3CAF3C',
		'color_primary_2' => '#56C956',
		'color_mint'      => '#86EFAC',
		'color_bg'        => '#070D07',
		'color_surface'   => '#0F1A0F',
		'color_muted'     => '#94A394',
		'color_error'     => '#EF4444',
	);

	/** Colores propios de la barra fija (cuando la barra va "Personalizada"). */
	const BAR_COLORS = array(
		'bar_bg'     => '#0F1A0F',
		'bar_text'   => '#F2F7F2',
		'bar_button' => '#3CAF3C',
		'bar_accent' => '#86EFAC',
	);

	/**
	 * Valores iniciales.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array_merge(
			array(
				'station_name'  => get_bloginfo( 'name' ),
				'logo_id'       => 0,
				'remote_url'    => '',
				'servers'       => '',
				'titles_source' => 'auto',
				'titles_url'    => '',
				'show_title'    => 1,
				'show_notice'   => 1,
				'show_popup'    => 1,
				'autoplay'      => 0,
				'sticky'        => 0,
				'sticky_where'  => 'bottom',
				'design'        => 'custom',
				'style'         => 'card',
				'corners'       => 'rounded',
				'accent'        => '',
				'bar_design'    => 'same',
				'bar_size'      => 'normal',
				'bar_logo'      => 1,
				'bar_title'     => 1,
				'bar_popup'     => 1,
				'bar_mobile'    => 'full',
				'bar_play'      => 'right',
				'bar_minimize'  => 1,
				'bar_expand'    => 1,
				'bar_volume'    => 1,
				'stats_player'  => 1,
				'stats_icecast' => 0,
			),
			self::COLORS,
			self::BAR_COLORS
		);
	}

	/**
	 * Un ajuste o todos.
	 *
	 * @param string|null $key Clave.
	 * @return mixed
	 */
	public static function get( $key = null ) {
		$opts = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		return null === $key ? $opts : ( $opts[ $key ] ?? null );
	}

	/** Dirección del logo (o vacío). */
	public static function logo_url() {
		$id = (int) self::get( 'logo_id' );
		return $id ? (string) wp_get_attachment_image_url( $id, 'medium' ) : '';
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_text' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
	}

	/** Texto sugerido para la política de privacidad del sitio (Ajustes → Privacidad). */
	public static function privacy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text  = '<p>' . esc_html__( 'This site uses the MTF Radio plugin to play the radio station live.', 'mtf-radio' ) . '</p>';
		$text .= '<p>' . esc_html__( 'When you press play, your browser connects directly to the station\'s streaming servers to receive the audio. Like any web request, those servers receive your IP address and browser details; their own terms and privacy policies apply.', 'mtf-radio' ) . '</p>';
		$text .= '<p>' . esc_html__( 'If listening statistics are turned on, this site stores an anonymous record of each listen in its own database: start time, duration, server used, where on the site it was played (bar, block or separate window) and server changes. Each listen is identified only by a random code that exists in that browser tab while it plays. No cookies, IP addresses or personal data are stored, and nothing is sent to third parties. Records are deleted after 400 days.', 'mtf-radio' ) . '</p>';
		wp_add_privacy_policy_content( 'MTF Radio', wp_kses_post( $text ) );
	}

	/** Pantallas del plugin en el administrador (para cargar sus archivos solo ahí). */
	private static $hooks = array();

	/**
	 * Menú propio "MTF Radio" con Configuración, Estadísticas y Manual.
	 * Las direcciones viejas (Ajustes → MTF Radio) llevan a la nueva.
	 */
	public static function menu() {
		self::redirigir_vieja();
		$icono = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="black" d="M20 6H8.3l8.3-3.4-.7-1.9L3.2 6H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2zM7 20a3 3 0 1 1 0-6 3 3 0 0 1 0 6zm13-8h-2v-2h-2v2H4V8h16z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Ícono del menú.
		self::$hooks[] = add_menu_page( __( 'MTF Radio', 'mtf-radio' ), __( 'MTF Radio', 'mtf-radio' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ), $icono, 59 );
		self::$hooks[] = add_submenu_page( self::PAGE, __( 'MTF Radio — Settings', 'mtf-radio' ), __( 'Settings', 'mtf-radio' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		self::$hooks[] = add_submenu_page( self::PAGE, __( 'MTF Radio — Statistics', 'mtf-radio' ), __( 'Statistics', 'mtf-radio' ), 'manage_options', self::PAGE . '-estadisticas', array( __CLASS__, 'page' ) );
		self::$hooks[] = add_submenu_page( self::PAGE, __( 'MTF Radio — User guide', 'mtf-radio' ), __( 'Guide', 'mtf-radio' ), 'manage_options', self::PAGE . '-manual', array( __CLASS__, 'page' ) );
	}

	/**
	 * Dirección de una sección del plugin en el administrador.
	 *
	 * @param string $seccion general | apariencia | estadisticas | manual.
	 * @param string $ancla   Ancla opcional (sin #).
	 * @return string
	 */
	public static function url( $seccion = 'general', $ancla = '' ) {
		if ( 'estadisticas' === $seccion || 'manual' === $seccion ) {
			$url = admin_url( 'admin.php?page=' . self::PAGE . '-' . $seccion );
		} elseif ( 'apariencia' === $seccion ) {
			$url = admin_url( 'admin.php?page=' . self::PAGE . '&tab=apariencia' );
		} else {
			$url = admin_url( 'admin.php?page=' . self::PAGE );
		}
		return $url . ( $ancla ? '#' . $ancla : '' );
	}

	/** Quien entra por la dirección vieja (options-general.php?page=mtf-radio&tab=…) llega a la nueva. */
	private static function redirigir_vieja() {
		global $pagenow;
		if ( 'options-general.php' !== $pagenow || ! isset( $_GET['page'] ) || self::PAGE !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( self::url( $tab ) );
		exit;
	}

	public static function register() {
		register_setting(
			'mtf_radio',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Limpia lo que llega del formulario. Cada pestaña solo envía sus campos;
	 * lo demás se conserva.
	 *
	 * @param mixed $in Datos del formulario.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$out = self::get();
		$tab = isset( $in['_tab'] ) ? sanitize_key( $in['_tab'] ) : 'general';

		if ( 'general' === $tab ) {
			$out['station_name']  = sanitize_text_field( $in['station_name'] ?? '' );
			$out['logo_id']       = absint( $in['logo_id'] ?? 0 );
			$out['remote_url']    = MTF_Radio_Config::is_https( $in['remote_url'] ?? '' ) ? esc_url_raw( trim( $in['remote_url'] ) ) : '';
			$servers              = array_filter( array_map( 'trim', preg_split( '/[\r\n]+/', (string) ( $in['servers'] ?? '' ) ) ), array( 'MTF_Radio_Config', 'is_https' ) );
			$out['servers']       = implode( "\n", array_unique( $servers ) );
			$out['titles_source'] = in_array( $in['titles_source'] ?? '', array( 'auto', 'url', 'icecast', 'none' ), true ) ? $in['titles_source'] : 'auto';
			$out['titles_url']    = MTF_Radio_Config::is_https( $in['titles_url'] ?? '' ) ? esc_url_raw( trim( $in['titles_url'] ) ) : '';
			foreach ( array( 'show_title', 'show_notice', 'show_popup', 'autoplay' ) as $k ) {
				$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
			}
			if ( '' === $out['remote_url'] && '' === $out['servers'] ) {
				add_settings_error( self::OPTION, 'sin-servidores', __( 'Enter at least one server or a central configuration; otherwise the player will have nothing to play.', 'mtf-radio' ), 'warning' );
			}
		} elseif ( 'estadisticas' === $tab ) {
			$out['stats_player']  = empty( $in['stats_player'] ) ? 0 : 1;
			$out['stats_icecast'] = empty( $in['stats_icecast'] ) ? 0 : 1;
		} elseif ( 'apariencia' === $tab ) {
			$out['design']  = ( 'theme' === ( $in['design'] ?? '' ) ) ? 'theme' : 'custom';
			$out['style']   = ( 'compact' === ( $in['style'] ?? '' ) ) ? 'compact' : 'card';
			$out['corners'] = ( 'square' === ( $in['corners'] ?? '' ) ) ? 'square' : 'rounded';
			foreach ( array_merge( self::COLORS, self::BAR_COLORS ) as $k => $default ) {
				$out[ $k ] = sanitize_hex_color( $in[ $k ] ?? '' ) ? sanitize_hex_color( $in[ $k ] ) : $default;
			}
			$out['accent']       = (string) sanitize_hex_color( $in['accent'] ?? '' );
			$out['sticky']       = empty( $in['sticky'] ) ? 0 : 1;
			$out['sticky_where'] = ( 'top' === ( $in['sticky_where'] ?? '' ) ) ? 'top' : 'bottom';
			$out['bar_design']   = in_array( $in['bar_design'] ?? '', array( 'same', 'theme', 'custom' ), true ) ? $in['bar_design'] : 'same';
			$out['bar_size']     = ( 'slim' === ( $in['bar_size'] ?? '' ) ) ? 'slim' : 'normal';
			$out['bar_mobile']   = ( 'mini' === ( $in['bar_mobile'] ?? '' ) ) ? 'mini' : 'full';
			$out['bar_play']     = ( 'left' === ( $in['bar_play'] ?? '' ) ) ? 'left' : 'right';
			foreach ( array( 'bar_logo', 'bar_title', 'bar_popup', 'bar_minimize', 'bar_expand', 'bar_volume' ) as $k ) {
				$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
			}
		}

		// Que los cambios se noten de inmediato.
		delete_transient( MTF_Radio_Config::CACHE );
		MTF_Radio_Status::flush();
		delete_transient( 'mtf_radio_title' );
		return $out;
	}

	/**
	 * Archivos del administrador (solo en la página del plugin).
	 *
	 * @param string $hook Pantalla actual.
	 */
	public static function admin_assets( $hook ) {
		if ( ! in_array( $hook, self::$hooks, true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'mtf-radio', MTF_RADIO_URL . 'assets/css/player.css', array(), MTF_RADIO_VERSION );
		wp_enqueue_style( 'mtf-radio-admin', MTF_RADIO_URL . 'assets/css/admin.css', array(), MTF_RADIO_VERSION );
		wp_enqueue_script( 'mtf-radio-admin', MTF_RADIO_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), MTF_RADIO_VERSION, true );
		wp_localize_script(
			'mtf-radio-admin',
			'MTFRadioAdmin',
			array(
				'choose' => __( 'Choose logo', 'mtf-radio' ),
				'use'    => __( 'Use this logo', 'mtf-radio' ),
				'colors' => array_merge( self::COLORS, self::BAR_COLORS ),
			)
		);
	}

	/** Página de ajustes con pestañas. */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$pagina = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : self::PAGE;
		$tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		// phpcs:enable
		$tabs   = array(
			'general'    => __( 'General', 'mtf-radio' ),
			'apariencia' => __( 'Appearance', 'mtf-radio' ),
		);
		if ( self::PAGE . '-estadisticas' === $pagina ) {
			$tab    = 'estadisticas';
			$titulo = __( 'Statistics', 'mtf-radio' );
		} elseif ( self::PAGE . '-manual' === $pagina ) {
			$tab    = 'manual';
			$titulo = __( 'User guide', 'mtf-radio' );
		} else {
			$tab    = isset( $tabs[ $tab ] ) ? $tab : 'general';
			$titulo = __( 'Settings', 'mtf-radio' );
		}
		?>
		<div class="wrap mtfr-admin">
			<h1><?php echo esc_html( __( 'MTF Radio', 'mtf-radio' ) . ' · ' . $titulo ); ?></h1>
			<?php if ( isset( $tabs[ $tab ] ) ) : ?>
				<nav class="nav-tab-wrapper">
					<?php foreach ( $tabs as $slug => $label ) : ?>
						<a class="nav-tab <?php echo $slug === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( self::url( $slug ) ); ?>"><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
			<?php
			settings_errors();
			if ( 'manual' === $tab ) {
				// El manual existe en español y en inglés; se muestra según el idioma del usuario.
				$manual = 0 === strpos( get_user_locale(), 'es' ) ? 'manual-es.php' : 'manual-en.php';
				include MTF_RADIO_DIR . 'includes/' . $manual;
			} elseif ( 'apariencia' === $tab ) {
				self::tab_appearance();
			} elseif ( 'estadisticas' === $tab ) {
				MTF_Radio_Stats::page();
			} else {
				self::tab_general();
			}
			?>
		</div>
		<?php
	}

	/** Pestaña General. */
	private static function tab_general() {
		$o    = self::get();
		$name = self::OPTION;
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'mtf_radio' ); ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>[_tab]" value="general">

			<h2><?php esc_html_e( 'Station', 'mtf-radio' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="mtfr-name"><?php esc_html_e( 'Station name', 'mtf-radio' ); ?></label></th>
					<td><input id="mtfr-name" class="regular-text" name="<?php echo esc_attr( $name ); ?>[station_name]" value="<?php echo esc_attr( $o['station_name'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Logo', 'mtf-radio' ); ?></th>
					<td>
						<div class="mtfr-logo-field">
							<img class="mtfr-logo-preview" src="<?php echo esc_url( self::logo_url() ); ?>" alt="" <?php echo self::logo_url() ? '' : 'hidden'; ?>>
							<input type="hidden" class="mtfr-logo-id" name="<?php echo esc_attr( $name ); ?>[logo_id]" value="<?php echo esc_attr( (string) $o['logo_id'] ); ?>">
							<button type="button" class="button mtfr-logo-choose"><?php esc_html_e( 'Choose logo', 'mtf-radio' ); ?></button>
							<button type="button" class="button-link mtfr-logo-remove" <?php echo $o['logo_id'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'mtf-radio' ); ?></button>
						</div>
						<p class="description"><?php esc_html_e( 'Square, ideally 512 × 512 px. It also appears on the phone\'s lock screen.', 'mtf-radio' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Streaming servers', 'mtf-radio' ); ?></h2>
			<p><?php esc_html_e( 'The player tries the servers in this order. If one fails it moves to the next one that is broadcasting, and returns to the first when it recovers.', 'mtf-radio' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="mtfr-servers"><?php esc_html_e( 'Servers', 'mtf-radio' ); ?></label></th>
					<td>
						<textarea id="mtfr-servers" class="large-text code" rows="5" name="<?php echo esc_attr( $name ); ?>[servers]" placeholder="https://servidor.ejemplo.com:8000/stream"><?php echo esc_textarea( $o['servers'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One address per line, in order of preference. https:// only.', 'mtf-radio' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="mtfr-remote"><?php esc_html_e( 'Central configuration (optional)', 'mtf-radio' ); ?></label></th>
					<td>
						<input id="mtfr-remote" class="large-text code" name="<?php echo esc_attr( $name ); ?>[remote_url]" value="<?php echo esc_attr( $o['remote_url'] ); ?>" placeholder="https://firestore.googleapis.com/v1/projects/…/documents/…">
						<p class="description"><?php esc_html_e( 'If your station has an app, it can read the same configuration (a Firebase document or a JSON file). If set, it takes priority over the list above, which stays as a backup. Details in the User guide.', 'mtf-radio' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Now playing', 'mtf-radio' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Where the title comes from', 'mtf-radio' ); ?></th>
					<td>
						<?php
						$sources = array(
							'auto'    => __( 'Automatic (titles address if set; otherwise the server)', 'mtf-radio' ),
							'url'     => __( 'Only from a titles address (JSON)', 'mtf-radio' ),
							'icecast' => __( 'Only from the server\'s status page (Icecast)', 'mtf-radio' ),
							'none'    => __( 'Don\'t show titles', 'mtf-radio' ),
						);
						foreach ( $sources as $val => $label ) :
							?>
							<label class="mtfr-radio-line"><input type="radio" name="<?php echo esc_attr( $name ); ?>[titles_source]" value="<?php echo esc_attr( $val ); ?>" <?php checked( $o['titles_source'], $val ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="mtfr-titles"><?php esc_html_e( 'Titles address (optional)', 'mtf-radio' ); ?></label></th>
					<td>
						<input id="mtfr-titles" class="large-text code" name="<?php echo esc_attr( $name ); ?>[titles_url]" value="<?php echo esc_attr( $o['titles_url'] ); ?>" placeholder="https://…/titulo.php">
						<p class="description"><?php esc_html_e( 'JSON with "titulo" and "actualizado" (Unix seconds). A title older than 60 minutes is not shown.', 'mtf-radio' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'What to show and where', 'mtf-radio' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Elements', 'mtf-radio' ); ?></th>
					<td>
						<label class="mtfr-radio-line"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[show_title]" value="1" <?php checked( $o['show_title'] ); ?>> <?php esc_html_e( 'Now playing', 'mtf-radio' ); ?></label>
						<label class="mtfr-radio-line"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[show_notice]" value="1" <?php checked( $o['show_notice'] ); ?>> <?php esc_html_e( 'Team notice (from the central configuration)', 'mtf-radio' ); ?></label>
						<label class="mtfr-radio-line"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[show_popup]" value="1" <?php checked( $o['show_popup'] ); ?>> <?php esc_html_e( '"Listen in a separate window" (keeps playing while browsing)', 'mtf-radio' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'When the page opens', 'mtf-radio' ); ?></th>
					<td>
						<label class="mtfr-radio-line"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[autoplay]" value="1" <?php checked( $o['autoplay'] ); ?>> <?php esc_html_e( 'Start playing automatically', 'mtf-radio' ); ?></label>
						<div class="notice notice-warning inline">
							<p><strong><?php esc_html_e( 'Before turning it on:', 'mtf-radio' ); ?></strong> <?php esc_html_e( 'browsers (Chrome, Edge, Safari, Firefox) usually don\'t let a page play sound until the visitor taps or clicks it. It is a browser rule that no player can skip, so for most visitors the radio won\'t start by itself.', 'mtf-radio' ); ?></p>
							<p><?php esc_html_e( 'When the browser blocks it, the player asks the visitor to tap anywhere on the page and the radio starts with that first tap or click. Some regular listeners may hear it start on its own. If the visitor pauses it, it won\'t start again on its own while they browse the site.', 'mtf-radio' ); ?></p>
						</div>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Sticky bar across the site', 'mtf-radio' ); ?></th>
					<td>
						<p>
							<?php
							echo wp_kses(
								sprintf(
									/* translators: %s: link to the Appearance tab */
									esc_html__( 'Turn it on and adjust it in the %s tab.', 'mtf-radio' ),
									'<a href="' . esc_url( self::url( 'apariencia', 'mtfr-barra' ) ) . '">' . esc_html__( 'Appearance', 'mtf-radio' ) . '</a>'
								),
								array( 'a' => array( 'href' => true ) )
							);
							?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * Botones de opción (radio) en una línea cada uno.
	 *
	 * @param string $key     Ajuste.
	 * @param array  $choices Valor => etiqueta (HTML permitido: strong).
	 * @param string $current Valor guardado.
	 */
	private static function radios( $key, $choices, $current ) {
		foreach ( $choices as $val => $label ) {
			printf(
				'<label class="mtfr-radio-line"><input type="radio" name="%1$s" value="%2$s" %3$s data-mtfr-opt="%4$s"> %5$s</label>',
				esc_attr( self::OPTION . '[' . $key . ']' ),
				esc_attr( $val ),
				checked( $current, $val, false ),
				esc_attr( $key ),
				wp_kses( $label, array( 'strong' => array() ) )
			);
		}
	}

	/**
	 * Casilla.
	 *
	 * @param string $key   Ajuste.
	 * @param string $label Texto.
	 * @param mixed  $value Valor guardado.
	 */
	private static function checkbox( $key, $label, $value ) {
		printf(
			'<label class="mtfr-radio-line"><input type="checkbox" name="%1$s" value="1" %2$s data-mtfr-opt="%3$s"> %4$s</label>',
			esc_attr( self::OPTION . '[' . $key . ']' ),
			checked( (bool) $value, true, false ),
			esc_attr( $key ),
			esc_html( $label )
		);
	}

	/**
	 * Selector de color.
	 *
	 * @param string $key     Ajuste.
	 * @param string $label   Texto.
	 * @param string $value   Valor guardado.
	 * @param string $default Color inicial ('' = se puede dejar vacío).
	 */
	private static function color( $key, $label, $value, $default ) {
		printf(
			'<label class="mtfr-color"><span>%1$s</span><input type="text" class="mtfr-color-input" name="%2$s" value="%3$s" data-default-color="%4$s" data-mtfr-color="%5$s"></label>',
			esc_html( $label ),
			esc_attr( self::OPTION . '[' . $key . ']' ),
			esc_attr( $value ),
			esc_attr( $default ),
			esc_attr( $key )
		);
	}

	/** Pestaña Apariencia, con vista previa en vivo. */
	private static function tab_appearance() {
		$o      = self::get();
		$labels = array(
			'color_primary'   => __( 'Button (main)', 'mtf-radio' ),
			'color_primary_2' => __( 'Button (highlight)', 'mtf-radio' ),
			'color_mint'      => __( 'Accent (LIVE, notice)', 'mtf-radio' ),
			'color_bg'        => __( 'Background', 'mtf-radio' ),
			'color_surface'   => __( 'Surface (card)', 'mtf-radio' ),
			'color_muted'     => __( 'Secondary text', 'mtf-radio' ),
			'color_error'     => __( 'Error', 'mtf-radio' ),
		);
		$bar_labels = array(
			'bar_bg'     => __( 'Bar background', 'mtf-radio' ),
			'bar_text'   => __( 'Text', 'mtf-radio' ),
			'bar_button' => __( 'Button', 'mtf-radio' ),
			'bar_accent' => __( 'Accent (LIVE)', 'mtf-radio' ),
		);
		?>
		<div class="mtfr-appearance">
			<form method="post" action="options.php" class="mtfr-appearance__form">
				<?php settings_fields( 'mtf_radio' ); ?>
				<input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[_tab]" value="apariencia">

				<h2><?php esc_html_e( 'Player', 'mtf-radio' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Design', 'mtf-radio' ); ?></th>
						<td>
							<?php
							self::radios(
								'design',
								array(
									'theme'  => '<strong>' . esc_html__( 'Use the theme design', 'mtf-radio' ) . '</strong> — ' . esc_html__( 'uses your site\'s fonts and colors', 'mtf-radio' ),
									'custom' => '<strong>' . esc_html__( 'Custom', 'mtf-radio' ) . '</strong> — ' . esc_html__( 'with your colors', 'mtf-radio' ),
								),
								$o['design']
							);
							?>
						</td>
					</tr>
					<tr data-mtfr-show="acento">
						<th scope="row"><?php esc_html_e( 'Accent color', 'mtf-radio' ); ?></th>
						<td>
							<?php self::color( 'accent', __( 'Button and details', 'mtf-radio' ), $o['accent'], '' ); ?>
							<p class="description"><?php esc_html_e( 'Optional. Empty = uses the color of your site\'s links and buttons.', 'mtf-radio' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Style', 'mtf-radio' ); ?></th>
						<td>
							<?php
							self::radios(
								'style',
								array(
									'card'    => esc_html__( 'Card', 'mtf-radio' ),
									'compact' => esc_html__( 'Compact', 'mtf-radio' ),
								),
								$o['style']
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Corners', 'mtf-radio' ); ?></th>
						<td>
							<?php
							self::radios(
								'corners',
								array(
									'rounded' => esc_html__( 'Rounded', 'mtf-radio' ),
									'square'  => esc_html__( 'Square', 'mtf-radio' ),
								),
								$o['corners']
							);
							?>
						</td>
					</tr>
					<tr data-mtfr-show="colores">
						<th scope="row"><?php esc_html_e( 'Colors', 'mtf-radio' ); ?></th>
						<td>
							<div class="mtfr-colors">
								<?php
								foreach ( $labels as $k => $label ) {
									self::color( $k, $label, $o[ $k ], self::COLORS[ $k ] );
								}
								?>
							</div>
						</td>
					</tr>
				</table>

				<h2 id="mtfr-barra"><?php esc_html_e( 'Sticky bar', 'mtf-radio' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Show', 'mtf-radio' ); ?></th>
						<td>
							<?php
							self::checkbox( 'sticky', __( 'Show the player as a sticky bar on every page', 'mtf-radio' ), $o['sticky'] );
							self::radios(
								'sticky_where',
								array(
									'bottom' => esc_html__( 'Bottom', 'mtf-radio' ),
									'top'    => esc_html__( 'Top', 'mtf-radio' ),
								),
								$o['sticky_where']
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Bar design', 'mtf-radio' ); ?></th>
						<td>
							<?php
							self::radios(
								'bar_design',
								array(
									'same'   => esc_html__( 'Same as the player', 'mtf-radio' ),
									'theme'  => esc_html__( 'Theme design', 'mtf-radio' ),
									'custom' => esc_html__( 'Own colors for the bar', 'mtf-radio' ),
								),
								$o['bar_design']
							);
							?>
						</td>
					</tr>
					<tr data-mtfr-show="colores-barra">
						<th scope="row"><?php esc_html_e( 'Bar colors', 'mtf-radio' ); ?></th>
						<td>
							<div class="mtfr-colors">
								<?php
								foreach ( $bar_labels as $k => $label ) {
									self::color( $k, $label, $o[ $k ], self::BAR_COLORS[ $k ] );
								}
								?>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Size', 'mtf-radio' ); ?></th>
						<td>
							<?php
							self::radios(
								'bar_size',
								array(
									'normal' => esc_html__( 'Normal', 'mtf-radio' ),
									'slim'   => esc_html__( 'Slim', 'mtf-radio' ),
								),
								$o['bar_size']
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Play button', 'mtf-radio' ); ?></th>
						<td>
							<?php
							self::radios(
								'bar_play',
								array(
									'right' => esc_html__( 'On the right', 'mtf-radio' ),
									'left'  => esc_html__( 'On the left', 'mtf-radio' ),
								),
								$o['bar_play']
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'What it shows', 'mtf-radio' ); ?></th>
						<td>
							<?php
							self::checkbox( 'bar_logo', __( 'Logo', 'mtf-radio' ), $o['bar_logo'] );
							self::checkbox( 'bar_title', __( 'Now playing', 'mtf-radio' ), $o['bar_title'] );
							self::checkbox( 'bar_popup', __( '"Listen in a separate window"', 'mtf-radio' ), $o['bar_popup'] );
							self::checkbox( 'bar_minimize', __( 'Button to minimize the bar to a bubble', 'mtf-radio' ), $o['bar_minimize'] );
							self::checkbox( 'bar_expand', __( 'Button to expand the player into a large panel', 'mtf-radio' ), $o['bar_expand'] );
							self::checkbox( 'bar_volume', __( 'Volume control (computers only; phones use their own buttons)', 'mtf-radio' ), $o['bar_volume'] );
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'On phones', 'mtf-radio' ); ?></th>
						<td>
							<?php
							self::radios(
								'bar_mobile',
								array(
									'full' => esc_html__( 'Full bar', 'mtf-radio' ),
									'mini' => esc_html__( 'Only the button and the name', 'mtf-radio' ),
								),
								$o['bar_mobile']
							);
							?>
						</td>
					</tr>
				</table>
				<p class="mtfr-actions">
					<?php submit_button( null, 'primary', 'submit', false ); ?>
					<button type="button" class="button mtfr-reset-colors"><?php esc_html_e( 'Restore default colors', 'mtf-radio' ); ?></button>
				</p>
			</form>
			<aside class="mtfr-appearance__preview" aria-label="<?php esc_attr_e( 'Preview', 'mtf-radio' ); ?>">
				<h2><?php esc_html_e( 'Preview', 'mtf-radio' ); ?></h2>
				<div class="mtfr-preview-tabs" role="group" aria-label="<?php esc_attr_e( 'Show preview of', 'mtf-radio' ); ?>">
					<button type="button" class="button" data-mtfr-ver="card"><?php esc_html_e( 'Card', 'mtf-radio' ); ?></button>
					<button type="button" class="button" data-mtfr-ver="compact"><?php esc_html_e( 'Compact', 'mtf-radio' ); ?></button>
					<button type="button" class="button" data-mtfr-ver="bar"><?php esc_html_e( 'Bar', 'mtf-radio' ); ?></button>
					<label class="mtfr-preview-movil"><input type="checkbox" data-mtfr-movil> <?php esc_html_e( 'View as phone', 'mtf-radio' ); ?></label>
				</div>
				<div class="mtfr-preview-stage">
					<div class="mtfr-preview-main"><?php echo MTF_Radio_Player::markup( 'card', '', 'main' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Se escapa al construirlo. ?></div>
					<div class="mtfr-preview-bar" hidden><?php echo MTF_Radio_Player::markup( 'bar', '', 'bar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Se escapa al construirlo. ?></div>
				</div>
				<p class="description"><?php esc_html_e( 'Changes show here instantly and apply to the site when you save. With "theme design" the preview is approximate: on your site it will use the theme\'s real fonts and colors.', 'mtf-radio' ); ?></p>
			</aside>
		</div>
		<?php
	}
}
