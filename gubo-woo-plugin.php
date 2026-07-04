<?php
/**
 * Plugin Name:       Gubo for WooCommerce
 * Plugin URI:        https://github.com/msrougi/gubo-woo-plugin
 * Description:       Integração Gubo com WooCommerce. Esqueleto base para construção da integração.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Gubo
 * Author URI:        https://github.com/msrougi
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gubo-woo
 * Domain Path:       /languages
 *
 * WC requires at least: 7.0
 * WC tested up to:      9.0
 *
 * @package Gubo_Woo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Constantes do plugin.
 */
define( 'GUBO_WOO_VERSION', '0.1.0' );
define( 'GUBO_WOO_PLUGIN_FILE', __FILE__ );
define( 'GUBO_WOO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GUBO_WOO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GUBO_WOO_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Declara compatibilidade com o High-Performance Order Storage (HPOS) do WooCommerce.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				GUBO_WOO_PLUGIN_FILE,
				true
			);
		}
	}
);

/**
 * Hooks de ativação e desativação.
 */
register_activation_hook(
	__FILE__,
	static function () {
		require_once GUBO_WOO_PLUGIN_DIR . 'includes/class-gubo-woo-activator.php';
		Gubo_Woo_Activator::activate();
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		require_once GUBO_WOO_PLUGIN_DIR . 'includes/class-gubo-woo-deactivator.php';
		Gubo_Woo_Deactivator::deactivate();
	}
);

/**
 * Carrega o plugin.
 */
require_once GUBO_WOO_PLUGIN_DIR . 'includes/class-gubo-woo.php';

/**
 * Retorna a instância principal do plugin.
 *
 * @return Gubo_Woo
 */
function gubo_woo() {
	return Gubo_Woo::instance();
}

// Inicializa.
gubo_woo();
