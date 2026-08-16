<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wtm-tracking-page">
	<form method="post" class="wtm-track-form">
		<?php wp_nonce_field( 'wtm_track_order', 'wtm_track_nonce' ); ?>
		<p class="wtm-field">
			<label for="wtm_order_id"><?php esc_html_e( 'Order number', 'woo-trackmate-gr' ); ?></label>
			<input type="text" name="wtm_order_id" id="wtm_order_id" required="required" value="<?php echo isset( $_POST['wtm_order_id'] ) ? esc_attr( wp_unslash( $_POST['wtm_order_id'] ) ) : ''; ?>" />
		</p>
		<p class="wtm-field">
			<label for="wtm_email"><?php esc_html_e( 'Billing email', 'woo-trackmate-gr' ); ?></label>
			<input type="email" name="wtm_email" id="wtm_email" required="required" value="<?php echo isset( $_POST['wtm_email'] ) ? esc_attr( wp_unslash( $_POST['wtm_email'] ) ) : ''; ?>" />
		</p>
		<?php if ( $site_key ) : ?>
			<p class="wtm-field">
				<div class="g-recaptcha" data-sitekey="<?php echo esc_attr( $site_key ); ?>"></div>
			</p>
		<?php endif; ?>
		<p>
			<button type="submit" class="button wtm-track-submit"><?php esc_html_e( 'Track order', 'woo-trackmate-gr' ); ?></button>
		</p>
	</form>

	<?php if ( $error ) : ?>
		<div class="wtm-track-error"><?php echo esc_html( $error ); ?></div>
	<?php endif; ?>

	<?php if ( $result instanceof WC_Order ) : ?>
		<?php $entries = WTM_Order_Tracking::get_entries( $result ); ?>
		<div class="wtm-track-result">
			<h3>
				<?php
				printf(
					/* translators: %s: order number */
					esc_html__( 'Order #%s', 'woo-trackmate-gr' ),
					esc_html( $result->get_order_number() )
				);
				?>
			</h3>
			<p class="wtm-order-status"><?php echo esc_html( wc_get_order_status_name( $result->get_status() ) ); ?></p>

			<?php if ( empty( $entries ) ) : ?>
				<p><?php esc_html_e( 'No tracking information yet — check back soon.', 'woo-trackmate-gr' ); ?></p>
			<?php else : ?>
				<ul class="wtm-track-entries">
					<?php foreach ( $entries as $entry ) : ?>
						<?php $carrier_name = WTM_Order_Tracking::carrier_label( $entry['carrier'] ); ?>
						<li>
							<strong><?php echo esc_html( $carrier_name ); ?></strong>
							— <?php echo esc_html( $entry['tracking_number'] ); ?>
							<span class="wtm-status wtm-status-<?php echo esc_attr( $entry['status'] ); ?>">(<?php echo esc_html( ucfirst( $entry['status'] ) ); ?>)</span>
							<?php if ( ! empty( $entry['tracking_url'] ) ) : ?>
								<a href="<?php echo esc_url( $entry['tracking_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="button">
									<?php esc_html_e( 'Track package', 'woo-trackmate-gr' ); ?>
								</a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
