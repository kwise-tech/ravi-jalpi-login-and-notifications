<?php
/**
 * Public bootstrap
 *
 * - Ensures public assets are available when our shortcodes are present.
 * - Provides small helper hooks for theme-level customization.
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JALPI_LN_Public {

	/**
	 * Shortcodes handled by this plugin (used to conditionally enqueue).
	 *
	 * @var string[]
	 */
	protected $shortcodes = [ 'jalpi_ln_login', 'jalpi_ln_register', 'bwj_login', 'bwj_register' ];

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'wp', [ $this, 'maybe_enqueue_assets' ] );

		// Optional: add a body class when our forms are present (useful for theme styling).
		add_filter( 'body_class', [ $this, 'maybe_add_body_class' ] );

		// Custom logout redirect
		add_action( 'wp_logout', [ $this, 'handle_logout_redirect' ] );
	}

	/**
	 * If the current post content has any of our shortcodes, ensure public assets are enqueued.
	 * The OTP module already registers/enqueues assets, but this acts as a safety net
	 * to cover cases where shortcodes are rendered outside normal content filters.
	 */
	public function maybe_enqueue_assets() {
		if ( ! is_singular() ) {
			return;
		}

		global $post;
		if ( empty( $post ) || empty( $post->post_content ) ) {
			return;
		}

		$content = $post->post_content;

		foreach ( $this->shortcodes as $sc ) {
			if ( has_shortcode( $content, $sc ) ) {
				// OTP class handles registration; just enqueue to be safe.
				if ( ! wp_style_is( 'jalpi-ln-public', 'enqueued' ) ) {
					wp_enqueue_style( 'jalpi-ln-public' );
				}
				if ( ! wp_script_is( 'jalpi-ln-public', 'enqueued' ) ) {
					wp_enqueue_script( 'jalpi-ln-public' );
				}
				break;
			}
		}
	}

	/**
	 * Add a body class when our OTP forms are on the page (for custom theme targeting).
	 *
	 * @param array $classes
	 * @return array
	 */
	public function maybe_add_body_class( $classes ) {
		if ( ! is_singular() ) {
			return $classes;
		}

		global $post;
		if ( empty( $post ) || empty( $post->post_content ) ) {
			return $classes;
		}

		$content = $post->post_content;
		foreach ( $this->shortcodes as $sc ) {
			if ( has_shortcode( $content, $sc ) ) {
				$classes[] = 'has-jalpi-ln-otp';
				break;
			}
		}

		/**
		 * Filter: allow themes to modify body class if needed.
		 */
		return apply_filters( 'jalpi_ln_public_body_classes', $classes );
	}

	/**
	 * Handle logout redirect to custom logout page if configured.
	 *
	 * @param int $user_id Optional user ID (not used, but WP passes it)
	 */
	public function handle_logout_redirect( $user_id = 0 ) {
		$settings = new JALPI_LN_Settings();
		$logout_url = $settings->get_logout_page_url();

		// Only redirect if a custom logout URL is configured
		if ( ! empty( $logout_url ) ) {
			wp_safe_redirect( $logout_url );
			exit;
		}
	}
}
