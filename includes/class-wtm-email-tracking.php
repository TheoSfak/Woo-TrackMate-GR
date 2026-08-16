<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_Email_Tracking_Loader {

	public function __construct() {
		add_filter( 'woocommerce_email_classes', array( $this, 'register_email' ) );
	}

	public function register_email( $emails ) {
		if ( ! class_exists( 'WTM_Email_Tracking' ) ) {
			require_once WTM_PLUGIN_DIR . 'includes/class-wtm-email-tracking-class.php';
		}
		$emails['WTM_Email_Tracking'] = new WTM_Email_Tracking();
		return $emails;
	}
}
