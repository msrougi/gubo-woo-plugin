<?php
/**
 * Monta os payloads de pedido e produto enviados ao worker.
 *
 * @package Gubo_Woo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Gubo_Woo_Payload
 */
class Gubo_Woo_Payload {

	/**
	 * Monta o payload de um pedido do WooCommerce.
	 *
	 * @param WC_Order $order Pedido.
	 * @return array
	 */
	public static function from_order( WC_Order $order ) {
		$items = array();

		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();

			$items[] = array(
				'name'     => $item->get_name(),
				'sku'      => $product ? $product->get_sku() : '',
				'quantity' => (int) $item->get_quantity(),
				'total'    => wc_format_decimal( $item->get_total(), 2 ),
				'price'    => wc_format_decimal( $order->get_item_total( $item, false, false ), 2 ),
			);
		}

		$data = array(
			'object'         => 'order',
			'id'             => $order->get_id(),
			'number'         => $order->get_order_number(),
			'status'         => $order->get_status(),
			'created_at'     => $order->get_date_created() ? $order->get_date_created()->date( 'c' ) : '',
			'currency'       => $order->get_currency(),
			'total'          => wc_format_decimal( $order->get_total(), 2 ),
			'payment_method' => $order->get_payment_method_title(),
			'customer'       => array(
				'first_name' => $order->get_billing_first_name(),
				'last_name'  => $order->get_billing_last_name(),
				'email'      => $order->get_billing_email(),
				'phone'      => $order->get_billing_phone(),
				'document'   => self::get_customer_document( $order ),
			),
			'billing'        => array(
				'address_1' => $order->get_billing_address_1(),
				'address_2' => $order->get_billing_address_2(),
				'city'      => $order->get_billing_city(),
				'state'     => $order->get_billing_state(),
				'postcode'  => $order->get_billing_postcode(),
				'country'   => $order->get_billing_country(),
			),
			'items'          => $items,
			'note'           => $order->get_customer_note(),
		);

		/**
		 * Permite ajustar o payload do pedido antes do envio.
		 *
		 * @param array    $data  Payload.
		 * @param WC_Order $order Pedido.
		 */
		return apply_filters( 'gubo_woo_order_payload', $data, $order );
	}

	/**
	 * Monta o payload de um produto do WooCommerce.
	 *
	 * @param WC_Product $product Produto.
	 * @return array
	 */
	public static function from_product( WC_Product $product ) {
		$data = array(
			'object'         => 'product',
			'id'             => $product->get_id(),
			'sku'            => $product->get_sku(),
			'name'           => $product->get_name(),
			'type'           => $product->get_type(),
			'status'         => $product->get_status(),
			'description'    => $product->get_description(),
			'short_description' => $product->get_short_description(),
			'regular_price'  => wc_format_decimal( $product->get_regular_price(), 2 ),
			'sale_price'     => wc_format_decimal( $product->get_sale_price(), 2 ),
			'price'          => wc_format_decimal( $product->get_price(), 2 ),
			'manage_stock'   => (bool) $product->get_manage_stock(),
			'stock_quantity' => $product->get_stock_quantity(),
			'stock_status'   => $product->get_stock_status(),
			'categories'     => wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) ),
			'permalink'      => get_permalink( $product->get_id() ),
		);

		/**
		 * Permite ajustar o payload do produto antes do envio.
		 *
		 * @param array      $data    Payload.
		 * @param WC_Product $product Produto.
		 */
		return apply_filters( 'gubo_woo_product_payload', $data, $product );
	}

	/**
	 * Tenta obter CPF/CNPJ do cliente a partir de metadados comuns.
	 *
	 * @param WC_Order $order Pedido.
	 * @return string
	 */
	private static function get_customer_document( WC_Order $order ) {
		$keys = array( '_billing_cpf', '_billing_cnpj', '_billing_persontype', 'billing_cpf', '_wcbcf_cpf', '_wcbcf_cnpj' );

		foreach ( $keys as $key ) {
			$value = $order->get_meta( $key );
			if ( ! empty( $value ) && is_string( $value ) ) {
				return $value;
			}
		}

		return '';
	}
}
