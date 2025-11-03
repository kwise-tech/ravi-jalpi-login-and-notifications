<?php
/**
 * Jalpi API Client (WP_Http)
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JALPI_LN_Api {

	/**
	 * Base endpoints.
	 */
	const BASE_URL                 = 'https://app.jalpi.com/api/v1/';
	const EP_CONNECTION_STATUS     = 'GetConnectionStatus';
	const EP_TEMPLATES             = 'GetWABATemplates';
	const EP_SEND_TEMPLATE_MESSAGE = 'sendTemplateMessage';

	/**
	 * Request timeout (seconds).
	 *
	 * @var int
	 */
	protected $timeout = 20;

	/**
	 * User agent.
	 *
	 * @var string
	 */
	protected $user_agent = 'Jalpi-Login-and-Notifications/1.0 (WordPress)';

	/**
	 * Get API key from settings.
	 *
	 * @return string
	 */
	protected function get_api_key() {
		return JALPI_LN_Plugin::get_api_key();
	}

	/**
	 * Build a full URL with query args.
	 *
	 * @param string $endpoint
	 * @param array  $args
	 * @return string
	 */
	protected function build_url( $endpoint, $args = [] ) {
		$url = trailingslashit( self::BASE_URL ) . ltrim( $endpoint, '/' );
		if ( ! empty( $args ) ) {
			$url = add_query_arg( $args, $url );
		}
		return $url;
	}

	/**
	 * Perform a GET request.
	 *
	 * @param string $endpoint
	 * @param array  $query
	 * @return array WP-style result array [ 'success' => bool, 'data' => mixed, 'status' => int, 'error' => string|null ]
	 */
	protected function get( $endpoint, $query = [] ) {
		$args = [
			'timeout'     => $this->timeout,
			'user-agent'  => $this->user_agent,
			'sslverify'   => true, // SSL verification enabled by default
			'redirection' => 5,
		];

		// Allow disabling SSL verification via filter (use with caution, for debugging only)
		$args['sslverify'] = apply_filters( 'jalpi_ln_api_sslverify', $args['sslverify'] );

		$url      = $this->build_url( $endpoint, $query );
		$response = wp_remote_get( $url, $args );

		return $this->normalize_response( $response );
	}

	/**
	 * Perform a POST request with JSON body.
	 *
	 * @param string $endpoint
	 * @param array  $payload
	 * @return array
	 */
	protected function post( $endpoint, $payload = [] ) {
		$args = [
			'timeout'    => $this->timeout,
			'user-agent' => $this->user_agent,
			'headers'    => [
				'Content-Type' => 'application/json',
			],
			'body'       => wp_json_encode( $payload ),
			'method'     => 'POST',
		];

		$url      = $this->build_url( $endpoint );
		$response = wp_remote_post( $url, $args );

		return $this->normalize_response( $response );
	}

	/**
	 * Normalize wp_remote_* response to a consistent array.
	 *
	 * @param WP_Error|array $response
	 * @return array
	 */
	protected function normalize_response( $response ) {
		if ( is_wp_error( $response ) ) {
			return [
				'success' => false,
				'status'  => 0,
				'data'    => null,
				'error'   => $response->get_error_message(),
			];
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = wp_remote_retrieve_body( $response );

		$decoded = null;
		if ( ! empty( $body ) ) {
			$decoded = json_decode( $body, true );
		}

		// Jalpi wraps success as ErrorCode "000".
		$success = ( $status >= 200 && $status < 300 );
		if ( $success && is_array( $decoded ) ) {
			if ( isset( $decoded['ErrorCode'] ) && (string) $decoded['ErrorCode'] !== '000' ) {
				$success = false;
			}
		}

		return [
			'success' => $success,
			'status'  => $status,
			'data'    => $decoded,
			'error'   => $success ? null : ( is_array( $decoded ) && isset( $decoded['ErrorMessage'] ) ? $decoded['ErrorMessage'] : null ),
		];
	}

	/* ------------------------------------------------------------------------
	 * Public API Methods
	 * --------------------------------------------------------------------- */

	/**
	 * Test connection status.
	 *
	 * GET /GetConnectionStatus?key=API_KEY
	 *
	 * @param string|null $api_key
	 * @return array normalized response
	 */
	public function get_connection_status( $api_key = null ) {
		$key = $api_key ? $api_key : $this->get_api_key();

		$query = [
			'key' => $key,
		];

		return $this->get( self::EP_CONNECTION_STATUS, $query );
	}

	/**
	 * Fetch templates list.
	 *
	 * GET /GetWABATemplates?key=API_KEY[&templatename=...]
	 *
	 * @param array $args Optional args like ['templatename' => '...'].
	 * @param string|null $api_key
	 * @return array normalized response
	 */
	public function get_templates( $args = [], $api_key = null ) {
		$key   = $api_key ? $api_key : $this->get_api_key();
		$query = array_merge(
			[ 'key' => $key ],
			is_array( $args ) ? $args : []
		);

		return $this->get( self::EP_TEMPLATES, $query );
	}

	/**
	 * Send template message.
	 *
	 * POST /sendTemplateMessage
	 * Body:
	 * {
	 *   "key": "API_KEY",
	 *   "to": "91XXXXXXXXXX",
	 *   "languageCode": "en_US",
	 *   "TemplateName": "sample_Template",
	 *   "headertype": "image|text|document|none",
	 *   "link": "https://...",
	 *   "filename": "",
	 *   "headertext": "",
	 *   "BodyParameter": [ { "type":"text","text":"1" }, ... ],
	 *   "OrderParameter": [ { "orderid":"...", "status":"..." } ] // optional if your template needs it
	 * }
	 *
	 * @param array       $payload Jalpi payload (without key; we inject it if missing).
	 * @param string|null $api_key
	 * @return array normalized response
	 */
	public function send_template_message( $payload, $api_key = null ) {
		$key = $api_key ? $api_key : $this->get_api_key();

		if ( ! is_array( $payload ) ) {
			$payload = [];
		}

		if ( empty( $payload['key'] ) ) {
			$payload['key'] = $key;
		}

		return $this->post( self::EP_SEND_TEMPLATE_MESSAGE, $payload );
	}

	/* ------------------------------------------------------------------------
	 * Convenience Helpers (optional)
	 * --------------------------------------------------------------------- */

	/**
	 * Extract Data node if available (common in Jalpi responses).
	 *
	 * @param array $response
	 * @return mixed|null
	 */
	public static function data_or_null( $response ) {
		return ( is_array( $response ) && ! empty( $response['data']['Data'] ) ) ? $response['data']['Data'] : null;
	}

	/**
	 * Determine if a decoded Jalpi payload denotes success (ErrorCode "000").
	 *
	 * @param array $response
	 * @return bool
	 */
	public static function is_jalpi_success( $response ) {
		if ( ! is_array( $response ) || empty( $response['data'] ) ) {
			return false;
		}
		$payload = $response['data'];
		return isset( $payload['ErrorCode'] ) && (string) $payload['ErrorCode'] === '000';
	}

	/**
	 * Convenience: fetch templates by exact name (server-side filtered).
	 *
	 * @param string $template_name
	 * @return array normalized response
	 */
	public function get_templates_by_name( $template_name ) {
		$args = [];
		if ( $template_name ) {
			$args['templatename'] = $template_name;
		}
		return $this->get_templates( $args );
	}

	/**
	 * Convenience: find BODY + placeholder count for a specific template+language.
	 *
	 * @param string $template_name
	 * @param string $language_code
	 * @return array [ 'body' => string, 'placeholders' => int ]
	 */
	public function find_template_body( $template_name, $language_code ) {
		$out = [ 'body' => '', 'placeholders' => 0 ];
		if ( ! $template_name || ! $language_code ) {
			return $out;
		}

		$resp = $this->get_templates_by_name( $template_name );
		$data = self::data_or_null( $resp );
		if ( ! is_array( $data ) ) {
			return $out;
		}

		foreach ( $data as $row ) {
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
			$out['body']         = $body_text;
			$out['placeholders'] = $this->count_placeholders( $body_text );
			break;
		}

		return $out;
	}

	/**
	 * Count WhatsApp placeholders by highest-index rule: {{1}}..{{N}}.
	 *
	 * @param string $body
	 * @return int
	 */
	protected function count_placeholders( $body ) {
		if ( ! $body ) {
			return 0;
		}
		if ( preg_match_all( '/\{\{\s*(\d+)\s*\}\}/', (string) $body, $m ) ) {
			$idx = array_map( 'intval', $m[1] );
			return $idx ? max( $idx ) : 0;
		}
		return 0;
	}
}
