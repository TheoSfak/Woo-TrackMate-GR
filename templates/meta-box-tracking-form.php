<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wtm-add-form">
	<p>
		<label for="wtm-carrier"><?php esc_html_e( 'Carrier', 'woo-trackmate-gr' ); ?></label>
		<select id="wtm-carrier" class="wtm-carrier widefat">
			<option value=""><?php esc_html_e( '— Select —', 'woo-trackmate-gr' ); ?></option>
			<?php foreach ( $carriers as $slug => $name ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $name ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p>
		<label for="wtm-tracking-number"><?php esc_html_e( 'Tracking number', 'woo-trackmate-gr' ); ?></label>
		<input type="text" id="wtm-tracking-number" class="wtm-tracking-number widefat" />
	</p>
	<?php if ( ! empty( $items ) && count( $items ) > 1 ) : ?>
		<p>
			<label><?php esc_html_e( 'Applies to', 'woo-trackmate-gr' ); ?></label>
			<label class="wtm-item-checkbox">
				<input type="radio" name="wtm-scope" value="all" checked="checked" />
				<?php esc_html_e( 'Whole order', 'woo-trackmate-gr' ); ?>
			</label>
			<label class="wtm-item-checkbox">
				<input type="radio" name="wtm-scope" value="partial" />
				<?php esc_html_e( 'Specific items', 'woo-trackmate-gr' ); ?>
			</label>
		<div class="wtm-item-list" style="display:none;">
			<?php foreach ( $items as $item_id => $item ) : ?>
				<label class="wtm-item-checkbox">
					<input type="checkbox" class="wtm-item-id" value="<?php echo esc_attr( $item_id ); ?>" />
					<?php echo esc_html( $item->get_name() . ' × ' . $item->get_quantity() ); ?>
				</label>
			<?php endforeach; ?>
		</div>
		</p>
	<?php endif; ?>
	<p>
		<label class="wtm-item-checkbox">
			<input type="checkbox" id="wtm-notify" checked="checked" />
			<?php esc_html_e( 'Email the customer', 'woo-trackmate-gr' ); ?>
		</label>
	</p>
	<p>
		<button type="button" class="button button-primary wtm-add-entry"><?php esc_html_e( 'Add tracking', 'woo-trackmate-gr' ); ?></button>
		<span class="spinner wtm-spinner"></span>
	</p>
	<div class="wtm-form-message"></div>
</div>
