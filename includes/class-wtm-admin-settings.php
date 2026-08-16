<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_Admin_Settings {

	const MENU_SLUG = 'wtm-settings';

	private $hook_suffix;

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WTM_PLUGIN_FILE ), array( $this, 'add_action_links' ) );
	}

	public function add_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) . '">' . esc_html__( 'Settings', 'woo-trackmate-gr' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	public function add_menu() {
		$this->hook_suffix = add_menu_page(
			__( 'Woo TrackMate GR', 'woo-trackmate-gr' ),
			__( 'TrackMate GR', 'woo-trackmate-gr' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this, 'render' ),
			'dashicons-car',
			56
		);
	}

	public function enqueue( $hook ) {
		if ( $hook === $this->hook_suffix ) {
			wp_enqueue_style( 'wtm-admin', WTM_PLUGIN_URL . 'admin/css/wtm-admin.css', array(), WTM_VERSION );
		}
	}

	private function tabs() {
		return array(
			'general'       => __( 'General', 'woo-trackmate-gr' ),
			'carriers'      => __( 'Carriers', 'woo-trackmate-gr' ),
			'tracking_page' => __( 'Tracking Page', 'woo-trackmate-gr' ),
			'recaptcha'     => __( 'reCAPTCHA', 'woo-trackmate-gr' ),
			'webhooks'      => __( 'Webhooks', 'woo-trackmate-gr' ),
			'import_export' => __( 'Import / Export', 'woo-trackmate-gr' ),
			'cod_reconciliation' => __( 'COD Reconciliation', 'woo-trackmate-gr' ),
		);
	}

	public function handle_actions() {
		if ( ! isset( $_POST['wtm_settings_action'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$action = sanitize_key( $_POST['wtm_settings_action'] );

		if ( 'save_general' === $action && check_admin_referer( 'wtm_save_general' ) ) {
			update_option( 'wtm_auto_complete_on_tracking', ! empty( $_POST['auto_complete'] ) ? 'yes' : 'no' );
			update_option( 'wtm_auto_deliver_on_settled', ! empty( $_POST['auto_deliver_on_settled'] ) ? 'yes' : 'no' );
			$this->redirect_with_notice( 'general', 'saved' );
		}

		if ( 'save_carrier' === $action && check_admin_referer( 'wtm_save_carrier' ) ) {
			$slug = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
			$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
			$url  = isset( $_POST['url_template'] ) ? esc_url_raw( wp_unslash( $_POST['url_template'] ) ) : '';
			if ( $slug && $name && $url ) {
				WTM_Carriers::save( $slug, $name, $url );
				$this->redirect_with_notice( 'carriers', 'carrier_saved' );
			}
			$this->redirect_with_notice( 'carriers', '' );
		}

		if ( 'delete_carrier' === $action && check_admin_referer( 'wtm_delete_carrier' ) ) {
			$slug = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
			WTM_Carriers::delete( $slug );
			$this->redirect_with_notice( 'carriers', 'carrier_deleted' );
		}

		if ( 'save_recaptcha' === $action && check_admin_referer( 'wtm_save_recaptcha' ) ) {
			update_option( 'wtm_recaptcha_site_key', isset( $_POST['site_key'] ) ? sanitize_text_field( wp_unslash( $_POST['site_key'] ) ) : '' );
			update_option( 'wtm_recaptcha_secret_key', isset( $_POST['secret_key'] ) ? sanitize_text_field( wp_unslash( $_POST['secret_key'] ) ) : '' );
			$this->redirect_with_notice( 'recaptcha', 'saved' );
		}

		if ( 'regenerate_webhook_secret' === $action && check_admin_referer( 'wtm_regen_secret' ) ) {
			update_option( 'wtm_webhook_secret', wp_generate_password( 32, false ) );
			$this->redirect_with_notice( 'webhooks', 'secret_regenerated' );
		}

		if ( 'create_tracking_page' === $action && check_admin_referer( 'wtm_create_tracking_page' ) ) {
			$page_id = wp_insert_post( array(
				'post_title'   => __( 'Track Your Order', 'woo-trackmate-gr' ),
				'post_content' => '[wtm_track_order]',
				'post_status'  => 'publish',
				'post_type'    => 'page',
			) );
			if ( $page_id && ! is_wp_error( $page_id ) ) {
				update_option( 'wtm_tracking_page_id', $page_id );
			}
			$this->redirect_with_notice( 'tracking_page', 'page_created' );
		}

		if ( 'save_tracking_page' === $action && check_admin_referer( 'wtm_save_tracking_page' ) ) {
			update_option( 'wtm_tracking_page_id', isset( $_POST['page_id'] ) ? absint( $_POST['page_id'] ) : 0 );
			$this->redirect_with_notice( 'tracking_page', 'saved' );
		}
	}

	private function redirect_with_notice( $tab, $notice ) {
		$args = array(
			'page' => self::MENU_SLUG,
			'tab'  => $tab,
		);
		if ( $notice ) {
			$args['wtm_notice'] = $notice;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	public function render() {
		$tabs    = $this->tabs();
		$current = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
		if ( ! isset( $tabs[ $current ] ) ) {
			$current = 'general';
		}
		?>
		<div class="wrap wtm-settings">
			<h1><?php esc_html_e( 'Woo TrackMate GR', 'woo-trackmate-gr' ); ?></h1>
			<?php $this->maybe_render_notice(); ?>
			<h2 class="nav-tab-wrapper">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( array( 'page' => self::MENU_SLUG, 'tab' => $slug ), admin_url( 'admin.php' ) ) ); ?>" class="nav-tab <?php echo $current === $slug ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</h2>
			<div class="wtm-tab-content">
				<?php
				switch ( $current ) {
					case 'general':
						$this->render_general();
						break;
					case 'carriers':
						$this->render_carriers();
						break;
					case 'tracking_page':
						$this->render_tracking_page();
						break;
					case 'recaptcha':
						$this->render_recaptcha();
						break;
					case 'webhooks':
						$this->render_webhooks();
						break;
					case 'import_export':
						WTM_CSV::render_page();
						break;
					case 'cod_reconciliation':
						WTM_COD_Reconciliation::render_page();
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	private function maybe_render_notice() {
		if ( empty( $_GET['wtm_notice'] ) ) {
			return;
		}
		$messages = array(
			'carrier_saved'      => __( 'Carrier saved.', 'woo-trackmate-gr' ),
			'carrier_deleted'    => __( 'Carrier deleted.', 'woo-trackmate-gr' ),
			'saved'              => __( 'Settings saved.', 'woo-trackmate-gr' ),
			'secret_regenerated' => __( 'Webhook secret regenerated.', 'woo-trackmate-gr' ),
			'page_created'       => __( 'Tracking page created.', 'woo-trackmate-gr' ),
		);
		$key = sanitize_key( $_GET['wtm_notice'] );
		if ( isset( $messages[ $key ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $messages[ $key ] ) . '</p></div>';
		}
	}

	private function render_general() {
		$auto_complete = 'yes' === get_option( 'wtm_auto_complete_on_tracking', 'yes' );
		$auto_deliver  = 'yes' === get_option( 'wtm_auto_deliver_on_settled', 'yes' );
		?>
		<h2><?php esc_html_e( 'General', 'woo-trackmate-gr' ); ?></h2>
		<form method="post">
			<?php wp_nonce_field( 'wtm_save_general' ); ?>
			<input type="hidden" name="wtm_settings_action" value="save_general" />
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Order status', 'woo-trackmate-gr' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="auto_complete" value="1" <?php checked( $auto_complete ); ?> />
							<?php esc_html_e( 'Automatically mark the order as Completed when tracking is added', 'woo-trackmate-gr' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Applies as soon as any tracking number is added to an order (from the order screen, the orders list, or CSV import). Orders that are already Completed, Cancelled, Refunded or Failed are left untouched.', 'woo-trackmate-gr' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'COD reconciliation', 'woo-trackmate-gr' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="auto_deliver_on_settled" value="1" <?php checked( $auto_deliver ); ?> />
							<?php esc_html_e( 'Mark a tracking entry as Delivered automatically when its COD reconciliation comes back Settled', 'woo-trackmate-gr' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Applies when you import a courier COD settlement report under the COD Reconciliation tab and the remitted amount matches the order total.', 'woo-trackmate-gr' ); ?></p>
					</td>
				</tr>
			</table>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'woo-trackmate-gr' ); ?></button>
		</form>
		<?php
	}

	private function render_carriers() {
		$carriers = WTM_Carriers::get_all();
		?>
		<h2><?php esc_html_e( 'Carriers', 'woo-trackmate-gr' ); ?></h2>
		<p><?php esc_html_e( 'The {tracking_number} placeholder is replaced with the tracking number automatically.', 'woo-trackmate-gr' ); ?></p>

		<?php foreach ( $carriers as $slug => $carrier ) : ?>
			<div class="wtm-carrier-row">
				<form method="post" class="wtm-carrier-form">
					<?php wp_nonce_field( 'wtm_save_carrier' ); ?>
					<input type="hidden" name="wtm_settings_action" value="save_carrier" />
					<input type="hidden" name="slug" value="<?php echo esc_attr( $slug ); ?>" />
					<input type="text" name="name" value="<?php echo esc_attr( $carrier['name'] ); ?>" class="regular-text" />
					<code class="wtm-carrier-slug"><?php echo esc_html( $slug ); ?></code>
					<input type="text" name="url_template" value="<?php echo esc_attr( $carrier['url_template'] ); ?>" class="large-text code" />
					<button type="submit" class="button"><?php esc_html_e( 'Save', 'woo-trackmate-gr' ); ?></button>
				</form>
				<?php if ( empty( $carrier['builtin'] ) ) : ?>
					<form method="post" class="wtm-carrier-delete" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this carrier?', 'woo-trackmate-gr' ) ); ?>');">
						<?php wp_nonce_field( 'wtm_delete_carrier' ); ?>
						<input type="hidden" name="wtm_settings_action" value="delete_carrier" />
						<input type="hidden" name="slug" value="<?php echo esc_attr( $slug ); ?>" />
						<button type="submit" class="button-link-delete"><?php esc_html_e( 'Delete', 'woo-trackmate-gr' ); ?></button>
					</form>
				<?php else : ?>
					<span class="wtm-builtin-badge"><?php esc_html_e( 'Built-in', 'woo-trackmate-gr' ); ?></span>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<h3><?php esc_html_e( 'Add custom carrier', 'woo-trackmate-gr' ); ?></h3>
		<form method="post" class="wtm-carrier-form">
			<?php wp_nonce_field( 'wtm_save_carrier' ); ?>
			<input type="hidden" name="wtm_settings_action" value="save_carrier" />
			<p>
				<label><?php esc_html_e( 'Name', 'woo-trackmate-gr' ); ?><br />
				<input type="text" name="name" class="regular-text" required="required" /></label>
			</p>
			<p>
				<label><?php esc_html_e( 'Slug', 'woo-trackmate-gr' ); ?><br />
				<input type="text" name="slug" class="regular-text" required="required" /></label>
			</p>
			<p>
				<label><?php esc_html_e( 'URL template (use {tracking_number})', 'woo-trackmate-gr' ); ?><br />
				<input type="text" name="url_template" class="large-text code" placeholder="https://example.com/track?code={tracking_number}" required="required" /></label>
			</p>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Add carrier', 'woo-trackmate-gr' ); ?></button>
		</form>
		<?php
	}

	private function render_tracking_page() {
		$page_id = (int) get_option( 'wtm_tracking_page_id', 0 );
		$page    = $page_id ? get_post( $page_id ) : null;
		?>
		<h2><?php esc_html_e( 'Customer Tracking Page', 'woo-trackmate-gr' ); ?></h2>
		<p><?php esc_html_e( 'Add the [wtm_track_order] shortcode to any page, or let us create one for you.', 'woo-trackmate-gr' ); ?></p>

		<?php if ( $page && 'trash' !== $page->post_status ) : ?>
			<p>
				<?php esc_html_e( 'Current tracking page:', 'woo-trackmate-gr' ); ?>
				<a href="<?php echo esc_url( get_edit_post_link( $page_id ) ); ?>"><?php echo esc_html( $page->post_title ); ?></a>
				(<a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'view', 'woo-trackmate-gr' ); ?></a>)
			</p>
		<?php else : ?>
			<form method="post">
				<?php wp_nonce_field( 'wtm_create_tracking_page' ); ?>
				<input type="hidden" name="wtm_settings_action" value="create_tracking_page" />
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Create tracking page automatically', 'woo-trackmate-gr' ); ?></button>
			</form>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Or choose an existing page', 'woo-trackmate-gr' ); ?></h3>
		<form method="post">
			<?php wp_nonce_field( 'wtm_save_tracking_page' ); ?>
			<input type="hidden" name="wtm_settings_action" value="save_tracking_page" />
			<?php
			wp_dropdown_pages( array(
				'name'             => 'page_id',
				'selected'         => $page_id,
				'show_option_none' => __( '— Select a page —', 'woo-trackmate-gr' ),
			) );
			?>
			<button type="submit" class="button"><?php esc_html_e( 'Save', 'woo-trackmate-gr' ); ?></button>
		</form>
		<?php
	}

	private function render_recaptcha() {
		?>
		<h2><?php esc_html_e( 'Google reCAPTCHA', 'woo-trackmate-gr' ); ?></h2>
		<p><?php esc_html_e( 'Protects the customer tracking page from bots. Leave blank to disable.', 'woo-trackmate-gr' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'wtm_save_recaptcha' ); ?>
			<input type="hidden" name="wtm_settings_action" value="save_recaptcha" />
			<table class="form-table">
				<tr>
					<th><label for="site_key"><?php esc_html_e( 'Site key', 'woo-trackmate-gr' ); ?></label></th>
					<td><input type="text" id="site_key" name="site_key" class="regular-text" value="<?php echo esc_attr( get_option( 'wtm_recaptcha_site_key', '' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="secret_key"><?php esc_html_e( 'Secret key', 'woo-trackmate-gr' ); ?></label></th>
					<td><input type="text" id="secret_key" name="secret_key" class="regular-text" value="<?php echo esc_attr( get_option( 'wtm_recaptcha_secret_key', '' ) ); ?>" /></td>
				</tr>
			</table>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'woo-trackmate-gr' ); ?></button>
		</form>
		<p><?php esc_html_e( 'reCAPTCHA v2 checkbox. Get your keys at google.com/recaptcha/admin.', 'woo-trackmate-gr' ); ?></p>
		<?php
	}

	private function render_webhooks() {
		$secret = WTM_REST_Webhook::get_secret();
		?>
		<h2><?php esc_html_e( 'Webhooks', 'woo-trackmate-gr' ); ?></h2>
		<p><?php esc_html_e( 'Send a POST request to instantly update a tracking status — from a courier notification service, or an automation tool like Zapier or Make.', 'woo-trackmate-gr' ); ?></p>
		<p>
			<strong><?php esc_html_e( 'Endpoint:', 'woo-trackmate-gr' ); ?></strong>
			<code><?php echo esc_html( WTM_REST_Webhook::get_webhook_url( '{carrier-slug}' ) ); ?></code>
		</p>
		<p>
			<strong><?php esc_html_e( 'Secret:', 'woo-trackmate-gr' ); ?></strong>
			<code id="wtm-webhook-secret"><?php echo esc_html( $secret ); ?></code>
			&mdash; <?php esc_html_e( 'send it as header X-WTM-Secret, or as a "secret" POST/query param.', 'woo-trackmate-gr' ); ?>
		</p>
		<p><?php esc_html_e( 'POST body fields: tracking_number (required), status (required — e.g. shipped, in_transit, delivered, exception), order_id (optional, speeds up the lookup).', 'woo-trackmate-gr' ); ?></p>

		<form method="post" onsubmit="return confirm('<?php echo esc_js( __( 'Regenerate the secret? Any integrations using the old one will stop working.', 'woo-trackmate-gr' ) ); ?>');">
			<?php wp_nonce_field( 'wtm_regen_secret' ); ?>
			<input type="hidden" name="wtm_settings_action" value="regenerate_webhook_secret" />
			<button type="submit" class="button"><?php esc_html_e( 'Regenerate secret', 'woo-trackmate-gr' ); ?></button>
		</form>
		<?php
	}
}
