<?php
/**
 * Gift ticket purchasing at checkout.
 *
 * Adds recipient name and email fields to checkout when cart contains
 * raffle products. Stores gift data in order meta for ticket generation.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds gift recipient fields to WooCommerce checkout.
 *
 * @since 1.0.0
 */
class RFWC_Gift_Checkout {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks.
	 *
	 * @since 1.0.0
	 */
	private function init_hooks() {
		// Add gift fields to checkout.
		add_action( 'woocommerce_after_order_notes', array( $this, 'display_gift_fields' ) );

		// Validate gift fields.
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_gift_fields' ) );

		// Save gift data to order.
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_gift_data' ), 10, 2 );

		// Enqueue checkout scripts.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_checkout_scripts' ) );
	}

	/**
	 * Check if cart contains raffle products with gift enabled.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if cart has gift-enabled raffle products.
	 */
	private function cart_has_gift_raffle() {
		if ( ! WC()->cart ) {
			return false;
		}

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product = $cart_item['data'];
			if ( $product && 'raffle' === $product->get_type() && $product->is_gift_enabled() ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get raffle items from cart.
	 *
	 * @since 1.0.0
	 *
	 * @return array Array of cart items that are raffle products.
	 */
	private function get_cart_raffle_items() {
		$raffle_items = array();

		if ( ! WC()->cart ) {
			return $raffle_items;
		}

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$product = $cart_item['data'];
			if ( $product && 'raffle' === $product->get_type() ) {
				$raffle_items[ $cart_item_key ] = $cart_item;
			}
		}

		return $raffle_items;
	}

	/**
	 * Display gift fields on checkout page.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Checkout $checkout Checkout object.
	 */
	public function display_gift_fields( $checkout ) {
		// Only show if cart has gift-enabled raffle products.
		if ( ! $this->cart_has_gift_raffle() ) {
			return;
		}

		$raffle_items = $this->get_cart_raffle_items();

		if ( empty( $raffle_items ) ) {
			return;
		}
		?>
		<div id="rfwc-gift-checkout" class="rfwc-gift-checkout">
			<h3><?php esc_html_e( 'Gift Purchase', 'raffle-for-woocommerce' ); ?></h3>
			<p class="rfwc-gift-description">
				<?php esc_html_e( 'Purchasing raffle tickets for someone else? Enter their details below and they will be registered as the ticket holder.', 'raffle-for-woocommerce' ); ?>
			</p>

			<?php
			woocommerce_form_field(
				'rfwc_is_gift',
				array(
					'type'  => 'checkbox',
					'class' => array( 'form-row-wide', 'rfwc-is-gift-field' ),
					'label' => __( 'This is a gift for someone else', 'raffle-for-woocommerce' ),
				),
				$checkout->get_value( 'rfwc_is_gift' )
			);
			?>

			<div id="rfwc-gift-recipient-fields" class="rfwc-gift-recipient-fields rfwc-hidden">
				<?php
				woocommerce_form_field(
					'rfwc_recipient_first_name',
					array(
						'type'        => 'text',
						'class'       => array( 'form-row-first' ),
						'label'       => __( 'Recipient first name', 'raffle-for-woocommerce' ),
						'placeholder' => __( 'First name', 'raffle-for-woocommerce' ),
						'required'    => false,
					),
					$checkout->get_value( 'rfwc_recipient_first_name' )
				);

				woocommerce_form_field(
					'rfwc_recipient_last_name',
					array(
						'type'        => 'text',
						'class'       => array( 'form-row-last' ),
						'label'       => __( 'Recipient last name', 'raffle-for-woocommerce' ),
						'placeholder' => __( 'Last name', 'raffle-for-woocommerce' ),
						'required'    => false,
					),
					$checkout->get_value( 'rfwc_recipient_last_name' )
				);

				woocommerce_form_field(
					'rfwc_recipient_email',
					array(
						'type'        => 'email',
						'class'       => array( 'form-row-wide' ),
						'label'       => __( 'Recipient email', 'raffle-for-woocommerce' ),
						'placeholder' => __( 'email@example.com', 'raffle-for-woocommerce' ),
						'required'    => false,
						'description' => __( 'Ticket confirmation will be sent to this email address.', 'raffle-for-woocommerce' ),
					),
					$checkout->get_value( 'rfwc_recipient_email' )
				);

				woocommerce_form_field(
					'rfwc_gift_message',
					array(
						'type'        => 'textarea',
						'class'       => array( 'form-row-wide' ),
						'label'       => __( 'Gift message (optional)', 'raffle-for-woocommerce' ),
						'placeholder' => __( 'Add a personal message...', 'raffle-for-woocommerce' ),
						'required'    => false,
					),
					$checkout->get_value( 'rfwc_gift_message' )
				);
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Validate gift fields during checkout.
	 *
	 * @since 1.0.0
	 */
	public function validate_gift_fields() {
		// Only validate if cart has gift-enabled raffle products.
		if ( ! $this->cart_has_gift_raffle() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$is_gift = isset( $_POST['rfwc_is_gift'] ) && '1' === $_POST['rfwc_is_gift'];

		if ( ! $is_gift ) {
			return;
		}

		// Validate recipient first name.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$first_name = isset( $_POST['rfwc_recipient_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['rfwc_recipient_first_name'] ) ) : '';
		if ( empty( $first_name ) ) {
			wc_add_notice( __( 'Please enter the recipient\'s first name.', 'raffle-for-woocommerce' ), 'error' );
		}

		// Validate recipient last name.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$last_name = isset( $_POST['rfwc_recipient_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['rfwc_recipient_last_name'] ) ) : '';
		if ( empty( $last_name ) ) {
			wc_add_notice( __( 'Please enter the recipient\'s last name.', 'raffle-for-woocommerce' ), 'error' );
		}

		// Validate recipient email.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$email = isset( $_POST['rfwc_recipient_email'] ) ? sanitize_email( wp_unslash( $_POST['rfwc_recipient_email'] ) ) : '';
		if ( empty( $email ) ) {
			wc_add_notice( __( 'Please enter the recipient\'s email address.', 'raffle-for-woocommerce' ), 'error' );
		} elseif ( ! is_email( $email ) ) {
			wc_add_notice( __( 'Please enter a valid email address for the recipient.', 'raffle-for-woocommerce' ), 'error' );
		}
	}

	/**
	 * Save gift data to order.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Order object.
	 * @param array    $data  Posted data.
	 */
	public function save_gift_data( $order, $data ) {
		// Only process if cart has gift-enabled raffle products.
		if ( ! $this->cart_has_gift_raffle() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$is_gift = isset( $_POST['rfwc_is_gift'] ) && '1' === $_POST['rfwc_is_gift'];

		$order->update_meta_data( '_rfwc_is_gift', $is_gift ? 'yes' : 'no' );

		if ( ! $is_gift ) {
			return;
		}

		// Save recipient data.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$first_name = isset( $_POST['rfwc_recipient_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['rfwc_recipient_first_name'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$last_name = isset( $_POST['rfwc_recipient_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['rfwc_recipient_last_name'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$email = isset( $_POST['rfwc_recipient_email'] ) ? sanitize_email( wp_unslash( $_POST['rfwc_recipient_email'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$message = isset( $_POST['rfwc_gift_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['rfwc_gift_message'] ) ) : '';

		$order->update_meta_data( '_rfwc_recipient_first_name', $first_name );
		$order->update_meta_data( '_rfwc_recipient_last_name', $last_name );
		$order->update_meta_data( '_rfwc_recipient_email', $email );
		$order->update_meta_data( '_rfwc_gift_message', $message );

		// Store full recipient name for easy access.
		$order->update_meta_data( '_rfwc_recipient_name', trim( $first_name . ' ' . $last_name ) );
	}

	/**
	 * Enqueue checkout scripts.
	 *
	 * @since 1.0.0
	 */
	public function enqueue_checkout_scripts() {
		if ( ! is_checkout() ) {
			return;
		}

		if ( ! $this->cart_has_gift_raffle() ) {
			return;
		}

		wp_enqueue_style(
			'rfwc-checkout',
			RFWC_PLUGIN_URL . 'assets/css/checkout.css',
			array(),
			RFWC_VERSION
		);

		wp_enqueue_script(
			'rfwc-checkout',
			RFWC_PLUGIN_URL . 'assets/js/checkout.js',
			array( 'jquery' ),
			RFWC_VERSION,
			true
		);
	}
}

