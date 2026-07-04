<?php
/**
 * Página de log de sincronização no admin.
 *
 * @package Gubo_Woo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Gubo_Woo_Admin_Log
 *
 * Adiciona um submenu em WooCommerce mostrando o histórico de envios.
 */
class Gubo_Woo_Admin_Log {

	/**
	 * Construtor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
	}

	/**
	 * Registra o submenu.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Gubo — Sincronização', 'gubo-woo' ),
			__( 'Gubo Sync', 'gubo-woo' ),
			'manage_woocommerce',
			'gubo-woo-log',
			array( $this, 'render' )
		);
	}

	/**
	 * Renderiza a página de log.
	 *
	 * @return void
	 */
	public function render() {
		$rows = Gubo_Woo_Logger::get_recent( 100 );

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Gubo — Log de sincronização', 'gubo-woo' ) . '</h1>';

		echo '<table class="widefat striped">';
		echo '<thead><tr>';
		echo '<th>' . esc_html__( 'Data', 'gubo-woo' ) . '</th>';
		echo '<th>' . esc_html__( 'Tipo', 'gubo-woo' ) . '</th>';
		echo '<th>' . esc_html__( 'ID', 'gubo-woo' ) . '</th>';
		echo '<th>' . esc_html__( 'Evento', 'gubo-woo' ) . '</th>';
		echo '<th>' . esc_html__( 'Status', 'gubo-woo' ) . '</th>';
		echo '<th>' . esc_html__( 'HTTP', 'gubo-woo' ) . '</th>';
		echo '<th>' . esc_html__( 'Mensagem', 'gubo-woo' ) . '</th>';
		echo '</tr></thead><tbody>';

		if ( empty( $rows ) ) {
			echo '<tr><td colspan="7">' . esc_html__( 'Nenhum registro ainda.', 'gubo-woo' ) . '</td></tr>';
		}

		foreach ( $rows as $row ) {
			$color = ( 'error' === $row->status ) ? '#b32d2e' : ( ( 'sent' === $row->status ) ? '#008a20' : '#996800' );

			echo '<tr>';
			echo '<td>' . esc_html( $row->created_at ) . '</td>';
			echo '<td>' . esc_html( $row->object_type ) . '</td>';
			echo '<td>' . esc_html( $row->object_id ) . '</td>';
			echo '<td>' . esc_html( $row->event ) . '</td>';
			echo '<td style="color:' . esc_attr( $color ) . ';font-weight:600;">' . esc_html( $row->status ) . '</td>';
			echo '<td>' . esc_html( $row->http_code ) . '</td>';
			echo '<td>' . esc_html( $row->message ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
		echo '</div>';
	}
}
