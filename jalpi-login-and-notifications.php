<?php
/**
 * Plugin Name: Jalpi Login and Notifications
 * Description: Send automated WhatsApp notifications and enable WhatsApp OTP login/register using Jalpi API.
 * Version:     1.0.0
 * Author:      Jalpi
 * Author URI:  https://jalpi.com/
 * Text Domain: jalpi-login-and-notifications
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Define Constants
 */
define( 'JALPI_LN_VERSION', '1.0.0' );
define( 'JALPI_LN_PLUGIN_FILE', __FILE__ );
define( 'JALPI_LN_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'JALPI_LN_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'JALPI_LN_ASSETS_URL', JALPI_LN_PLUGIN_URL . 'assets/' );

/**
 * Define global option key early to avoid undefined constant issues.
 */
if ( ! defined( 'JALPI_LN_OPTION_KEY' ) ) {
	define( 'JALPI_LN_OPTION_KEY', 'jalpi_ln_settings' );
}

/**
 * Autoloader (simple)
 */
spl_autoload_register( function ( $class ) {
	if ( strpos( $class, 'JALPI_LN_' ) !== 0 ) {
		return;
	}

	$filename = 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';

	$paths = [
		JALPI_LN_PLUGIN_DIR . 'includes/' . $filename,
		JALPI_LN_PLUGIN_DIR . 'admin/' . $filename,
		JALPI_LN_PLUGIN_DIR . 'public/' . $filename,
	];

	foreach ( $paths as $path ) {
		if ( file_exists( $path ) ) {
			require_once $path;
			return;
		}
	}
} );

/**
 * Initialize Plugin
 */
function jalpi_ln_init_plugin() {

	// Load core plugin logic
	if ( ! class_exists( 'JALPI_LN_Plugin' ) ) {
		require_once JALPI_LN_PLUGIN_DIR . 'includes/class-jalpi-ln-plugin.php';
	}
	$GLOBALS['jalpi_ln_plugin'] = new JALPI_LN_Plugin();

	// Note: OTP module is now initialized inside JALPI_LN_Plugin::maybe_init_modules()
	// to avoid duplicate instances that cause duplicate hooks
}
add_action( 'plugins_loaded', 'jalpi_ln_init_plugin', 20 );


