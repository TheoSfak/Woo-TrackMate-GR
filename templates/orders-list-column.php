<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wtm-orders-col" data-order-id="<?php echo esc_attr( $order->get_id() ); ?>">
	<?php if ( ! empty( $entries ) ) : ?>
		<ul class="wtm-entries">
			<?php foreach ( $entries as $entry ) : ?>
				<?php $carrier_name = WTM_Order_Tracking::carrier_label( $entry['carrier'] ); ?>
				<li>
					<?php if ( ! empty( $entry['tracking_url'] ) ) : ?>
						<a href="<?php echo esc_url( $entry['tracking_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $carrier_name . ': ' . $entry['tracking_number'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $carrier_name . ': ' . $entry['tracking_number'] ); ?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<span class="wtm-none">&mdash;</span>
	<?php endif; ?>

	<a href="#" class="wtm-quickadd-toggle"><?php esc_html_e( '+ Add tracking', 'woo-trackmate-gr' ); ?></a>

	<div class="wtm-quickadd-box">
		<select class="wtm-qa-carrier">
			<option value=""><?php esc_html_e( '— Carrier —', 'woo-trackmate-gr' ); ?></option>
			<?php foreach ( $carriers as $slug => $name ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $name ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="text" class="wtm-qa-number" placeholder="<?php esc_attr_e( 'Tracking number', 'woo-trackmate-gr' ); ?>" />
		<label class="wtm-item-checkbox">
			<input type="checkbox" class="wtm-qa-notify" checked="checked" />
			<?php esc_html_e( 'Notify customer', 'woo-trackmate-gr' ); ?>
		</label>
		<button type="button" class="button button-small wtm-qa-save"><?php esc_html_e( 'Save', 'woo-trackmate-gr' ); ?></button>
		<span class="spinner wtm-spinner"></span>
		<div class="wtm-form-message"></div>
	</div>
</div>
