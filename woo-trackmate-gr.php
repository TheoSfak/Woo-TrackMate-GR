<?php
/**
 * Plugin Name: Woo TrackMate GR
 * Description: Order tracking for WooCommerce with built-in Greek courier integrations, custom carriers, tracking emails, a customer tracking page, webhooks, and CSV import/export.
 * Version: 0.8.0
 * Author: Theodore Sfakianakis
 * Author URI: https://github.com/TheoSfak
 * Donate link: https://paypal.me/TheodoreSfakianakis
 * Text Domain: woo-trackmate-gr
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 11.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WTM_VERSION', '0.8.0' );
define( 'WTM_PLUGIN_FILE', __FILE__ );
define( 'WTM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WTM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WTM_TEXT_DOMAIN', 'woo-trackmate-gr' );

final class Woo_TrackMate_GR {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		register_activation_hook( WTM_PLUGIN_FILE, array( $this, 'activate' ) );
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	public function activate() {
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-carriers.php';
		WTM_Carriers::seed_defaults();
	}

	public function init() {
		load_plugin_textdomain( WTM_TEXT_DOMAIN, false, dirname( plugin_basename( WTM_PLUGIN_FILE ) ) . '/languages' );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_woocommerce_notice' ) );
			return;
		}

		$this->includes();

		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );

		new WTM_Admin_Order_Meta_Box();
		new WTM_Admin_Orders_List();
		new WTM_Email_Tracking_Loader();
		new WTM_Shortcode_Tracking_Page();
		new WTM_REST_Webhook();
		new WTM_CSV();
		new WTM_Admin_Settings();
		new WTM_I18n_Compat();
		new WTM_Auto_Status();
		new WTM_COD_Reconciliation();
	}

	private function includes() {
		require_once WTM_PLUGIN_DIR . 'includes/wtm-functions.php';
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-carriers.php';
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-order-tracking.php';
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-admin-order-meta-box.php';
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-admin-orders-list.php';
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-email-tracking.php';
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-shortcode-tracking-page.php';
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-rest-webhook.php';
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-csv.php';
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-admin-settings.php';
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-i18n-compat.php';
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-auto-status.php';
		require_once WTM_PLUGIN_DIR . 'includes/class-wtm-cod-reconciliation.php';
	}

	public function declare_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WTM_PLUGIN_FILE, true );
		}
	}

	public function missing_woocommerce_notice() {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Woo TrackMate GR requires WooCommerce to be installed and active.', 'woo-trackmate-gr' ) . '</p></div>';
	}
}

Woo_TrackMate_GR::instance();
