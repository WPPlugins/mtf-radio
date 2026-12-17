<?php
/**
 * Salida del bloque "MTF Radio" en la página.
 *
 * @package MTF_Radio
 *
 * @var array $attributes Atributos del bloque.
 */

defined( 'ABSPATH' ) || exit;

$mtf_radio_variant = MTF_Radio_Settings::get( 'style' );
if ( isset( $attributes['estilo'] ) && in_array( $attributes['estilo'], array( 'card', 'compact' ), true ) ) {
	$mtf_radio_variant = $attributes['estilo'];
}
MTF_Radio_Player::enqueue();
echo MTF_Radio_Player::markup( $mtf_radio_variant, get_block_wrapper_attributes( array( 'class' => 'mtfr-block' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Se escapa al construirlo.
