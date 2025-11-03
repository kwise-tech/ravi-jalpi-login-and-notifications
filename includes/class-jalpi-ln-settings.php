<?php
/**
 * Settings manager for Jalpi Login and Notifications
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JALPI_LN_Settings {

	/**
	 * Option key.
	 *
	 * @var string
	 */
	private $option_key = JALPI_LN_OPTION_KEY;

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_init', [ $this, 'register_settings_fields' ] );

		// AJAX: Test API connection from admin.
		add_action( 'wp_ajax_jalpi_ln_test_api_connection', [ $this, 'ajax_test_api_connection' ] );
		
	}

	/**
	 * Register settings & fields (kept minimal; UI rendered in admin/views).
	 */
	public function register_settings_fields() {
		register_setting(
			'jalpi_ln_options_group',
			$this->option_key,
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize_settings' ],
				'default'           => $this->defaults(),
				'show_in_rest'      => false,
			]
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public function defaults() {
		return [
			'api_key'              => '',
			'enable_otp'           => 1, // OTP module enabled by default.
			'enable_logs'          => 1, // Basic logging enabled by default.

			// NEW: OTP controls
			'max_otp_attempts'     => 3,      // per IP by default
			'otp_lockout_duration' => 30,     // minutes
			'otp_resend_cooldown'  => 60,     // seconds
			'after_auth_redirect'  => '/my-account/',
			'logout_page_url'      => '',     // Logout page URL

			// NEW: Scope selector (ip|phone), default ip as requested
			'otp_lockout_scope'    => 'ip',

			// NEW: OTP Template settings
			'otp_template_name'    => 'otp_message_new',
			'otp_language_code'    => 'en_US',
		];
	}

	/**
	 * Sanitize settings payload.
	 *
	 * @param array $input
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$output = $this->defaults();

		if ( isset( $input['api_key'] ) ) {
			$output['api_key'] = sanitize_text_field( $input['api_key'] );
		}

		$output['enable_otp']  = isset( $input['enable_otp'] ) ? (int) (bool) $input['enable_otp'] : 0;
		$output['enable_logs'] = isset( $input['enable_logs'] ) ? (int) (bool) $input['enable_logs'] : 0;

		// New numeric settings
		if ( isset( $input['max_otp_attempts'] ) ) {
			$output['max_otp_attempts'] = max( 1, (int) $input['max_otp_attempts'] );
		}

		if ( isset( $input['otp_lockout_duration'] ) ) {
			$output['otp_lockout_duration'] = max( 1, (int) $input['otp_lockout_duration'] );
		}

		if ( isset( $input['otp_resend_cooldown'] ) ) {
			$output['otp_resend_cooldown'] = max( 5, (int) $input['otp_resend_cooldown'] );
		}


		// Redirect URL
		if ( isset( $input['after_auth_redirect'] ) ) {
			$url = trim( (string) $input['after_auth_redirect'] );
			$output['after_auth_redirect'] = esc_url_raw( $url ? $url : '/my-account/' );
		}

		// Logout Page URL
		if ( isset( $input['logout_page_url'] ) ) {
			$url = trim( (string) $input['logout_page_url'] );
			$output['logout_page_url'] = esc_url_raw( $url );
		}

		// Scope
		if ( isset( $input['otp_lockout_scope'] ) ) {
			$scope = sanitize_text_field( $input['otp_lockout_scope'] );
			$output['otp_lockout_scope'] = in_array( $scope, [ 'ip', 'phone' ], true ) ? $scope : 'ip';
		}

		// OTP Template settings
		if ( isset( $input['otp_template_name'] ) ) {
			$output['otp_template_name'] = sanitize_text_field( $input['otp_template_name'] );
		}

		if ( isset( $input['otp_language_code'] ) ) {
			$output['otp_language_code'] = sanitize_text_field( $input['otp_language_code'] );
		}

		return $output;
	}

	/**
	 * Get all settings.
	 *
	 * @return array
	 */
	public function all() {
		$opts = get_option( $this->option_key, [] );
		if ( empty( $opts ) || ! is_array( $opts ) ) {
			$opts = $this->defaults();
		}
		// Backfill defaults for missing keys.
		$opts = wp_parse_args( $opts, $this->defaults() );
		return $opts;
	}

	/**
	 * Get single setting.
	 *
	 * @param string $key
	 * @param mixed  $default
	 * @return mixed
	 */
	public function get( $key, $default = null ) {
		$all = $this->all();
		return isset( $all[ $key ] ) ? $all[ $key ] : $default;
	}

	/**
	 * Update settings atomically.
	 *
	 * @param array $new
	 * @return bool
	 */
	public function update( $new ) {
		$merged = wp_parse_args( $new, $this->all() );
		return update_option( $this->option_key, $this->sanitize_settings( $merged ), false );
	}

	/**
	 * Convenience getter: API Key.
	 *
	 * @return string
	 */
	public function get_api_key() {
		return (string) $this->get( 'api_key', '' );
	}

	/**
	 * Whether OTP module is enabled.
	 *
	 * @return bool
	 */
	public function otp_enabled() {
		return (bool) $this->get( 'enable_otp', 1 );
	}

	/**
	 * Whether logging is enabled.
	 *
	 * @return bool
	 */
	public function logs_enabled() {
		return (bool) $this->get( 'enable_logs', 1 );
	}

	// ---- New convenience getters ----

	public function get_max_attempts() {
		return (int) $this->get( 'max_otp_attempts', 3 );
	}

	public function get_lockout_minutes() {
		return (int) $this->get( 'otp_lockout_duration', 30 );
	}

	public function get_resend_cooldown() {
		return (int) $this->get( 'otp_resend_cooldown', 60 );
	}

	public function get_redirect_url() {
		$url = (string) $this->get( 'after_auth_redirect', '/my-account/' );
		return esc_url_raw( $url ?: '/my-account/' );
	}

	public function get_lockout_scope() {
		$scope = (string) $this->get( 'otp_lockout_scope', 'ip' );
		return in_array( $scope, [ 'ip', 'phone' ], true ) ? $scope : 'ip';
	}

	public function get_otp_template_name() {
		return (string) $this->get( 'otp_template_name', 'otp_message_new' );
	}

	public function get_otp_language_code() {
		return (string) $this->get( 'otp_language_code', 'en_US' );
	}

	public function get_logout_page_url() {
		return (string) $this->get( 'logout_page_url', '' );
	}

	/* ------------------------------------------------------------------------
	 * AJAX: Test API Connection
	 * --------------------------------------------------------------------- */

	/**
	 * AJAX handler to test Jalpi API connection with provided/saved API key.
	 *
	 * Expects:
	 * - nonce: jalpi_ln_test_api_nonce (required)
	 * - api_key: optional (if provided, used for the test; otherwise uses saved)
	 */
	public function ajax_test_api_connection() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'jalpi-login-and-notifications' ) ], 403 );
		}

		// Verify nonce
		if ( ! check_ajax_referer( 'jalpi_ln_test_api_nonce', 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed. Please refresh the page and try again.', 'jalpi-login-and-notifications' ) ], 403 );
		}

		$api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : $this->get_api_key();

		if ( empty( $api_key ) ) {
			wp_send_json_error( [ 'message' => __( 'API key is missing.', 'jalpi-login-and-notifications' ) ], 400 );
		}

		$client   = new JALPI_LN_Api();
		$response = $client->get_connection_status( $api_key );

		if ( ! $response['success'] ) {
			// Enhanced error message for better debugging
			$error_detail = $response['error'];
			
			// Check for common SSL/cURL errors
			if ( ! empty( $error_detail ) ) {
				if ( stripos( $error_detail, 'SSL' ) !== false || stripos( $error_detail, 'certificate' ) !== false ) {
					$error_detail = __( 'SSL certificate verification failed. Please contact your hosting provider.', 'jalpi-login-and-notifications' );
				} elseif ( stripos( $error_detail, 'timeout' ) !== false ) {
					$error_detail = __( 'Connection timeout. The API server may be unreachable from this server.', 'jalpi-login-and-notifications' );
				} elseif ( stripos( $error_detail, 'resolve' ) !== false || stripos( $error_detail, 'getaddrinfo' ) !== false ) {
					$error_detail = __( 'DNS resolution failed. Please check your server\'s network connectivity.', 'jalpi-login-and-notifications' );
				}
			}

			wp_send_json_error(
				[
					'message' => __( 'Connection failed.', 'jalpi-login-and-notifications' ),
					'detail'  => $error_detail ?: __( 'Unknown error occurred.', 'jalpi-login-and-notifications' ),
					'status'  => $response['status'],
				],
				200
			);
		}

		$data = isset( $response['data'] ) ? $response['data'] : null;

		wp_send_json_success(
			[
				'message' => __( 'Connection successful.', 'jalpi-login-and-notifications' ),
				'payload' => $data, // includes ErrorCode, ErrorMessage, Data{ ApiKey, Status, InstanceNumber, InstanceValidity }
			],
			200
		);
	}

}
