<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_Admin_Orders_List {

	private $hpos;

	public function __construct() {
		$this->hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

		if ( $this->hpos ) {
			add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_column' ) );
			add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'render_column_hpos' ), 10, 2 );
		} else {
			add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_column' ) );
			add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_column_legacy' ), 10, 2 );
		}

		add_action( 'wp_ajax_wtm_quickadd_tracking', array( $this, 'ajax_quickadd' ) );
	}

	public function add_column( $columns ) {
		$columns['wtm_tracking'] = __( 'Tracking', 'woo-trackmate-gr' );
		return $columns;
	}

	public function render_column_hpos( $column, $order ) {
		if ( 'wtm_tracking' !== $column ) {
			return;
		}
		$this->render_column_content( $order );
	}

	public function render_column_legacy( $column, $post_id ) {
		if ( 'wtm_tracking' !== $column ) {
			return;
		}
		$order = wc_get_order( $post_id );
		if ( $order ) {
			$this->render_column_content( $order );
		}
	}

	private function render_column_content( $order ) {
		$entries  = WTM_Order_Tracking::get_entries( $order );
		$carriers = WTM_Carriers::get_options_for_select();
		include WTM_PLUGIN_DIR . 'templates/orders-list-column.php';
	}

	public function ajax_quickadd() {
		check_ajax_referer( 'wtm_ajax_nonce', 'nonce' );

		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		if ( ! $order_id || ! current_user_can( 'edit_shop_order', $order_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'woo-trackmate-gr' ) ), 403 );
		}

		$carrier = isset( $_POST['carrier'] ) ? sanitize_text_field( wp_unslash( $_POST['carrier'] ) ) : '';
		$number  = isset( $_POST['tracking_number'] ) ? sanitize_text_field( wp_unslash( $_POST['tracking_number'] ) ) : '';
		$notify  = ! empty( $_POST['notify'] );

		$entry_id = WTM_Order_Tracking::add_entry( $order_id, array(
			'carrier'         => $carrier,
			'tracking_number' => $number,
			'notify'          => $notify,
		) );

		if ( ! $entry_id ) {
			wp_send_json_error( array( 'message' => __( 'Please choose a carrier and enter a tracking number.', 'woo-trackmate-gr' ) ) );
		}

		$order    = wc_get_order( $order_id );
		$entries  = WTM_Order_Tracking::get_entries( $order );
		$carriers = WTM_Carriers::get_options_for_select();

		ob_start();
		include WTM_PLUGIN_DIR . 'templates/orders-list-column.php';
		$html = ob_get_clean();

		wp_send_json_success( array( 'html' => $html ) );
	}
}
