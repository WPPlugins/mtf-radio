<?php
/**
 * Dónde aparece el reproductor: shortcode [mtf_radio], bloque, widget, barra fija
 * y ventana aparte (/?mtf_radio=popup).
 *
 * @package MTF_Radio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Salida del reproductor.
 */
class MTF_Radio_Player {

	/** Variable CSS de cada color. */
	const VARS = array(
		'color_primary'   => '--mtfr-primary',
		'color_primary_2' => '--mtfr-primary-2',
		'color_mint'      => '--mtfr-accent',
		'color_bg'        => '--mtfr-bg',
		'color_surface'   => '--mtfr-surface',
		'color_muted'     => '--mtfr-muted',
		'color_error'     => '--mtfr-error',
	);

	public static function init() {
		add_shortcode( 'mtf_radio', array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'sticky_bar' ), 5 );
		add_action( 'template_redirect', array( __CLASS__, 'popup' ), 0 );
		add_action(
			'widgets_init',
			function () {
				register_widget( 'MTF_Radio_Widget' );
			}
		);
	}

	/**
	 * Variable CSS de un ajuste de color.
	 *
	 * @param string $key Clave del ajuste.
	 * @return string
	 */
	public static function css_var( $key ) {
		return self::VARS[ $key ] ?? '';
	}

	public static function register_assets() {
		wp_register_style( 'mtf-radio', MTF_RADIO_URL . 'assets/css/player.css', array(), MTF_RADIO_VERSION );
		wp_register_script(
			'mtf-radio',
			MTF_RADIO_URL . 'assets/js/player.js',
			array(),
			MTF_RADIO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_add_inline_script( 'mtf-radio', 'window.MTFRadio=' . wp_json_encode( self::js_config() ) . ';', 'before' );
		// Barra minimizada en esta pestaña (solo sessionStorage): se aplica en cuanto la barra existe,
		// antes de que cargue player.js, para que no aparezca abierta un instante.
		wp_register_script( 'mtf-radio-bar-min', false, array(), MTF_RADIO_VERSION, true );
		wp_add_inline_script( 'mtf-radio-bar-min', "try{if(sessionStorage.getItem('mtfr-min')==='1'){var b=document.querySelector('.mtfr-player--bar[data-mtfr-player]');if(b){b.classList.add('mtfr-min');}}}catch(e){}" );
	}

	/** Configuración para el navegador (sin datos personales). */
	public static function js_config() {
		return array(
			'rest'    => esc_url_raw( rest_url( MTF_Radio_Rest::NS . '/' ) ),
			'name'    => (string) MTF_Radio_Settings::get( 'station_name' ),
			'logo'    => MTF_Radio_Settings::logo_url(),
			'title'    => (bool) MTF_Radio_Settings::get( 'show_title' ),
			'autoplay' => (bool) MTF_Radio_Settings::get( 'autoplay' ),
			'stats'    => (bool) MTF_Radio_Settings::get( 'stats_player' ),
			'isPopup'  => self::is_popup(),
			'i18n'    => array(
				'pausa'       => __( 'Paused', 'mtf-radio' ),
				'conectando'  => __( 'Connecting…', 'mtf-radio' ),
				'vivo'        => __( 'LIVE', 'mtf-radio' ),
				'esperando'   => __( 'Reconnecting…', 'mtf-radio' ),
				'rendido'     => __( 'Offline', 'mtf-radio' ),
				'escuchar'    => __( 'Listen', 'mtf-radio' ),
				'pausar'      => __( 'Pause', 'mtf-radio' ),
				'sinInternet' => __( 'Your internet connection is unavailable. The radio will resume on its own when it comes back.', 'mtf-radio' ),
				'lenta'       => __( 'The station is on the air, but the connection is slow or unstable. Still trying.', 'mtf-radio' ),
				'fueraAire'   => __( 'The station is not broadcasting right now. The radio will resume on its own as soon as the signal returns.', 'mtf-radio' ),
				'caido'       => __( 'The station\'s server is not responding right now. The radio will resume on its own as soon as it is back.', 'mtf-radio' ),
				'noSe'        => __( 'Reconnecting to the station…', 'mtf-radio' ),
				'rendidoMsg'  => __( 'Could not connect. Tap ▶ to try again.', 'mtf-radio' ),
				'sinConfig'   => __( 'The station\'s servers have not been set up yet.', 'mtf-radio' ),
				'toca'        => __( 'Tap anywhere on the page to start listening.', 'mtf-radio' ),
				'silenciar'   => __( 'Mute', 'mtf-radio' ),
				'sonido'      => __( 'Unmute', 'mtf-radio' ),
			),
		);
	}

	public static function enqueue() {
		wp_enqueue_style( 'mtf-radio' );
		wp_enqueue_script( 'mtf-radio' );
	}

	/** Con barra fija, el reproductor se necesita en todas las páginas. */
	public static function maybe_enqueue() {
		if ( MTF_Radio_Settings::get( 'sticky' ) ) {
			self::enqueue();
		}
	}

	/**
	 * ¿Es la barra fija?
	 *
	 * @param string $variant Variante.
	 * @return bool
	 */
	private static function is_bar( $variant ) {
		return 0 === strpos( $variant, 'bar' );
	}

	/**
	 * ¿Usa el diseño y los colores de la barra? (la barra y el panel ampliado que se abre desde ella).
	 *
	 * @param string $variant Variante.
	 * @return bool
	 */
	private static function con_barra( $variant ) {
		return self::is_bar( $variant ) || 'panel' === $variant;
	}

	/**
	 * Diseño que usa cada variante: la barra puede tener el suyo.
	 *
	 * @param string $variant Variante.
	 * @return string theme | custom
	 */
	public static function design_for( $variant = 'card' ) {
		$o = MTF_Radio_Settings::get();
		if ( self::con_barra( $variant ) && in_array( $o['bar_design'], array( 'theme', 'custom' ), true ) ) {
			return $o['bar_design'];
		}
		return $o['design'];
	}

	/**
	 * Colores como variables CSS para el atributo style.
	 *
	 * @param string $variant Variante.
	 * @return string
	 */
	public static function style_vars( $variant = 'card' ) {
		$o   = MTF_Radio_Settings::get();
		$css = '';
		if ( 'custom' === self::design_for( $variant ) ) {
			foreach ( self::VARS as $key => $var ) {
				$css .= $var . ':' . $o[ $key ] . ';';
			}
			if ( self::con_barra( $variant ) && 'custom' === $o['bar_design'] ) {
				$css .= '--mtfr-bg:' . $o['bar_bg'] . ';--mtfr-surface:' . $o['bar_bg'] . ';--mtfr-text:' . $o['bar_text'] . ';';
				$css .= '--mtfr-muted:color-mix(in srgb,' . $o['bar_text'] . ' 72%,' . $o['bar_bg'] . ');';
				$css .= '--mtfr-primary:' . $o['bar_button'] . ';--mtfr-primary-2:' . $o['bar_button'] . ';--mtfr-accent:' . $o['bar_accent'] . ';';
			}
		} elseif ( $o['accent'] ) {
			$css = '--mtfr-primary:' . $o['accent'] . ';--mtfr-primary-2:' . $o['accent'] . ';--mtfr-accent:' . $o['accent'] . ';';
		}
		return $css;
	}

	/**
	 * HTML del reproductor.
	 *
	 * @param string $variant card | compact | bar | popup | panel.
	 * @param string $wrapper Atributos extra del contenedor (bloque).
	 * @param string $preview Vista previa del administrador ('' = no; 'main' o 'bar').
	 * @return string
	 */
	public static function markup( $variant = 'card', $wrapper = '', $preview = '' ) {
		$o       = MTF_Radio_Settings::get();
		$name    = (string) $o['station_name'];
		$logo    = MTF_Radio_Settings::logo_url();
		$classes = array(
			'mtfr-player',
			'mtfr-player--' . $variant,
			'mtfr-design--' . self::design_for( $variant ),
			'mtfr-corners--' . $o['corners'],
		);
		if ( self::is_bar( $variant ) ) {
			$classes[] = 'mtfr-bar--' . $o['bar_size'];
			$classes[] = 'mtfr-bar--movil-' . $o['bar_mobile'];
			$classes[] = 'mtfr-play--' . ( 'left' === $o['bar_play'] ? 'left' : 'right' );
			if ( ! $o['bar_logo'] ) {
				$classes[] = 'mtfr-sin-logo';
			}
			if ( ! $o['bar_title'] ) {
				$classes[] = 'mtfr-sin-titulo';
			}
			if ( ! $o['bar_popup'] ) {
				$classes[] = 'mtfr-sin-ventana';
			}
			if ( ! $o['bar_minimize'] ) {
				$classes[] = 'mtfr-sin-minimizar';
			}
			if ( ! $o['bar_expand'] ) {
				$classes[] = 'mtfr-sin-ampliar';
			}
		}
		if ( self::con_barra( $variant ) && ! $o['bar_volume'] ) {
			$classes[] = 'mtfr-sin-volumen';
		}
		$popup   = add_query_arg( 'mtf_radio', 'popup', home_url( '/' ) );
		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" <?php echo $preview ? 'data-mtfr-preview="' . esc_attr( $preview ) . '"' : 'data-mtfr-player'; ?> data-estado="pausa" style="<?php echo esc_attr( self::style_vars( $variant ) ); ?>" role="region" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: station name */ __( '%s player', 'mtf-radio' ), $name ) ); ?>">
			<div class="mtfr-notice" data-mtfr-notice <?php echo $preview ? '' : 'hidden'; ?>>
				<svg class="mtfr-ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 10v4a1 1 0 0 0 1 1h2l5 4V5L6 9H4a1 1 0 0 0-1 1zm13.5 2a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4zM14 3.2v2.1a7 7 0 0 1 0 13.4v2.1a9 9 0 0 0 0-17.6z" fill="currentColor"/></svg>
				<span data-mtfr-notice-text><?php echo $preview ? esc_html__( 'This is how the team notice looks.', 'mtf-radio' ) : ''; ?></span>
			</div>
			<div class="mtfr-main">
				<?php if ( $logo ) : ?>
					<img class="mtfr-logo" src="<?php echo esc_url( $logo ); ?>" alt="" width="64" height="64" loading="lazy" decoding="async">
				<?php else : ?>
					<span class="mtfr-logo mtfr-logo--text" aria-hidden="true">
						<svg class="mtfr-ico" viewBox="0 0 24 24" focusable="false"><path d="M20 6H8.3l8.3-3.4-.7-1.9L3.2 6H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2zM7 20a3 3 0 1 1 0-6 3 3 0 0 1 0 6zm13-8h-2v-2h-2v2H4V8h16z" fill="currentColor"/></svg>
					</span>
				<?php endif; ?>
				<div class="mtfr-info">
					<span class="mtfr-name"><?php echo esc_html( $name ); ?></span>
					<span class="mtfr-status" data-mtfr-status aria-live="polite"><?php esc_html_e( 'Paused', 'mtf-radio' ); ?></span>
					<span class="mtfr-line">
						<span class="mtfr-eq" aria-hidden="true"><i></i><i></i><i></i></span>
						<span class="mtfr-title" data-mtfr-title <?php echo $preview ? '' : 'hidden'; ?>><?php echo $preview ? esc_html__( 'Song title – Artist', 'mtf-radio' ) : ''; ?></span>
					</span>
				</div>
				<button class="mtfr-btn" type="button" data-mtfr-toggle aria-label="<?php esc_attr_e( 'Listen', 'mtf-radio' ); ?>" aria-pressed="false">
					<svg class="mtfr-ico mtfr-ico--play" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
					<svg class="mtfr-ico mtfr-ico--pause" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 5h4v14H7zM13 5h4v14h-4z" fill="currentColor"/></svg>
					<span class="mtfr-spinner" aria-hidden="true"></span>
				</button>
			</div>
			<p class="mtfr-msg" data-mtfr-msg role="status" hidden></p>
			<?php if ( self::con_barra( $variant ) ) : ?>
				<div class="mtfr-vol" data-mtfr-vol>
					<button class="mtfr-tool mtfr-vol__btn" type="button" data-mtfr-mute aria-pressed="false" aria-label="<?php esc_attr_e( 'Mute', 'mtf-radio' ); ?>" title="<?php esc_attr_e( 'Mute', 'mtf-radio' ); ?>">
						<svg class="mtfr-ico mtfr-ico--vol" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 10v4a1 1 0 0 0 1 1h3l5 4V5L7 9H4a1 1 0 0 0-1 1zm13.5 2a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4zM14 3.2v2.1a7 7 0 0 1 0 13.4v2.1a9 9 0 0 0 0-17.6z" fill="currentColor"/></svg>
						<svg class="mtfr-ico mtfr-ico--mudo" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 10v4a1 1 0 0 0 1 1h3l5 4V5L7 9H4a1 1 0 0 0-1 1zm13.6 2 2.7-2.7-1.4-1.4-2.7 2.7-2.7-2.7-1.4 1.4 2.7 2.7-2.7 2.7 1.4 1.4 2.7-2.7 2.7 2.7 1.4-1.4z" fill="currentColor"/></svg>
					</button>
					<input class="mtfr-vol__range" type="range" min="0" max="100" step="5" value="100" data-mtfr-vol-range aria-label="<?php esc_attr_e( 'Volume', 'mtf-radio' ); ?>" title="<?php esc_attr_e( 'Volume', 'mtf-radio' ); ?>">
				</div>
			<?php endif; ?>
			<?php if ( 'popup' !== $variant && ( $o['show_popup'] || $preview ) ) : ?>
				<a class="mtfr-popup-link" data-mtfr-popup href="<?php echo esc_url( $preview ? '#' : $popup ); ?>" target="mtf_radio_popup" rel="noopener" title="<?php esc_attr_e( 'Listen in a separate window', 'mtf-radio' ); ?>">
					<svg class="mtfr-ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 3h7v7h-2V6.4l-8.3 8.3-1.4-1.4L17.6 5H14zM5 5h6v2H5v12h12v-6h2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z" fill="currentColor"/></svg>
					<span class="mtfr-popup-txt"><?php esc_html_e( 'Listen in a separate window', 'mtf-radio' ); ?></span>
				</a>
			<?php endif; ?>
			<?php if ( self::is_bar( $variant ) ) : ?>
				<button class="mtfr-tool mtfr-tool--max" type="button" data-mtfr-max aria-haspopup="dialog" aria-label="<?php esc_attr_e( 'Expand player', 'mtf-radio' ); ?>" title="<?php esc_attr_e( 'Expand player', 'mtf-radio' ); ?>">
					<svg class="mtfr-ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 3h7v7h-2V6.4l-4.3 4.3-1.4-1.4L17.6 5H14zM3 14h2v3.6l4.3-4.3 1.4 1.4L6.4 19H10v2H3z" fill="currentColor"/></svg>
				</button>
				<button class="mtfr-tool mtfr-tool--min" type="button" data-mtfr-min aria-label="<?php esc_attr_e( 'Minimize player', 'mtf-radio' ); ?>" title="<?php esc_attr_e( 'Minimize player', 'mtf-radio' ); ?>">
					<svg class="mtfr-ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5.7 4.3 4.3 5.7 14.6 16H9v2h9V9h-2v5.6zM20 20H4v-2h16z" fill="currentColor"/></svg>
				</button>
				<button class="mtfr-bubble" type="button" data-mtfr-bubble aria-label="<?php esc_attr_e( 'Show player', 'mtf-radio' ); ?>" title="<?php esc_attr_e( 'Show player', 'mtf-radio' ); ?>">
					<span class="mtfr-bubble__ring" aria-hidden="true"></span>
					<?php if ( $logo ) : ?>
						<img class="mtfr-bubble__logo" src="<?php echo esc_url( $logo ); ?>" alt="" width="56" height="56" loading="lazy" decoding="async">
					<?php else : ?>
						<span class="mtfr-bubble__logo mtfr-bubble__logo--icon" aria-hidden="true"><svg class="mtfr-ico" viewBox="0 0 24 24" focusable="false"><path d="M20 6H8.3l8.3-3.4-.7-1.9L3.2 6H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2zM7 20a3 3 0 1 1 0-6 3 3 0 0 1 0 6zm13-8h-2v-2h-2v2H4V8h16z" fill="currentColor"/></svg></span>
					<?php endif; ?>
					<span class="mtfr-bubble__dot" aria-hidden="true"></span>
				</button>
			<?php endif; ?>
		</div>
		<?php
		$html = (string) ob_get_clean();
		if ( '' !== $wrapper ) {
			$html = '<div ' . $wrapper . '>' . $html . '</div>';
		}
		return $html;
	}

	/**
	 * Shortcode [mtf_radio style="card|compact"] (también acepta estilo="tarjeta|compacto").
	 *
	 * @param array|string $atts Atributos.
	 * @return string
	 */
	public static function shortcode( $atts = array() ) {
		$atts    = shortcode_atts(
			array(
				'style'  => '',
				'estilo' => '',
			),
			$atts,
			'mtf_radio'
		);
		$pedido  = strtolower( $atts['style'] ? $atts['style'] : $atts['estilo'] );
		$variant = MTF_Radio_Settings::get( 'style' );
		if ( in_array( $pedido, array( 'compact', 'compacto' ), true ) ) {
			$variant = 'compact';
		} elseif ( in_array( $pedido, array( 'card', 'tarjeta' ), true ) ) {
			$variant = 'card';
		}
		self::enqueue();
		return self::markup( $variant );
	}

	public static function sticky_bar() {
		if ( ! MTF_Radio_Settings::get( 'sticky' ) || is_admin() || self::is_popup() ) {
			return;
		}
		$panel = MTF_Radio_Settings::get( 'bar_expand' );
		$where = ( 'top' === MTF_Radio_Settings::get( 'sticky_where' ) ) ? 'bar mtfr-player--top' : 'bar';
		echo self::markup( $where ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Se escapa al construirlo.
		if ( MTF_Radio_Settings::get( 'bar_minimize' ) ) {
			// Se imprime con los scripts del pie (wp_footer, prioridad 20), después de la barra.
			wp_enqueue_script( 'mtf-radio-bar-min' );
		}
		if ( $panel ) {
			self::panel();
		}
	}

	/** Panel ampliado: un diálogo con el reproductor en grande (se abre desde la barra). */
	private static function panel() {
		$name = (string) MTF_Radio_Settings::get( 'station_name' );
		$logo = MTF_Radio_Settings::logo_url();
		?>
		<dialog class="mtfr-dialog mtfr-design--<?php echo esc_attr( self::design_for( 'panel' ) ); ?>" data-mtfr-dialog aria-labelledby="mtfr-dialog-titulo" style="<?php echo esc_attr( self::style_vars( 'panel' ) ); ?>">
			<div class="mtfr-dialog__box">
				<?php if ( $logo ) : ?>
					<span class="mtfr-dialog__art" aria-hidden="true" style="background-image:url('<?php echo esc_url( $logo ); ?>')"></span>
				<?php endif; ?>
				<div class="mtfr-dialog__head">
					<span class="mtfr-dialog__eyebrow" id="mtfr-dialog-titulo"><?php echo esc_html( sprintf( /* translators: %s: station name */ __( 'On air · %s', 'mtf-radio' ), $name ) ); ?></span>
					<button class="mtfr-dialog__close" type="button" data-mtfr-close aria-label="<?php esc_attr_e( 'Close', 'mtf-radio' ); ?>" title="<?php esc_attr_e( 'Close', 'mtf-radio' ); ?>">
						<svg class="mtfr-ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7.4 8.6 12 13.2l4.6-4.6L18 10l-6 6-6-6z" fill="currentColor"/></svg>
					</button>
				</div>
				<?php echo self::markup( 'panel' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Se escapa al construirlo. ?>
			</div>
		</dialog>
		<?php
	}

	/** ¿Es la ventana aparte? */
	public static function is_popup() {
		return isset( $_GET['mtf_radio'] ) && 'popup' === sanitize_key( wp_unslash( $_GET['mtf_radio'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/** Ventana aparte: página mínima solo con el reproductor; sigue sonando mientras se navega el sitio. */
	public static function popup() {
		if ( ! self::is_popup() ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Constante estándar de los plugins de caché.
		}
		self::enqueue();
		$name   = (string) MTF_Radio_Settings::get( 'station_name' );
		$logo   = MTF_Radio_Settings::logo_url();
		$design = self::design_for( 'popup' );
		// Con el diseño del tema, los colores del tema (esta ventana no carga el tema completo).
		if ( 'theme' === $design && function_exists( 'wp_get_global_stylesheet' ) ) {
			wp_add_inline_style( 'mtf-radio', wp_strip_all_tags( wp_get_global_stylesheet( array( 'variables' ) ) ) );
		}
		?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $name ); ?></title>
		<?php
		wp_print_styles( array( 'mtf-radio' ) );
		?>
</head>
<body class="mtfr-popup-body mtfr-design--<?php echo esc_attr( $design ); ?>" style="<?php echo esc_attr( self::style_vars( 'popup' ) ); ?>">
		<?php if ( $logo ) : ?>
			<span class="mtfr-dialog__art" aria-hidden="true" style="background-image:url('<?php echo esc_url( $logo ); ?>')"></span>
		<?php endif; ?>
		<?php
		echo self::markup( 'popup' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Se escapa al construirlo.
		wp_print_scripts( array( 'mtf-radio' ) );
		?>
</body>
</html>
		<?php
		exit;
	}

	/** Bloque del editor (blocks/player/block.json). */
	public static function register_block() {
		if ( function_exists( 'register_block_type' ) ) {
			$block = register_block_type( MTF_RADIO_DIR . 'blocks/player' );
			// Traducciones del editor del bloque incluidas en el plugin (languages/).
			if ( $block && ! empty( $block->editor_script_handles ) ) {
				foreach ( $block->editor_script_handles as $handle ) {
					wp_set_script_translations( $handle, 'mtf-radio', MTF_RADIO_DIR . 'languages' );
				}
			}
		}
	}
}
