<?php
/**
 * Uninstall cleanup for Jalpi Login and Notifications
 *
 * - Deletes plugin options and cached data.
 * - Leaves user accounts and core WooCommerce data untouched.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Options/Transients to remove
 */
$option_keys = [
	'jalpi_ln_settings', // main settings (API key, toggles)
	'jalpi_ln_flows',    // saved flows (CRUD)
];

foreach ( $option_keys as $opt ) {
	delete_option( $opt );
	delete_site_option( $opt ); // multisite safety
}

/**
 * Transients: logs buffer, idempotency keys, OTP transients, country list cache (best-effort)
 */
delete_transient( 'jalpi_ln_logs_buffer' );
delete_transient( 'jalpi_ln_country_list' );
delete_transient( 'jalpi_ln_fallback_country_list' );
delete_transient( 'jalpi_ln_last_cache_cleanup' );

// Best-effort sweep for idempotency and OTP transients
// WordPress doesn't support wildcard delete; we perform a controlled direct query.
global $wpdb;

// Clear object cache before and after just in case.
if ( function_exists( 'wp_cache_flush' ) ) {
	wp_cache_flush();
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
if ( isset( $wpdb->options ) ) {
	// Clean up idempotency transients
	$like = $wpdb->esc_like( '_transient_jalpi_ln_idem_' ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) );

	$like_timeout = $wpdb->esc_like( '_transient_timeout_jalpi_ln_idem_' ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like_timeout ) );
	
	// Clean up OTP-related transients
	$otp_patterns = [
		'_transient_jalpi_ln_otp_%',
		'_transient_timeout_jalpi_ln_otp_%',
		'_transient_jalpi_ln_otp_attempts_%',
		'_transient_timeout_jalpi_ln_otp_attempts_%',
		'_transient_jalpi_ln_otp_lock_%',
		'_transient_timeout_jalpi_ln_otp_lock_%',
		'_transient_jalpi_ln_otp_rl_%',
		'_transient_timeout_jalpi_ln_otp_rl_%',
	];
	
	foreach ( $otp_patterns as $pattern ) {
		$like = $wpdb->esc_like( str_replace( '%', '', $pattern ) ) . '%';
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) );
	}
}

// Multisite network-wide transient cleanup.
if ( is_multisite() && isset( $wpdb->sitemeta ) ) {
	// Clean up idempotency transients
	$like = $wpdb->esc_like( '_site_transient_jalpi_ln_idem_' ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s", $like ) );

	$like_timeout = $wpdb->esc_like( '_site_transient_timeout_jalpi_ln_idem_' ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s", $like_timeout ) );
	
	// Clean up OTP-related transients
	$otp_patterns = [
		'_site_transient_jalpi_ln_otp_%',
		'_site_transient_timeout_jalpi_ln_otp_%',
		'_site_transient_jalpi_ln_otp_attempts_%',
		'_site_transient_timeout_jalpi_ln_otp_attempts_%',
		'_site_transient_jalpi_ln_otp_lock_%',
		'_site_transient_timeout_jalpi_ln_otp_lock_%',
		'_site_transient_jalpi_ln_otp_rl_%',
		'_site_transient_timeout_jalpi_ln_otp_rl_%',
	];
	
	foreach ( $otp_patterns as $pattern ) {
		$like = $wpdb->esc_like( str_replace( '%', '', $pattern ) ) . '%';
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s", $like ) );
	}
}
// phpcs:enable

// Clean up cache directory and log files
$uploads = wp_get_upload_dir();
$cache_dir = trailingslashit( $uploads['basedir'] ) . 'business-whats-alert/cache/';
$log_dir = trailingslashit( $uploads['basedir'] ) . 'business-whats-alert/';

// Remove cache directory if it exists
if ( file_exists( $cache_dir ) && is_dir( $cache_dir ) ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.WP.AlternativeFunctions.unlink_unlink
	array_map( 'unlink', glob( $cache_dir . '*' ) );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	@rmdir( $cache_dir );
}

// Remove log directory if it exists
if ( file_exists( $log_dir ) && is_dir( $log_dir ) ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.WP.AlternativeFunctions.unlink_unlink
	array_map( 'unlink', glob( $log_dir . '*' ) );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	@rmdir( $log_dir );
}

// Flush cache again after cleanup.
if ( function_exists( 'wp_cache_flush' ) ) {
	wp_cache_flush();
}

/**
 * Note:
 * - We intentionally DO NOT delete user meta like 'jalpi_ln_phone' to avoid breaking accounts.
 * - We intentionally DO NOT delete WooCommerce data.
 * - Cache and log directories are cleaned up above.
 */
