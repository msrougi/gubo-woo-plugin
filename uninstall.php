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
	'gubo_woo_api_key',
	'gubo_woo_environment',
);

foreach ( $gubo_woo_options as $gubo_woo_option ) {
	delete_option( $gubo_woo_option );
}
