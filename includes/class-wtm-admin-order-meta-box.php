<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_Admin_Order_Meta_Box {

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_wtm_add_tracking', array( $this, 'ajax_add_tracking' ) );
		add_action( 'wp_ajax_wtm_delete_tracking', array( $this, 'ajax_delete_tracking' ) );
		add_action( 'wp_ajax_wtm_resend_email', array( $this, 'ajax_resend_email' ) );
	}

	public function register() {
		add_meta_box(
			'wtm-order-tracking',
			__( 'Woo TrackMate GR — Tracking', 'woo-trackmate-gr' ),
			array( $this, 'render' ),
			wtm_get_order_screen_id(),
			'side',
			'default'
		);
	}

	public function enqueue( $hook ) {
		$screen = get_current_screen();
		$is_order_screen = $screen && in_array( $screen->id, array( wtm_get_order_screen_id(), wtm_orders_list_screen_id() ), true );
		if ( ! $is_order_screen ) {
			return;
		}

		wp_enqueue_style( 'wtm-admin', WTM_PLUGIN_URL . 'admin/css/wtm-admin.css', array(), WTM_VERSION );
		wp_enqueue_script( 'wtm-admin', WTM_PLUGIN_URL . 'admin/js/wtm-admin.js', array( 'jquery' ), WTM_VERSION, true );
		wp_localize_script( 'wtm-admin', 'WTM_Admin', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wtm_ajax_nonce' ),
			'i18n'    => array(
				'confirmDelete' => __( 'Remove this tracking entry?', 'woo-trackmate-gr' ),
				'selectCarrier' => __( 'Please choose a carrier and enter a tracking number.', 'woo-trackmate-gr' ),
			),
		) );
	}

	public function render( $post_or_order ) {
		$order = ( $post_or_order instanceof WP_Post ) ? wc_get_order( $post_or_order->ID ) : wc_get_order( $post_or_order );
		if ( ! $order ) {
			echo '<p>' . esc_html__( 'Order not found.', 'woo-trackmate-gr' ) . '</p>';
			return;
		}

		$entries  = WTM_Order_Tracking::get_entries( $order );
		$carriers = WTM_Carriers::get_options_for_select();
		$items    = $order->get_items();

		echo '<div class="wtm-meta-box" data-order-id="' . esc_attr( $order->get_id() ) . '">';
		echo '<div class="wtm-entries-list">';
		include WTM_PLUGIN_DIR . 'templates/meta-box-tracking-list.php';
		echo '</div>';
		include WTM_PLUGIN_DIR . 'templates/meta-box-tracking-form.php';
		echo '</div>';
	}

	private function check_permission( $order_id ) {
		return $order_id && current_user_can( 'edit_shop_order', $order_id );
	}

	public function ajax_add_tracking() {
		check_ajax_referer( 'wtm_ajax_nonce', 'nonce' );

		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		if ( ! $this->check_permission( $order_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'woo-trackmate-gr' ) ), 403 );
		}

		$carrier         = isset( $_POST['carrier'] ) ? sanitize_text_field( wp_unslash( $_POST['carrier'] ) ) : '';
		$tracking_number = isset( $_POST['tracking_number'] ) ? sanitize_text_field( wp_unslash( $_POST['tracking_number'] ) ) : '';
		$item_ids        = isset( $_POST['item_ids'] ) ? array_map( 'absint', (array) $_POST['item_ids'] ) : array();
		$notify          = ! empty( $_POST['notify'] );

		$entry_id = WTM_Order_Tracking::add_entry( $order_id, array(
			'carrier'         => $carrier,
			'tracking_number' => $tracking_number,
			'item_ids'        => $item_ids,
			'notify'          => $notify,
		) );

		if ( ! $entry_id ) {
			wp_send_json_error( array( 'message' => __( 'Please choose a carrier and enter a tracking number.', 'woo-trackmate-gr' ) ) );
		}

		wp_send_json_success( array( 'html' => $this->render_list_html( $order_id ) ) );
	}

	public function ajax_delete_tracking() {
		check_ajax_referer( 'wtm_ajax_nonce', 'nonce' );

		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		if ( ! $this->check_permission( $order_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'woo-trackmate-gr' ) ), 403 );
		}

		$entry_id = isset( $_POST['entry_id'] ) ? sanitize_text_field( wp_unslash( $_POST['entry_id'] ) ) : '';
		WTM_Order_Tracking::delete_entry( $order_id, $entry_id );

		wp_send_json_success( array( 'html' => $this->render_list_html( $order_id ) ) );
	}

	public function ajax_resend_email() {
		check_ajax_referer( 'wtm_ajax_nonce', 'nonce' );

		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		if ( ! $this->check_permission( $order_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'woo-trackmate-gr' ) ), 403 );
		}

		$entry_id = isset( $_POST['entry_id'] ) ? sanitize_text_field( wp_unslash( $_POST['entry_id'] ) ) : '';
		$order    = wc_get_order( $order_id );
		$entry    = WTM_Order_Tracking::get_entry( $order_id, $entry_id );

		if ( ! $entry ) {
			wp_send_json_error( array( 'message' => __( 'Tracking entry not found.', 'woo-trackmate-gr' ) ) );
		}

		WTM_Order_Tracking::mark_notified( $order_id, $entry_id );
		do_action( 'wtm_tracking_added', $order, $entry );

		wp_send_json_success( array( 'message' => __( 'Tracking email sent.', 'woo-trackmate-gr' ) ) );
	}

	private function render_list_html( $order_id ) {
		$order   = wc_get_order( $order_id );
		$entries = WTM_Order_Tracking::get_entries( $order );
		$items   = $order->get_items();

		ob_start();
		include WTM_PLUGIN_DIR . 'templates/meta-box-tracking-list.php';
		return ob_get_clean();
	}
}
