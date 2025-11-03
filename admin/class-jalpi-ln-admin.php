<?php
/**
 * Admin UI for Jalpi Login and Notifications (Tabbed with Logs)
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'JALPI_LN_OPTION_KEY' ) ) {
	define( 'JALPI_LN_OPTION_KEY', 'jalpi_ln_settings' );
}

class JALPI_LN_Admin {

	/** @var JALPI_LN_Settings */
	protected $settings;

	public function __construct() {
		$this->settings = new JALPI_LN_Settings();

		add_action( 'admin_menu', [ $this, 'add_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
	}

	public function add_menu() {
		add_menu_page(
			__( 'Jalpi Login and Notifications', 'jalpi-login-and-notifications' ),
			__( 'Jalpi Login and Notifications', 'jalpi-login-and-notifications' ),
			'manage_options',
			'jalpi-ln-settings',
			[ $this, 'render_settings_page' ],
			'dashicons-format-chat',
			56
		);
	}

	public function enqueue( $hook ) {
		// Our page is "toplevel_page_jalpi-ln-settings"
		if ( strpos( $hook, 'jalpi-ln-settings' ) === false ) {
			return;
		}

		wp_enqueue_style( 'jalpi-ln-admin', JALPI_LN_ASSETS_URL . 'css/admin.css', [], JALPI_LN_VERSION );
		wp_enqueue_script( 'jalpi-ln-admin', JALPI_LN_ASSETS_URL . 'js/admin.js', [ 'jquery' ], JALPI_LN_VERSION, true );

		// Localize a SINGLE config object used everywhere in admin.js
		wp_localize_script( 'jalpi-ln-admin', 'JALPI_LN_ADMIN', [
			'ajax_url'   => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'jalpi_ln_flows_nonce' ),       // flows nonce
			'test_nonce' => wp_create_nonce( 'jalpi_ln_test_api_nonce' ),    // test-connection nonce
			'otp_nonce'  => wp_create_nonce( 'jalpi_ln_otp_settings_nonce' ), // OTP settings nonce
			'i18n'       => [
				'loading' => __( 'Please wait…', 'jalpi-login-and-notifications' ),
				'testing' => __( 'Testing connection…', 'jalpi-login-and-notifications' ),
				'success' => __( 'Connection successful.', 'jalpi-login-and-notifications' ),
				'failed'  => __( 'Connection failed.', 'jalpi-login-and-notifications' ),
				'error'   => __( 'Something went wrong', 'jalpi-login-and-notifications' ),
			],
		] );
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) return;

		$tab  = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tabs = $this->tabs();
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'dashboard';
		}

		$opts       = $this->settings->all();
		$option_key = JALPI_LN_OPTION_KEY;

		echo '<div class="wrap jalpi-ln-wrap">';
		echo '<h1>' . esc_html__( 'Jalpi Login and Notifications', 'jalpi-login-and-notifications' ) . '</h1>';

		// Tabs
		echo '<h2 class="nav-tab-wrapper jalpi-ln-tabs">';
		foreach ( $tabs as $slug => $label ) {
			$class = ( $slug === $tab ) ? ' nav-tab nav-tab-active' : ' nav-tab';
			$url   = admin_url( 'admin.php?page=jalpi-ln-settings&tab=' . $slug );
			echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</h2>';

		switch ( $tab ) {
			case 'dashboard':
				do_action( 'jalpi_ln_admin_tab_dashboard', $opts );
				$this->maybe_include_view( 'dashboard.php', function() {
					echo '<div class="jalpi-ln-card"><p>' . esc_html__( 'Welcome to Jalpi Login and Notifications.', 'jalpi-login-and-notifications' ) . '</p></div>';
				} );
				break;

			case 'flows':
				do_action( 'jalpi_ln_admin_tab_flows', $opts );
				$this->maybe_include_view( 'flows.php', function() {
					echo '<div class="jalpi-ln-card"><p>' . esc_html__( 'Flows UI not found. Provide admin/views/flows.php or hook jalpi_ln_admin_tab_flows.', 'jalpi-login-and-notifications' ) . '</p></div>';
				} );
				break;

			case 'templates':
				do_action( 'jalpi_ln_admin_tab_templates', $opts );
				$this->maybe_include_view( 'templates.php', function() {
					echo '<div class="jalpi-ln-card"><p>' . esc_html__( 'Templates UI not found. Provide admin/views/templates.php or hook jalpi_ln_admin_tab_templates.', 'jalpi-login-and-notifications' ) . '</p></div>';
				} );
				break;

			case 'settings':
				$this->render_general_settings_card( $opts, $option_key );
				do_action( 'jalpi_ln_admin_tab_settings_after', $opts );
				$this->maybe_include_view( 'settings.php' );
				break;

			case 'otp':
				$this->render_otp_settings_card( $opts, $option_key );
				break;

			case 'cache':
				$this->render_cache_tab();
				break;

			case 'documentation':
				$this->render_documentation_tab();
				break;

			case 'logs':
				$this->render_logs_tab();
				break;
		}

		echo '</div>';
	}

	protected function tabs() {
		$tabs = [
			'dashboard'    => __( 'Dashboard', 'jalpi-login-and-notifications' ),
			'flows'        => __( 'Flows', 'jalpi-login-and-notifications' ),
			'templates'    => __( 'Templates', 'jalpi-login-and-notifications' ),
			'settings'     => __( 'Settings', 'jalpi-login-and-notifications' ),
			'otp'          => __( 'OTP', 'jalpi-login-and-notifications' ),
			'cache'        => __( 'Cache', 'jalpi-login-and-notifications' ),
			'documentation' => __( 'Documentation', 'jalpi-login-and-notifications' ),
			'logs'         => __( 'Logs', 'jalpi-login-and-notifications' ),
		];
		return apply_filters( 'jalpi_ln_admin_tabs', $tabs );
	}

	protected function maybe_include_view( $filename, $fallback = null ) {
		$path = trailingslashit( JALPI_LN_PLUGIN_DIR ) . 'admin/views/' . $filename;
		if ( file_exists( $path ) ) {
			include $path;
			return true;
		}
		if ( is_callable( $fallback ) ) {
			call_user_func( $fallback );
		}
		return false;
	}

	protected function render_general_settings_card( $opts, $option_key ) {
		echo '<form method="post" action="options.php" class="jalpi-ln-form">';
		settings_fields( 'jalpi_ln_options_group' );
		echo '<div class="jalpi-ln-card">';
		echo '<h2>' . esc_html__( 'General Settings', 'jalpi-login-and-notifications' ) . '</h2>'; ?>
		<table class="form-table">
			<tr>
				<th scope="row"><label for="jalpi_ln_api_key"><?php esc_html_e( 'Jalpi API Key', 'jalpi-login-and-notifications' ); ?></label></th>
				<td>
					<input type="text" id="jalpi_ln_api_key" name="<?php echo esc_attr( $option_key ); ?>[api_key]" value="<?php echo esc_attr( $opts['api_key'] ); ?>" class="regular-text" />
					<p class="description"><?php esc_html_e( 'Paste your Jalpi API key here.', 'jalpi-login-and-notifications' ); ?></p>
					<p>
						<button type="button" class="button button-secondary" id="jalpi-ln-test-connection"><?php esc_html_e( 'Test API Connection', 'jalpi-login-and-notifications' ); ?></button>
						<span id="jalpi-ln-test-result" style="margin-left:8px;"></span>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable OTP', 'jalpi-login-and-notifications' ); ?></th>
				<td>
					<label><input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>[enable_otp]" value="1" <?php checked( (int) $opts['enable_otp'], 1 ); ?> /> <?php esc_html_e( 'Enable WhatsApp OTP login/register', 'jalpi-login-and-notifications' ); ?></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable Logs', 'jalpi-login-and-notifications' ); ?></th>
				<td>
					<label><input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>[enable_logs]" value="1" <?php checked( (int) $opts['enable_logs'], 1 ); ?> /> <?php esc_html_e( 'Enable debug logs (masking sensitive info)', 'jalpi-login-and-notifications' ); ?></label>
				</td>
			</tr>
		</table>
		<?php
		echo '</div>';
		submit_button();
		echo '</form>';
	}

	protected function render_otp_settings_card( $opts, $option_key ) {
		// Handle form submission
		if ( isset( $_POST['jalpi_ln_otp_settings_submit'] ) && isset( $_POST['jalpi_ln_otp_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['jalpi_ln_otp_settings_nonce'] ) ), 'jalpi_ln_otp_settings_nonce' ) ) {
			$this->handle_otp_settings_save( $opts, $option_key );
		}
		
		// Get updated options after save
		$opts = $this->settings->all();
		
		echo '<form method="post" action="">';
		wp_nonce_field( 'jalpi_ln_otp_settings_nonce', 'jalpi_ln_otp_settings_nonce' );
		echo '<div class="jalpi-ln-card">';
		echo '<h2>' . esc_html__( 'OTP Controls', 'jalpi-login-and-notifications' ) . '</h2>'; ?>
		<table class="form-table">
			<tr>
				<th scope="row"><label for="jalpi_ln_max_attempts"><?php esc_html_e( 'Maximum OTP Attempts (per IP)', 'jalpi-login-and-notifications' ); ?></label></th>
				<td>
					<input type="number" id="jalpi_ln_max_attempts" name="max_otp_attempts" value="<?php echo esc_attr( (int) $opts['max_otp_attempts'] ); ?>" min="1" max="10" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="jalpi_ln_lockout_minutes"><?php esc_html_e( 'Lockout Duration (minutes)', 'jalpi-login-and-notifications' ); ?></label></th>
				<td>
					<input type="number" id="jalpi_ln_lockout_minutes" name="otp_lockout_duration" value="<?php echo esc_attr( (int) $opts['otp_lockout_duration'] ); ?>" min="5" max="720" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="jalpi_ln_resend_cooldown"><?php esc_html_e( 'Resend Cooldown (seconds)', 'jalpi-login-and-notifications' ); ?></label></th>
				<td>
					<input type="number" id="jalpi_ln_resend_cooldown" name="otp_resend_cooldown" value="<?php echo esc_attr( (int) $opts['otp_resend_cooldown'] ); ?>" min="5" max="600" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="jalpi_ln_redirect_url"><?php esc_html_e( 'Redirect After Success', 'jalpi-login-and-notifications' ); ?></label></th>
				<td>
					<input type="text" id="jalpi_ln_redirect_url" class="regular-text" name="after_auth_redirect" value="<?php echo esc_attr( $opts['after_auth_redirect'] ); ?>" placeholder="/my-account/" />
					<p class="description"><?php esc_html_e( 'Page URL to redirect users after successful login/registration.', 'jalpi-login-and-notifications' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="jalpi_ln_logout_url"><?php esc_html_e( 'Logout Page URL', 'jalpi-login-and-notifications' ); ?></label></th>
				<td>
					<input type="text" id="jalpi_ln_logout_url" class="regular-text" name="logout_page_url" value="<?php echo esc_attr( $opts['logout_page_url'] ?? '' ); ?>" placeholder="/logout/" />
					<p class="description"><?php esc_html_e( 'Optional: Custom logout page URL. Leave empty to use default WooCommerce logout.', 'jalpi-login-and-notifications' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
		echo '</div>';
		echo '<div class="jalpi-ln-form-actions">';
		echo '<input type="submit" name="jalpi_ln_otp_settings_submit" class="button button-primary" value="' . esc_attr__( 'Save OTP Settings', 'jalpi-login-and-notifications' ) . '" />';
		echo '</div>';
		echo '</form>';
	}


	/**
	 * Handle OTP settings form submission
	 */
	protected function handle_otp_settings_save( $opts, $option_key ) {
		// Verify nonce for security
		if ( ! isset( $_POST['jalpi_ln_otp_settings_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['jalpi_ln_otp_settings_nonce'] ) ), 'jalpi_ln_otp_settings_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed. Please try again.', 'jalpi-login-and-notifications' ) );
		}
		
		// Get current settings
		$current_settings = $this->settings->all();
		
		// Prepare new OTP settings
		$otp_settings = [];
		
		// Process each OTP setting if provided
		if ( isset( $_POST['max_otp_attempts'] ) ) {
			$otp_settings['max_otp_attempts'] = max( 1, min( 10, (int) sanitize_text_field( wp_unslash( $_POST['max_otp_attempts'] ) ) ) );
		}
		
		if ( isset( $_POST['otp_lockout_duration'] ) ) {
			$otp_settings['otp_lockout_duration'] = max( 5, min( 720, (int) sanitize_text_field( wp_unslash( $_POST['otp_lockout_duration'] ) ) ) );
		}
		
		if ( isset( $_POST['otp_resend_cooldown'] ) ) {
			$otp_settings['otp_resend_cooldown'] = max( 5, min( 600, (int) sanitize_text_field( wp_unslash( $_POST['otp_resend_cooldown'] ) ) ) );
		}
		

		if ( isset( $_POST['after_auth_redirect'] ) ) {
			$url = trim( (string) sanitize_text_field( wp_unslash( $_POST['after_auth_redirect'] ) ) );
			$otp_settings['after_auth_redirect'] = esc_url_raw( $url ? $url : '/my-account/' );
		}

		if ( isset( $_POST['logout_page_url'] ) ) {
			$url = trim( (string) sanitize_text_field( wp_unslash( $_POST['logout_page_url'] ) ) );
			$otp_settings['logout_page_url'] = esc_url_raw( $url );
		}

		// Merge with existing settings to preserve other values
		$updated_settings = array_merge( $current_settings, $otp_settings );
		
		// Sanitize the merged settings
		$sanitized_settings = $this->settings->sanitize_settings( $updated_settings );
		
		// Update the option
		$success = update_option( $option_key, $sanitized_settings, false );
		
		if ( $success ) {
			add_action( 'admin_notices', function() {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'OTP settings saved successfully.', 'jalpi-login-and-notifications' ) . '</p></div>';
			});
		} else {
			add_action( 'admin_notices', function() {
				echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Failed to save OTP settings.', 'jalpi-login-and-notifications' ) . '</p></div>';
			});
		}
	}

	/**
	 * Cache management tab: show cache statistics and controls.
	 */
	protected function render_cache_tab() {
		echo '<div class="jalpi-ln-card">';
		echo '<h2>' . esc_html__( 'Cache Management', 'jalpi-login-and-notifications' ) . '</h2>';

		if ( ! class_exists( 'JALPI_LN_Cache_Manager' ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Cache Manager not available. Please ensure the plugin files are properly loaded.', 'jalpi-login-and-notifications' ) . '</p></div>';
			echo '</div>';
			return;
		}

		$cache_manager = new JALPI_LN_Cache_Manager();

		// Handle cache actions
		if ( isset( $_POST['jalpi_ln_cache_action'] ) && check_admin_referer( 'jalpi_ln_cache_action', 'jalpi_ln_cache_nonce' ) ) {
			$action = sanitize_text_field( wp_unslash( $_POST['jalpi_ln_cache_action'] ) );
			
			switch ( $action ) {
				case 'refresh_country_list':
					$result = $cache_manager->refresh_country_list();
					if ( ! empty( $result ) ) {
						echo '<div class="notice notice-success"><p>' . esc_html__( 'Country list cache refreshed successfully.', 'jalpi-login-and-notifications' ) . '</p></div>';
					} else {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'Failed to refresh country list cache.', 'jalpi-login-and-notifications' ) . '</p></div>';
					}
					break;
					
				case 'clear_all_cache':
					if ( $cache_manager->clear_all() ) {
						echo '<div class="notice notice-success"><p>' . esc_html__( 'All cache cleared successfully.', 'jalpi-login-and-notifications' ) . '</p></div>';
					} else {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'Failed to clear cache.', 'jalpi-login-and-notifications' ) . '</p></div>';
					}
					break;
			}
		}

		// Get cache statistics
		$stats = $cache_manager->get_cache_stats();

		echo '<div class="jalpi-ln-cache-stats">';
		echo '<h3>' . esc_html__( 'Cache Information', 'jalpi-login-and-notifications' ) . '</h3>';
		echo '<table class="form-table">';
		echo '<tr><th>' . esc_html__( 'Cache Directory', 'jalpi-login-and-notifications' ) . '</th><td><code>' . esc_html( $stats['cache_dir'] ) . '</code></td></tr>';
		echo '<tr><th>' . esc_html__( 'Cache Duration', 'jalpi-login-and-notifications' ) . '</th><td>' . esc_html( $stats['cache_duration_human'] ) . '</td></tr>';
		echo '<tr><th>' . esc_html__( 'Files Count', 'jalpi-login-and-notifications' ) . '</th><td>' . esc_html( $stats['files_count'] ) . '</td></tr>';
		echo '<tr><th>' . esc_html__( 'Total Size', 'jalpi-login-and-notifications' ) . '</th><td>' . esc_html( size_format( $stats['total_size'] ) ) . '</td></tr>';
		echo '</table>';
		echo '</div>';

		// Cache files details
		if ( ! empty( $stats['files'] ) ) {
			echo '<h3>' . esc_html__( 'Cache Files', 'jalpi-login-and-notifications' ) . '</h3>';
			echo '<table class="wp-list-table widefat fixed striped">';
			echo '<thead><tr>';
			echo '<th>' . esc_html__( 'File', 'jalpi-login-and-notifications' ) . '</th>';
			echo '<th>' . esc_html__( 'Size', 'jalpi-login-and-notifications' ) . '</th>';
			echo '<th>' . esc_html__( 'Created', 'jalpi-login-and-notifications' ) . '</th>';
			echo '<th>' . esc_html__( 'Age', 'jalpi-login-and-notifications' ) . '</th>';
			echo '<th>' . esc_html__( 'Status', 'jalpi-login-and-notifications' ) . '</th>';
			echo '</tr></thead><tbody>';
			
			foreach ( $stats['files'] as $file ) {
				echo '<tr>';
				echo '<td><code>' . esc_html( $file['name'] ) . '</code></td>';
				echo '<td>' . esc_html( $file['size'] ) . '</td>';
				echo '<td>' . esc_html( $file['created'] ) . '</td>';
				echo '<td>' . esc_html( $file['age'] ) . '</td>';
				echo '<td>' . ( $file['expired'] ? '<span style="color: #d63638;">' . esc_html__( 'Expired', 'jalpi-login-and-notifications' ) . '</span>' : '<span style="color: #00a32a;">' . esc_html__( 'Valid', 'jalpi-login-and-notifications' ) . '</span>' ) . '</td>';
				echo '</tr>';
			}
			
			echo '</tbody></table>';
		}

		// Cache actions
		echo '<h3>' . esc_html__( 'Cache Actions', 'jalpi-login-and-notifications' ) . '</h3>';
		echo '<form method="post" style="display: inline-block; margin-right: 10px;">';
		wp_nonce_field( 'jalpi_ln_cache_action', 'jalpi_ln_cache_nonce' );
		echo '<input type="hidden" name="jalpi_ln_cache_action" value="refresh_country_list" />';
		submit_button( __( 'Refresh Country List', 'jalpi-login-and-notifications' ), 'secondary', 'refresh_country_list', false );
		echo '</form>';

		echo '<form method="post" style="display: inline-block;">';
		wp_nonce_field( 'jalpi_ln_cache_action', 'jalpi_ln_cache_nonce' );
		echo '<input type="hidden" name="jalpi_ln_cache_action" value="clear_all_cache" />';
		submit_button( __( 'Clear All Cache', 'jalpi-login-and-notifications' ), 'secondary', 'clear_all_cache', false );
		echo '</form>';

		echo '<div class="notice notice-info" style="margin-top: 20px;">';
		echo '<p><strong>' . esc_html__( 'About Caching:', 'jalpi-login-and-notifications' ) . '</strong></p>';
		echo '<ul>';
		echo '<li>' . esc_html__( 'Country list is cached for 30 days to improve performance', 'jalpi-login-and-notifications' ) . '</li>';
		echo '<li>' . esc_html__( 'Cache files are automatically cleaned up daily', 'jalpi-login-and-notifications' ) . '</li>';
		echo '<li>' . esc_html__( 'Expired cache files are automatically removed', 'jalpi-login-and-notifications' ) . '</li>';
		echo '<li>' . esc_html__( 'If API fails, the plugin falls back to transient storage', 'jalpi-login-and-notifications' ) . '</li>';
		echo '</ul>';
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Documentation tab: show comprehensive usage guide.
	 */
	protected function render_documentation_tab() {
		include JALPI_LN_PLUGIN_DIR . 'admin/views/documentation.php';
	}

	/**
	 * Logs tab: show last lines + clear button.
	 */
	protected function render_logs_tab() {
		echo '<div class="jalpi-ln-card">';
		echo '<h2>' . esc_html__( 'Debug Logs', 'jalpi-login-and-notifications' ) . '</h2>';

		// Handle clear logs action.
		if ( isset( $_POST['jalpi_ln_clear_logs'] ) && check_admin_referer( 'jalpi_ln_clear_logs_action', 'jalpi_ln_clear_logs_nonce' ) ) {
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::clear();
				echo '<div class="notice notice-success"><p>' . esc_html__( 'Logs cleared.', 'jalpi-login-and-notifications' ) . '</p></div>';
			}
		}

		$log_content = ( class_exists( 'JALPI_LN_Logger' ) && method_exists( 'JALPI_LN_Logger', 'tail' ) )
			? JALPI_LN_Logger::tail( 200 )
			: '';

		echo '<form method="post">';
		wp_nonce_field( 'jalpi_ln_clear_logs_action', 'jalpi_ln_clear_logs_nonce' );
		submit_button( __( 'Clear Logs', 'jalpi-login-and-notifications' ), 'secondary', 'jalpi_ln_clear_logs', false );
		echo '</form>';

		echo '<p class="description" style="margin-top:8px;">' . esc_html__( 'Showing the last 200 lines. Sensitive values are masked.', 'jalpi-login-and-notifications' ) . '</p>';
		echo '<textarea readonly rows="20" style="width:100%;font-family:monospace;">' . esc_textarea( $log_content ?: __( 'No logs yet.', 'jalpi-login-and-notifications' ) ) . '</textarea>';
		echo '</div>';
	}
}
