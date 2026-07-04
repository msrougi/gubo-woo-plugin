<?php
/**
 * Aba de configurações da integração no WooCommerce.
 *
 * @package Gubo_Woo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Gubo_Woo_Settings
 *
 * Adiciona uma seção "Gubo" em WooCommerce > Configurações > Integração.
 */
class Gubo_Woo_Settings {

	/**
	 * ID da seção de configurações.
	 *
	 * @var string
	 */
	private $section_id = 'gubo';

	/**
	 * Construtor.
	 */
	public function __construct() {
		add_filter( 'woocommerce_get_sections_integration', array( $this, 'add_section' ) );
		add_filter( 'woocommerce_get_settings_integration', array( $this, 'add_settings' ), 10, 2 );
	}

	/**
	 * Registra a seção.
	 *
	 * @param array $sections Seções existentes.
	 * @return array
	 */
	public function add_section( $sections ) {
		$sections[ $this->section_id ] = __( 'Gubo', 'gubo-woo' );

		return $sections;
	}

	/**
	 * Define os campos de configuração da seção.
	 *
	 * @param array  $settings        Configurações existentes.
	 * @param string $current_section Seção atual.
	 * @return array
	 */
	public function add_settings( $settings, $current_section ) {
		if ( $this->section_id !== $current_section ) {
			return $settings;
		}

		return array(
			array(
				'title' => __( 'Integração Gubo (via worker)', 'gubo-woo' ),
				'type'  => 'title',
				'desc'  => __( 'A sincronização é feita por um worker (VPS) que automatiza a Gubo. Configure abaixo o endereço e o segredo compartilhado.', 'gubo-woo' ),
				'id'    => 'gubo_woo_settings_title',
			),
			array(
				'title'   => __( 'Habilitar integração', 'gubo-woo' ),
				'desc'    => __( 'Ativar o envio de pedidos/produtos ao worker.', 'gubo-woo' ),
				'id'      => 'gubo_woo_enabled',
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'title'    => __( 'URL do worker', 'gubo-woo' ),
				'desc'     => __( 'Endereço base do worker no VPS (ex.: https://worker.seudominio.com).', 'gubo-woo' ),
				'id'       => 'gubo_woo_worker_url',
				'type'     => 'url',
				'default'  => '',
				'desc_tip' => true,
			),
			array(
				'title'    => __( 'Segredo compartilhado', 'gubo-woo' ),
				'desc'     => __( 'Chave secreta usada para assinar as requisições (HMAC). Deve ser igual à configurada no worker.', 'gubo-woo' ),
				'id'       => 'gubo_woo_shared_secret',
				'type'     => 'password',
				'default'  => '',
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Sincronizar pedidos', 'gubo-woo' ),
				'desc'    => __( 'Enviar pedidos do WooCommerce para a Gubo.', 'gubo-woo' ),
				'id'      => 'gubo_woo_sync_orders',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'    => __( 'Status que disparam o envio', 'gubo-woo' ),
				'desc'     => __( 'Pedidos que atingirem estes status serão enviados.', 'gubo-woo' ),
				'id'       => 'gubo_woo_order_statuses',
				'type'     => 'multiselect',
				'class'    => 'wc-enhanced-select',
				'default'  => array( 'processing', 'completed' ),
				'options'  => self::order_status_options(),
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Sincronizar produtos', 'gubo-woo' ),
				'desc'    => __( 'Enviar produtos criados/atualizados para a Gubo.', 'gubo-woo' ),
				'id'      => 'gubo_woo_sync_products',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'gubo_woo_settings_end',
			),
		);
	}

	/**
	 * Lista os status de pedido do WooCommerce para o multiselect.
	 *
	 * @return array
	 */
	private static function order_status_options() {
		$options = array();

		if ( function_exists( 'wc_get_order_statuses' ) ) {
			foreach ( wc_get_order_statuses() as $key => $label ) {
				// wc_get_order_statuses() retorna chaves com prefixo 'wc-'.
				$options[ str_replace( 'wc-', '', $key ) ] = $label;
			}
		}

		return $options;
	}
}
