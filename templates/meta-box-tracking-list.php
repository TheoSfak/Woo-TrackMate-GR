<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( empty( $entries ) ) : ?>
	<p class="wtm-no-entries"><?php esc_html_e( 'No tracking added yet.', 'woo-trackmate-gr' ); ?></p>
<?php else : ?>
	<ul class="wtm-entries">
		<?php foreach ( $entries as $entry ) : ?>
			<?php
			$carrier_name = WTM_Order_Tracking::carrier_label( $entry['carrier'] );
			$scope_label  = empty( $entry['item_ids'] ) ? __( 'Whole order', 'woo-trackmate-gr' ) : sprintf(
				/* translators: %d: number of items */
				_n( '%d item', '%d items', count( $entry['item_ids'] ), 'woo-trackmate-gr' ),
				count( $entry['item_ids'] )
			);
			?>
			<li class="wtm-entry" data-entry-id="<?php echo esc_attr( $entry['id'] ); ?>">
				<div class="wtm-entry-main">
					<strong><?php echo esc_html( $carrier_name ); ?></strong>
					<?php if ( ! empty( $entry['tracking_url'] ) ) : ?>
						<a href="<?php echo esc_url( $entry['tracking_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $entry['tracking_number'] ); ?></a>
					<?php else : ?>
						<span><?php echo esc_html( $entry['tracking_number'] ); ?></span>
					<?php endif; ?>
				</div>
				<div class="wtm-entry-meta">
					<span class="wtm-scope"><?php echo esc_html( $scope_label ); ?></span>
					·
					<span class="wtm-status wtm-status-<?php echo esc_attr( $entry['status'] ); ?>"><?php echo esc_html( ucfirst( $entry['status'] ) ); ?></span>
					·
					<span class="wtm-date"><?php echo esc_html( date_i18n( get_option( 'date_format' ), $entry['date_added'] ) ); ?></span>
					<?php if ( ! empty( $entry['notified'] ) ) : ?>
						· <span class="wtm-notified" title="<?php esc_attr_e( 'Customer notified', 'woo-trackmate-gr' ); ?>">&#9993;</span>
					<?php endif; ?>
					<?php if ( ! empty( $entry['cod_status'] ) ) : ?>
						·
						<span class="wtm-cod-badge wtm-cod-<?php echo esc_attr( $entry['cod_status'] ); ?>">
							<?php
							if ( 'settled' === $entry['cod_status'] ) {
								esc_html_e( 'COD settled', 'woo-trackmate-gr' );
							} else {
								esc_html_e( 'COD differs', 'woo-trackmate-gr' );
							}
							?>
						</span>
					<?php endif; ?>
				</div>
				<div class="wtm-entry-actions">
					<button type="button" class="button-link wtm-resend-email" data-entry-id="<?php echo esc_attr( $entry['id'] ); ?>"><?php esc_html_e( 'Send email', 'woo-trackmate-gr' ); ?></button>
					<button type="button" class="button-link wtm-delete-entry" data-entry-id="<?php echo esc_attr( $entry['id'] ); ?>"><?php esc_html_e( 'Remove', 'woo-trackmate-gr' ); ?></button>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
