<?php
/**
 * Flows Manager (CRUD + retrieval by event)
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JALPI_LN_Flows {

	/**
	 * Option key for stored flows.
	 */
	const OPTION_KEY = 'jalpi_ln_flows';

	/**
	 * Jalpi API client.
	 *
	 * @var JALPI_LN_Api
	 */
	protected $api;

	/**
	 * Constructor.
	 *
	 * @param JALPI_LN_Api $api Jalpi API client instance.
	 */
	public function __construct( $api ) {
		$this->api = $api;

		// Admin AJAX endpoints for flows management.
		add_action( 'wp_ajax_jalpi_ln_flows_list',   [ $this, 'ajax_list' ] );
		add_action( 'wp_ajax_jalpi_ln_flows_add',    [ $this, 'ajax_add' ] );
		add_action( 'wp_ajax_jalpi_ln_flows_update', [ $this, 'ajax_update' ] );
		add_action( 'wp_ajax_jalpi_ln_flows_delete', [ $this, 'ajax_delete' ] );
		add_action( 'wp_ajax_jalpi_ln_flows_toggle', [ $this, 'ajax_toggle' ] );
		
		// Migrate old event names on init (one-time migration)
		$this->maybe_migrate_old_event_names();
	}
	
	/**
	 * Migrate old event name to new one (one-time migration for backward compatibility).
	 */
	protected function maybe_migrate_old_event_names() {
		$flows = $this->get_all();
		$migrated = false;
		
		foreach ( $flows as $id => $flow ) {
			if ( isset( $flow['trigger_event'] ) && $flow['trigger_event'] === 'bwa_otp_login_register' ) {
				$flows[ $id ]['trigger_event'] = 'jalpi_ln_otp_login_register';
				$migrated = true;
			}
		}
		
		if ( $migrated ) {
			update_option( self::OPTION_KEY, $flows, false );
		}
	}

	/* ------------------------------------------------------------------------
	 * Public API
	 * --------------------------------------------------------------------- */

	/**
	 * Get all flows.
	 *
	 * @return array
	 */
	public function get_all() {
		$flows = get_option( self::OPTION_KEY, [] );
		return is_array( $flows ) ? $flows : [];
	}

	/**
	 * Get single flow by ID.
	 *
	 * @param string $id
	 * @return array|null
	 */
	public function get( $id ) {
		$all = $this->get_all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Save (create) a new flow.
	 *
	 * @param array $flow
	 * @return array Result [ success => bool, id => string|null, error => string|null ]
	 */
	public function save( $flow ) {
		$flow = $this->sanitize_flow( $flow );

		$validation = $this->validate_flow( $flow );
		if ( ! $validation['valid'] ) {
			return [ 'success' => false, 'id' => null, 'error' => $validation['error'] ];
		}

		$all = $this->get_all();

		// Check for duplicate trigger event
		$duplicate_check = $this->check_duplicate_event( $flow['trigger_event'], null, $all );
		if ( ! $duplicate_check['valid'] ) {
			return [ 'success' => false, 'id' => null, 'error' => $duplicate_check['error'] ];
		}

		$id = $this->generate_id();
		$flow['id']         = $id;
		$flow['enabled']    = isset( $flow['enabled'] ) ? (bool) $flow['enabled'] : true;
		$flow['created_at'] = current_time( 'mysql' );
		$flow['updated_at'] = $flow['created_at'];

		$all[ $id ] = $flow;

		update_option( self::OPTION_KEY, $all, false );

		return [ 'success' => true, 'id' => $id, 'error' => null ];
	}

	/**
	 * Update an existing flow.
	 *
	 * @param string $id
	 * @param array  $changes
	 * @return array
	 */
	public function update( $id, $changes ) {
		$all = $this->get_all();

		if ( empty( $all[ $id ] ) ) {
			return [ 'success' => false, 'error' => __( 'Flow not found.', 'jalpi-login-and-notifications' ) ];
		}

		$flow    = $all[ $id ];
		$changes = $this->sanitize_flow( $changes );
		$flow    = wp_parse_args( $changes, $flow );

		$validation = $this->validate_flow( $flow );
		if ( ! $validation['valid'] ) {
			return [ 'success' => false, 'error' => $validation['error'] ];
		}

		// Check for duplicate trigger event (excluding current flow)
		$duplicate_check = $this->check_duplicate_event( $flow['trigger_event'], $id, $all );
		if ( ! $duplicate_check['valid'] ) {
			return [ 'success' => false, 'error' => $duplicate_check['error'] ];
		}

		$flow['updated_at'] = current_time( 'mysql' );
		$all[ $id ]         = $flow;

		update_option( self::OPTION_KEY, $all, false );

		return [ 'success' => true, 'error' => null ];
	}

	/**
	 * Delete a flow by ID.
	 *
	 * @param string $id
	 * @return bool
	 */
	public function delete( $id ) {
		$all = $this->get_all();
		if ( empty( $all[ $id ] ) ) {
			return false;
		}
		unset( $all[ $id ] );
		return update_option( self::OPTION_KEY, $all, false );
	}

	/**
	 * Enable/disable a flow.
	 *
	 * @param string $id
	 * @param bool   $enabled
	 * @return bool
	 */
	public function set_enabled( $id, $enabled ) {
		$all = $this->get_all();
		if ( empty( $all[ $id ] ) ) {
			return false;
		}
		$all[ $id ]['enabled']    = (bool) $enabled;
		$all[ $id ]['updated_at'] = current_time( 'mysql' );
		return update_option( self::OPTION_KEY, $all, false );
	}

	/**
	 * Return flows that match a WooCommerce event and are enabled.
	 *
	 * @param string $event
	 * @return array[]
	 */
	public function get_flows_for_event( $event ) {
		$all   = $this->get_all();
		$match = [];

		foreach ( $all as $flow ) {
			$flow_event = isset( $flow['trigger_event'] ) ? $flow['trigger_event'] : '';
			
			// Handle backward compatibility: map old event name to new one
			if ( $flow_event === 'bwa_otp_login_register' ) {
				$flow_event = 'jalpi_ln_otp_login_register';
			}
			
			if ( ! empty( $flow['enabled'] ) && ! empty( $flow_event ) && $flow_event === $event ) {
				$match[] = $flow;
			}
		}

		return $match;
	}

	/* ------------------------------------------------------------------------
	 * Sanitization & Validation
	 * --------------------------------------------------------------------- */

	/**
	 * Sanitize incoming flow payload.
	 *
	 * @param array $flow
	 * @return array
	 */
	protected function sanitize_flow( $flow ) {
		$sanitized = [];

		$sanitized['template_name'] = isset( $flow['template_name'] ) ? sanitize_text_field( $flow['template_name'] ) : '';
		$sanitized['language_code'] = isset( $flow['language_code'] ) ? sanitize_text_field( $flow['language_code'] ) : '';
		$sanitized['trigger_event'] = isset( $flow['trigger_event'] ) ? sanitize_text_field( $flow['trigger_event'] ) : '';
		$sanitized['header_type']   = isset( $flow['header_type'] ) ? sanitize_text_field( $flow['header_type'] ) : 'none';
		$sanitized['link']          = isset( $flow['link'] ) ? esc_url_raw( $flow['link'] ) : '';
		$sanitized['enabled']       = isset( $flow['enabled'] ) ? (bool) $flow['enabled'] : true;

		// Parameter mapping: indexed array of sources (order_id, order_total, etc.)
		$sanitized['param_mapping'] = [];
		if ( isset( $flow['param_mapping'] ) ) {
			if ( is_array( $flow['param_mapping'] ) ) {
				foreach ( $flow['param_mapping'] as $src ) {
					$sanitized['param_mapping'][] = sanitize_text_field( $src );
				}
			} elseif ( is_string( $flow['param_mapping'] ) ) {
				// Accept CSV fallback (defensive)
				$parts = array_filter( array_map( 'trim', explode( ',', $flow['param_mapping'] ) ) );
				foreach ( $parts as $src ) {
					$sanitized['param_mapping'][] = sanitize_text_field( $src );
				}
			}
		}

		return $sanitized;
	}

	/**
	 * Validate a flow is ready to use.
	 *
	 * @param array $flow
	 * @return array [valid => bool, error => string|null]
	 */
	protected function validate_flow( $flow ) {
		if ( empty( $flow['template_name'] ) ) {
			return [ 'valid' => false, 'error' => __( 'Template name is required.', 'jalpi-login-and-notifications' ) ];
		}
		if ( empty( $flow['language_code'] ) ) {
			return [ 'valid' => false, 'error' => __( 'Language code is required.', 'jalpi-login-and-notifications' ) ];
		}
		if ( empty( $flow['trigger_event'] ) ) {
			return [ 'valid' => false, 'error' => __( 'Trigger event is required.', 'jalpi-login-and-notifications' ) ];
		}

		// Server-side mapping length vs placeholders check.
		// If the template BODY has N placeholders {{1}}..{{N}}, we require exactly N mapped fields.
		$template_name = (string) $flow['template_name'];
		$language_code = (string) $flow['language_code'];

		$info = $this->get_template_body_and_count( $template_name, $language_code );
		$placeholder_count = (int) ( $info['placeholders'] ?? 0 );

		if ( $placeholder_count > 0 ) {
		$map_len = isset( $flow['param_mapping'] ) && is_array( $flow['param_mapping'] )
			? count( $flow['param_mapping'] )
			: 0;

		if ( $map_len !== $placeholder_count ) {
			$msg = sprintf(
				// translators: 1: Number of mapped fields, 2: Number of placeholders in the template body.
				__( 'The number of mapped fields (%1$d) must match the number of placeholders in the template body (%2$d).', 'jalpi-login-and-notifications' ),
				$map_len,
				$placeholder_count
			);
			return [ 'valid' => false, 'error' => $msg ];
		}
}


		return [ 'valid' => true, 'error' => null ];
	}

	/**
	 * Check if a flow with the same trigger event already exists.
	 *
	 * @param string $trigger_event The event to check.
	 * @param string|null $exclude_id Flow ID to exclude from check (for updates).
	 * @param array $all_flows All flows to check against.
	 * @return array [valid => bool, error => string|null]
	 */
	protected function check_duplicate_event( $trigger_event, $exclude_id = null, $all_flows = [] ) {
		if ( empty( $trigger_event ) ) {
			return [ 'valid' => true, 'error' => null ];
		}

		foreach ( $all_flows as $flow_id => $flow ) {
			// Skip if this is the flow being edited
			if ( $exclude_id && $flow_id === $exclude_id ) {
				continue;
			}

			// Check if another flow has the same trigger event
			if ( ! empty( $flow['trigger_event'] ) && $flow['trigger_event'] === $trigger_event ) {
				return [
					'valid' => false,
					'error' => sprintf(
						/* translators: %s: The trigger event name */
						__( 'A flow for "%s" already exists. Please edit the existing flow or choose a different event.', 'jalpi-login-and-notifications' ),
						$trigger_event
					),
				];
			}
		}

		return [ 'valid' => true, 'error' => null ];
	}

	/**
	 * Generate a simple unique ID for a flow.
	 *
	 * @return string
	 */
	protected function generate_id() {
		return 'flow_' . wp_generate_uuid4();
	}

	/* ------------------------------------------------------------------------
	 * AJAX Endpoints (Admin)
	 * --------------------------------------------------------------------- */

	/**
	 * Security check for admin AJAX.
	 */
	protected function guard_admin_ajax() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'jalpi-login-and-notifications' ) ], 403 );
		}
		// Fixed: nonce name should match what's created in admin class (jalpi_ln_flows_nonce, not bwa_flows_nonce)
		if ( ! check_ajax_referer( 'jalpi_ln_flows_nonce', 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed. Please refresh the page and try again.', 'jalpi-login-and-notifications' ) ], 403 );
		}
	}

	/**
	 * List flows (AJAX).
	 */
	public function ajax_list() {
		$this->guard_admin_ajax();

		$flows = $this->get_all();
		wp_send_json_success(
			[
				'items' => array_values( $flows ),
				'total' => count( $flows ),
			],
		 200 );
	}

	/**
	 * Add flow (AJAX).
	 */
	public function ajax_add() {
		$this->guard_admin_ajax();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in guard_admin_ajax()
		$flow_json = isset( $_POST['flow'] ) ? sanitize_textarea_field( wp_unslash( $_POST['flow'] ) ) : '';
		$payload = [];
		
		if ( ! empty( $flow_json ) ) {
			// Decode JSON properly
			$decoded = json_decode( $flow_json, true );
			if ( json_last_error() === JSON_ERROR_NONE && is_array( $decoded ) ) {
				$payload = $decoded;
			} else {
				wp_send_json_error( [ 'message' => __( 'Invalid flow data format.', 'jalpi-login-and-notifications' ) ], 400 );
			}
		}

		$result = $this->save( $payload );
		if ( ! $result['success'] ) {
			wp_send_json_error( [ 'message' => $result['error'] ], 200 );
		}

		wp_send_json_success( [ 'id' => $result['id'] ], 200 );
	}

	/**
	 * Update flow (AJAX).
	 */
	public function ajax_update() {
		$this->guard_admin_ajax();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in guard_admin_ajax()
		$id = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';

		if ( empty( $id ) ) {
			wp_send_json_error( [ 'message' => __( 'Missing flow ID.', 'jalpi-login-and-notifications' ) ], 400 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in guard_admin_ajax()
		$flow_json = isset( $_POST['flow'] ) ? sanitize_textarea_field( wp_unslash( $_POST['flow'] ) ) : '';
		$payload = [];
		
		if ( ! empty( $flow_json ) ) {
			// Decode JSON properly
			$decoded = json_decode( $flow_json, true );
			if ( json_last_error() === JSON_ERROR_NONE && is_array( $decoded ) ) {
				$payload = $decoded;
			} else {
				wp_send_json_error( [ 'message' => __( 'Invalid flow data format.', 'jalpi-login-and-notifications' ) ], 400 );
			}
		}

		$result = $this->update( $id, $payload );
		if ( ! $result['success'] ) {
			wp_send_json_error( [ 'message' => $result['error'] ], 200 );
		}

		wp_send_json_success( [ 'id' => $id ], 200 );
	}

	/**
	 * Delete flow (AJAX).
	 */
	public function ajax_delete() {
		$this->guard_admin_ajax();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in guard_admin_ajax()
		$id = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';

		if ( empty( $id ) ) {
			wp_send_json_error( [ 'message' => __( 'Missing flow ID.', 'jalpi-login-and-notifications' ) ], 400 );
		}

		$ok = $this->delete( $id );
		if ( ! $ok ) {
			wp_send_json_error( [ 'message' => __( 'Flow not found or could not be deleted.', 'jalpi-login-and-notifications' ) ], 200 );
		}

		wp_send_json_success( [ 'id' => $id ], 200 );
	}

	/**
	 * Toggle flow enabled state (AJAX).
	 */
	public function ajax_toggle() {
		$this->guard_admin_ajax();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in guard_admin_ajax()
		$id      = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in guard_admin_ajax()
		$enabled = isset( $_POST['enabled'] ) ? (bool) sanitize_text_field( wp_unslash( $_POST['enabled'] ) ) : true;

		if ( empty( $id ) ) {
			wp_send_json_error( [ 'message' => __( 'Missing flow ID.', 'jalpi-login-and-notifications' ) ], 400 );
		}

		$ok = $this->set_enabled( $id, $enabled );
		if ( ! $ok ) {
			wp_send_json_error( [ 'message' => __( 'Flow not found or could not be updated.', 'jalpi-login-and-notifications' ) ], 200 );
		}

		wp_send_json_success( [ 'id' => $id, 'enabled' => $enabled ], 200 );
	}

	/* ------------------------------------------------------------------------
	 * Internal helpers for placeholder validation
	 * --------------------------------------------------------------------- */

	/**
	 * Fetch BODY text and placeholder count for a specific template+language.
	 *
	 * @param string $template_name
	 * @param string $language_code
	 * @return array [ 'body' => string, 'placeholders' => int ]
	 */
	protected function get_template_body_and_count( $template_name, $language_code ) {
		$result = [
			'body'        => '',
			'placeholders'=> 0,
		];

		if ( ! $template_name || ! $language_code ) {
			return $result;
		}

		try {
			// Expectation: JALPI_LN_Api::get_templates() returns full list; we filter here.
			$resp = $this->api->get_templates();
			if ( empty( $resp['success'] ) || empty( $resp['data']['Data'] ) || ! is_array( $resp['data']['Data'] ) ) {
				return $result;
			}

			foreach ( $resp['data']['Data'] as $row ) {
				$name = isset( $row['name'] ) ? (string) $row['name'] : '';
				$lang = isset( $row['language'] ) ? (string) $row['language'] : '';

				if ( $name !== $template_name || $lang !== $language_code ) {
					continue;
				}

				$components = isset( $row['components'] ) && is_array( $row['components'] ) ? $row['components'] : [];
				$body_text  = '';

				foreach ( $components as $comp ) {
					if ( isset( $comp['type'] ) && strtoupper( $comp['type'] ) === 'BODY' && ! empty( $comp['text'] ) ) {
						$body_text = (string) $comp['text'];
						break;
					}
				}

				$result['body']         = $body_text;
				$result['placeholders'] = $this->count_placeholders( $body_text );
				break;
			}
		} catch ( \Throwable $e ) {
			// Silent fail — keep default result.
		}

		return $result;
	}

	/**
	 * Count WhatsApp placeholders in BODY using highest-index rule.
	 * e.g., "Hi {{1}}, order {{2}}" => 2; "Only {{3}}" => 3
	 *
	 * @param string $body
	 * @return int
	 */
	protected function count_placeholders( $body ) {
		if ( ! $body ) {
			return 0;
		}
		if ( preg_match_all( '/\{\{\s*(\d+)\s*\}\}/', (string) $body, $m ) ) {
			$indexes = array_map( 'intval', $m[1] );
			return $indexes ? max( $indexes ) : 0;
		}
		return 0;
	}
}
