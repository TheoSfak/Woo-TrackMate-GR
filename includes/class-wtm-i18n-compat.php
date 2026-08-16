<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_I18n_Compat {

	const CONTEXT = 'Woo TrackMate GR';

	public function __construct() {
		add_action( 'init', array( $this, 'register_strings' ), 20 );
	}

	public function register_strings() {
		if ( ! wtm_wpml_active() && ! wtm_polylang_active() ) {
			return;
		}

		foreach ( WTM_Carriers::get_all() as $slug => $carrier ) {
			$this->register( 'carrier_name_' . $slug, $carrier['name'] );
		}

		$email = get_option( 'woocommerce_wtm_tracking_added_settings', array() );
		if ( is_array( $email ) ) {
			foreach ( array( 'subject', 'heading', 'content', 'additional_content' ) as $field ) {
				if ( ! empty( $email[ $field ] ) ) {
					$this->register( 'email_' . $field, $email[ $field ] );
				}
			}
		}
	}

	private function register( $name, $value ) {
		if ( '' === trim( (string) $value ) ) {
			return;
		}
		if ( wtm_wpml_active() ) {
			do_action( 'wpml_register_string', $value, $name, self::CONTEXT );
		}
		if ( wtm_polylang_active() ) {
			pll_register_string( $name, $value, self::CONTEXT );
		}
	}
}
