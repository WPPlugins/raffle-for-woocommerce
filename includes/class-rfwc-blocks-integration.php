<?php
/**
 * WooCommerce Blocks integration.
 *
 * Adds gift purchase fields to the WooCommerce Block checkout using
 * Store API hooks and vanilla JavaScript (no build required).
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blocks integration class.
 *
 * @since 1.0.0
 */
class RFWC_Blocks_Integration {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks for block checkout integration.
	 *
	 * @since 1.0.0
	 */
	private function init_hooks() {
		// Save gift data when order is created via Store API.
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'save_gift_data_store_api' ) );

		// Enqueue block checkout assets.
		add_action( 'woocommerce_blocks_enqueue_checkout_block_scripts_after', array( $this, 'enqueue_block_checkout_scripts' ) );
	}

	/**
	 * Check if cart contains gift-enabled raffle products.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if cart has gift-enabled raffle products.
	 */
	public function cart_has_gift_raffle() {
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
	 * Register Store API update callback.
	 *
	 * This is called directly from woocommerce_blocks_loaded hook to ensure
	 * the namespace is registered before checkout attempts to use it.
	 *
	 * @since 1.0.0
	 */
	public static function register_store_api_callback() {
		if ( ! function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			return;
		}

		woocommerce_store_api_register_update_callback(
			array(
				'namespace' => 'raffle-for-woocommerce',
				'callback'  => array( __CLASS__, 'handle_gift_data_update' ),
			)
		);
	}

	/**
	 * Handle gift data update from client.
	 *
	 * Static callback for Store API update.
	 *
	 * @since 1.0.0
	 *
	 * @param array $data Gift data from client.
	 */
	public static function handle_gift_data_update( $data ) {
		if ( WC()->session ) {
			WC()->session->set( 'rfwc_gift_data', $data );
		}
	}

	/**
	 * Save gift data when order is created via Store API.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Order object.
	 */
	public function save_gift_data_store_api( $order ) {
		// Get gift data from session.
		$gift_data = WC()->session ? WC()->session->get( 'rfwc_gift_data' ) : null;

		if ( empty( $gift_data ) ) {
			$order->update_meta_data( '_rfwc_is_gift', 'no' );
			return;
		}

		$is_gift = ! empty( $gift_data['isGift'] );
		$order->update_meta_data( '_rfwc_is_gift', $is_gift ? 'yes' : 'no' );

		if ( ! $is_gift ) {
			// Clear session data.
			if ( WC()->session ) {
				WC()->session->set( 'rfwc_gift_data', null );
			}
			return;
		}

		$first_name = isset( $gift_data['recipientFirstName'] ) ? sanitize_text_field( $gift_data['recipientFirstName'] ) : '';
		$last_name  = isset( $gift_data['recipientLastName'] ) ? sanitize_text_field( $gift_data['recipientLastName'] ) : '';
		$email      = isset( $gift_data['recipientEmail'] ) ? sanitize_email( $gift_data['recipientEmail'] ) : '';
		$message    = isset( $gift_data['giftMessage'] ) ? sanitize_textarea_field( $gift_data['giftMessage'] ) : '';

		$order->update_meta_data( '_rfwc_recipient_first_name', $first_name );
		$order->update_meta_data( '_rfwc_recipient_last_name', $last_name );
		$order->update_meta_data( '_rfwc_recipient_email', $email );
		$order->update_meta_data( '_rfwc_gift_message', $message );
		$order->update_meta_data( '_rfwc_recipient_name', trim( $first_name . ' ' . $last_name ) );

		// Clear session data after saving.
		if ( WC()->session ) {
			WC()->session->set( 'rfwc_gift_data', null );
		}
	}

	/**
	 * Enqueue block checkout scripts.
	 *
	 * @since 1.0.0
	 */
	public function enqueue_block_checkout_scripts() {
		if ( ! $this->cart_has_gift_raffle() ) {
			return;
		}

		wp_enqueue_style(
			'rfwc-blocks-checkout',
			RFWC_PLUGIN_URL . 'assets/css/blocks-checkout.css',
			array(),
			RFWC_VERSION
		);

		wp_enqueue_script(
			'rfwc-blocks-checkout',
			RFWC_PLUGIN_URL . 'assets/js/blocks-checkout.js',
			array(),
			RFWC_VERSION,
			true
		);

		wp_localize_script(
			'rfwc-blocks-checkout',
			'rfwcBlocksCheckout',
			array(
				'i18n' => array(
					'title'                => __( 'Gift Purchase', 'raffle-for-woocommerce' ),
					'description'          => __( 'Purchasing raffle tickets for someone else? Enter their details below.', 'raffle-for-woocommerce' ),
					'isGiftLabel'          => __( 'This is a gift for someone else', 'raffle-for-woocommerce' ),
					'firstNameLabel'       => __( 'Recipient first name', 'raffle-for-woocommerce' ),
					'lastNameLabel'        => __( 'Recipient last name', 'raffle-for-woocommerce' ),
					'emailLabel'           => __( 'Recipient email', 'raffle-for-woocommerce' ),
					'emailDescription'     => __( 'Ticket confirmation will be sent to this email.', 'raffle-for-woocommerce' ),
					'messageLabel'         => __( 'Gift message (optional)', 'raffle-for-woocommerce' ),
					'messagePlaceholder'   => __( 'Add a personal message...', 'raffle-for-woocommerce' ),
					'firstNamePlaceholder' => __( 'First name', 'raffle-for-woocommerce' ),
					'lastNamePlaceholder'  => __( 'Last name', 'raffle-for-woocommerce' ),
					'emailPlaceholder'     => __( 'email@example.com', 'raffle-for-woocommerce' ),
					'firstNameRequired'    => __( 'Please enter the recipient\'s first name.', 'raffle-for-woocommerce' ),
					'lastNameRequired'     => __( 'Please enter the recipient\'s last name.', 'raffle-for-woocommerce' ),
					'emailRequired'        => __( 'Please enter the recipient\'s email address.', 'raffle-for-woocommerce' ),
					'emailInvalid'         => __( 'Please enter a valid email address.', 'raffle-for-woocommerce' ),
				),
			)
		);
	}
}

/**
 * Register Store API callback early on woocommerce_blocks_loaded.
 *
 * This must happen before the checkout block tries to use the namespace,
 * so we register it directly on the hook instead of waiting for class instantiation.
 */
add_action(
	'woocommerce_blocks_loaded',
	array( 'RFWC_Blocks_Integration', 'register_store_api_callback' )
);
