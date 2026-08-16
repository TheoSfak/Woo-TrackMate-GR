<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_Order_Tracking {

	const META_KEY = '_wtm_tracking_items';

	public static function get_entries( $order ) {
		$order = wc_get_order( $order );
		if ( ! $order ) {
			return array();
		}
		$entries = $order->get_meta( self::META_KEY, true );
		return is_array( $entries ) ? $entries : array();
	}

	public static function get_entry( $order, $entry_id ) {
		$entries = self::get_entries( $order );
		return isset( $entries[ $entry_id ] ) ? $entries[ $entry_id ] : null;
	}

	public static function add_entry( $order, $args ) {
		$order = wc_get_order( $order );
		if ( ! $order ) {
			return false;
		}

		$defaults = array(
			'carrier'         => '',
			'custom_number'   => '',
			'tracking_number' => '',
			'item_ids'        => array(),
			'status'          => 'shipped',
			'notify'          => false,
		);
		$args = wp_parse_args( $args, $defaults );

		if ( '' === trim( (string) $args['tracking_number'] ) || '' === $args['carrier'] ) {
			return false;
		}

		$entry_id = 'wtm_' . wp_generate_password( 12, false );
		$entry    = array(
			'id'              => $entry_id,
			'carrier'         => sanitize_text_field( $args['carrier'] ),
			'tracking_number' => sanitize_text_field( $args['tracking_number'] ),
			'tracking_url'    => WTM_Carriers::build_tracking_url( $args['carrier'], $args['tracking_number'] ),
			'item_ids'        => array_map( 'absint', (array) $args['item_ids'] ),
			'status'          => sanitize_key( $args['status'] ),
			'date_added'      => time(),
			'notified'        => false,
		);

		$entries             = self::get_entries( $order );
		$entries[ $entry_id ] = $entry;
		$order->update_meta_data( self::META_KEY, $entries );
		$order->save();

		$order->add_order_note(
			sprintf(
				/* translators: 1: carrier name, 2: tracking number */
				esc_html__( 'Tracking added via Woo TrackMate GR — %1$s: %2$s', 'woo-trackmate-gr' ),
				self::carrier_label( $entry['carrier'] ),
				$entry['tracking_number']
			)
		);

		if ( ! empty( $args['notify'] ) ) {
			self::mark_notified( $order, $entry_id );
			do_action( 'wtm_tracking_added', $order, $entry );
		}

		do_action( 'wtm_tracking_saved', $order, $entry );

		return $entry_id;
	}

	public static function update_status( $order, $entry_id, $status, $notify = false ) {
		$order = wc_get_order( $order );
		if ( ! $order ) {
			return false;
		}
		$entries = self::get_entries( $order );
		if ( ! isset( $entries[ $entry_id ] ) ) {
			return false;
		}
		$entries[ $entry_id ]['status'] = sanitize_key( $status );
		$order->update_meta_data( self::META_KEY, $entries );
		$order->save();

		if ( $notify ) {
			do_action( 'wtm_tracking_status_updated', $order, $entries[ $entry_id ] );
		}

		return true;
	}

	public static function save_cod_reconciliation( $order, $entry_id, $remitted_amount, $status, $diff ) {
		$order = wc_get_order( $order );
		if ( ! $order ) {
			return false;
		}
		$entries = self::get_entries( $order );
		if ( ! isset( $entries[ $entry_id ] ) ) {
			return false;
		}

		$entries[ $entry_id ]['cod_remitted_amount'] = (float) $remitted_amount;
		$entries[ $entry_id ]['cod_status']          = sanitize_key( $status );
		$entries[ $entry_id ]['cod_diff']            = (float) $diff;
		$entries[ $entry_id ]['cod_reconciled_date'] = time();

		$order->update_meta_data( self::META_KEY, $entries );
		$order->save();

		do_action( 'wtm_cod_reconciled', $order, $entries[ $entry_id ] );

		return true;
	}

	public static function mark_notified( $order, $entry_id ) {
		$order = wc_get_order( $order );
		if ( ! $order ) {
			return;
		}
		$entries = self::get_entries( $order );
		if ( isset( $entries[ $entry_id ] ) ) {
			$entries[ $entry_id ]['notified'] = true;
			$order->update_meta_data( self::META_KEY, $entries );
			$order->save();
		}
	}

	public static function delete_entry( $order, $entry_id ) {
		$order = wc_get_order( $order );
		if ( ! $order ) {
			return false;
		}
		$entries = self::get_entries( $order );
		if ( ! isset( $entries[ $entry_id ] ) ) {
			return false;
		}
		unset( $entries[ $entry_id ] );
		$order->update_meta_data( self::META_KEY, $entries );
		$order->save();
		return true;
	}

	public static function carrier_label( $slug ) {
		$carrier = WTM_Carriers::get( $slug );
		if ( ! $carrier ) {
			return $slug;
		}
		return wtm_translate( 'carrier_name_' . $slug, $carrier['name'] );
	}

	public static function find_order_by_tracking_number( $tracking_number, $carrier_slug = '' ) {
		global $wpdb;

		$tracking_number = sanitize_text_field( $tracking_number );
		if ( '' === $tracking_number ) {
			return false;
		}

		$hpos_enabled = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

		$meta_table  = $hpos_enabled ? $wpdb->prefix . 'wc_orders_meta' : $wpdb->postmeta;
		$id_column   = $hpos_enabled ? 'order_id' : 'post_id';

		$sql = "SELECT {$id_column}, meta_value FROM {$meta_table} WHERE meta_key = %s AND meta_value LIKE %s";
		$like = '%' . $wpdb->esc_like( $tracking_number ) . '%';
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, self::META_KEY, $like ) );

		foreach ( $rows as $row ) {
			$entries = maybe_unserialize( $row->meta_value );
			if ( ! is_array( $entries ) ) {
				continue;
			}
			foreach ( $entries as $entry ) {
				if ( isset( $entry['tracking_number'] ) && $entry['tracking_number'] === $tracking_number ) {
					if ( $carrier_slug && $entry['carrier'] !== $carrier_slug ) {
						continue;
					}
					$order = wc_get_order( $row->{$id_column} );
					if ( $order ) {
						return array(
							'order'    => $order,
							'entry_id' => $entry['id'],
						);
					}
				}
			}
		}

		return false;
	}
}
