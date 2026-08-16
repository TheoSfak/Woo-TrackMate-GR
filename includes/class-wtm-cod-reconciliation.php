<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_COD_Reconciliation {

	const AMOUNT_TOLERANCE = 0.02;

	public function __construct() {
		add_action( 'admin_post_wtm_import_cod_reconciliation', array( $this, 'handle_import' ) );
		add_action( 'admin_post_wtm_export_cod_reconciliation', array( $this, 'handle_export' ) );
	}

	public function handle_import() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'woo-trackmate-gr' ) );
		}
		check_admin_referer( 'wtm_import_cod_reconciliation' );

		$redirect = admin_url( 'admin.php?page=' . WTM_Admin_Settings::MENU_SLUG . '&tab=cod_reconciliation' );

		if ( empty( $_FILES['wtm_recon_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['wtm_recon_file']['tmp_name'] ) ) {
			wp_safe_redirect( add_query_arg( 'wtm_recon', 'error', $redirect ) );
			exit;
		}

		$file = fopen( $_FILES['wtm_recon_file']['tmp_name'], 'r' );
		if ( ! $file ) {
			wp_safe_redirect( add_query_arg( 'wtm_recon', 'error', $redirect ) );
			exit;
		}

		$header = fgetcsv( $file );
		if ( ! $header ) {
			fclose( $file );
			wp_safe_redirect( add_query_arg( 'wtm_recon', 'error', $redirect ) );
			exit;
		}
		$map = array_flip( array_map( 'strtolower', array_map( 'trim', $header ) ) );

		$auto_deliver = 'yes' === get_option( 'wtm_auto_deliver_on_settled', 'yes' );

		$settled   = 0;
		$differs   = 0;
		$unmatched = 0;

		while ( ( $row = fgetcsv( $file ) ) !== false ) {
			$tracking_number = isset( $map['tracking number'], $row[ $map['tracking number'] ] ) ? sanitize_text_field( trim( $row[ $map['tracking number'] ] ) ) : '';
			$amount_raw      = isset( $map['amount'], $row[ $map['amount'] ] ) ? $row[ $map['amount'] ] : '';

			if ( '' === $tracking_number ) {
				continue;
			}

			$amount = self::parse_amount( $amount_raw );
			if ( null === $amount ) {
				continue;
			}

			$found = WTM_Order_Tracking::find_order_by_tracking_number( $tracking_number );
			if ( ! $found ) {
				$unmatched++;
				continue;
			}

			$order  = $found['order'];
			$diff   = round( $amount - (float) $order->get_total(), 2 );
			$status = ( abs( $diff ) <= self::AMOUNT_TOLERANCE ) ? 'settled' : 'differs';

			WTM_Order_Tracking::save_cod_reconciliation( $order, $found['entry_id'], $amount, $status, $diff );

			if ( 'settled' === $status ) {
				if ( $auto_deliver ) {
					WTM_Order_Tracking::update_status( $order, $found['entry_id'], 'delivered', false );
				}
				$settled++;
			} else {
				$differs++;
			}
		}
		fclose( $file );

		wp_safe_redirect( add_query_arg( array(
			'wtm_recon' => 'success',
			'settled'   => $settled,
			'differs'   => $differs,
			'unmatched' => $unmatched,
		), $redirect ) );
		exit;
	}

	/**
	 * Accepts amounts written with a dot or a comma as the decimal separator
	 * (e.g. "38.50" or "38,50", with or without "1.234,56"-style thousands).
	 */
	public static function parse_amount( $raw ) {
		$raw = trim( (string) $raw );
		$raw = preg_replace( '/[^0-9,.\-]/', '', $raw );
		if ( '' === $raw ) {
			return null;
		}

		if ( false !== strpos( $raw, ',' ) && false !== strpos( $raw, '.' ) ) {
			if ( strrpos( $raw, ',' ) > strrpos( $raw, '.' ) ) {
				$raw = str_replace( '.', '', $raw );
				$raw = str_replace( ',', '.', $raw );
			} else {
				$raw = str_replace( ',', '', $raw );
			}
		} elseif ( false !== strpos( $raw, ',' ) ) {
			$raw = str_replace( ',', '.', $raw );
		}

		return is_numeric( $raw ) ? round( (float) $raw, 2 ) : null;
	}

	public static function get_rows() {
		$orders = wc_get_orders( array(
			'limit'          => -1,
			'payment_method' => 'cod',
			'meta_query'     => array(
				array(
					'key'     => WTM_Order_Tracking::META_KEY,
					'compare' => 'EXISTS',
				),
			),
			'return'         => 'objects',
		) );

		$rows = array();
		foreach ( $orders as $order ) {
			foreach ( WTM_Order_Tracking::get_entries( $order ) as $entry ) {
				$rows[] = array(
					'order' => $order,
					'entry' => $entry,
				);
			}
		}

		usort(
			$rows,
			function( $a, $b ) {
				$a_done = ! empty( $a['entry']['cod_status'] );
				$b_done = ! empty( $b['entry']['cod_status'] );
				if ( $a_done === $b_done ) {
					return 0;
				}
				return $a_done ? 1 : -1;
			}
		);

		return $rows;
	}

	public function handle_export() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'woo-trackmate-gr' ) );
		}
		check_admin_referer( 'wtm_export_cod_reconciliation' );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=wtm-cod-reconciliation-' . gmdate( 'Y-m-d' ) . '.csv' );

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'Order ID', 'Carrier', 'Tracking Number', 'Order Total', 'Remitted Amount', 'Difference', 'Status', 'Reconciled Date' ) );

		foreach ( self::get_rows() as $row ) {
			$order = $row['order'];
			$entry = $row['entry'];
			fputcsv( $out, array(
				$order->get_order_number(),
				WTM_Order_Tracking::carrier_label( $entry['carrier'] ),
				$entry['tracking_number'],
				wc_format_decimal( $order->get_total(), 2 ),
				isset( $entry['cod_remitted_amount'] ) ? wc_format_decimal( $entry['cod_remitted_amount'], 2 ) : '',
				isset( $entry['cod_diff'] ) ? wc_format_decimal( $entry['cod_diff'], 2 ) : '',
				isset( $entry['cod_status'] ) ? $entry['cod_status'] : 'pending',
				! empty( $entry['cod_reconciled_date'] ) ? gmdate( 'Y-m-d H:i', $entry['cod_reconciled_date'] ) : '',
			) );
		}

		fclose( $out );
		exit;
	}

	public static function render_page() {
		?>
		<h2><?php esc_html_e( 'COD Reconciliation', 'woo-trackmate-gr' ); ?></h2>
		<p><?php esc_html_e( 'Upload the cash-on-delivery settlement report your courier sends you, and Woo TrackMate GR will match it against your COD orders by tracking number.', 'woo-trackmate-gr' ); ?></p>
		<p class="description">
			<?php esc_html_e( 'CSV columns: Tracking Number, Amount. Save the courier\'s file as CSV first if it arrives as Excel — amounts may use a comma or a dot as the decimal separator.', 'woo-trackmate-gr' ); ?>
		</p>

		<?php self::maybe_render_notice(); ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<?php wp_nonce_field( 'wtm_import_cod_reconciliation' ); ?>
			<input type="hidden" name="action" value="wtm_import_cod_reconciliation" />
			<input type="file" name="wtm_recon_file" accept=".csv" required="required" />
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Import & reconcile', 'woo-trackmate-gr' ); ?></button>
		</form>

		<h3><?php esc_html_e( 'Reconciliation report', 'woo-trackmate-gr' ); ?></h3>

		<?php $rows = self::get_rows(); ?>

		<?php if ( empty( $rows ) ) : ?>
			<p><?php esc_html_e( 'No COD orders with tracking numbers yet.', 'woo-trackmate-gr' ); ?></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:10px;">
				<?php wp_nonce_field( 'wtm_export_cod_reconciliation' ); ?>
				<input type="hidden" name="action" value="wtm_export_cod_reconciliation" />
				<button type="submit" class="button"><?php esc_html_e( 'Export report as CSV', 'woo-trackmate-gr' ); ?></button>
			</form>

			<table class="widefat striped wtm-recon-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Order', 'woo-trackmate-gr' ); ?></th>
						<th><?php esc_html_e( 'Carrier', 'woo-trackmate-gr' ); ?></th>
						<th><?php esc_html_e( 'Tracking #', 'woo-trackmate-gr' ); ?></th>
						<th><?php esc_html_e( 'Order total', 'woo-trackmate-gr' ); ?></th>
						<th><?php esc_html_e( 'Remitted', 'woo-trackmate-gr' ); ?></th>
						<th><?php esc_html_e( 'Status', 'woo-trackmate-gr' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<?php
						$order  = $row['order'];
						$entry  = $row['entry'];
						$status = isset( $entry['cod_status'] ) ? $entry['cod_status'] : 'pending';
						?>
						<tr>
							<td><a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a></td>
							<td><?php echo esc_html( WTM_Order_Tracking::carrier_label( $entry['carrier'] ) ); ?></td>
							<td><?php echo esc_html( $entry['tracking_number'] ); ?></td>
							<td><?php echo wc_price( $order->get_total() ); ?></td>
							<td><?php echo isset( $entry['cod_remitted_amount'] ) ? wc_price( $entry['cod_remitted_amount'] ) : '&mdash;'; ?></td>
							<td>
								<?php if ( 'settled' === $status ) : ?>
									<span class="wtm-recon-pill wtm-recon-settled"><?php esc_html_e( 'Settled', 'woo-trackmate-gr' ); ?></span>
								<?php elseif ( 'differs' === $status ) : ?>
									<span class="wtm-recon-pill wtm-recon-differs">
										<?php
										printf(
											/* translators: %s: signed amount difference */
											esc_html__( 'Differs (%s)', 'woo-trackmate-gr' ),
											esc_html( ( $entry['cod_diff'] > 0 ? '+' : '' ) . wc_format_decimal( $entry['cod_diff'], 2 ) )
										);
										?>
									</span>
								<?php else : ?>
									<span class="wtm-recon-pill wtm-recon-pending"><?php esc_html_e( 'Not yet reconciled', 'woo-trackmate-gr' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'A "Differs" amount is often the courier\'s commission or shipping fee deducted at source — check your contract terms before treating it as an error. Orders with more than one tracking entry are each compared against the full order total.', 'woo-trackmate-gr' ); ?></p>
		<?php endif; ?>
		<?php
	}

	private static function maybe_render_notice() {
		if ( empty( $_GET['wtm_recon'] ) ) {
			return;
		}
		if ( 'success' === $_GET['wtm_recon'] ) {
			printf(
				'<div class="notice notice-success"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: settled count, 2: differs count, 3: unmatched count */
						__( 'Reconciliation complete — %1$d settled, %2$d differ, %3$d not matched to an order.', 'woo-trackmate-gr' ),
						isset( $_GET['settled'] ) ? absint( $_GET['settled'] ) : 0,
						isset( $_GET['differs'] ) ? absint( $_GET['differs'] ) : 0,
						isset( $_GET['unmatched'] ) ? absint( $_GET['unmatched'] ) : 0
					)
				)
			);
		} else {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Import failed — please check the file and try again.', 'woo-trackmate-gr' ) . '</p></div>';
		}
	}
}
