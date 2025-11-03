<?php
/**
 * Admin View: Dashboard (inner content only)
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings = new JALPI_LN_Settings();
$opts     = $settings->all();
$api_key  = isset( $opts['api_key'] ) ? $opts['api_key'] : '';
$has_key  = ! empty( $api_key );
?>

<div class="jalpi-ln-dashboard-grid">
	<!-- Connection Status -->
	<div class="jalpi-ln-card jalpi-ln-status-card">
		<h2><?php esc_html_e( 'Connection Status', 'jalpi-login-and-notifications' ); ?></h2>
		
		<?php if ( $has_key ) : ?>
			<div class="jalpi-ln-connection-status">
				<div class="jalpi-ln-status-indicator">
					<span class="jalpi-ln-status-dot jalpi-ln-status-checking"></span>
					<span class="jalpi-ln-status-text"><?php esc_html_e( 'Checking...', 'jalpi-login-and-notifications' ); ?></span>
				</div>
				<p class="jalpi-ln-status-message" id="jalpi_ln_connection_message"></p>
			</div>
			
			<button type="button" class="button button-primary" id="jalpi_ln_check_connection">
				<span class="dashicons dashicons-update"></span>
				<?php esc_html_e( 'Refresh Status', 'jalpi-login-and-notifications' ); ?>
			</button>
			
			<div id="jalpi_ln_connection_details" class="jalpi-ln-connection-details" style="display:none;">
				<table class="jalpi-ln-info-table">
					<tr>
						<th><?php esc_html_e( 'Instance Number', 'jalpi-login-and-notifications' ); ?></th>
						<td id="jalpi_ln_instance_number">—</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Instance Validity', 'jalpi-login-and-notifications' ); ?></th>
						<td id="jalpi_ln_instance_validity">—</td>
					</tr>
				</table>
			</div>
		<?php else : ?>
			<div class="jalpi-ln-connection-status jalpi-ln-not-configured">
				<span class="dashicons dashicons-warning"></span>
				<p><strong><?php esc_html_e( 'API Key Not Configured', 'jalpi-login-and-notifications' ); ?></strong></p>
				<p><?php esc_html_e( 'Please add your Jalpi API key in Settings to get started.', 'jalpi-login-and-notifications' ); ?></p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=jalpi-ln-settings&tab=settings' ) ); ?>" class="button button-primary">
					<?php esc_html_e( 'Go to Settings', 'jalpi-login-and-notifications' ); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>

	<!-- Shortcodes -->
	<div class="jalpi-ln-card">
		<h2><?php esc_html_e( 'Shortcodes', 'jalpi-login-and-notifications' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Copy and paste into any page, post, or widget area.', 'jalpi-login-and-notifications' ); ?></p>

		<div class="jalpi-ln-shortcode-item">
			<div class="jalpi-ln-shortcode-label">
				<span class="dashicons dashicons-admin-users"></span>
				<strong><?php esc_html_e( 'Login Form', 'jalpi-login-and-notifications' ); ?></strong>
			</div>
			<div class="jalpi-ln-shortcode-box">
				<input type="text" readonly value="[jalpi_ln_login]" onclick="this.select()" />
				<button type="button" class="button jalpi-ln-copy-btn" data-copy="[jalpi_ln_login]">
					<span class="dashicons dashicons-admin-page"></span>
					<?php esc_html_e( 'Copy', 'jalpi-login-and-notifications' ); ?>
				</button>
			</div>
		</div>

		<div class="jalpi-ln-shortcode-item">
			<div class="jalpi-ln-shortcode-label">
				<span class="dashicons dashicons-groups"></span>
				<strong><?php esc_html_e( 'Register Form', 'jalpi-login-and-notifications' ); ?></strong>
			</div>
			<div class="jalpi-ln-shortcode-box">
				<input type="text" readonly value="[jalpi_ln_register]" onclick="this.select()" />
				<button type="button" class="button jalpi-ln-copy-btn" data-copy="[jalpi_ln_register]">
					<span class="dashicons dashicons-admin-page"></span>
					<?php esc_html_e( 'Copy', 'jalpi-login-and-notifications' ); ?>
				</button>
			</div>
		</div>
	</div>

	<!-- Quick Links -->
	<div class="jalpi-ln-card jalpi-ln-quick-links">
		<h2><?php esc_html_e( 'Quick Links', 'jalpi-login-and-notifications' ); ?></h2>
		<ul class="jalpi-ln-links-list">
			<li>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=jalpi-ln-settings&tab=settings' ) ); ?>">
					<span class="dashicons dashicons-admin-settings"></span>
					<?php esc_html_e( 'Configure Settings', 'jalpi-login-and-notifications' ); ?>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=jalpi-ln-settings&tab=flows' ) ); ?>">
					<span class="dashicons dashicons-randomize"></span>
					<?php esc_html_e( 'Create New Flow', 'jalpi-login-and-notifications' ); ?>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=jalpi-ln-settings&tab=templates' ) ); ?>">
					<span class="dashicons dashicons-media-text"></span>
					<?php esc_html_e( 'Browse Templates', 'jalpi-login-and-notifications' ); ?>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=jalpi-ln-settings&tab=documentation' ) ); ?>">
					<span class="dashicons dashicons-book"></span>
					<?php esc_html_e( 'View Documentation', 'jalpi-login-and-notifications' ); ?>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=jalpi-ln-settings&tab=logs' ) ); ?>">
					<span class="dashicons dashicons-list-view"></span>
					<?php esc_html_e( 'View Logs', 'jalpi-login-and-notifications' ); ?>
				</a>
			</li>
		</ul>
	</div>
</div>

<script>
jQuery(function($){
	// Copy shortcodes
	$(document).on('click', '.jalpi-ln-copy-btn', function(){
		const val = $(this).data('copy');
		if (!val) return;
		
		navigator.clipboard.writeText(val).then(() => {
			const $btn = $(this);
			const originalText = $btn.html();
			$btn.html('<span class="dashicons dashicons-yes"></span> <?php echo esc_js( __( 'Copied!', 'jalpi-login-and-notifications' ) ); ?>');
			setTimeout(() => $btn.html(originalText), 1500);
		});
	});

	// Check connection on load
	<?php if ( $has_key ) : ?>
	function checkConnection() {
		const $indicator = $('.jalpi-ln-status-dot');
		const $text = $('.jalpi-ln-status-text');
		const $message = $('#jalpi_ln_connection_message');
		const $details = $('#jalpi_ln_connection_details');

		$indicator.removeClass('jalpi-ln-status-connected jalpi-ln-status-error').addClass('jalpi-ln-status-checking');
		$text.text('<?php echo esc_js( __( 'Checking...', 'jalpi-login-and-notifications' ) ); ?>');

		$.post(ajaxurl, {
			action: 'jalpi_ln_test_api_connection',
			nonce: '<?php echo esc_js( wp_create_nonce( 'jalpi_ln_test_api_nonce' ) ); ?>',
			api_key: '<?php echo esc_js( $api_key ); ?>'
		})
		.done(function(res){
			if (res && res.success) {
				$indicator.removeClass('jalpi-ln-status-checking jalpi-ln-status-error').addClass('jalpi-ln-status-connected');
				$text.text('<?php echo esc_js( __( 'Connected', 'jalpi-login-and-notifications' ) ); ?>');
				$message.html('✅ <?php echo esc_js( __( 'Your Jalpi API is connected and ready to send messages.', 'jalpi-login-and-notifications' ) ); ?>');
				
				if (res.data && res.data.payload && res.data.payload.Data) {
					const data = res.data.payload.Data;
					$('#jalpi_ln_instance_number').text(data.InstanceNumber || '—');
					$('#jalpi_ln_instance_validity').text(data.InstanceValidity || '—');
					$details.slideDown();
				}
			} else {
				$indicator.removeClass('jalpi-ln-status-checking jalpi-ln-status-connected').addClass('jalpi-ln-status-error');
				$text.text('<?php echo esc_js( __( 'Connection Failed', 'jalpi-login-and-notifications' ) ); ?>');
				const errorMsg = (res && res.data && res.data.detail) ? res.data.detail : '<?php echo esc_js( __( 'Unable to connect to Jalpi API. Please check your API key.', 'jalpi-login-and-notifications' ) ); ?>';
				$message.html('❌ ' + errorMsg);
				$details.hide();
			}
		})
		.fail(function(){
			$indicator.removeClass('jalpi-ln-status-checking jalpi-ln-status-connected').addClass('jalpi-ln-status-error');
			$text.text('<?php echo esc_js( __( 'Error', 'jalpi-login-and-notifications' ) ); ?>');
			$message.html('❌ <?php echo esc_js( __( 'Request failed. Please try again.', 'jalpi-login-and-notifications' ) ); ?>');
			$details.hide();
		});
	}

	// Auto-check on page load
	checkConnection();

	// Manual refresh
	$('#jalpi_ln_check_connection').on('click', function(e){
		e.preventDefault();
		checkConnection();
	});
	<?php endif; ?>
});
</script>

