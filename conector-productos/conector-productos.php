<?php
/**
 * Plugin Name:      Conector de productos
 * Description:      Sincroniza productos, precios y stock por SKU desde un CSV o una API.
 * Version:          0.1.0
 * Requires at least: 6.5
 * Requires PHP:     8.0
 * Requires Plugins: woocommerce
 * Text Domain:      conector-productos
 */

defined( 'ABSPATH' ) || exit;

define( 'CONECTOR_PRODUCTOS_VERSION', '0.1.0' );
define( 'CONECTOR_PRODUCTOS_DIR', plugin_dir_path( __FILE__ ) );

require_once CONECTOR_PRODUCTOS_DIR . 'includes/class-conector-productos-validador.php';
require_once CONECTOR_PRODUCTOS_DIR . 'includes/class-conector-productos-csv.php';
require_once CONECTOR_PRODUCTOS_DIR . 'includes/class-conector-productos-api.php';
require_once CONECTOR_PRODUCTOS_DIR . 'includes/class-conector-productos-sincronizador.php';

require_once CONECTOR_PRODUCTOS_DIR . 'includes/class-conector-productos-ejecutor.php';
require_once CONECTOR_PRODUCTOS_DIR . 'includes/class-conector-productos-cron.php';
require_once CONECTOR_PRODUCTOS_DIR . 'includes/class-conector-productos-pantalla.php';

Conector_Productos_Cron::registrar();
Conector_Productos_Pantalla::registrar();
register_deactivation_hook( __FILE__, array( 'Conector_Productos_Cron', 'desprogramar' ) );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once CONECTOR_PRODUCTOS_DIR . 'includes/class-conector-productos-comando.php';
	WP_CLI::add_command( 'conector-productos', 'Conector_Productos_Comando' );
}
