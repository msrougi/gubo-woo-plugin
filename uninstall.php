<?php
/**
 * Desinstalação do plugin.
 *
 * Executado quando o plugin é removido pelo WordPress.
 *
 * @package Gubo_Woo
 */

// Sai se não foi chamado pelo WordPress.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Remove as opções criadas pelo plugin.
$gubo_woo_options = array(
	'gubo_woo_version',
	'gubo_woo_enabled',
	'gubo_woo_worker_url',
	'gubo_woo_shared_secret',
	'gubo_woo_sync_orders',
	'gubo_woo_sync_products',
	'gubo_woo_order_statuses',
);

foreach ( $gubo_woo_options as $gubo_woo_option ) {
	delete_option( $gubo_woo_option );
}

// Remove a tabela de log de sincronização.
global $wpdb;
$gubo_woo_table = $wpdb->prefix . 'gubo_woo_sync_log';
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$gubo_woo_table}" );
