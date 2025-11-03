<?php
/**
 * Utility functions for Jalpi Login and Notifications
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical Logger (with tail) used by admin Logs tab and OTP sender.
 */
class JALPI_LN_Logger {

	public static function dir() {
		$uploads = wp_get_upload_dir();
		$base = trailingslashit( $uploads['basedir'] ) . 'business-whats-alert/';
		if ( ! file_exists( $base ) ) {
			wp_mkdir_p( $base );
		}
		return $base;
	}

	public static function file() {
		return self::dir() . 'jalpi-ln-debug.log';
	}

	public static function write( $line ) {
		// Check if logging is enabled
		if ( class_exists( 'JALPI_LN_Settings' ) ) {
			$settings = new JALPI_LN_Settings();
			if ( ! $settings->logs_enabled() ) {
				return; // Logging disabled, skip
			}
		}
		
		$file = self::file();
		$time = current_time( 'mysql' );
		$entry = sprintf( "[%s] %s\n", $time, is_string( $line ) ? $line : wp_json_encode( $line ) );
		@file_put_contents( $file, $entry, FILE_APPEND );
	}

	/** Show the last N lines of the log (used by admin Logs tab). */
	public static function tail( $lines = 200 ) {
		$file = self::file();
		if ( ! file_exists( $file ) ) {
			return '';
		}
		
		// Use WP_Filesystem
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		WP_Filesystem();
		
		if ( ! $wp_filesystem || ! $wp_filesystem->exists( $file ) ) {
			return '';
		}
		
		$content = $wp_filesystem->get_contents( $file );
		if ( empty( $content ) ) {
			return '';
		}
		
		// Get last N lines
		$all_lines = explode( "\n", $content );
		$last_lines = array_slice( $all_lines, -$lines );
		return trim( implode( "\n", $last_lines ) );
	}

	public static function clear() {
		$file = self::file();
		if ( file_exists( $file ) ) {
			wp_delete_file( $file );
		}
	}

	/** Maskers (never log real phone/otp/api key) */
	public static function mask_phone( $phone ) {
		$phone = preg_replace( '/\D+/', '', (string) $phone );
		if ( strlen( $phone ) <= 4 ) return '****';
		return str_repeat( '*', max( 0, strlen( $phone ) - 4 ) ) . substr( $phone, -4 );
	}
	public static function mask_otp( $otp ) { return '****'; }

	/** High-level masked log helper used by OTP sender */
	public static function log_send_attempt( $enabled, $phone, $payload, $response ) {
		if ( ! $enabled ) return;

		$masked_phone = self::mask_phone( $phone );

		$payload_s = $payload;
		if ( isset( $payload_s['BodyParameter'][0]['text'] ) ) {
			$payload_s['BodyParameter'][0]['text'] = self::mask_otp( $payload_s['BodyParameter'][0]['text'] );
		}
		if ( isset( $payload_s['ButtonParameter'][0]['text'] ) ) {
			$payload_s['ButtonParameter'][0]['text'] = self::mask_otp( $payload_s['ButtonParameter'][0]['text'] );
		}
		if ( isset( $payload_s['key'] ) ) {
			$payload_s['key'] = '***';
		}

		$summary = [
			'event'    => 'send_template_message',
			'phone'    => $masked_phone,
			'payload'  => $payload_s,
			'response' => $response,
		];

		self::write( $summary );
	}
}



/**
 * Idempotency Guard
 * - Prevents duplicate sends for the same order+event+flow within a time window.
 */
class JALPI_LN_Idempotency {

	/**
	 * Check & mark a key.
	 *
	 * @param string $key    Unique key (e.g., orderID|event|flowID)
	 * @param int    $ttl    Time-to-live seconds
	 * @return bool          True if already used (duplicate), false if first time (now marked)
	 */
	public static function hit( $key, $ttl = 300 ) { // default 5 minutes
		$hash = 'jalpi_ln_idem_' . md5( $key . '|' . get_site_url() );
		if ( get_transient( $hash ) ) {
			return true; // duplicate
		}
		set_transient( $hash, 1, $ttl );
		return false;
	}
}

/**
 * Helper: safe array get with default.
 *
 * @param array  $arr
 * @param string $key
 * @param mixed  $default
 * @return mixed
 */
function jalpi_ln_arr_get( $arr, $key, $default = null ) {
	if ( is_array( $arr ) && array_key_exists( $key, $arr ) ) {
		return $arr[ $key ];
	}
	return $default;
}

/**
 * Helper: mask a string (e.g., API key / phone).
 *
 * @param string $value
 * @param int    $show_start
 * @param int    $show_end
 * @return string
 */
function jalpi_ln_mask( $value, $show_start = 3, $show_end = 2 ) {
	$value = (string) $value;
	$len   = strlen( $value );
	if ( $len <= ( $show_start + $show_end ) ) {
		return $value;
	}
	return substr( $value, 0, $show_start ) . str_repeat( '•', $len - $show_start - $show_end ) . substr( $value, -$show_end );
}

/**
 * Helper: normalize phone (keep + and digits)
 *
 * @param string $phone
 * @return string
 */
function jalpi_ln_normalize_phone( $phone ) {
	$phone = preg_replace( '/\s+/', '', (string) $phone );
	$phone = preg_replace( '/[^0-9+]/', '', $phone );
	return $phone;
}
