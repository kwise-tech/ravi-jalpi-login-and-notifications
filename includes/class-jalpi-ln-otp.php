<?php
/**
 * WhatsApp OTP Module
 *
 * Shortcodes:
 *  - [jalpi_ln_login]
 *  - [jalpi_ln_register]
 *
 * Features:
 *  - Country dropdown (securely loaded from backend; API key never exposed)
 *  - Send OTP to full phone number (country code + local number)
 *  - Auto-verify 4-digit OTP via AJAX as user types
 *  - Per-IP max attempts + lockout (admin-configurable)
 *  - Resend cooldown (admin-configurable)
 *  - Optional masked logging to uploads (Enable Logs setting)
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JALPI_LN_Otp {

	/** @var JALPI_LN_Api */
	protected $api;

	/** @var JALPI_LN_Settings */
	protected $settings;

	/**
	 * Constructor.
	 *
	 * @param JALPI_LN_Api $api
	 */
	public function __construct( $api ) {
		// Prevent duplicate initialization
		if ( has_action( 'wp_ajax_jalpi_ln_send_otp', [ $this, 'ajax_send_otp' ] ) ) {
			return;
		}

		$this->api      = $api;
		$this->settings = new JALPI_LN_Settings();

		// Shortcodes (register both the full name and the shorter alias)
		add_shortcode( 'jalpi_ln_login', [ $this, 'shortcode_login' ] );
		add_shortcode( 'jalpi_ln_register', [ $this, 'shortcode_register' ] );
		
		// Alias shortcodes (for backward compatibility and easier use)
		add_shortcode( 'bwj_login', [ $this, 'shortcode_login' ] );
		add_shortcode( 'bwj_register', [ $this, 'shortcode_register' ] );

		// Public assets
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_public_assets' ] );

		// AJAX (send + verify + countries)
		add_action( 'wp_ajax_jalpi_ln_send_otp', [ $this, 'ajax_send_otp' ] );
		add_action( 'wp_ajax_nopriv_jalpi_ln_send_otp', [ $this, 'ajax_send_otp' ] );

		add_action( 'wp_ajax_jalpi_ln_verify_otp', [ $this, 'ajax_verify_otp' ] );
		add_action( 'wp_ajax_nopriv_jalpi_ln_verify_otp', [ $this, 'ajax_verify_otp' ] );

		add_action( 'wp_ajax_jalpi_ln_get_countries', [ $this, 'ajax_get_countries' ] );
		add_action( 'wp_ajax_nopriv_jalpi_ln_get_countries', [ $this, 'ajax_get_countries' ] );

		// Admin AJAX for phone number debugging and cleanup
		add_action( 'wp_ajax_jalpi_ln_cleanup_old_phones', [ $this, 'ajax_cleanup_old_phone_meta' ] );
		add_action( 'wp_ajax_jalpi_ln_debug_phones', [ $this, 'ajax_debug_phone_numbers' ] );
		add_action( 'wp_ajax_jalpi_ln_find_duplicates', [ $this, 'ajax_find_duplicate_accounts' ] );
	}

	/* ------------------------------------------------------------------------
	 * Shortcodes
	 * --------------------------------------------------------------------- */

	public function shortcode_login() {
		// Check if OTP is enabled
		if ( ! $this->settings->otp_enabled() ) {
			return '<p>' . esc_html__( 'WhatsApp OTP login is currently disabled. Please contact the site administrator.', 'jalpi-login-and-notifications' ) . '</p>';
		}
		return $this->render_form( 'login' );
	}

	public function shortcode_register() {
		// Check if OTP is enabled
		if ( ! $this->settings->otp_enabled() ) {
			return '<p>' . esc_html__( 'WhatsApp OTP registration is currently disabled. Please contact the site administrator.', 'jalpi-login-and-notifications' ) . '</p>';
		}
		return $this->render_form( 'register' );
	}

	/**
	 * Render login/register form.
	 *
	 * @param string $mode
	 * @return string
	 */
	protected function render_form( $mode ) {
		if ( ! in_array( $mode, [ 'login', 'register' ], true ) ) {
			$mode = 'login';
		}

		ob_start();
		$nonce = wp_create_nonce( 'jalpi_ln_otp_nonce' );
		?>
		<div class="jalpi-ln-otp-wrapper" data-mode="<?php echo esc_attr( $mode ); ?>">
			<form class="jalpi-ln-otp-form" onsubmit="return false;">
				<div class="jalpi-ln-grid">
					<div class="jalpi-ln-field jalpi-ln-field-country">
						<label for="jalpi_ln_country_<?php echo esc_attr( $mode ); ?>">
							<?php esc_html_e( 'Country', 'jalpi-login-and-notifications' ); ?>
						</label>
						<select id="jalpi_ln_country_<?php echo esc_attr( $mode ); ?>" class="jalpi-ln-country">
							<option value=""><?php esc_html_e( 'Select country', 'jalpi-login-and-notifications' ); ?></option>
						</select>
					</div>

					<div class="jalpi-ln-field jalpi-ln-field-phone">
						<label for="jalpi_ln_phone_<?php echo esc_attr( $mode ); ?>">
							<?php esc_html_e( 'Phone (without country code)', 'jalpi-login-and-notifications' ); ?>
						</label>
						<input type="tel" id="jalpi_ln_phone_<?php echo esc_attr( $mode ); ?>" class="jalpi-ln-phone" name="phone" placeholder="9876543210" inputmode="tel" autocomplete="tel" required />
					</div>

					<?php if ( 'register' === $mode ) : ?>
						<!-- ✅ Email field (for register only) -->
						<div class="jalpi-ln-field jalpi-ln-field-email">
							<label for="jalpi_ln_email_<?php echo esc_attr( $mode ); ?>">
								<?php esc_html_e( 'Email Address', 'jalpi-login-and-notifications' ); ?>
							</label>
							<input type="email" id="jalpi_ln_email_<?php echo esc_attr( $mode ); ?>" class="jalpi-ln-email" name="email" placeholder="you@example.com" autocomplete="email" required />
							<small class="jalpi-ln-hint"><?php esc_html_e( 'Your email will be used for account communication.', 'jalpi-login-and-notifications' ); ?></small>
						</div>
					<?php endif; ?>
				</div>

				<div class="jalpi-ln-actions">
					<button type="button" class="button jalpi-ln-send-otp" data-mode="<?php echo esc_attr( $mode ); ?>">
						<?php esc_html_e( 'Send OTP', 'jalpi-login-and-notifications' ); ?>
					</button>
					<span class="jalpi-ln-status jalpi-ln-status-send" aria-live="polite"></span>
				</div>

				<div class="jalpi-ln-field jalpi-ln-otp-field" style="display:none;">
					<label for="jalpi_ln_otp_<?php echo esc_attr( $mode ); ?>">
						<?php esc_html_e( 'Enter OTP', 'jalpi-login-and-notifications' ); ?>
					</label>
					<input type="text" id="jalpi_ln_otp_<?php echo esc_attr( $mode ); ?>" class="jalpi-ln-otp-input" name="otp" maxlength="4" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]*" placeholder="1234" required />
					<small class="jalpi-ln-hint"><?php esc_html_e( 'Auto-verifies when you finish typing 4 digits.', 'jalpi-login-and-notifications' ); ?></small>
					<span class="jalpi-ln-status jalpi-ln-status-verify" aria-live="polite"></span>
				</div>

				<input type="hidden" class="jalpi-ln-mode" value="<?php echo esc_attr( $mode ); ?>" />
				<input type="hidden" class="jalpi-ln-nonce" value="<?php echo esc_attr( $nonce ); ?>" />
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	/* ------------------------------------------------------------------------
	 * Public Assets
	 * --------------------------------------------------------------------- */

	public function enqueue_public_assets() {
		// Styles
		wp_register_style(
			'jalpi-ln-public',
			JALPI_LN_ASSETS_URL . 'css/public.css',
			[],
			JALPI_LN_VERSION
		);
		wp_enqueue_style( 'jalpi-ln-public' );

		// Script
		wp_register_script(
			'jalpi-ln-public',
			JALPI_LN_ASSETS_URL . 'js/public.js',
			[ 'jquery' ],
			JALPI_LN_VERSION,
			true
		);

		wp_localize_script(
			'jalpi-ln-public',
			'JALPI_LN_OTP',
			[
				'ajax_url'        => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'jalpi_ln_otp_nonce' ),
				'resend_cooldown' => (int) $this->settings->get_resend_cooldown(),
				'redirect_url'    => (string) $this->settings->get_redirect_url(),
				'messages'        => [
					'sending'    => __( 'Sending OTP…', 'jalpi-login-and-notifications' ),
					'sent'       => __( 'OTP sent. Please check WhatsApp.', 'jalpi-login-and-notifications' ),
					'verifying'  => __( 'Verifying…', 'jalpi-login-and-notifications' ),
					'success'    => __( 'Verified. Redirecting…', 'jalpi-login-and-notifications' ),
					'failedsend' => __( 'Failed to send OTP.', 'jalpi-login-and-notifications' ),
					'invalid'    => __( 'Incorrect OTP.', 'jalpi-login-and-notifications' ),
					'locked'     => __( 'Too many failed attempts. Try later.', 'jalpi-login-and-notifications' ),
				],
			]
		);

		wp_enqueue_script( 'jalpi-ln-public' );
	}
	/* ------------------------------------------------------------------------
	 * AJAX: Send OTP
	 * --------------------------------------------------------------------- */

	public function ajax_send_otp() {
		// Verify nonce first before accessing any POST data
		$this->ajax_common_checks();

		// Check if OTP is enabled
		if ( ! $this->settings->otp_enabled() ) {
			wp_send_json_error( [ 'message' => __( 'WhatsApp OTP is currently disabled.', 'jalpi-login-and-notifications' ) ], 403 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified in ajax_common_checks()
		$code        = isset( $_POST['country_code'] ) ? sanitize_text_field( wp_unslash( $_POST['country_code'] ) ) : '';
		$phone_local = isset( $_POST['phone'] ) ? $this->sanitize_phone_local( sanitize_text_field( wp_unslash( $_POST['phone'] ) ) ) : '';
		$mode        = isset( $_POST['mode'] ) ? sanitize_text_field( wp_unslash( $_POST['mode'] ) ) : 'login';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( empty( $code ) || empty( $phone_local ) ) {
			wp_send_json_error( [ 'message' => __( 'Select country and enter phone number.', 'jalpi-login-and-notifications' ) ], 400 );
		}

		// Validate phone number format
		if ( ! $this->validate_phone_format( $phone_local ) ) {
			wp_send_json_error( [ 'message' => __( 'Please enter a valid phone number. Only numbers, +, and - are allowed.', 'jalpi-login-and-notifications' ) ], 400 );
		}

		// Check if user entered full international number (with country code) in phone field
		// If so, use the full number and ignore the selected country code
		$phone_for_matching = '';
		$phone_for_api = '';
		
		// Detect if user entered full international number (starts with + and has more than 10 digits)
		if ( strpos( $phone_local, '+' ) === 0 && strlen( $phone_local ) > 10 ) {
			// User entered full international number (e.g., +91xxxxxxxxxx)
			// Use the full number as entered, ignore selected country code
			$phone_for_api = $phone_local; // Use the full number as entered
			$phone_for_matching = $phone_local; // Use full number for database matching
			
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: User entered full international number: '{$phone_local}', ignoring selected country code: '{$code}'" );
				JALPI_LN_Logger::write( "JALPI_LN_OTP: phone_for_api set to: '{$phone_for_api}', phone_for_matching set to: '{$phone_for_matching}'" );
			}
		} else {
			// User entered local number, use selected country code
			$full_phone = $code . $phone_local;
			$phone_for_api = $full_phone; // Use combined country code + local number
			$phone_for_matching = $full_phone; // Use combined for matching
			
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: User entered local number: '{$phone_local}', using selected country code: '{$code}'" );
				JALPI_LN_Logger::write( "JALPI_LN_OTP: phone_for_api set to: '{$phone_for_api}', phone_for_matching set to: '{$phone_for_matching}'" );
			}
		}
		
		// Normalize the phone number for consistent database matching
		$normalized_full_phone = $this->normalize_phone_number( $phone_for_matching );

		// For login mode, check if user exists before sending OTP
		$found_user_id = null;
		if ( 'login' === $mode ) {
			$found_user_id = $this->find_user_by_phone( $normalized_full_phone );
			if ( ! $found_user_id ) {
				if ( class_exists( 'JALPI_LN_Logger' ) ) {
					JALPI_LN_Logger::write( "JALPI_LN_OTP: Login OTP blocked - no user found for phone '{$normalized_full_phone}'" );
				}
				wp_send_json_error( [ 'message' => __( 'No account found with this phone number. Please register first.', 'jalpi-login-and-notifications' ) ], 200 );
			}
			
			// Get the actual phone number from the found user's database record
			$actual_phone = $this->get_user_actual_phone( $found_user_id );
			if ( $actual_phone ) {
				// Check if the selected country code matches the actual phone number's country code
				$actual_country_code = $this->extract_country_code( $actual_phone );
				
				// Only show country mismatch error if we're confident about the country code detection
				// Skip validation for ambiguous cases (like numbers starting with 79 that could be Indian)
				$should_validate_country = $this->should_validate_country_code( $actual_phone, $actual_country_code );
				
				if ( $should_validate_country && $actual_country_code && $actual_country_code !== $code ) {
					// User selected wrong country - show error message
					$country_name = $this->get_country_name_by_code( $actual_country_code );
					$selected_country_name = $this->get_country_name_by_code( $code );
					
					if ( class_exists( 'JALPI_LN_Logger' ) ) {
						JALPI_LN_Logger::write( "JALPI_LN_OTP: Wrong country selected - User selected '{$code}' ({$selected_country_name}) but phone belongs to '{$actual_country_code}' ({$country_name})" );
					}
					
					$error_message = sprintf(
						/* translators: 1: Actual country name, 2: Actual country code, 3: Selected country name, 4: Selected country code */
						__( 'Please select the correct country. This phone number belongs to %1$s (+%2$s), not %3$s (+%4$s).', 'jalpi-login-and-notifications' ),
						$country_name,
						$actual_country_code,
						$selected_country_name,
						$code
					);
					
					wp_send_json_error( [ 'message' => $error_message ], 200 );
				}
				
				$phone_for_api = $actual_phone; // Use the actual phone number from database
				if ( class_exists( 'JALPI_LN_Logger' ) ) {
					JALPI_LN_Logger::write( "JALPI_LN_OTP: Using actual phone number from database: '{$actual_phone}'" . ( $should_validate_country ? " (country code matches)" : " (country validation skipped)" ) );
				}
			}
		}

		// For registration mode, check for duplicates before sending OTP
		if ( 'register' === $mode ) {
			// Check for phone number duplicates
			$existing_phone_user = $this->find_user_by_phone( $normalized_full_phone );
			if ( $existing_phone_user ) {
				if ( class_exists( 'JALPI_LN_Logger' ) ) {
					JALPI_LN_Logger::write( "JALPI_LN_OTP: OTP send blocked - phone '{$normalized_full_phone}' already exists (User ID: {$existing_phone_user})" );
				}
				wp_send_json_error( [ 'message' => __( 'An account with this phone number already exists. Please use the login form instead.', 'jalpi-login-and-notifications' ) ], 200 );
			}

			// Email is required for registration mode
			$email = '';
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified in ajax_common_checks()
			if ( isset( $_POST['email'] ) ) {
				$email = sanitize_email( wp_unslash( $_POST['email'] ) );
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			
			// Validate email is provided and valid for registration
			if ( empty( $email ) ) {
				wp_send_json_error( [ 'message' => __( 'Email address is required for registration.', 'jalpi-login-and-notifications' ) ], 200 );
			}
			
			if ( ! is_email( $email ) ) {
				wp_send_json_error( [ 'message' => __( 'Please enter a valid email address.', 'jalpi-login-and-notifications' ) ], 200 );
			}
			
			// Check for email duplicates
			$existing_email_user = get_user_by( 'email', $email );
			if ( $existing_email_user ) {
				if ( class_exists( 'JALPI_LN_Logger' ) ) {
					JALPI_LN_Logger::write( "JALPI_LN_OTP: OTP send blocked - email '{$email}' already exists (User ID: {$existing_email_user->ID})" );
				}
				wp_send_json_error( [ 'message' => __( 'An account with this email address already exists. Please use the login form instead.', 'jalpi-login-and-notifications' ) ], 200 );
			}
			
			// Log successful duplicate check for debugging
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Registration duplicate check passed for phone '{$normalized_full_phone}'" . ( ! empty( $email ) ? " and email '{$email}'" : "" ) );
			}
		}

		// Resend cooldown per phone (use normalized for consistency)
		if ( $this->is_rate_limited( $normalized_full_phone ) ) {
			wp_send_json_error( [ 'message' => __( 'Please wait before requesting another OTP.', 'jalpi-login-and-notifications' ) ], 429 );
		}

		// Lockout (per IP)
		if ( $this->is_locked_out() ) {
			wp_send_json_error( [ 'message' => __( 'Too many failed attempts. Try later.', 'jalpi-login-and-notifications' ) ], 429 );
		}

		$otp = $this->generate_otp_4();

		// Store OTP for 5 minutes (use normalized phone for key)
		$key = $this->otp_store_key( $normalized_full_phone, $mode );
		set_transient( $key, $otp, 5 * MINUTE_IN_SECONDS );

		// Start resend cooldown (use normalized phone)
		$this->mark_rate_limit( $normalized_full_phone );

		// Send via Jalpi (use phone_for_api for sending, normalized for storage)
		if ( class_exists( 'JALPI_LN_Logger' ) ) {
			JALPI_LN_Logger::write( "JALPI_LN_OTP: About to send OTP to phone: '{$phone_for_api}' (normalized: '{$normalized_full_phone}')" );
		}
		$sent = $this->send_via_jalpi( $phone_for_api, $otp, $mode );

		if ( ! $sent['success'] ) {
			wp_send_json_error(
				[
					'message' => __( 'Could not send OTP. Please try again.', 'jalpi-login-and-notifications' ),
					'detail'  => $sent['error'],
				],
				200
			);
		}

		wp_send_json_success( [ 'message' => __( 'OTP sent successfully.', 'jalpi-login-and-notifications' ) ], 200 );
	}

	/* ------------------------------------------------------------------------
	 * AJAX: Verify OTP
	 * --------------------------------------------------------------------- */

	public function ajax_verify_otp() {
		// Verify nonce first before accessing any POST data
		$this->ajax_common_checks();

		// Check if OTP is enabled
		if ( ! $this->settings->otp_enabled() ) {
			wp_send_json_error( [ 'message' => __( 'WhatsApp OTP is currently disabled.', 'jalpi-login-and-notifications' ) ], 403 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified in ajax_common_checks()
		$code        = isset( $_POST['country_code'] ) ? sanitize_text_field( wp_unslash( $_POST['country_code'] ) ) : '';
		$phone_local = isset( $_POST['phone'] ) ? $this->sanitize_phone_local( sanitize_text_field( wp_unslash( $_POST['phone'] ) ) ) : '';
		$otp         = isset( $_POST['otp'] ) ? sanitize_text_field( wp_unslash( $_POST['otp'] ) ) : '';
		$mode        = isset( $_POST['mode'] ) ? sanitize_text_field( wp_unslash( $_POST['mode'] ) ) : 'login';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( empty( $code ) || empty( $phone_local ) || empty( $otp ) ) {
			wp_send_json_error( [ 'message' => __( 'Country, phone and OTP are required.', 'jalpi-login-and-notifications' ) ], 400 );
		}

		// Validate phone number format
		if ( ! $this->validate_phone_format( $phone_local ) ) {
			wp_send_json_error( [ 'message' => __( 'Please enter a valid phone number. Only numbers, +, and - are allowed.', 'jalpi-login-and-notifications' ) ], 400 );
		}

		// Check if user entered full international number (with country code) in phone field
		$phone_for_matching = '';
		
		// Detect if user entered full international number (starts with + and has more than 10 digits)
		if ( strpos( $phone_local, '+' ) === 0 && strlen( $phone_local ) > 10 ) {
			// User entered full international number (e.g., +91xxxxxxxxxx)
			// Use the full number as entered, ignore selected country code
			$phone_for_matching = $phone_local; // Use full number for database matching
			
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Verification - User entered full international number: '{$phone_local}', ignoring selected country code: '{$code}'" );
			}
		} else {
			// User entered local number, use selected country code
			$full_phone = $code . $phone_local;
			$phone_for_matching = $full_phone; // Use combined for matching
			
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Verification - User entered local number: '{$phone_local}', using selected country code: '{$code}'" );
			}
		}
		
		// Normalize the phone number for consistent lookup
		$normalized_full_phone = $this->normalize_phone_number( $phone_for_matching );

		// Lockout check
		if ( $this->is_locked_out() ) {
			wp_send_json_error( [ 'message' => __( 'Too many failed attempts. Try later.', 'jalpi-login-and-notifications' ) ], 200 );
		}

		// Use normalized phone for OTP key to ensure consistency
		$key      = $this->otp_store_key( $normalized_full_phone, $mode );
		$expected = get_transient( $key );

		if ( ! $expected || $expected !== $otp ) {
			$this->record_failed_attempt();
			$remaining = $this->remaining_attempts();

			if ( $remaining > 0 ) {
				/* translators: %1$d: number of remaining OTP verification attempts */
				$msg = sprintf( __( 'Incorrect OTP. %1$d attempt(s) left.', 'jalpi-login-and-notifications' ), $remaining );
			} else {
				$msg = __( 'Too many failed attempts. Try later.', 'jalpi-login-and-notifications' );
			}

			wp_send_json_error( [ 'message' => $msg ], 200 );
		}

		// OTP valid — consume it and clear attempts
		delete_transient( $key );
		$this->clear_attempts();

		// Complete login / registration using normalized phone number
		if ( 'register' === $mode ) {
			$result = $this->register_or_login_user( $normalized_full_phone, true );
		} else {
			$result = $this->register_or_login_user( $normalized_full_phone, false );
		}

		if ( ! $result['success'] ) {
			wp_send_json_error( [ 'message' => $result['message'] ], 200 );
		}

		wp_send_json_success(
			[
				'message'  => __( 'Verification successful.', 'jalpi-login-and-notifications' ),
				'redirect' => $this->settings->get_redirect_url(),
				'user_id'  => $result['user_id'],
			],
			200
		);
	}

	/* ------------------------------------------------------------------------
	 * AJAX: Countries
	 * --------------------------------------------------------------------- */

	public function ajax_get_countries() {
		$this->ajax_common_checks();

		$list = $this->get_country_list_cached();
		if ( empty( $list ) ) {
			wp_send_json_error( [ 'message' => __( 'Unable to load countries.', 'jalpi-login-and-notifications' ) ], 200 );
		}
		wp_send_json_success( $list, 200 );
	}

	/**
	 * AJAX handler for migrating phone numbers to normalized format.
	 * Admin-only endpoint.
	 */
	public function ajax_cleanup_old_phone_meta() {
		// Check admin permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'jalpi-login-and-notifications' ) ], 403 );
		}
		
		// Verify nonce
		check_ajax_referer( 'jalpi_ln_otp_nonce', 'nonce' );
		
		$results = $this->cleanup_old_phone_meta();
		
		if ( $results['success'] ) {
			wp_send_json_success( [
				'message' => sprintf( 
					// translators: %d is the number of old phone meta entries that were deleted
					__( 'Cleanup completed successfully. %d old phone meta entries were deleted.', 'jalpi-login-and-notifications' ),
					$results['deleted']
				),
				'deleted' => $results['deleted'],
			], 200 );
		} else {
			wp_send_json_error( [
				'message' => __( 'Cleanup completed with errors.', 'jalpi-login-and-notifications' ),
				'errors' => $results['errors'],
				'deleted' => $results['deleted'],
			], 200 );
		}
	}


	/**
	 * AJAX handler for debugging phone numbers in database.
	 * Admin-only endpoint.
	 */
	public function ajax_debug_phone_numbers() {
		// Check admin permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'jalpi-login-and-notifications' ) ], 403 );
		}
		
		// Verify nonce
		check_ajax_referer( 'jalpi_ln_otp_nonce', 'nonce' );
		
		$results = $this->debug_phone_numbers();
		
		wp_send_json_success( [
			'message' => sprintf( 
				// translators: %d is the total number of users found with phone numbers in the database
				__( 'Found %d users with phone numbers in database.', 'jalpi-login-and-notifications' ),
				$results['total_count']
			),
			'data' => $results,
		], 200 );
	}

	/**
	 * AJAX handler for finding duplicate accounts.
	 * Admin-only endpoint.
	 */
	public function ajax_find_duplicate_accounts() {
		// Check admin permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'jalpi-login-and-notifications' ) ], 403 );
		}
		
		// Verify nonce
		check_ajax_referer( 'jalpi_ln_otp_nonce', 'nonce' );
		
		$results = $this->find_duplicate_accounts();
		
		wp_send_json_success( [
			'message' => sprintf( 
				// translators: %d is the total number of duplicate account groups found in the system
				__( 'Found %d duplicate groups in the system.', 'jalpi-login-and-notifications' ),
				$results['summary']['total_duplicates']
			),
			'data' => $results,
		], 200 );
	}

	/* ------------------------------------------------------------------------
	 * Helpers
	 * --------------------------------------------------------------------- */

	protected function ajax_common_checks() {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'jalpi_ln_otp_nonce' ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed.', 'jalpi-login-and-notifications' ) ], 403 );
		}
	}

	protected function sanitize_phone_local( $phone ) {
		$phone = preg_replace( '/\s+/', '', (string) $phone );
		$phone = preg_replace( '/[^0-9+]/', '', $phone ); // Allow + for international numbers
		return $phone;
	}

	/**
	 * Validate phone number format.
	 * Ensures phone contains only valid characters and proper format.
	 *
	 * @param string $phone
	 * @return bool
	 */
	protected function validate_phone_format( $phone ) {
		// Remove spaces for validation
		$clean_phone = preg_replace( '/\s+/', '', (string) $phone );
		
		// Check if phone is empty
		if ( empty( $clean_phone ) ) {
			return false;
		}
		
		// Check for invalid characters (only digits, +, and - allowed)
		if ( ! preg_match( '/^[\d\+\-]+$/', $clean_phone ) ) {
			return false;
		}
		
		// Check for consecutive + signs or multiple + signs
		if ( preg_match( '/\+\+|\+.*\+/', $clean_phone ) ) {
			return false;
		}
		
		// Check minimum length (at least 10 digits)
		$digits_only = preg_replace( '/[^\d]/', '', $clean_phone );
		if ( strlen( $digits_only ) < 10 ) {
			return false;
		}
		
		// Check maximum length (reasonable limit)
		if ( strlen( $digits_only ) > 15 ) {
			return false;
		}
		
		return true;
	}

	/**
	 * Normalize phone number to consistent format for storage and lookup.
	 * Handles various input formats and ensures consistency between registration and login.
	 * Enhanced to handle WooCommerce billing phone formats.
	 *
	 * @param string $phone Raw phone number (may include country code, spaces, dashes, etc.)
	 * @return string Normalized phone number (digits only)
	 */
	protected function normalize_phone_number( $phone ) {
		// Remove all non-digit characters
		$normalized = preg_replace( '/[^0-9]/', '', (string) $phone );
		
		// Ensure we have a valid phone number
		if ( empty( $normalized ) || strlen( $normalized ) < 10 ) {
			return $phone; // Return original if invalid
		}
		
		// Handle common international formats
		// If phone starts with country code but is missing +, ensure it's properly formatted
		// For example: 91xxxxxxxxxx (India) or 1xxxxxxxxxx (US/Canada)
		if ( strlen( $normalized ) >= 11 ) {
			// Common country codes without leading zeros
			$country_codes = [
				'91', // India
				'1',  // US/Canada
				'44', // UK
				'49', // Germany
				'33', // France
				'81', // Japan
				'86', // China
				'61', // Australia
			];
			
			foreach ( $country_codes as $code ) {
				if ( strpos( $normalized, $code ) === 0 && strlen( $normalized ) === ( strlen( $code ) + 10 ) ) {
					// This looks like a valid international number
					break;
				}
			}
		}
		
		return $normalized;
	}

	/**
	 * Clean up old jalpi_ln_phone meta data.
	 * This removes all jalpi_ln_phone meta entries since we now use WooCommerce phone fields.
	 *
	 * @return array Cleanup results
	 */
	public function cleanup_old_phone_meta() {
		global $wpdb;
		
		$results = [
			'success' => true,
			'deleted' => 0,
			'errors' => [],
		];
		
		// Delete all jalpi_ln_phone meta entries
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		$deleted = $wpdb->delete(
			$wpdb->usermeta,
			[ 'meta_key' => 'jalpi_ln_phone' ],
			[ '%s' ]
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		
		if ( false !== $deleted ) {
			$results['deleted'] = $deleted;
		} else {
			$results['errors'][] = 'Failed to delete jalpi_ln_phone meta entries';
			$results['success'] = false;
		}
		
		return $results;
	}

	/**
	 * Debug function to check phone numbers in database.
	 * Helps troubleshoot login issues by showing what's actually stored in WooCommerce fields.
	 *
	 * @return array Debug information
	 */
	public function debug_phone_numbers() {
		global $wpdb;
		
		$results = [
			'users_with_billing_phones' => [],
			'users_with_shipping_phones' => [],
			'total_billing_count' => 0,
			'total_shipping_count' => 0,
		];
		
		// Get all users with billing_phone meta
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$users_with_billing_phones = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s ORDER BY user_id",
				'billing_phone'
			)
		);
		
		// Get all users with shipping_phone meta
		$users_with_shipping_phones = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s ORDER BY user_id",
				'shipping_phone'
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		
		foreach ( $users_with_billing_phones as $user_phone ) {
			$user_info = get_userdata( $user_phone->user_id );
			$results['users_with_billing_phones'][] = [
				'user_id' => $user_phone->user_id,
				'username' => $user_info ? $user_info->user_login : 'Unknown',
				'stored_phone' => $user_phone->meta_value,
				'normalized_phone' => $this->normalize_phone_number( $user_phone->meta_value ),
			];
		}
		
		foreach ( $users_with_shipping_phones as $user_phone ) {
			$user_info = get_userdata( $user_phone->user_id );
			$results['users_with_shipping_phones'][] = [
				'user_id' => $user_phone->user_id,
				'username' => $user_info ? $user_info->user_login : 'Unknown',
				'stored_phone' => $user_phone->meta_value,
				'normalized_phone' => $this->normalize_phone_number( $user_phone->meta_value ),
			];
		}
		
		$results['total_billing_count'] = count( $results['users_with_billing_phones'] );
		$results['total_shipping_count'] = count( $results['users_with_shipping_phones'] );
		
		return $results;
	}

	/**
	 * Test function to simulate phone number lookup for debugging.
	 * This helps verify that the normalization and search logic works correctly.
	 *
	 * @param string $test_phone Phone number to test
	 * @return array Test results
	 */
	public function test_phone_lookup( $test_phone ) {
		$results = [
			'input_phone' => $test_phone,
			'normalized_phone' => $this->normalize_phone_number( $test_phone ),
			'found_user_id' => null,
			'lookup_method' => null,
			'debug_info' => [],
		];
		
		// Test the lookup
		$user_id = $this->find_user_by_phone( $test_phone );
		$results['found_user_id'] = $user_id;
		
		if ( $user_id ) {
			$results['lookup_method'] = 'Found via find_user_by_phone';
			
			// Get additional info about the found user
			$user = get_userdata( $user_id );
			if ( $user ) {
				$billing_phone = get_user_meta( $user_id, 'billing_phone', true );
				$shipping_phone = get_user_meta( $user_id, 'shipping_phone', true );
				
				$results['debug_info'] = [
					'user_login' => $user->user_login,
					'billing_phone' => $billing_phone,
					'shipping_phone' => $shipping_phone,
					'match_type' => $this->get_phone_match_type( $test_phone, $billing_phone, $shipping_phone ),
				];
			}
		} else {
			$results['lookup_method'] = 'No user found';
		}
		
		return $results;
	}

	/**
	 * Find and report duplicate accounts in the system.
	 * This helps identify accounts that were created before duplicate prevention was implemented.
	 *
	 * @return array Duplicate analysis results
	 */
	public function find_duplicate_accounts() {
		global $wpdb;
		
		$results = [
			'phone_duplicates' => [],
			'email_duplicates' => [],
			'username_duplicates' => [],
			'summary' => [
				'phone_duplicate_count' => 0,
				'email_duplicate_count' => 0,
				'username_duplicate_count' => 0,
				'total_duplicates' => 0,
			],
		];
		
		// Find phone number duplicates
		// Check cache first
		$cache_key = 'jalpi_ln_phone_duplicates';
		$phone_duplicates = wp_cache_get( $cache_key, 'jalpi_ln' );
		
		if ( false === $phone_duplicates ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$phone_duplicates = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT meta_value as phone, COUNT(*) as count, GROUP_CONCAT(user_id) as user_ids 
					 FROM {$wpdb->usermeta} 
					 WHERE meta_key = %s 
					 GROUP BY meta_value 
					 HAVING COUNT(*) > 1",
					'jalpi_ln_phone'
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			
			// Cache for 1 hour
			wp_cache_set( $cache_key, $phone_duplicates, 'jalpi_ln', HOUR_IN_SECONDS );
		}
		
		foreach ( $phone_duplicates as $duplicate ) {
			$user_ids = explode( ',', $duplicate->user_ids );
			$results['phone_duplicates'][] = [
				'phone' => $duplicate->phone,
				'count' => $duplicate->count,
				'user_ids' => array_map( 'intval', $user_ids ),
			];
		}
		
		// Find email duplicates
		// Check cache first
		$cache_key = 'jalpi_ln_email_duplicates';
		$email_duplicates = wp_cache_get( $cache_key, 'jalpi_ln' );
		
		if ( false === $email_duplicates ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$email_duplicates = $wpdb->get_results(
				"SELECT user_email as email, COUNT(*) as count, GROUP_CONCAT(ID) as user_ids 
				 FROM {$wpdb->users} 
				 GROUP BY user_email 
				 HAVING COUNT(*) > 1"
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			
			// Cache for 1 hour
			wp_cache_set( $cache_key, $email_duplicates, 'jalpi_ln', HOUR_IN_SECONDS );
		}
		
		foreach ( $email_duplicates as $duplicate ) {
			$user_ids = explode( ',', $duplicate->user_ids );
			$results['email_duplicates'][] = [
				'email' => $duplicate->email,
				'count' => $duplicate->count,
				'user_ids' => array_map( 'intval', $user_ids ),
			];
		}
		
		// Find username duplicates (shouldn't happen, but let's check)
		// Check cache first
		$cache_key = 'jalpi_ln_username_duplicates';
		$username_duplicates = wp_cache_get( $cache_key, 'jalpi_ln' );
		
		if ( false === $username_duplicates ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$username_duplicates = $wpdb->get_results(
				"SELECT user_login as username, COUNT(*) as count, GROUP_CONCAT(ID) as user_ids 
				 FROM {$wpdb->users} 
				 GROUP BY user_login 
				 HAVING COUNT(*) > 1"
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			
			// Cache for 1 hour
			wp_cache_set( $cache_key, $username_duplicates, 'jalpi_ln', HOUR_IN_SECONDS );
		}
		
		foreach ( $username_duplicates as $duplicate ) {
			$user_ids = explode( ',', $duplicate->user_ids );
			$results['username_duplicates'][] = [
				'username' => $duplicate->username,
				'count' => $duplicate->count,
				'user_ids' => array_map( 'intval', $user_ids ),
			];
		}
		
		// Update summary
		$results['summary']['phone_duplicate_count'] = count( $results['phone_duplicates'] );
		$results['summary']['email_duplicate_count'] = count( $results['email_duplicates'] );
		$results['summary']['username_duplicate_count'] = count( $results['username_duplicates'] );
		$results['summary']['total_duplicates'] = 
			$results['summary']['phone_duplicate_count'] + 
			$results['summary']['email_duplicate_count'] + 
			$results['summary']['username_duplicate_count'];
		
		return $results;
	}

	protected function generate_otp_4() {
		return (string) wp_rand( 1000, 9999 );
	}

	protected function otp_store_key( $full_phone, $mode ) {
		return 'jalpi_ln_otp_' . md5( $full_phone . '|' . $mode . '|' . get_site_url() );
	}

	/* ----- Resend cooldown (per phone) ----- */

	protected function rate_limit_key( $full_phone ) {
		return 'jalpi_ln_otp_rl_' . md5( $full_phone . '|' . get_site_url() );
	}

	protected function is_rate_limited( $full_phone ) {
		return (bool) get_transient( $this->rate_limit_key( $full_phone ) );
	}

	protected function mark_rate_limit( $full_phone ) {
		set_transient( $this->rate_limit_key( $full_phone ), 1, (int) $this->settings->get_resend_cooldown() );
	}

	/* ----- Attempts & Lockout (per IP as requested) ----- */

	protected function client_ip() {
		$ip_raw = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip     = $ip_raw;
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$ip = '0.0.0.0';
		}
		return $ip;
	}

	protected function attempts_key() {
		return 'jalpi_ln_otp_attempts_' . md5( $this->client_ip() . '|' . get_site_url() );
	}

	protected function lock_key() {
		return 'jalpi_ln_otp_lock_' . md5( $this->client_ip() . '|' . get_site_url() );
	}

	protected function record_failed_attempt() {
		$max      = (int) $this->settings->get_max_attempts();
		$key      = $this->attempts_key();
		$attempts = (int) get_transient( $key );
		$attempts++;

		if ( $attempts >= $max ) {
			$this->lock_out();
			delete_transient( $key );
		} else {
			// Keep attempts for 30 minutes sliding window
			set_transient( $key, $attempts, 30 * MINUTE_IN_SECONDS );
		}
	}

	protected function remaining_attempts() {
		$max      = (int) $this->settings->get_max_attempts();
		$key      = $this->attempts_key();
		$attempts = (int) get_transient( $key );
		$left     = $max - $attempts;
		return $left > 0 ? $left : 0;
	}

	protected function clear_attempts() {
		delete_transient( $this->attempts_key() );
	}

	protected function lock_out() {
		$mins = (int) $this->settings->get_lockout_minutes();
		set_transient( $this->lock_key(), 1, $mins * MINUTE_IN_SECONDS );
	}

	protected function is_locked_out() {
		return (bool) get_transient( $this->lock_key() );
	}
	/**
	 * Send OTP via Jalpi API and log safely (masked) if enabled.
	 *
	 * @param string $full_phone
	 * @param string $otp
	 * @param string $mode
	 * @return array
	 */
	protected function send_via_jalpi( $full_phone, $otp, $mode ) {
		// Try to use flows first for OTP login/register
		$flows = $this->get_otp_flows();
		
		if ( ! empty( $flows ) ) {
			// Use the first enabled flow for OTP
			$flow = $flows[0];
			return $this->send_via_flow( $full_phone, $otp, $mode, $flow );
		}

		// Fallback to direct API call with settings
		$template_name = $this->settings->get_otp_template_name();
		$language_code = $this->settings->get_otp_language_code();

		$payload = [
			'to'              => $full_phone,
			'languageCode'    => $language_code,
			'TemplateName'    => $template_name,
			'headertype'      => 'none',
			'link'            => '',
			'filename'        => '',
			'headertext'      => '',
			'BodyParameter'   => [
				[
					'type' => 'TEXT',
					'text' => $otp,
				],
			],
			'ButtonParameter' => [
				[
					'type' => 'URL',
					'text' => $otp,
				],
			],
		];

		$response = $this->api->send_template_message( $payload );

		// Log (masked) if enabled
		if ( class_exists( 'JALPI_LN_Logger' ) ) {
			JALPI_LN_Logger::log_send_attempt( $this->settings->logs_enabled(), $full_phone, $payload, $response );
		}

		if ( ! $response['success'] ) {
			return [
				'success' => false,
				'error'   => ! empty( $response['error'] ) ? $response['error'] : __( 'Unknown error from Jalpi.', 'jalpi-login-and-notifications' ),
			];
		}
		if ( ! JALPI_LN_Api::is_jalpi_success( $response ) ) {
			// Check if the error is due to template not found
			$error_code = isset( $response['data']['ErrorCode'] ) ? (string) $response['data']['ErrorCode'] : '';
			$error_message = isset( $response['data']['ErrorMessage'] ) ? (string) $response['data']['ErrorMessage'] : '';
			
			// If template not found, provide helpful error
			if ( strpos( strtolower( $error_message ), 'template' ) !== false || strpos( strtolower( $error_message ), 'not found' ) !== false || $error_code === 'TEMPLATE_NOT_FOUND' ) {
				return [
					'success' => false,
					'error'   => sprintf(
						/* translators: 1: Template name, 2: Language code */
						__( 'Template "%1$s" with language "%2$s" not found. Please check your template name in OTP settings or create a custom flow.', 'jalpi-login-and-notifications' ),
						$template_name,
						$language_code
					),
				];
			}
			
			return [
				'success' => false,
				'error'   => sprintf(
					/* translators: %s: Error message from API */
					__( 'Jalpi API error: %s', 'jalpi-login-and-notifications' ),
					$error_message ?: __( 'Unknown error', 'jalpi-login-and-notifications' )
				),
			];
		}
		return [ 'success' => true, 'error' => null ];
	}

	/**
	 * Get flows configured for OTP login/register.
	 *
	 * @return array
	 */
	protected function get_otp_flows() {
		if ( ! class_exists( 'JALPI_LN_Flows' ) ) {
			return [];
		}

		$flows_manager = new JALPI_LN_Flows( $this->api );
		return $flows_manager->get_flows_for_event( 'jalpi_ln_otp_login_register' );
	}

	/**
	 * Send OTP via flow configuration.
	 *
	 * @param string $full_phone
	 * @param string $otp
	 * @param string $mode
	 * @param array  $flow
	 * @return array
	 */
	protected function send_via_flow( $full_phone, $otp, $mode, $flow ) {
		// Prepare data for template mapping
		$data = [
			'otp_code'      => $otp,
			'customer_name' => '', // Will be filled if available
			'store_name'    => get_bloginfo( 'name' ),
			'billing_email' => '', // Will be filled if available
		];

		// Try to get customer name if user exists
		$user = $this->find_user_by_phone( $this->normalize_phone_number( $full_phone ) );
		if ( $user ) {
			$user_obj = get_user_by( 'id', $user );
			if ( $user_obj ) {
				$data['customer_name'] = $user_obj->display_name ?: $user_obj->user_login;
				$data['billing_email'] = $user_obj->user_email;
			}
		}

		// Build payload using flow configuration
		$payload = [
			'to'              => $full_phone,
			'languageCode'    => $flow['language_code'],
			'TemplateName'    => $flow['template_name'],
			'headertype'      => $flow['header_type'] ?? 'none',
			'link'            => $flow['link'] ?? '',
			'filename'        => '',
			'headertext'      => '',
			'BodyParameter'   => [],
			'ButtonParameter' => [
				[
					'type' => 'URL',
					'text' => $otp,
				],
			],
		];

		// Map parameters according to flow configuration
		if ( ! empty( $flow['param_mapping'] ) && is_array( $flow['param_mapping'] ) ) {
			foreach ( $flow['param_mapping'] as $param ) {
				$value = isset( $data[ $param ] ) ? $data[ $param ] : '';
				$payload['BodyParameter'][] = [
					'type' => 'TEXT',
					'text' => $value,
				];
			}
		} else {
			// Fallback to just OTP code
			$payload['BodyParameter'][] = [
				'type' => 'TEXT',
				'text' => $otp,
			];
		}

		$response = $this->api->send_template_message( $payload );

		// Log (masked) if enabled
		if ( class_exists( 'JALPI_LN_Logger' ) ) {
			JALPI_LN_Logger::log_send_attempt( $this->settings->logs_enabled(), $full_phone, $payload, $response );
		}

		if ( ! $response['success'] ) {
			return [
				'success' => false,
				'error'   => ! empty( $response['error'] ) ? $response['error'] : __( 'Unknown error from Jalpi.', 'jalpi-login-and-notifications' ),
			];
		}
		if ( ! JALPI_LN_Api::is_jalpi_success( $response ) ) {
			return [
				'success' => false,
				'error'   => __( 'Jalpi did not return success.', 'jalpi-login-and-notifications' ),
			];
		}
		return [ 'success' => true, 'error' => null ];
	}

	/**
	 * Securely fetch & cache country list from Jalpi (server-side only).
	 * Now uses the new JALPI_LN_Cache_Manager for improved caching with 30-day auto-refresh.
	 *
	 * @return array
	 */
	protected function get_country_list_cached() {
		// Use the new cache manager if available
		if ( class_exists( 'JALPI_LN_Cache_Manager' ) ) {
			$cache_manager = new JALPI_LN_Cache_Manager();
			return $cache_manager->get_country_list();
		}

		// Fallback to old transient method
		$cache = get_transient( 'jalpi_ln_country_list' );
		if ( $cache ) {
			return $cache;
		}

		$url      = 'https://app.jalpi.com/api/GetCountryListWithCode?CommunicationKey=PFk8ttvR6p9cxd9GS11MQw!!';
		$response = wp_remote_get( $url, [ 'timeout' => 20 ] );

		if ( is_wp_error( $response ) ) {
			return [];
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$data = ( is_array( $body ) && isset( $body['Data'] ) && is_array( $body['Data'] ) ) ? $body['Data'] : [];

		if ( ! empty( $data ) ) {
			set_transient( 'jalpi_ln_country_list', $data, DAY_IN_SECONDS );
		}

		return $data;
	}

	/**
	 * Find user by WooCommerce billing or shipping phone numbers.
	 * Uses dual lookup approach: Method 1 (with country code) and Method 2 (without country code).
	 * Also checks username/login equals phone for backward compatibility.
	 *
	 * @param string $phone
	 * @return int|null
	 */
	protected function find_user_by_phone( $phone ) {
		// Normalize the input phone number for consistent searching
		$normalized_phone = $this->normalize_phone_number( $phone );
		
		// Debug logging to help troubleshoot login issues
		if ( class_exists( 'JALPI_LN_Logger' ) ) {
			JALPI_LN_Logger::write( "JALPI_LN_OTP: find_user_by_phone called with phone: '{$phone}', normalized: '{$normalized_phone}'" );
		}
		
		// Small object cache to avoid repeat meta queries.
		$cache_key = 'jalpi_ln_user_by_phone_' . md5( $normalized_phone . '|' . get_site_url() );
		$cached    = wp_cache_get( $cache_key, 'jalpi_ln' );
		if ( false !== $cached ) {
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Found cached result for phone lookup: " . ( $cached ? "User ID {$cached}" : "No user found" ) );
			}
			return $cached ? (int) $cached : null;
		}

		// Fast path: username/login equals phone (try both original and normalized).
		$user = get_user_by( 'login', $phone );
		if ( ! $user && $normalized_phone !== $phone ) {
			$user = get_user_by( 'login', $normalized_phone );
		}
		if ( $user ) {
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Found user by username match: User ID {$user->ID}" );
			}
			wp_cache_set( $cache_key, (int) $user->ID, 'jalpi_ln', HOUR_IN_SECONDS );
			return (int) $user->ID;
		}

		// Method 1: Try with country code (exact match)
		$user_id = $this->find_user_by_exact_phone_match( $normalized_phone );
		if ( $user_id ) {
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Found user by Method 1 (with country code): User ID {$user_id}" );
			}
			wp_cache_set( $cache_key, $user_id, 'jalpi_ln', HOUR_IN_SECONDS );
			return $user_id;
		}

		// Method 2: Try without country code (local number only)
		$user_id = $this->find_user_by_local_phone_match( $normalized_phone );
		if ( $user_id ) {
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Found user by Method 2 (without country code): User ID {$user_id}" );
			}
			wp_cache_set( $cache_key, $user_id, 'jalpi_ln', HOUR_IN_SECONDS );
			return $user_id;
		}

		// Fallback: Flexible matching by last digits (for edge cases)
		$user_id = $this->find_user_by_flexible_phone_match( $normalized_phone );
		if ( $user_id ) {
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Found user by flexible phone match (fallback): User ID {$user_id}" );
			}
			wp_cache_set( $cache_key, $user_id, 'jalpi_ln', HOUR_IN_SECONDS );
			return $user_id;
		}

		if ( class_exists( 'JALPI_LN_Logger' ) ) {
			JALPI_LN_Logger::write( "JALPI_LN_OTP: No user found for phone: '{$phone}' (normalized: '{$normalized_phone}')" );
		}

		wp_cache_set( $cache_key, 0, 'jalpi_ln', HOUR_IN_SECONDS );
		return null;
	}

	/**
	 * Extract country code from phone number.
	 * Improved to handle edge cases and avoid false positives.
	 *
	 * @param string $phone
	 * @return string|null
	 */
	protected function extract_country_code( $phone ) {
		$normalized = $this->normalize_phone_number( $phone );
		
		// If phone is exactly 10 digits, it's likely a local number without country code
		if ( strlen( $normalized ) === 10 ) {
			return null;
		}
		
		// Common country codes to check (ordered by specificity to avoid false matches)
		$country_codes = [
			// 3-digit codes first (most specific)
			'420', // Czech Republic
			'421', // Slovakia
			'358', // Finland
			'351', // Portugal
			'359', // Bulgaria
			'385', // Croatia
			'386', // Slovenia
			'387', // Bosnia
			'389', // Macedonia
			'382', // Montenegro
			'381', // Serbia
			'355', // Albania
			'383', // Kosovo
			'374', // Armenia
			'995', // Georgia
			'994', // Azerbaijan
			'380', // Ukraine
			'375', // Belarus
			'370', // Lithuania
			'371', // Latvia
			'372', // Estonia
			'972', // Israel
			'971', // UAE
			'966', // Saudi Arabia
			'965', // Kuwait
			'973', // Bahrain
			'974', // Qatar
			'968', // Oman
			'964', // Iraq
			'963', // Syria
			'961', // Lebanon
			'962', // Jordan
			'970', // Palestine
			'212', // Morocco
			'213', // Algeria
			'216', // Tunisia
			'218', // Libya
			'220', // Gambia
			'221', // Senegal
			'222', // Mauritania
			'223', // Mali
			'224', // Guinea
			'225', // Ivory Coast
			'226', // Burkina Faso
			'227', // Niger
			'228', // Togo
			'229', // Benin
			'230', // Mauritius
			'231', // Liberia
			'232', // Sierra Leone
			'233', // Ghana
			'234', // Nigeria
			'235', // Chad
			'236', // Central African Republic
			'237', // Cameroon
			'238', // Cape Verde
			'239', // São Tomé and Príncipe
			'240', // Equatorial Guinea
			'241', // Gabon
			'242', // Republic of the Congo
			'243', // Democratic Republic of the Congo
			'244', // Angola
			'245', // Guinea-Bissau
			'246', // British Indian Ocean Territory
			'247', // Ascension Island
			'248', // Seychelles
			'249', // Sudan
			'250', // Rwanda
			'251', // Ethiopia
			'252', // Somalia
			'253', // Djibouti
			'254', // Kenya
			'255', // Tanzania
			'256', // Uganda
			'257', // Burundi
			'258', // Mozambique
			'260', // Zambia
			'261', // Madagascar
			'262', // Réunion
			'263', // Zimbabwe
			'264', // Namibia
			'265', // Malawi
			'266', // Lesotho
			'267', // Botswana
			'268', // Swaziland
			'269', // Comoros
			'290', // Saint Helena
			'291', // Eritrea
			'297', // Aruba
			'298', // Faroe Islands
			'299', // Greenland
			'350', // Gibraltar
			'352', // Luxembourg
			'353', // Ireland
			'354', // Iceland
			'356', // Malta
			'357', // Cyprus
			'376', // Andorra
			'377', // Monaco
			'378', // San Marino
			'379', // Vatican City
			'423', // Liechtenstein
			
			// 2-digit codes
			'91', // India
			'44', // UK
			'49', // Germany
			'33', // France
			'81', // Japan
			'86', // China
			'61', // Australia
			'39', // Italy
			'34', // Spain
			'31', // Netherlands
			'46', // Sweden
			'47', // Norway
			'45', // Denmark
			'41', // Switzerland
			'43', // Austria
			'32', // Belgium
			'30', // Greece
			'48', // Poland
			'36', // Hungary
			'40', // Romania
			'90',  // Turkey
			'20',  // Egypt
			
			// 1-digit codes (least specific, check last)
			'1',  // US/Canada
			'7',  // Russia/Kazakhstan (but only if it's clearly a Russian number)
		];
		
		foreach ( $country_codes as $country_code ) {
			if ( strpos( $normalized, $country_code ) === 0 ) {
				$remaining_digits = substr( $normalized, strlen( $country_code ) );
				
				// Special handling for single-digit codes to avoid false positives
				if ( strlen( $country_code ) === 1 ) {
					// For '7' (Russia), be more strict - only match if it looks like a Russian number
					if ( $country_code === '7' ) {
						// Russian mobile numbers typically start with 9, 8, or 7
						// If it starts with 79, it could be Indian number, so skip
						if ( strlen( $remaining_digits ) >= 10 && 
						     ( strpos( $remaining_digits, '9' ) === 0 || 
						       strpos( $remaining_digits, '8' ) === 0 || 
						       strpos( $remaining_digits, '7' ) === 0 ) &&
						     ! strpos( $remaining_digits, '79' ) === 0 ) {
							return $country_code;
						}
						continue; // Skip this match, might be false positive
					}
					
					// For '1' (US/Canada), be more strict
					if ( $country_code === '1' ) {
						// US/Canada numbers are typically 10 digits after country code
						if ( strlen( $remaining_digits ) === 10 ) {
							return $country_code;
						}
						continue;
					}
				}
				
				// For multi-digit codes, check if remaining digits make sense
				if ( strlen( $remaining_digits ) >= 7 && strlen( $remaining_digits ) <= 12 ) {
					return $country_code;
				}
			}
		}
		
		return null;
	}

	/**
	 * Determine if country code validation should be performed.
	 * Skips validation for ambiguous cases to avoid false positives.
	 *
	 * @param string $phone
	 * @param string $detected_country_code
	 * @return bool
	 */
	protected function should_validate_country_code( $phone, $detected_country_code ) {
		$normalized = $this->normalize_phone_number( $phone );
		
		// Skip validation for 10-digit numbers (likely local numbers)
		if ( strlen( $normalized ) === 10 ) {
			return false;
		}
		
		// Skip validation for single-digit country codes that might be false positives
		if ( strlen( $detected_country_code ) === 1 ) {
			// For '7' (Russia), skip if number starts with 79 (could be Indian)
			if ( $detected_country_code === '7' && strpos( $normalized, '79' ) === 1 ) {
				return false;
			}
			
			// For '1' (US/Canada), be more strict about validation
			if ( $detected_country_code === '1' ) {
				$remaining = substr( $normalized, 1 );
				// Skip if it doesn't look like a typical US/Canada number
				if ( strlen( $remaining ) !== 10 ) {
					return false;
				}
			}
		}
		
		// Skip validation for numbers that are too short to be confident about country
		if ( strlen( $normalized ) < 11 ) {
			return false;
		}
		
		// Skip validation for numbers that might be ambiguous
		$ambiguous_patterns = [
			'79', // Could be Indian number starting with 79
			'80', // Could be various countries
			'81', // Could be Japan or other
		];
		
		foreach ( $ambiguous_patterns as $pattern ) {
			if ( strpos( $normalized, $pattern ) === 1 ) {
				return false;
			}
		}
		
		// Validate for clear, unambiguous country codes
		return true;
	}

	/**
	 * Get country name by country code.
	 *
	 * @param string $country_code
	 * @return string
	 */
	protected function get_country_name_by_code( $country_code ) {
		$country_names = [
			'91' => 'India',
			'1' => 'United States/Canada',
			'44' => 'United Kingdom',
			'49' => 'Germany',
			'33' => 'France',
			'81' => 'Japan',
			'86' => 'China',
			'61' => 'Australia',
			'39' => 'Italy',
			'34' => 'Spain',
			'31' => 'Netherlands',
			'46' => 'Sweden',
			'47' => 'Norway',
			'45' => 'Denmark',
			'358' => 'Finland',
			'41' => 'Switzerland',
			'43' => 'Austria',
			'32' => 'Belgium',
			'351' => 'Portugal',
			'30' => 'Greece',
			'48' => 'Poland',
			'420' => 'Czech Republic',
			'421' => 'Slovakia',
			'36' => 'Hungary',
			'40' => 'Romania',
			'359' => 'Bulgaria',
			'385' => 'Croatia',
			'386' => 'Slovenia',
			'387' => 'Bosnia and Herzegovina',
			'389' => 'North Macedonia',
			'382' => 'Montenegro',
			'381' => 'Serbia',
			'355' => 'Albania',
			'383' => 'Kosovo',
			'374' => 'Armenia',
			'995' => 'Georgia',
			'994' => 'Azerbaijan',
			'7' => 'Russia/Kazakhstan',
			'380' => 'Ukraine',
			'375' => 'Belarus',
			'370' => 'Lithuania',
			'371' => 'Latvia',
			'372' => 'Estonia',
			'90' => 'Turkey',
			'972' => 'Israel',
			'971' => 'United Arab Emirates',
			'966' => 'Saudi Arabia',
			'965' => 'Kuwait',
			'973' => 'Bahrain',
			'974' => 'Qatar',
			'968' => 'Oman',
			'964' => 'Iraq',
			'963' => 'Syria',
			'961' => 'Lebanon',
			'962' => 'Jordan',
			'970' => 'Palestine',
			'20' => 'Egypt',
			'212' => 'Morocco',
			'213' => 'Algeria',
			'216' => 'Tunisia',
			'218' => 'Libya',
			'220' => 'Gambia',
			'221' => 'Senegal',
			'222' => 'Mauritania',
			'223' => 'Mali',
			'224' => 'Guinea',
			'225' => 'Ivory Coast',
			'226' => 'Burkina Faso',
			'227' => 'Niger',
			'228' => 'Togo',
			'229' => 'Benin',
			'230' => 'Mauritius',
			'231' => 'Liberia',
			'232' => 'Sierra Leone',
			'233' => 'Ghana',
			'234' => 'Nigeria',
			'235' => 'Chad',
			'236' => 'Central African Republic',
			'237' => 'Cameroon',
			'238' => 'Cape Verde',
			'239' => 'São Tomé and Príncipe',
			'240' => 'Equatorial Guinea',
			'241' => 'Gabon',
			'242' => 'Republic of the Congo',
			'243' => 'Democratic Republic of the Congo',
			'244' => 'Angola',
			'245' => 'Guinea-Bissau',
			'246' => 'British Indian Ocean Territory',
			'247' => 'Ascension Island',
			'248' => 'Seychelles',
			'249' => 'Sudan',
			'250' => 'Rwanda',
			'251' => 'Ethiopia',
			'252' => 'Somalia',
			'253' => 'Djibouti',
			'254' => 'Kenya',
			'255' => 'Tanzania',
			'256' => 'Uganda',
			'257' => 'Burundi',
			'258' => 'Mozambique',
			'260' => 'Zambia',
			'261' => 'Madagascar',
			'262' => 'Réunion',
			'263' => 'Zimbabwe',
			'264' => 'Namibia',
			'265' => 'Malawi',
			'266' => 'Lesotho',
			'267' => 'Botswana',
			'268' => 'Swaziland',
			'269' => 'Comoros',
			'290' => 'Saint Helena',
			'291' => 'Eritrea',
			'297' => 'Aruba',
			'298' => 'Faroe Islands',
			'299' => 'Greenland',
			'350' => 'Gibraltar',
			'352' => 'Luxembourg',
			'353' => 'Ireland',
			'354' => 'Iceland',
			'356' => 'Malta',
			'357' => 'Cyprus',
			'376' => 'Andorra',
			'377' => 'Monaco',
			'378' => 'San Marino',
			'379' => 'Vatican City',
			'423' => 'Liechtenstein',
		];
		
		return isset( $country_names[ $country_code ] ) ? $country_names[ $country_code ] : "Country +{$country_code}";
	}

	/**
	 * Get the actual phone number from user's database record.
	 * Checks both billing and shipping phone fields and returns the first non-empty one.
	 *
	 * @param int $user_id
	 * @return string|null
	 */
	protected function get_user_actual_phone( $user_id ) {
		// Try billing phone first
		$billing_phone = get_user_meta( $user_id, 'billing_phone', true );
		if ( ! empty( $billing_phone ) ) {
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Found billing phone for user {$user_id}: '{$billing_phone}'" );
			}
			return $billing_phone;
		}
		
		// Try shipping phone if billing phone is empty
		$shipping_phone = get_user_meta( $user_id, 'shipping_phone', true );
		if ( ! empty( $shipping_phone ) ) {
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Found shipping phone for user {$user_id}: '{$shipping_phone}'" );
			}
			return $shipping_phone;
		}
		
		if ( class_exists( 'JALPI_LN_Logger' ) ) {
			JALPI_LN_Logger::write( "JALPI_LN_OTP: No phone number found in database for user {$user_id}" );
		}
		return null;
	}

	/**
	 * Find user by exact phone number match in WooCommerce fields.
	 *
	 * @param string $normalized_phone
	 * @return int|null
	 */
	protected function find_user_by_exact_phone_match( $normalized_phone ) {
		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		$args = [
			'meta_query'  => [
				'relation' => 'OR',
				[
					'key'     => 'billing_phone',
					'value'   => $normalized_phone,
					'compare' => '=',
					'type'    => 'CHAR',
				],
				[
					'key'     => 'shipping_phone',
					'value'   => $normalized_phone,
					'compare' => '=',
					'type'    => 'CHAR',
				],
			],
			'number'       => 1,
			'count_total'  => false,
			'fields'       => 'ID',
		];
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_query

		$users = get_users( $args );
		return ! empty( $users ) && isset( $users[0] ) ? (int) $users[0] : null;
	}

	/**
	 * Find user by local phone number match (without country code).
	 * This handles cases where user selects wrong country but enters full international number.
	 * Searches for the local number part in both billing and shipping phone fields.
	 *
	 * @param string $normalized_phone
	 * @return int|null
	 */
	protected function find_user_by_local_phone_match( $normalized_phone ) {
		global $wpdb;
		
		// Extract last 10 digits for local number matching
		$local_number = substr( $normalized_phone, -10 );
		
		if ( strlen( $local_number ) < 10 ) {
			return null; // Need at least 10 digits for local matching
		}
		
		// Search for phone numbers ending with the same last 10 digits
		// This handles cases like: user enters 91xxxxxxxxxx, database has 44xxxxxxxxxx
		// Both have the same local number part: xxxxxxxxxx
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$user_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT DISTINCT u.ID 
				FROM {$wpdb->users} u
				INNER JOIN {$wpdb->usermeta} b ON u.ID = b.user_id AND b.meta_key = %s
				WHERE b.meta_value LIKE %s
				UNION
				SELECT DISTINCT u.ID 
				FROM {$wpdb->users} u
				INNER JOIN {$wpdb->usermeta} s ON u.ID = s.user_id AND s.meta_key = %s
				WHERE s.meta_value LIKE %s
				LIMIT 1",
				'billing_phone',
				'%' . $local_number,
				'shipping_phone',
				'%' . $local_number
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		
		if ( $user_id ) {
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Found user by local number match: User ID {$user_id} (local: {$local_number})" );
			}
			return (int) $user_id;
		}
		
		// Also try exact match if the input is exactly 10 digits
		if ( strlen( $normalized_phone ) === 10 ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$user_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT DISTINCT u.ID 
					FROM {$wpdb->users} u
					INNER JOIN {$wpdb->usermeta} b ON u.ID = b.user_id AND b.meta_key = %s
					WHERE b.meta_value = %s
					UNION
					SELECT DISTINCT u.ID 
					FROM {$wpdb->users} u
					INNER JOIN {$wpdb->usermeta} s ON u.ID = s.user_id AND s.meta_key = %s
					WHERE s.meta_value = %s
					LIMIT 1",
					'billing_phone',
					$normalized_phone,
					'shipping_phone',
					$normalized_phone
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			
			if ( $user_id ) {
				if ( class_exists( 'JALPI_LN_Logger' ) ) {
					JALPI_LN_Logger::write( "JALPI_LN_OTP: Found user by exact local number match: User ID {$user_id}" );
				}
				return (int) $user_id;
			}
		}
		
		return null;
	}

	/**
	 * Find user by flexible phone matching using last digits.
	 * This handles cases where country codes might be formatted differently
	 * and also handles local numbers without country code.
	 *
	 * @param string $normalized_phone
	 * @return int|null
	 */
	protected function find_user_by_flexible_phone_match( $normalized_phone ) {
		global $wpdb;
		
		// Extract last 10 digits for flexible matching
		$last_digits = substr( $normalized_phone, -10 );
		
		if ( strlen( $last_digits ) < 10 ) {
			return null; // Need at least 10 digits for flexible matching
		}
		
		// First try: Search for phone numbers ending with the same last 10 digits
		// This handles cases like: user enters +91xxxxxxxxxx, database has 91xxxxxxxxxx
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$user_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT DISTINCT u.ID 
				FROM {$wpdb->users} u
				INNER JOIN {$wpdb->usermeta} b ON u.ID = b.user_id AND b.meta_key = %s
				WHERE b.meta_value LIKE %s
				UNION
				SELECT DISTINCT u.ID 
				FROM {$wpdb->users} u
				INNER JOIN {$wpdb->usermeta} s ON u.ID = s.user_id AND s.meta_key = %s
				WHERE s.meta_value LIKE %s
				LIMIT 1",
				'billing_phone',
				'%' . $last_digits,
				'shipping_phone',
				'%' . $last_digits
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		
		if ( $user_id ) {
			return (int) $user_id;
		}
		
		// Second try: If the input phone is exactly 10 digits, search for it as local number
		// This handles cases like: user enters xxxxxxxxxx, database has 91xxxxxxxxxx
		if ( strlen( $normalized_phone ) === 10 ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$user_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT DISTINCT u.ID 
					FROM {$wpdb->users} u
					INNER JOIN {$wpdb->usermeta} b ON u.ID = b.user_id AND b.meta_key = %s
					WHERE b.meta_value LIKE %s
					UNION
					SELECT DISTINCT u.ID 
					FROM {$wpdb->users} u
					INNER JOIN {$wpdb->usermeta} s ON u.ID = s.user_id AND s.meta_key = %s
					WHERE s.meta_value LIKE %s
					LIMIT 1",
					'billing_phone',
					'%' . $normalized_phone,
					'shipping_phone',
					'%' . $normalized_phone
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			
			if ( $user_id ) {
				if ( class_exists( 'JALPI_LN_Logger' ) ) {
					JALPI_LN_Logger::write( "JALPI_LN_OTP: Found user by local number match: User ID {$user_id}" );
				}
				return (int) $user_id;
			}
		}
		
		return null;
	}

	/**
	 * Determine the type of phone number match for debugging purposes.
	 *
	 * @param string $test_phone
	 * @param string $billing_phone
	 * @param string $shipping_phone
	 * @return string
	 */
	protected function get_phone_match_type( $test_phone, $billing_phone, $shipping_phone ) {
		$normalized_test = $this->normalize_phone_number( $test_phone );
		
		if ( $billing_phone ) {
			$normalized_billing = $this->normalize_phone_number( $billing_phone );
			if ( $normalized_test === $normalized_billing ) {
				return 'Exact billing match';
			}
			if ( substr( $normalized_test, -10 ) === substr( $normalized_billing, -10 ) ) {
				return 'Last 10 digits billing match';
			}
			if ( strlen( $normalized_test ) === 10 && strpos( $normalized_billing, $normalized_test ) !== false ) {
				return 'Local number billing match';
			}
		}
		
		if ( $shipping_phone ) {
			$normalized_shipping = $this->normalize_phone_number( $shipping_phone );
			if ( $normalized_test === $normalized_shipping ) {
				return 'Exact shipping match';
			}
			if ( substr( $normalized_test, -10 ) === substr( $normalized_shipping, -10 ) ) {
				return 'Last 10 digits shipping match';
			}
			if ( strlen( $normalized_test ) === 10 && strpos( $normalized_shipping, $normalized_test ) !== false ) {
				return 'Local number shipping match';
			}
		}
		
		return 'Unknown match type';
	}

	/**
	 * Complete login or register new user, then login.
	 *
	 * @param string $phone
	 * @param bool   $register
	 * @return array
	 */
	protected function register_or_login_user( $phone, $register = false ) {
		$user_id = $this->find_user_by_phone( $phone );

		if ( $user_id ) {
			wp_set_current_user( $user_id );
			wp_set_auth_cookie( $user_id, true );
			do_action( 'wp_login', get_userdata( $user_id )->user_login, get_userdata( $user_id ) );

			return [ 'success' => true, 'user_id' => $user_id, 'message' => __( 'Logged in.', 'jalpi-login-and-notifications' ) ];
		}

		if ( ! $register ) {
			return [ 'success' => false, 'message' => __( 'No account found. Please register.', 'jalpi-login-and-notifications' ) ];
		}

		// Get email from request for duplicate checking
		// Note: Nonce is already verified in ajax_verify_otp() before this function is called
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$email = '';
		if ( isset( $_POST['email'] ) ) {
			$email = sanitize_email( wp_unslash( $_POST['email'] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		
		// Email is required for registration mode
		if ( empty( $email ) ) {
			return [ 'success' => false, 'message' => __( 'Email address is required for registration.', 'jalpi-login-and-notifications' ) ];
		}
		
		if ( ! is_email( $email ) ) {
			return [ 'success' => false, 'message' => __( 'Please enter a valid email address.', 'jalpi-login-and-notifications' ) ];
		}
		
		// Check for email duplicates
		$existing_user = get_user_by( 'email', $email );
		if ( $existing_user ) {
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Registration blocked - email '{$email}' already exists (User ID: {$existing_user->ID})" );
			}
			return [ 'success' => false, 'message' => __( 'An account with this email address already exists. Please use the login form instead.', 'jalpi-login-and-notifications' ) ];
		}

		$username = $phone;
		
		// Check for username duplicates (username is set to phone number)
		$existing_username_user = get_user_by( 'login', $username );
		if ( $existing_username_user ) {
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( "JALPI_LN_OTP: Registration blocked - username/phone '{$username}' already exists (User ID: {$existing_username_user->ID})" );
			}
			return [ 'success' => false, 'message' => __( 'An account with this phone number already exists. Please use the login form instead.', 'jalpi-login-and-notifications' ) ];
		}

		$password = wp_generate_password( 16, false );

		$user_id = wp_create_user( $username, $password, $email );

		if ( is_wp_error( $user_id ) ) {
			return [ 'success' => false, 'message' => $user_id->get_error_message() ];
		}

		// Set user role to 'customer' for WooCommerce integration
		$user = new WP_User( $user_id );
		if ( class_exists( 'WooCommerce' ) ) {
			$user->set_role( 'customer' );
		} else {
			$user->set_role( 'subscriber' ); // fallback if WooCommerce not active
		}

		// Store normalized phone number in WooCommerce billing phone field
		$normalized_phone = $this->normalize_phone_number( $phone );
		update_user_meta( $user_id, 'billing_phone', $normalized_phone );

		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );
		do_action( 'wp_login', $username, get_userdata( $user_id ) );

		return [ 'success' => true, 'user_id' => $user_id, 'message' => __( 'Account created and logged in.', 'jalpi-login-and-notifications' ) ];
	}

	protected function make_placeholder_email( $phone ) {
		// Use wp_parse_url for consistency across PHP versions.
		$domain = wp_parse_url( home_url(), PHP_URL_HOST );
		$domain = $domain ? $domain : 'example.com';
		return 'phone+' . md5( $phone . '|' . time() ) . '@' . $domain;
	}
}
