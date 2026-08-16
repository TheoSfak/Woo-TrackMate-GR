<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wtm_carriers' );
delete_option( 'wtm_recaptcha_site_key' );
delete_option( 'wtm_recaptcha_secret_key' );
delete_option( 'wtm_webhook_secret' );
delete_option( 'wtm_tracking_page_id' );
delete_option( 'wtm_auto_deliver_on_settled' );
delete_option( 'woocommerce_wtm_tracking_added_settings' );
