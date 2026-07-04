<?php
/**
 * Classe principal do plugin.
 *
 * @package Gubo_Woo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Gubo_Woo
 *
 * Singleton responsável por inicializar o plugin.
 */
final class Gubo_Woo {

	/**
	 * Instância única.
	 *
	 * @var Gubo_Woo|null
	 */
	private static $instance = null;

	/**
	 * Construtor privado (singleton).
	 */
	private function __construct() {
		$this->define_hooks();
	}

	/**
	 * Retorna a instância única.
	 *
	 * @return Gubo_Woo
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Registra os hooks de inicialização.
	 *
	 * @return void
	 */
	private function define_hooks() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	/**
	 * Carrega as traduções.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'gubo-woo',
			false,
			dirname( GUBO_WOO_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Inicializa o plugin se o WooCommerce estiver ativo.
	 *
	 * @return void
	 */
	public function init() {
		if ( ! $this->is_woocommerce_active() ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			return;
		}

		$this->includes();

		/**
		 * Disparado após o plugin ser totalmente carregado.
		 */
		do_action( 'gubo_woo_loaded' );
	}

	/**
	 * Inclui os arquivos do plugin.
	 *
	 * @return void
	 */
	private function includes() {
		require_once GUBO_WOO_PLUGIN_DIR . 'includes/class-gubo-woo-settings.php';
		require_once GUBO_WOO_PLUGIN_DIR . 'includes/class-gubo-woo-logger.php';
		require_once GUBO_WOO_PLUGIN_DIR . 'includes/class-gubo-woo-http.php';
		require_once GUBO_WOO_PLUGIN_DIR . 'includes/class-gubo-woo-payload.php';
		require_once GUBO_WOO_PLUGIN_DIR . 'includes/class-gubo-woo-sync.php';

		new Gubo_Woo_Settings();
		new Gubo_Woo_Sync();

		if ( is_admin() ) {
			require_once GUBO_WOO_PLUGIN_DIR . 'includes/class-gubo-woo-admin-log.php';
			new Gubo_Woo_Admin_Log();
		}
	}

	/**
	 * Verifica se o WooCommerce está ativo.
	 *
	 * @return bool
	 */
	public function is_woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Aviso exibido quando o WooCommerce não está ativo.
	 *
	 * @return void
	 */
	public function woocommerce_missing_notice() {
		echo '<div class="notice notice-error"><p>';
		echo esc_html__(
			'Gubo for WooCommerce requer o WooCommerce ativo para funcionar.',
			'gubo-woo'
		);
		echo '</p></div>';
	}
}
