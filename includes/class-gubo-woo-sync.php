<?php
/**
 * Orquestra a sincronização de pedidos e produtos com a Gubo.
 *
 * @package Gubo_Woo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Gubo_Woo_Sync
 *
 * Escuta eventos do WooCommerce e agenda o envio ao worker de forma
 * assíncrona (via Action Scheduler quando disponível, senão wp-cron),
 * para não bloquear o checkout nem o admin.
 */
class Gubo_Woo_Sync {

	/**
	 * Ação assíncrona de envio.
	 */
	const ACTION = 'gubo_woo_dispatch';

	/**
	 * Construtor: registra os hooks conforme as configurações.
	 */
	public function __construct() {
		if ( 'yes' !== get_option( 'gubo_woo_enabled' ) ) {
			return;
		}

		// Executor do envio assíncrono.
		add_action( self::ACTION, array( $this, 'handle_dispatch' ), 10, 2 );

		if ( 'yes' === get_option( 'gubo_woo_sync_orders', 'yes' ) ) {
			add_action( 'woocommerce_order_status_changed', array( $this, 'on_order_status_changed' ), 10, 4 );
		}

		if ( 'yes' === get_option( 'gubo_woo_sync_products', 'yes' ) ) {
			add_action( 'woocommerce_update_product', array( $this, 'on_product_saved' ), 10, 1 );
			add_action( 'woocommerce_new_product', array( $this, 'on_product_saved' ), 10, 1 );
		}
	}

	/**
	 * Dispara ao mudar o status do pedido, se o novo status estiver
	 * entre os selecionados nas configurações.
	 *
	 * @param int    $order_id   ID.
	 * @param string $old_status Status anterior.
	 * @param string $new_status Novo status.
	 * @param mixed  $order      Pedido.
	 * @return void
	 */
	public function on_order_status_changed( $order_id, $old_status, $new_status, $order = null ) {
		$statuses = (array) get_option( 'gubo_woo_order_statuses', array( 'processing', 'completed' ) );

		if ( ! in_array( $new_status, $statuses, true ) ) {
			return;
		}

		$this->enqueue( 'order', (int) $order_id );
	}

	/**
	 * Dispara ao criar/atualizar um produto.
	 *
	 * @param int $product_id ID.
	 * @return void
	 */
	public function on_product_saved( $product_id ) {
		// Evita disparos em auto-rascunhos/variações sem produto válido.
		if ( 'product' !== get_post_type( $product_id ) ) {
			return;
		}

		$this->enqueue( 'product', (int) $product_id );
	}

	/**
	 * Agenda o envio assíncrono.
	 *
	 * @param string $type 'order' | 'product'.
	 * @param int    $id   ID do objeto.
	 * @return void
	 */
	private function enqueue( $type, $id ) {
		Gubo_Woo_Logger::add( $type, $id, 'enqueue', 'pending', 0, __( 'Envio agendado.', 'gubo-woo' ) );

		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::ACTION, array( $type, $id ), 'gubo-woo' );
			return;
		}

		wp_schedule_single_event( time() + 5, self::ACTION, array( $type, $id ) );
	}

	/**
	 * Executa o envio ao worker.
	 *
	 * @param string $type 'order' | 'product'.
	 * @param int    $id   ID do objeto.
	 * @return void
	 */
	public function handle_dispatch( $type, $id ) {
		$payload = $this->build_payload( $type, (int) $id );

		if ( null === $payload ) {
			Gubo_Woo_Logger::add( $type, $id, 'dispatch', 'error', 0, __( 'Objeto não encontrado.', 'gubo-woo' ) );
			return;
		}

		$result = Gubo_Woo_Http::post( '/webhook', $payload );

		Gubo_Woo_Logger::add(
			$type,
			$id,
			'dispatch',
			$result['success'] ? 'sent' : 'error',
			$result['code'],
			$result['message']
		);
	}

	/**
	 * Monta o payload conforme o tipo.
	 *
	 * @param string $type 'order' | 'product'.
	 * @param int    $id   ID.
	 * @return array|null
	 */
	private function build_payload( $type, $id ) {
		if ( 'order' === $type ) {
			$order = wc_get_order( $id );
			return $order ? Gubo_Woo_Payload::from_order( $order ) : null;
		}

		if ( 'product' === $type ) {
			$product = wc_get_product( $id );
			return $product ? Gubo_Woo_Payload::from_product( $product ) : null;
		}

		return null;
	}
}
