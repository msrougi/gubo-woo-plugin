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
				'title' => __( 'Integração Gubo', 'gubo-woo' ),
				'type'  => 'title',
				'desc'  => __( 'Configure as credenciais da integração com a Gubo.', 'gubo-woo' ),
				'id'    => 'gubo_woo_settings_title',
			),
			array(
				'title'    => __( 'Habilitar integração', 'gubo-woo' ),
				'desc'     => __( 'Ativar a sincronização com a Gubo.', 'gubo-woo' ),
				'id'       => 'gubo_woo_enabled',
				'type'     => 'checkbox',
				'default'  => 'no',
			),
			array(
				'title'    => __( 'Chave de API', 'gubo-woo' ),
				'desc'     => __( 'Informe a chave de API fornecida pela Gubo.', 'gubo-woo' ),
				'id'       => 'gubo_woo_api_key',
				'type'     => 'password',
				'default'  => '',
				'desc_tip' => true,
			),
			array(
				'title'    => __( 'Ambiente', 'gubo-woo' ),
				'id'       => 'gubo_woo_environment',
				'type'     => 'select',
				'default'  => 'sandbox',
				'options'  => array(
					'sandbox'    => __( 'Sandbox', 'gubo-woo' ),
					'production' => __( 'Produção', 'gubo-woo' ),
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'gubo_woo_settings_end',
			),
		);
	}
}
