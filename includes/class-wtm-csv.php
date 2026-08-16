<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_CSV {

	public function __construct() {
		add_action( 'admin_post_wtm_export_csv', array( $this, 'handle_export' ) );
		add_action( 'admin_post_wtm_import_csv', array( $this, 'handle_import' ) );
	}

	public function handle_export() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'woo-trackmate-gr' ) );
		}
		check_admin_referer( 'wtm_export_csv' );

		$orders = wc_get_orders( array(
			'limit'      => -1,
			'meta_query' => array(
				array(
					'key'     => WTM_Order_Tracking::META_KEY,
					'compare' => 'EXISTS',
				),
			),
			'return'     => 'objects',
		) );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=woo-trackmate-gr-export-' . gmdate( 'Y-m-d' ) . '.csv' );

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'Order ID', 'Order Date', 'Customer Name', 'Customer Email', 'Carrier', 'Tracking Number', 'Tracking URL', 'Status', 'Date Added' ) );

		foreach ( $orders as $order ) {
			foreach ( WTM_Order_Tracking::get_entries( $order ) as $entry ) {
				fputcsv( $out, array(
					$order->get_order_number(),
					$order->get_date_created() ? $order->get_date_created()->date( 'Y-m-d' ) : '',
					trim( $order->get_formatted_billing_full_name() ),
					$order->get_billing_email(),
					WTM_Order_Tracking::carrier_label( $entry['carrier'] ),
					$entry['tracking_number'],
					$entry['tracking_url'],
					$entry['status'],
					gmdate( 'Y-m-d H:i', $entry['date_added'] ),
				) );
			}
		}

		fclose( $out );
		exit;
	}

	public function handle_import() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'woo-trackmate-gr' ) );
		}
		check_admin_referer( 'wtm_import_csv' );

		$redirect = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=wtm-settings&tab=import_export' );

		if ( empty( $_FILES['wtm_csv_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['wtm_csv_file']['tmp_name'] ) ) {
			wp_safe_redirect( add_query_arg( 'wtm_import', 'error', $redirect ) );
			exit;
		}

		$file = fopen( $_FILES['wtm_csv_file']['tmp_name'], 'r' );
		if ( ! $file ) {
			wp_safe_redirect( add_query_arg( 'wtm_import', 'error', $redirect ) );
			exit;
		}

		$header = fgetcsv( $file );
		if ( ! $header ) {
			fclose( $file );
			wp_safe_redirect( add_query_arg( 'wtm_import', 'error', $redirect ) );
			exit;
		}
		$map = array_flip( array_map( 'strtolower', array_map( 'trim', $header ) ) );

		$imported = 0;
		$skipped  = 0;

		while ( ( $row = fgetcsv( $file ) ) !== false ) {
			$order_id         = isset( $map['order id'], $row[ $map['order id'] ] ) ? absint( $row[ $map['order id'] ] ) : 0;
			$carrier_input    = isset( $map['carrier'], $row[ $map['carrier'] ] ) ? sanitize_text_field( $row[ $map['carrier'] ] ) : '';
			$tracking_number  = isset( $map['tracking number'], $row[ $map['tracking number'] ] ) ? sanitize_text_field( $row[ $map['tracking number'] ] ) : '';
			$notify           = isset( $map['notify'], $row[ $map['notify'] ] ) && in_array( strtolower( trim( $row[ $map['notify'] ] ) ), array( 'yes', '1', 'true' ), true );

			if ( ! $order_id || '' === $tracking_number ) {
				$skipped++;
				continue;
			}

			$carrier_slug = $this->resolve_carrier_slug( $carrier_input );
			if ( ! $carrier_slug ) {
				$skipped++;
				continue;
			}

			$entry_id = WTM_Order_Tracking::add_entry( $order_id, array(
				'carrier'         => $carrier_slug,
				'tracking_number' => $tracking_number,
				'notify'          => $notify,
			) );

			if ( $entry_id ) {
				$imported++;
			} else {
				$skipped++;
			}
		}
		fclose( $file );

		wp_safe_redirect( add_query_arg( array(
			'wtm_import' => 'success',
			'imported'   => $imported,
			'skipped'    => $skipped,
		), $redirect ) );
		exit;
	}

	private function resolve_carrier_slug( $input ) {
		$input = trim( $input );
		if ( '' === $input ) {
			return false;
		}
		$carriers = WTM_Carriers::get_all();
		$slug     = sanitize_title( $input );
		if ( isset( $carriers[ $slug ] ) ) {
			return $slug;
		}
		foreach ( $carriers as $s => $c ) {
			if ( 0 === strcasecmp( $c['name'], $input ) ) {
				return $s;
			}
		}
		return false;
	}

	public static function render_page() {
		?>
		<h2><?php esc_html_e( 'Export', 'woo-trackmate-gr' ); ?></h2>
		<p><?php esc_html_e( 'Download a CSV of every order that has tracking information.', 'woo-trackmate-gr' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'wtm_export_csv' ); ?>
			<input type="hidden" name="action" value="wtm_export_csv" />
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Export CSV', 'woo-trackmate-gr' ); ?></button>
		</form>

		<hr />

		<h2><?php esc_html_e( 'Import', 'woo-trackmate-gr' ); ?></h2>
		<p><?php esc_html_e( 'CSV columns: Order ID, Carrier (name or slug), Tracking Number, Notify (yes/no).', 'woo-trackmate-gr' ); ?></p>
		<?php if ( isset( $_GET['wtm_import'] ) ) : ?>
			<?php if ( 'success' === $_GET['wtm_import'] ) : ?>
				<div class="notice notice-success"><p>
					<?php
					printf(
						/* translators: 1: imported count, 2: skipped count */
						esc_html__( 'Import complete — %1$d added, %2$d skipped.', 'woo-trackmate-gr' ),
						isset( $_GET['imported'] ) ? absint( $_GET['imported'] ) : 0,
						isset( $_GET['skipped'] ) ? absint( $_GET['skipped'] ) : 0
					);
					?>
				</p></div>
			<?php else : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'Import failed — please check the file and try again.', 'woo-trackmate-gr' ); ?></p></div>
			<?php endif; ?>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<?php wp_nonce_field( 'wtm_import_csv' ); ?>
			<input type="hidden" name="action" value="wtm_import_csv" />
			<input type="file" name="wtm_csv_file" accept=".csv" required="required" />
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Import CSV', 'woo-trackmate-gr' ); ?></button>
		</form>
		<?php
	}
}
