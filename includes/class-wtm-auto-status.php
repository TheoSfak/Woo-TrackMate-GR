<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_Auto_Status {

	public function __construct() {
		add_action( 'wtm_tracking_saved', array( $this, 'maybe_complete_order' ), 10, 2 );
	}

	public function maybe_complete_order( $order, $entry ) {
		if ( 'yes' !== get_option( 'wtm_auto_complete_on_tracking', 'yes' ) ) {
			return;
		}

		$order = wc_get_order( $order );
		if ( ! $order ) {
			return;
		}

		$skip_statuses = apply_filters( 'wtm_auto_complete_skip_statuses', array( 'completed', 'cancelled', 'refunded', 'failed', 'trash' ) );
		if ( in_array( $order->get_status(), $skip_statuses, true ) ) {
			return;
		}

		$order->update_status(
			'completed',
			__( 'Woo TrackMate GR: order automatically marked as Completed after tracking was added.', 'woo-trackmate-gr' )
		);
	}
}
