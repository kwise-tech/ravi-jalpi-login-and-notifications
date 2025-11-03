<?php
/**
 * Core Plugin Loader
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JALPI_LN_Plugin {

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->define_constants();
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Define internal constants.
	 */
	private function define_constants() {
		if ( ! defined( 'JALPI_LN_OPTION_KEY' ) ) {
			define( 'JALPI_LN_OPTION_KEY', 'jalpi_ln_settings' );
		}
	}

	/**
	 * Include required files.
	 */
	private function includes() {
		// Core includes
		require_once JALPI_LN_PLUGIN_DIR . 'includes/class-jalpi-ln-api.php';
		require_once JALPI_LN_PLUGIN_DIR . 'includes/class-jalpi-ln-settings.php';
		require_once JALPI_LN_PLUGIN_DIR . 'includes/class-jalpi-ln-cache-manager.php';
		require_once JALPI_LN_PLUGIN_DIR . 'includes/class-jalpi-ln-woo.php';
		require_once JALPI_LN_PLUGIN_DIR . 'includes/class-jalpi-ln-flows.php';
		require_once JALPI_LN_PLUGIN_DIR . 'includes/class-jalpi-ln-otp.php';
		require_once JALPI_LN_PLUGIN_DIR . 'includes/utils.php';

		// Admin & public
		if ( is_admin() ) {
			require_once JALPI_LN_PLUGIN_DIR . 'admin/class-jalpi-ln-admin.php';
		} else {
			require_once JALPI_LN_PLUGIN_DIR . 'public/class-jalpi-ln-public.php';
		}
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		add_action( 'init', [ $this, 'maybe_init_modules' ] );
		// Settings registration is handled by JALPI_LN_Settings class
		// Note: WordPress.org automatically loads translations, no need for load_plugin_textdomain()
	}

	/**
	 * Initialize modules (OTP, Woo, etc.)
	 */
	public function maybe_init_modules() {
		// Initialize settings
		$this->settings = new JALPI_LN_Settings();

		// Initialize API client
		$this->api = new JALPI_LN_Api();

		// Initialize flow manager
		$this->flows = new JALPI_LN_Flows( $this->api );

		// WooCommerce events integration
		if ( class_exists( 'WooCommerce' ) ) {
			$this->woo = new JALPI_LN_Woo( $this->api, $this->flows );
		}

		// OTP login/register module
		$this->otp = new JALPI_LN_Otp( $this->api );
		
		// Initialize admin or public interface
		if ( is_admin() ) {
			$this->admin = new JALPI_LN_Admin();
		} else {
			$this->public = new JALPI_LN_Public();
		}
	}



	/**
	 * Retrieve stored API key.
	 */
	public static function get_api_key() {
		$options = get_option( JALPI_LN_OPTION_KEY, [] );
		return isset( $options['api_key'] ) ? sanitize_text_field( $options['api_key'] ) : '';
	}
}
