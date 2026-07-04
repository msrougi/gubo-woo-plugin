<?php
/**
 * Registro (log) das sincronizações com a Gubo.
 *
 * @package Gubo_Woo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Gubo_Woo_Logger
 *
 * Armazena o histórico de envios ao worker em uma tabela própria.
 */
class Gubo_Woo_Logger {

	/**
	 * Nome da tabela (sem prefixo).
	 */
	const TABLE = 'gubo_woo_sync_log';

	/**
	 * Retorna o nome completo da tabela.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Cria a tabela de log. Chamado na ativação.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;

		$table           = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			object_type VARCHAR(20) NOT NULL DEFAULT '',
			object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			event VARCHAR(40) NOT NULL DEFAULT '',
			status VARCHAR(20) NOT NULL DEFAULT '',
			http_code SMALLINT NOT NULL DEFAULT 0,
			message TEXT NULL,
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY object_type_id (object_type, object_id),
			KEY status (status)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Registra uma entrada.
	 *
	 * @param string $object_type 'order' ou 'product'.
	 * @param int    $object_id   ID do objeto.
	 * @param string $event       Evento (ex.: 'dispatch', 'sent', 'error').
	 * @param string $status      'pending' | 'sent' | 'error'.
	 * @param int    $http_code   Código HTTP.
	 * @param string $message     Mensagem.
	 * @return void
	 */
	public static function add( $object_type, $object_id, $event, $status, $http_code = 0, $message = '' ) {
		global $wpdb;

		$wpdb->insert(
			self::table_name(),
			array(
				'object_type' => $object_type,
				'object_id'   => (int) $object_id,
				'event'       => $event,
				'status'      => $status,
				'http_code'   => (int) $http_code,
				'message'     => is_string( $message ) ? mb_substr( $message, 0, 2000 ) : '',
				'created_at'  => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%s', '%s', '%d', '%s', '%s' )
		);
	}

	/**
	 * Retorna as entradas mais recentes.
	 *
	 * @param int $limit Quantidade.
	 * @return array
	 */
	public static function get_recent( $limit = 50 ) {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", (int) $limit )
		);
	}
}
