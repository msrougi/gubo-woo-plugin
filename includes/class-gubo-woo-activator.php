<?php
/**
 * Rotinas de ativação do plugin.
 *
 * @package Gubo_Woo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Gubo_Woo_Activator
 */
class Gubo_Woo_Activator {

	/**
	 * Executado na ativação do plugin.
	 *
	 * @return void
	 */
	public static function activate() {
		// Salva a versão atual para futuras rotinas de upgrade.
		add_option( 'gubo_woo_version', GUBO_WOO_VERSION );

		// Cria a tabela de log de sincronização.
		require_once GUBO_WOO_PLUGIN_DIR . 'includes/class-gubo-woo-logger.php';
		Gubo_Woo_Logger::install();

		// Limpa o cache de rewrite rules, caso endpoints sejam adicionados no futuro.
		flush_rewrite_rules();
	}
}
