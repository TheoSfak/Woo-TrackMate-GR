<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_Carriers {

	const OPTION_KEY = 'wtm_carriers';

	public static function default_carriers() {
		return array(
			'acs'            => array(
				'name'         => 'ACS Courier',
				'url_template' => 'https://www.acscourier.net/el/myacs/anafores-apostolwn/anazitisi-apostolwn/?trackingNumber={tracking_number}',
				'builtin'      => true,
			),
			'geniki'         => array(
				'name'         => 'Γενική Ταχυδρομική',
				'url_template' => 'https://www.taxydromiki.com/track/{tracking_number}',
				'builtin'      => true,
			),
			'elta-courier'   => array(
				'name'         => 'ΕΛΤΑ Courier',
				'url_template' => 'https://www.elta-courier.gr/search?br={tracking_number}',
				'builtin'      => true,
			),
			'speedex'        => array(
				'name'         => 'Speedex',
				'url_template' => 'https://www.speedex.gr/isapohi.asp?voucher_code={tracking_number}',
				'builtin'      => true,
			),
			'courier-center' => array(
				'name'         => 'Courier Center',
				'url_template' => 'https://www.courier.gr/track/result?tracknr={tracking_number}',
				'builtin'      => true,
			),
			'easy-mail'      => array(
				'name'         => 'Easy Mail',
				'url_template' => 'https://trackntrace.easymail.gr/{tracking_number}',
				'builtin'      => true,
			),
		);
	}

	public static function seed_defaults() {
		if ( false === get_option( self::OPTION_KEY, false ) ) {
			update_option( self::OPTION_KEY, self::default_carriers() );
		}
	}

	public static function get_all() {
		$carriers = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $carriers ) || empty( $carriers ) ) {
			$carriers = self::default_carriers();
			update_option( self::OPTION_KEY, $carriers );
		}
		return $carriers;
	}

	public static function get( $slug ) {
		$carriers = self::get_all();
		return isset( $carriers[ $slug ] ) ? $carriers[ $slug ] : null;
	}

	public static function save( $slug, $name, $url_template, $builtin = false ) {
		$carriers = self::get_all();
		$slug     = sanitize_title( $slug );

		if ( empty( $slug ) || empty( $name ) ) {
			return false;
		}

		$carriers[ $slug ] = array(
			'name'         => sanitize_text_field( $name ),
			'url_template' => esc_url_raw( $url_template ),
			'builtin'      => (bool) ( $builtin || ( isset( $carriers[ $slug ] ) && ! empty( $carriers[ $slug ]['builtin'] ) ) ),
		);
		update_option( self::OPTION_KEY, $carriers );
		return $slug;
	}

	public static function delete( $slug ) {
		$carriers = self::get_all();
		if ( ! empty( $carriers[ $slug ]['builtin'] ) ) {
			return false;
		}
		unset( $carriers[ $slug ] );
		update_option( self::OPTION_KEY, $carriers );
		return true;
	}

	public static function build_tracking_url( $slug, $tracking_number ) {
		$carrier = self::get( $slug );
		if ( ! $carrier || empty( $carrier['url_template'] ) || '' === trim( (string) $tracking_number ) ) {
			return '';
		}
		return str_replace( '{tracking_number}', rawurlencode( $tracking_number ), $carrier['url_template'] );
	}

	public static function get_options_for_select() {
		$out = array();
		foreach ( self::get_all() as $slug => $carrier ) {
			$out[ $slug ] = wtm_translate( 'carrier_name_' . $slug, $carrier['name'] );
		}
		return $out;
	}
}
