<?php
/**
 * Widget clásico (Apariencia → Widgets).
 *
 * @package MTF_Radio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Widget "MTF Radio".
 */
class MTF_Radio_Widget extends WP_Widget {

	public function __construct() {
		parent::__construct(
			'mtf_radio',
			__( 'MTF Radio', 'mtf-radio' ),
			array( 'description' => __( 'Live station player.', 'mtf-radio' ) )
		);
	}

	/**
	 * Salida del widget.
	 *
	 * @param array $args     Argumentos del área de widgets.
	 * @param array $instance Ajustes del widget.
	 */
	public function widget( $args, $instance ) {
		echo wp_kses_post( $args['before_widget'] );
		if ( ! empty( $instance['title'] ) ) {
			echo wp_kses_post( $args['before_title'] ) . esc_html( $instance['title'] ) . wp_kses_post( $args['after_title'] );
		}
		echo MTF_Radio_Player::shortcode( array( 'estilo' => $instance['estilo'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Se escapa al construirlo.
		echo wp_kses_post( $args['after_widget'] );
	}

	/**
	 * Formulario del widget.
	 *
	 * @param array $instance Ajustes del widget.
	 */
	public function form( $instance ) {
		$title  = $instance['title'] ?? '';
		$estilo = $instance['estilo'] ?? '';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title (optional):', 'mtf-radio' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'estilo' ) ); ?>"><?php esc_html_e( 'Style:', 'mtf-radio' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'estilo' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'estilo' ) ); ?>">
				<option value="" <?php selected( $estilo, '' ); ?>><?php esc_html_e( 'Settings default', 'mtf-radio' ); ?></option>
				<option value="tarjeta" <?php selected( $estilo, 'tarjeta' ); ?>><?php esc_html_e( 'Card', 'mtf-radio' ); ?></option>
				<option value="compacto" <?php selected( $estilo, 'compacto' ); ?>><?php esc_html_e( 'Compact', 'mtf-radio' ); ?></option>
			</select>
		</p>
		<?php
	}

	/**
	 * Guarda los ajustes del widget.
	 *
	 * @param array $new_instance Nuevos valores.
	 * @param array $old_instance Valores anteriores.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array(
			'title'  => sanitize_text_field( $new_instance['title'] ?? '' ),
			'estilo' => in_array( $new_instance['estilo'] ?? '', array( 'tarjeta', 'compacto' ), true ) ? $new_instance['estilo'] : '',
		);
	}
}
