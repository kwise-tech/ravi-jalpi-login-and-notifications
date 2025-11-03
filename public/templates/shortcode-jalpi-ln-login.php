<?php
/**
 * Shortcode: [jalpi_ln_login]
 * WhatsApp OTP login form
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="jalpi-ln-otp-wrapper" data-mode="login">
	<h3><?php esc_html_e( 'Login via WhatsApp OTP', 'jalpi-login-and-notifications' ); ?></h3>

	<form class="jalpi-ln-otp-form" onsubmit="return false;">
		<div class="jalpi-ln-field">
			<label for="jalpi_ln_phone_login"><?php esc_html_e( 'WhatsApp Number', 'jalpi-login-and-notifications' ); ?></label>
			<input type="tel" id="jalpi_ln_phone_login" class="jalpi-ln-phone" placeholder="+91XXXXXXXXXX" autocomplete="tel" required>
			<small class="jalpi-ln-hint"><?php esc_html_e( 'Enter your full phone number including country code.', 'jalpi-login-and-notifications' ); ?></small>
		</div>

		<div class="jalpi-ln-actions">
			<button type="button" class="button button-primary jalpi-ln-send-otp" data-mode="login">
				<?php esc_html_e( 'Send OTP', 'jalpi-login-and-notifications' ); ?>
			</button>
			<span class="jalpi-ln-status jalpi-ln-status-send" aria-live="polite"></span>
		</div>

		<div class="jalpi-ln-otp-field" style="display:none;">
			<div class="jalpi-ln-field">
				<label for="jalpi_ln_otp_login"><?php esc_html_e( 'Enter OTP', 'jalpi-login-and-notifications' ); ?></label>
				<input type="text" id="jalpi_ln_otp_login" class="jalpi-ln-otp-input" maxlength="6" pattern="[0-9]*" inputmode="numeric" placeholder="123456">
				<small class="jalpi-ln-hint"><?php esc_html_e( 'Auto-verifies when complete.', 'jalpi-login-and-notifications' ); ?></small>
			</div>
			<span class="jalpi-ln-status jalpi-ln-status-verify" aria-live="polite"></span>
		</div>
	</form>
</div>
