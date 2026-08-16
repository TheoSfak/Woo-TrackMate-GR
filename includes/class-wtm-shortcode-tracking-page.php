<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_Shortcode_Tracking_Page {

	public function __construct() {
		add_shortcode( 'wtm_track_order', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ) );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_my_account_tracking' ) );
		add_filter( 'woocommerce_account_orders_columns', array( $this, 'add_orders_list_column' ) );
		add_action( 'woocommerce_my_account_my_orders_column_order-tracking', array( $this, 'render_orders_list_column' ) );
	}

	public function maybe_enqueue() {
		global $post;

		$has_shortcode = is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'wtm_track_order' );
		$is_account_ctx = function_exists( 'is_account_page' ) && is_account_page();

		if ( ! $has_shortcode && ! $is_account_ctx ) {
			return;
		}

		wp_enqueue_style( 'wtm-public', WTM_PLUGIN_URL . 'public/css/wtm-public.css', array(), WTM_VERSION );

		if ( $has_shortcode ) {
			$site_key = get_option( 'wtm_recaptcha_site_key', '' );
			if ( $site_key ) {
				wp_enqueue_script( 'wtm-recaptcha', 'https://www.google.com/recaptcha/api.js', array(), null, true );
			}
		}
	}

	public function render_my_account_tracking( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$entries = WTM_Order_Tracking::get_entries( $order );
		if ( empty( $entries ) ) {
			return;
		}

		include WTM_PLUGIN_DIR . 'templates/my-account-tracking.php';
	}

	public function add_orders_list_column( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'order-actions' === $key ) {
				$new['order-tracking'] = __( 'Tracking', 'woo-trackmate-gr' );
			}
			$new[ $key ] = $label;
		}
		if ( ! isset( $new['order-tracking'] ) ) {
			$new['order-tracking'] = __( 'Tracking', 'woo-trackmate-gr' );
		}
		return $new;
	}

	public function render_orders_list_column( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$entries = WTM_Order_Tracking::get_entries( $order );
		if ( empty( $entries ) ) {
			echo '&mdash;';
			return;
		}

		foreach ( $entries as $entry ) {
			$carrier_name = WTM_Order_Tracking::carrier_label( $entry['carrier'] );
			if ( ! empty( $entry['tracking_url'] ) ) {
				printf(
					'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a><br />',
					esc_url( $entry['tracking_url'] ),
					esc_html( $carrier_name . ': ' . $entry['tracking_number'] )
				);
			} else {
				echo esc_html( $carrier_name . ': ' . $entry['tracking_number'] ) . '<br />';
			}
		}
	}

	public function render( $atts ) {
		$result = null;
		$error  = '';

		if ( isset( $_POST['wtm_track_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wtm_track_nonce'] ) ), 'wtm_track_order' ) ) {
			$order_id_raw    = isset( $_POST['wtm_order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['wtm_order_id'] ) ) : '';
			$email           = isset( $_POST['wtm_email'] ) ? sanitize_email( wp_unslash( $_POST['wtm_email'] ) ) : '';
			$recaptcha_token = isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : '';

			if ( ! wtm_verify_recaptcha( $recaptcha_token ) ) {
				$error = __( 'Please confirm you are not a robot.', 'woo-trackmate-gr' );
			} else {
				$order = $this->find_order( $order_id_raw, $email );
				if ( $order ) {
					$result = $order;
				} else {
					$error = __( 'We could not find an order matching those details. Please check the order number and email address.', 'woo-trackmate-gr' );
				}
			}
		}

		$site_key = get_option( 'wtm_recaptcha_site_key', '' );

		ob_start();
		include WTM_PLUGIN_DIR . 'templates/tracking-page.php';
		return ob_get_clean();
	}

	private function find_order( $order_id_raw, $email ) {
		$order_id = (int) preg_replace( '/[^0-9]/', '', $order_id_raw );
		if ( ! $order_id || ! $email ) {
			return false;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return false;
		}
		if ( strtolower( $order->get_billing_email() ) !== strtolower( $email ) ) {
			return false;
		}
		return $order;
	}
}
