<?php
/**
 * Plugin loader.
 *
 * Initializes core plugin functionality and loads required components.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Loader class.
 *
 * @since 1.0.0
 */
class RFWC_Loader {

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
		// Register custom product type.
		add_filter( 'product_type_selector', array( $this, 'add_raffle_product_type' ) );
		add_filter( 'woocommerce_product_class', array( $this, 'raffle_product_class' ), 10, 2 );

		// Check for database updates.
		add_action( 'admin_init', array( 'RFWC_Install', 'maybe_update_db' ) );
	}

	/**
	 * Add raffle product type to selector.
	 *
	 * @since 1.0.0
	 *
	 * @param array $types Product types.
	 * @return array Modified product types.
	 */
	public function add_raffle_product_type( $types ) {
		$types['raffle'] = __( 'Raffle', 'raffle-for-woocommerce' );
		return $types;
	}

	/**
	 * Return custom product class for raffle products.
	 *
	 * @since 1.0.0
	 *
	 * @param string $classname Product class name.
	 * @param string $product_type Product type.
	 * @return string Modified class name.
	 */
	public function raffle_product_class( $classname, $product_type ) {
		if ( 'raffle' === $product_type ) {
			$classname = 'RFWC_Product_Raffle';
		}
		return $classname;
	}
}
