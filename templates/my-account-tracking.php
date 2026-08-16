<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="woocommerce-order-tracking wtm-my-account-tracking">
	<h2><?php esc_html_e( 'Shipment tracking', 'woo-trackmate-gr' ); ?></h2>
	<table class="woocommerce-table shop_table wtm-my-account-tracking-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Carrier', 'woo-trackmate-gr' ); ?></th>
				<th><?php esc_html_e( 'Tracking number', 'woo-trackmate-gr' ); ?></th>
				<th><?php esc_html_e( 'Status', 'woo-trackmate-gr' ); ?></th>
				<th>&nbsp;</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $entries as $entry ) : ?>
				<?php $carrier_name = WTM_Order_Tracking::carrier_label( $entry['carrier'] ); ?>
				<tr>
					<td data-title="<?php esc_attr_e( 'Carrier', 'woo-trackmate-gr' ); ?>"><?php echo esc_html( $carrier_name ); ?></td>
					<td data-title="<?php esc_attr_e( 'Tracking number', 'woo-trackmate-gr' ); ?>"><?php echo esc_html( $entry['tracking_number'] ); ?></td>
					<td data-title="<?php esc_attr_e( 'Status', 'woo-trackmate-gr' ); ?>">
						<span class="wtm-status wtm-status-<?php echo esc_attr( $entry['status'] ); ?>"><?php echo esc_html( ucfirst( $entry['status'] ) ); ?></span>
					</td>
					<td data-title="">
						<?php if ( ! empty( $entry['tracking_url'] ) ) : ?>
							<a href="<?php echo esc_url( $entry['tracking_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="button">
								<?php esc_html_e( 'Track package', 'woo-trackmate-gr' ); ?>
							</a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</section>
