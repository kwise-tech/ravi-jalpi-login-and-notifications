<?php
/**
 * WooCommerce Integration
 *
 * @package Jalpi_Login_And_Notifications
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JALPI_LN_Woo {

	/**
	 * Jalpi API client.
	 *
	 * @var JALPI_LN_Api
	 */
	protected $api;

	/**
	 * Flows manager instance.
	 *
	 * @var JALPI_LN_Flows
	 */
	protected $flows;

	/**
	 * Constructor
	 *
	 * @param JALPI_LN_Api   $api   Jalpi API client.
	 * @param JALPI_LN_Flows $flows Flow manager.
	 */
	public function __construct( $api, $flows ) {
		$this->api   = $api;
		$this->flows = $flows;

		if ( class_exists( 'WooCommerce' ) ) {
			$this->register_hooks();
		}
	}

	/**
	 * Register WooCommerce status hooks.
	 */
	protected function register_hooks() {
		// Prevent duplicate hook registration
		if ( has_action( 'woocommerce_order_status_processing', [ $this, 'handle_event' ] ) ) {
			return;
		}

		$events = [
			'woocommerce_order_status_pending',
			'woocommerce_order_status_processing',
			'woocommerce_order_status_on-hold',
			'woocommerce_order_status_completed',
			'woocommerce_order_status_cancelled',
			'woocommerce_order_status_refunded',
			'woocommerce_order_status_failed',
		];

		foreach ( $events as $hook ) {
			add_action( $hook, [ $this, 'handle_event' ], 10, 1 );
		}

	}



	/**
	 * Handle a WooCommerce order status event.
	 *
	 * @param int|\WC_Order $order Order ID or object.
	 */
	public function handle_event( $order ) {
		if ( ! $order ) {
			JALPI_LN_Logger::write( 'JALPI_LN_Woo: handle_event called with empty order' );
			return;
		}

		$order_obj = is_a( $order, 'WC_Order' ) ? $order : wc_get_order( $order );

		if ( ! $order_obj ) {
			JALPI_LN_Logger::write( 'JALPI_LN_Woo: Could not get order object for order: ' . ( is_numeric( $order ) ? $order : 'unknown' ) );
			return;
		}

		$event = current_filter();
		JALPI_LN_Logger::write( 'JALPI_LN_Woo: Processing event ' . $event . ' for order #' . $order_obj->get_id() );
		$this->process_order_event( $order_obj, $event );
	}

	/**
	 * Process WooCommerce event -> find flows -> send WhatsApp messages.
	 *
	 * @param \WC_Order $order
	 * @param string    $event
	 */
	protected function process_order_event( $order, $event ) {
		$flows = $this->flows->get_flows_for_event( $event );

		JALPI_LN_Logger::write( 'JALPI_LN_Woo: Found ' . count( $flows ) . ' flows for event ' . $event );

		if ( empty( $flows ) ) {
			JALPI_LN_Logger::write( 'JALPI_LN_Woo: No flows found for event ' . $event . '. Check your flow configuration.' );
			return;
		}

		foreach ( $flows as $flow ) {
			JALPI_LN_Logger::write( 'JALPI_LN_Woo: Processing flow: ' . $flow['template_name'] . ' (' . $flow['language_code'] . ')' );
			$this->send_message_for_flow( $flow, $order );
		}
	}

	/**
	 * Prepare and send WhatsApp message for one flow.
	 *
	 * @param array     $flow
	 * @param \WC_Order $order
	 */
	protected function send_message_for_flow( $flow, $order ) {
		$phone = $this->get_customer_phone( $order );
		if ( empty( $phone ) ) {
			JALPI_LN_Logger::write( 'JALPI_LN_Woo: No phone number found for order #' . $order->get_id() );
			return;
		}

		$template_name = $flow['template_name'];
		$language      = $flow['language_code'];
		$header_type   = isset( $flow['header_type'] ) ? $flow['header_type'] : 'none';
		$link          = isset( $flow['link'] ) ? $flow['link'] : '';
		$body_params   = $this->map_body_parameters( $flow, $order );
		$order_params  = $this->map_order_parameters( $order );

		$payload = [
			'to'            => $phone,
			'languageCode'  => $language,
			'TemplateName'  => $template_name,
			'headertype'    => $header_type,
			'link'          => $link,
			'filename'      => '',
			'headertext'    => '',
			'BodyParameter' => $body_params,
			'OrderParameter' => $order_params,
		];

		JALPI_LN_Logger::write( 'JALPI_LN_Woo: Sending message to ' . JALPI_LN_Logger::mask_phone( $phone ) . ' using template ' . $template_name );

		// Log the full payload for debugging
		JALPI_LN_Logger::write( 'JALPI_LN_Woo: Payload being sent: ' . wp_json_encode( $payload, JSON_PRETTY_PRINT ) );

		$response = $this->api->send_template_message( $payload );

		// Log result
		JALPI_LN_Logger::write( 'JALPI_LN_Woo: Message send result for order #' . $order->get_id() . ': ' . ( $response['success'] ? 'SUCCESS' : 'FAILED' ) );
		if ( ! $response['success'] ) {
			JALPI_LN_Logger::write( 'JALPI_LN_Woo: Error details: ' . ( $response['error'] ?? 'Unknown error' ) );
		} else {
			// Log full response for successful sends
			JALPI_LN_Logger::write( 'JALPI_LN_Woo: Full API response: ' . wp_json_encode( $response, JSON_PRETTY_PRINT ) );
		}
	}

	/**
	 * Extract customer's phone number.
	 *
	 * @param \WC_Order $order
	 * @return string|null
	 */
	protected function get_customer_phone( $order ) {
		$raw_phone = $order->get_billing_phone();
		JALPI_LN_Logger::write( 'JALPI_LN_Woo: Raw phone from order: ' . ( $raw_phone ?: 'EMPTY' ) );
		
		$phone = preg_replace( '/\s+/', '', $raw_phone ); // remove spaces
		$phone = preg_replace( '/[^0-9+]/', '', $phone ); // clean symbols
		
		JALPI_LN_Logger::write( 'JALPI_LN_Woo: Cleaned phone: ' . ( $phone ?: 'EMPTY' ) );
		JALPI_LN_Logger::write( 'JALPI_LN_Woo: Phone length: ' . strlen( $phone ) );

		return ! empty( $phone ) ? $phone : null;
	}

	/**
	 * Map order data to flow parameters (e.g., {{1}}, {{2}}, etc.)
	 *
	 * @param array     $flow
	 * @param \WC_Order $order
	 * @return array
	 */
	protected function map_body_parameters( $flow, $order ) {
		$mapping = isset( $flow['param_mapping'] ) && is_array( $flow['param_mapping'] )
			? $flow['param_mapping']
			: [];

		JALPI_LN_Logger::write( 'JALPI_LN_Woo: Parameter mapping: ' . wp_json_encode( $mapping ) );

		$params = [];

		foreach ( $mapping as $map_key => $source ) {
			$value = '';

			switch ( $source ) {
				case 'order_id':
					$value = $order->get_id();
					break;
				case 'order_total':
					$value = $order->get_total();
					break;
				case 'order_date':
					$value = $order->get_date_created() ? $order->get_date_created()->date_i18n( get_option( 'date_format' ) ) : '';
					break;
				case 'customer_name':
					$value = $order->get_formatted_billing_full_name();
					break;
				case 'billing_email':
					$value = $order->get_billing_email();
					break;
				default:
					$value = apply_filters( 'jalpi_ln_param_value', '', $source, $order, $flow );
					break;
			}

			JALPI_LN_Logger::write( 'JALPI_LN_Woo: Mapped ' . $source . ' = ' . $value );

			$params[] = [
				'type' => 'text',
				'text' => (string) $value,
			];
		}

		JALPI_LN_Logger::write( 'JALPI_LN_Woo: Final parameters: ' . wp_json_encode( $params ) );
		return $params;
	}

	/**
	 * Map order data to OrderParameter for Jalpi API
	 *
	 * @param \WC_Order $order
	 * @return array
	 */
	protected function map_order_parameters( $order ) {
		$order_params = [
			[
				'orderid' => (string) $order->get_id(),
				'status' => $this->normalize_api_status( strtolower( $order->get_status() ) ),
			]
		];

		JALPI_LN_Logger::write( 'JALPI_LN_Woo: Order parameters: ' . wp_json_encode( $order_params ) );
		return $order_params;
	}
	
	
	
	
	/**
	 * === Removable override: API status normalization ===
	 * WooCommerce uses "cancelled" (UK). Our API needs "canceled" (US).
	 * Keep this shim at the bottom so it’s easy to remove later.
	 *
	 * @param string $status Woo order status.
	 * @return string Normalized status for API.
	 */
	protected function normalize_api_status( $status ) {
		$raw = is_string( $status ) ? $status : '';
		$lower = strtolower( $raw );

		// One-off spelling fix
		if ( $lower === 'cancelled' ) {
			if ( method_exists( 'JALPI_LN_Logger', 'write' ) ) {
				JALPI_LN_Logger::write( sprintf( 'JALPI_LN_Woo: Normalized status: %s → %s', $raw, 'canceled' ) );
			}
			return 'canceled';
		}

		return $raw;
	}
	
	
	
	
	
	
	
	
		/**
	 * === Removable override: strip OrderParameter for specific statuses ===
	 * For 'refunded', 'on-hold', and 'failed' we must send ONLY BodyParameter.
	 * This helper removes OrderParameter from the payload for those statuses.
	 *
	 * @param array  $payload Current payload by reference.
	 * @param string $status  WooCommerce order status (e.g., 'refunded').
	 * @return void
	 */
	protected function maybe_strip_order_params_for_api( array &$payload, $status ) {
		$st = strtolower( (string) $status );

		// List of statuses that should NOT include OrderParameter
		$strip_for = [ 'refunded', 'on-hold', 'failed' ];

		if ( in_array( $st, $strip_for, true ) ) {
			if ( isset( $payload['OrderParameter'] ) ) {
				unset( $payload['OrderParameter'] );
			}
			if ( method_exists( 'JALPI_LN_Logger', 'write' ) ) {
				JALPI_LN_Logger::write( sprintf(
					'JALPI_LN_Woo: Stripped OrderParameter for status "%s"; sending BodyParameter only.',
					$st
				) );
			}
		}
	}



}



