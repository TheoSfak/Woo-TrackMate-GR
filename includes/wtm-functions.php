<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wtm_get_order_screen_id() {
	if ( function_exists( 'wc_get_page_screen_id' ) ) {
		return wc_get_page_screen_id( 'shop-order' );
	}
	return 'shop_order';
}

function wtm_orders_list_screen_id() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
		return wc_get_page_screen_id( 'shop-order' );
	}
	return 'edit-shop_order';
}

function wtm_replace_shortcodes( $content, $order, $tracking = array() ) {
	if ( ! $order instanceof WC_Order ) {
		return $content;
	}

	$carrier       = ! empty( $tracking['carrier'] ) ? WTM_Carriers::get( $tracking['carrier'] ) : null;
	$carrier_name  = $carrier ? $carrier['name'] : '';
	$tracking_num  = isset( $tracking['tracking_number'] ) ? $tracking['tracking_number'] : '';
	$tracking_url  = isset( $tracking['tracking_url'] ) ? $tracking['tracking_url'] : '';

	$replacements = array(
		'{customer_name}'    => trim( $order->get_formatted_billing_full_name() ),
		'{order_id}'         => $order->get_order_number(),
		'{order_date}'       => wc_format_datetime( $order->get_date_created() ),
		'{shipping_address}' => $order->get_formatted_shipping_address() ? $order->get_formatted_shipping_address() : $order->get_formatted_billing_address(),
		'{carrier_name}'     => $carrier_name,
		'{tracking_number}'  => $tracking_num,
		'{tracking_url}'     => $tracking_url,
		'{site_title}'       => get_bloginfo( 'name' ),
	);

	return str_replace( array_keys( $replacements ), array_values( $replacements ), $content );
}

function wtm_wpml_active() {
	return defined( 'ICL_SITEPRESS_VERSION' ) || has_action( 'wpml_register_string' );
}

function wtm_polylang_active() {
	return function_exists( 'pll_register_string' );
}

function wtm_translate( $name, $value, $context = 'Woo TrackMate GR' ) {
	if ( '' === trim( (string) $value ) ) {
		return $value;
	}
	if ( wtm_wpml_active() ) {
		return apply_filters( 'wpml_translate_single_string', $value, $context, $name );
	}
	if ( wtm_polylang_active() && function_exists( 'pll__' ) ) {
		return pll__( $value );
	}
	return $value;
}

function wtm_verify_recaptcha( $token ) {
	$secret = get_option( 'wtm_recaptcha_secret_key', '' );
	if ( empty( $secret ) ) {
		return true;
	}
	if ( empty( $token ) ) {
		return false;
	}

	$response = wp_remote_post( 'https://www.google.com/recaptcha/api/siteverify', array(
		'body' => array(
			'secret'   => $secret,
			'response' => $token,
			'remoteip' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
		),
		'timeout' => 10,
	) );

	if ( is_wp_error( $response ) ) {
		return false;
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	return ! empty( $body['success'] );
}
