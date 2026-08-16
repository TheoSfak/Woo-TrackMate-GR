<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_REST_Webhook {

	const NS = 'wtm/v1';

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route( self::NS, '/webhook/(?P<carrier>[a-zA-Z0-9\-]+)', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'handle' ),
			'permission_callback' => array( $this, 'authorize' ),
		) );
	}

	public function authorize( WP_REST_Request $request ) {
		$secret   = self::get_secret();
		$provided = $request->get_header( 'x-wtm-secret' );
		if ( ! $provided ) {
			$provided = $request->get_param( 'secret' );
		}
		return $secret && $provided && hash_equals( $secret, (string) $provided );
	}

	public function handle( WP_REST_Request $request ) {
		$carrier         = sanitize_title( (string) $request->get_param( 'carrier' ) );
		$tracking_number = sanitize_text_field( (string) $request->get_param( 'tracking_number' ) );
		$status          = sanitize_key( (string) $request->get_param( 'status' ) );
		$order_id        = absint( $request->get_param( 'order_id' ) );

		if ( '' === $tracking_number || '' === $status ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => 'tracking_number and status are required',
			), 400 );
		}

		$order    = null;
		$entry_id = null;

		if ( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				foreach ( WTM_Order_Tracking::get_entries( $order ) as $entry ) {
					if ( $entry['tracking_number'] === $tracking_number ) {
						$entry_id = $entry['id'];
						break;
					}
				}
			}
		}

		if ( ! $entry_id ) {
			$found = WTM_Order_Tracking::find_order_by_tracking_number( $tracking_number, $carrier );
			if ( $found ) {
				$order    = $found['order'];
				$entry_id = $found['entry_id'];
			}
		}

		if ( ! $order || ! $entry_id ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => 'No matching tracking entry found',
			), 404 );
		}

		$notify_statuses = apply_filters( 'wtm_webhook_notify_statuses', array( 'delivered', 'exception' ) );
		$notify           = in_array( $status, $notify_statuses, true );

		WTM_Order_Tracking::update_status( $order, $entry_id, $status, $notify );

		$order->add_order_note(
			sprintf(
				/* translators: 1: tracking number, 2: new status */
				esc_html__( 'Woo TrackMate GR webhook: tracking %1$s status updated to "%2$s".', 'woo-trackmate-gr' ),
				$tracking_number,
				$status
			)
		);

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	public static function get_secret() {
		$secret = get_option( 'wtm_webhook_secret', '' );
		if ( ! $secret ) {
			$secret = wp_generate_password( 32, false );
			update_option( 'wtm_webhook_secret', $secret );
		}
		return $secret;
	}

	public static function get_webhook_url( $carrier = 'generic' ) {
		return rest_url( self::NS . '/webhook/' . $carrier );
	}
}
