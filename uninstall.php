<?php
/**
 * Al borrar el plugin desde el administrador: eliminar sus ajustes, cachés y estadísticas.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

delete_option( 'mtf_radio_settings' );
delete_option( 'mtf_radio_config_last_good' );
delete_option( 'mtf_radio_status_pages' );
delete_option( 'mtf_radio_db_version' );

// Cachés temporales del plugin (también si el sitio usa una caché de objetos).
foreach ( array( 'mtf_radio_config', 'mtf_radio_status', 'mtf_radio_title', 'mtf_radio_stats_cleanup' ) as $mtf_radio_transient ) {
	delete_transient( $mtf_radio_transient );
}
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare(
		'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
		$wpdb->options,
		$wpdb->esc_like( '_transient_mtf_radio_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_mtf_radio_' ) . '%'
	)
);

// Tablas de estadísticas: contadores y registro de escuchas (si existen).
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'mtf_radio_stats' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'mtf_radio_escuchas' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange

wp_clear_scheduled_hook( 'mtf_radio_collect_stats' );
