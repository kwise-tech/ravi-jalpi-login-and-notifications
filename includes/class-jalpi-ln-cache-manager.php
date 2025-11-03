<?php
/**
 * Cache Manager for Jalpi Login and Notifications
 * Handles file-based caching with automatic refresh for country lists and other data
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * JALPI_LN_Cache_Manager class
 */
class JALPI_LN_Cache_Manager {

	/**
	 * Cache directory path
	 *
	 * @var string
	 */
	private $cache_dir;

	/**
	 * Cache duration in seconds (30 days)
	 *
	 * @var int
	 */
	private $cache_duration;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->cache_duration = 30 * DAY_IN_SECONDS; // 30 days
		$this->init_cache_directory();
		$this->maybe_cleanup_old_cache();
	}

	/**
	 * Initialize cache directory
	 */
	private function init_cache_directory() {
		$uploads = wp_get_upload_dir();
		$this->cache_dir = trailingslashit( $uploads['basedir'] ) . 'jalpi-login-and-notifications/cache/';
		
		if ( ! file_exists( $this->cache_dir ) ) {
			wp_mkdir_p( $this->cache_dir );
			
			// Add .htaccess to protect cache files
			$htaccess_content = "Order Deny,Allow\nDeny from all\n";
			@file_put_contents( $this->cache_dir . '.htaccess', $htaccess_content );
		}
	}

	/**
	 * Get cached data
	 *
	 * @param string $key Cache key
	 * @return mixed|null Cached data or null if not found/expired
	 */
	public function get( $key ) {
		$cache_file = $this->get_cache_file_path( $key );
		
		if ( ! file_exists( $cache_file ) ) {
			return null;
		}

		// Check if cache is expired
		if ( $this->is_cache_expired( $cache_file ) ) {
			$this->delete( $key );
			return null;
		}

		$content = @file_get_contents( $cache_file );
		if ( $content === false ) {
			return null;
		}

		$data = json_decode( $content, true );
		return $data !== null ? $data : null;
	}

	/**
	 * Set cached data
	 *
	 * @param string $key Cache key
	 * @param mixed  $data Data to cache
	 * @return bool Success status
	 */
	public function set( $key, $data ) {
		$cache_file = $this->get_cache_file_path( $key );
		
		// Ensure directory exists
		$cache_dir = dirname( $cache_file );
		if ( ! file_exists( $cache_dir ) ) {
			wp_mkdir_p( $cache_dir );
		}

		$content = wp_json_encode( $data );
		$result = @file_put_contents( $cache_file, $content, LOCK_EX );

		if ( $result === false ) {
			// Fallback to transient if file write fails
			set_transient( 'jalpi_ln_fallback_' . $key, $data, $this->cache_duration );
			return false;
		}

		// Update file timestamp for expiration tracking
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch
		@touch( $cache_file );
		return true;
	}

	/**
	 * Delete cached data
	 *
	 * @param string $key Cache key
	 * @return bool Success status
	 */
	public function delete( $key ) {
		$cache_file = $this->get_cache_file_path( $key );
		
		if ( file_exists( $cache_file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			@unlink( $cache_file );
		}

		// Also delete fallback transient
		delete_transient( 'jalpi_ln_fallback_' . $key );
		return true;
	}

	/**
	 * Clear all cache
	 *
	 * @return bool Success status
	 */
	public function clear_all() {
		if ( ! file_exists( $this->cache_dir ) ) {
			return true;
		}

		$files = glob( $this->cache_dir . '*.json' );
		foreach ( $files as $file ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			@unlink( $file );
		}

		return true;
	}

	/**
	 * Get cache file path
	 *
	 * @param string $key Cache key
	 * @return string File path
	 */
	private function get_cache_file_path( $key ) {
		$safe_key = sanitize_file_name( $key );
		return $this->cache_dir . $safe_key . '.json';
	}

	/**
	 * Check if cache file is expired
	 *
	 * @param string $file_path File path
	 * @return bool True if expired
	 */
	private function is_cache_expired( $file_path ) {
		if ( ! file_exists( $file_path ) ) {
			return true;
		}

		$file_time = filemtime( $file_path );
		$current_time = time();
		
		return ( $current_time - $file_time ) > $this->cache_duration;
	}

	/**
	 * Get or set country list with caching
	 *
	 * @return array Country list data
	 */
	public function get_country_list() {
		$cache_key = 'country_list';
		
		// Try to get from cache first
		$cached_data = $this->get( $cache_key );
		if ( $cached_data !== null ) {
			return $cached_data;
		}

		// Fallback to transient
		$transient_data = get_transient( 'jalpi_ln_fallback_' . $cache_key );
		if ( $transient_data !== false ) {
			// Store in file cache for future use
			$this->set( $cache_key, $transient_data );
			return $transient_data;
		}

		// Fetch fresh data from API
		$fresh_data = $this->fetch_country_list_from_api();
		
		if ( ! empty( $fresh_data ) ) {
			// Cache the fresh data
			$this->set( $cache_key, $fresh_data );
			set_transient( 'jalpi_ln_fallback_' . $cache_key, $fresh_data, $this->cache_duration );
		}

		return $fresh_data;
	}

	/**
	 * Fetch country list from API
	 *
	 * @return array Country list data
	 */
	private function fetch_country_list_from_api() {
		$url = 'https://app.jalpi.com/api/GetCountryListWithCode?CommunicationKey=PFk8ttvR6p9cxd9GS11MQw!!';
		$response = wp_remote_get( $url, [ 'timeout' => 20 ] );

		if ( is_wp_error( $response ) ) {
			// Log error if logger is available
			if ( class_exists( 'JALPI_LN_Logger' ) ) {
				JALPI_LN_Logger::write( 'JALPI_LN_Cache_Manager: Failed to fetch country list - ' . $response->get_error_message() );
			}
			return [];
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$data = ( is_array( $body ) && isset( $body['Data'] ) && is_array( $body['Data'] ) ) ? $body['Data'] : [];

		// Log success
		if ( class_exists( 'JALPI_LN_Logger' ) ) {
			JALPI_LN_Logger::write( 'JALPI_LN_Cache_Manager: Successfully fetched ' . count( $data ) . ' countries from API' );
		}

		return $data;
	}

	/**
	 * Get cache statistics
	 *
	 * @return array Cache stats
	 */
	public function get_cache_stats() {
		$stats = [
			'cache_dir' => $this->cache_dir,
			'cache_duration' => $this->cache_duration,
			'cache_duration_human' => human_time_diff( 0, $this->cache_duration ),
			'files_count' => 0,
			'total_size' => 0,
			'files' => []
		];

		if ( file_exists( $this->cache_dir ) ) {
			$files = glob( $this->cache_dir . '*.json' );
			$stats['files_count'] = count( $files );
			
			foreach ( $files as $file ) {
				$file_size = filesize( $file );
				$file_time = filemtime( $file );
				$is_expired = $this->is_cache_expired( $file );
				
				$stats['total_size'] += $file_size;
				$stats['files'][] = [
					'name' => basename( $file ),
					'size' => size_format( $file_size ),
					'created' => gmdate( 'Y-m-d H:i:s', $file_time ),
					'age' => human_time_diff( $file_time ),
					'expired' => $is_expired
				];
			}
		}

		return $stats;
	}

	/**
	 * Cleanup old cache files (called on initialization)
	 */
	private function maybe_cleanup_old_cache() {
		// Only cleanup once per day to avoid performance impact
		$last_cleanup = get_transient( 'jalpi_ln_last_cache_cleanup' );
		if ( $last_cleanup !== false ) {
			return;
		}

		if ( ! file_exists( $this->cache_dir ) ) {
			return;
		}

		$files = glob( $this->cache_dir . '*.json' );
		$cleaned = 0;

		foreach ( $files as $file ) {
			if ( $this->is_cache_expired( $file ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
				@unlink( $file );
				$cleaned++;
			}
		}

		// Set cleanup flag for 24 hours
		set_transient( 'jalpi_ln_last_cache_cleanup', time(), DAY_IN_SECONDS );

		// Log cleanup if any files were removed
		if ( $cleaned > 0 && class_exists( 'JALPI_LN_Logger' ) ) {
			JALPI_LN_Logger::write( "JALPI_LN_Cache_Manager: Cleaned up {$cleaned} expired cache files" );
		}
	}

	/**
	 * Force refresh country list cache
	 *
	 * @return array Fresh country list data
	 */
	public function refresh_country_list() {
		// Delete existing cache
		$this->delete( 'country_list' );
		delete_transient( 'jalpi_ln_fallback_country_list' );
		
		// Fetch fresh data
		$fresh_data = $this->fetch_country_list_from_api();
		
		if ( ! empty( $fresh_data ) ) {
			$this->set( 'country_list', $fresh_data );
			set_transient( 'jalpi_ln_fallback_country_list', $fresh_data, $this->cache_duration );
		}

		return $fresh_data;
	}
}
