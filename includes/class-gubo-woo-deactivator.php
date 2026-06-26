<?php
/**
 * Rotinas de desativação do plugin.
 *
 * @package Gubo_Woo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Gubo_Woo_Deactivator
 */
class Gubo_Woo_Deactivator {

	/**
	 * Executado na desativação do plugin.
	 *
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
