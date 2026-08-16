<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WTM_Email_Tracking extends WC_Email {

	public $entry = array();

	public function __construct() {
		$this->id             = 'wtm_tracking_added';
		$this->title          = __( 'Tracking Added (Woo TrackMate GR)', 'woo-trackmate-gr' );
		$this->description    = __( 'Sent to the customer when a tracking number is added to their order.', 'woo-trackmate-gr' );
		$this->customer_email = true;
		$this->template_html  = 'emails/tracking-added.php';
		$this->template_plain = 'emails/plain/tracking-added.php';
		$this->template_base  = WTM_PLUGIN_DIR . 'templates/';

		add_action( 'wtm_tracking_added', array( $this, 'trigger' ), 10, 2 );
		add_action( 'wtm_tracking_status_updated', array( $this, 'trigger' ), 10, 2 );

		parent::__construct();
	}

	public function get_default_subject() {
		return __( 'Η παραγγελία σας #{order_id} απεστάλη — {carrier_name}', 'woo-trackmate-gr' );
	}

	public function get_default_heading() {
		return __( 'Η παραγγελία σας είναι στο δρόμο!', 'woo-trackmate-gr' );
	}

	public function get_default_content() {
		return __(
			"Γεια σου {customer_name},\n\nΈχουμε καλά νέα! Η παραγγελία σου #{order_id} απεστάλη μέσω {carrier_name}.\n\nΑριθμός αποστολής: {tracking_number}\nΠαρακολούθησε την αποστολή σου: {tracking_url}\n\nΣτοιχεία αποστολής:\n{shipping_address}\n\nΕυχαριστούμε που επέλεξες το {site_title}!",
			'woo-trackmate-gr'
		);
	}

	public function trigger( $order, $entry ) {
		$this->object = is_a( $order, 'WC_Order' ) ? $order : wc_get_order( $order );
		if ( ! $this->object ) {
			return;
		}

		$this->entry     = $entry;
		$this->recipient = $this->object->get_billing_email();

		if ( ! $this->is_enabled() || ! $this->get_recipient() ) {
			return;
		}

		$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
	}

	public function get_subject() {
		$subject = wtm_translate( 'email_subject', parent::get_subject() );
		return wtm_replace_shortcodes( $subject, $this->object, $this->entry );
	}

	public function get_heading() {
		$heading = wtm_translate( 'email_heading', parent::get_heading() );
		return wtm_replace_shortcodes( $heading, $this->object, $this->entry );
	}

	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'email_heading'      => $this->get_heading(),
				'email_content'      => $this->get_translated_content(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => false,
				'plain_text'         => false,
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}

	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'email_heading'      => $this->get_heading(),
				'email_content'      => $this->get_translated_content(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => false,
				'plain_text'         => true,
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}

	private function get_translated_content() {
		$content = wtm_translate( 'email_content', $this->get_option( 'content', $this->get_default_content() ) );
		return wtm_replace_shortcodes( $content, $this->object, $this->entry );
	}

	public function get_additional_content() {
		$content = wtm_translate( 'email_additional_content', $this->get_option( 'additional_content', '' ) );
		return wtm_replace_shortcodes( $content, $this->object, $this->entry );
	}

	public function init_form_fields() {
		$shortcodes = '{customer_name}, {order_id}, {order_date}, {carrier_name}, {tracking_number}, {tracking_url}, {shipping_address}, {site_title}';

		$this->form_fields = array(
			'enabled'            => array(
				'title'   => __( 'Enable/Disable', 'woo-trackmate-gr' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable this email notification', 'woo-trackmate-gr' ),
				'default' => 'yes',
			),
			'subject'            => array(
				'title'       => __( 'Subject', 'woo-trackmate-gr' ),
				'type'        => 'text',
				'desc_tip'    => true,
				/* translators: %s: list of available shortcodes */
				'description' => sprintf( __( 'Available shortcodes: %s', 'woo-trackmate-gr' ), $shortcodes ),
				'placeholder' => $this->get_default_subject(),
				'default'     => '',
			),
			'heading'            => array(
				'title'       => __( 'Heading', 'woo-trackmate-gr' ),
				'type'        => 'text',
				'desc_tip'    => true,
				'description' => sprintf( __( 'Available shortcodes: %s', 'woo-trackmate-gr' ), $shortcodes ),
				'placeholder' => $this->get_default_heading(),
				'default'     => '',
			),
			'content'            => array(
				'title'       => __( 'Content', 'woo-trackmate-gr' ),
				'type'        => 'textarea',
				'css'         => 'width:100%; height:220px;',
				'desc_tip'    => true,
				'description' => sprintf( __( 'Available shortcodes: %s', 'woo-trackmate-gr' ), $shortcodes ),
				'default'     => $this->get_default_content(),
			),
			'additional_content' => array(
				'title'       => __( 'Additional content', 'woo-trackmate-gr' ),
				'type'        => 'textarea',
				'css'         => 'width:100%; height:80px;',
				'default'     => '',
				'desc_tip'    => true,
				'description' => __( 'Optional text appended below the main content, above the footer.', 'woo-trackmate-gr' ),
			),
			'email_type'         => array(
				'title'       => __( 'Email type', 'woo-trackmate-gr' ),
				'type'        => 'select',
				'description' => __( 'Choose which format of email to send.', 'woo-trackmate-gr' ),
				'default'     => 'html',
				'class'       => 'email_type wc-enhanced-select',
				'options'     => $this->get_email_type_options(),
				'desc_tip'    => true,
			),
		);
	}
}
