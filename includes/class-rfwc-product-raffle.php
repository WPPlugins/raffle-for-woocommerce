<?php
/**
 * WooCommerce raffle product type.
 *
 * Custom product type with raffle-specific fields like start date,
 * end date, ticket limits, and prize configuration.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Custom WooCommerce product type for raffles.
 *
 * @since 1.0.0
 */
class RFWC_Product_Raffle extends WC_Product {

	/**
	 * Product type.
	 *
	 * @var string
	 */
	protected $product_type = 'raffle';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param int|WC_Product|object $product Product ID, post object, or product object.
	 */
	public function __construct( $product = 0 ) {
		parent::__construct( $product );
	}

	/**
	 * Get product type.
	 *
	 * @since 1.0.0
	 *
	 * @return string Product type.
	 */
	public function get_type() {
		return 'raffle';
	}

	/**
	 * Check if product is purchasable.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if purchasable.
	 */
	public function is_purchasable() {
		return $this->exists() && $this->is_in_stock() && $this->has_enough_stock( 1 ) && $this->is_active();
	}

	/**
	 * Check if raffle is currently active.
	 *
	 * A raffle is active if it has started and has not ended.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if raffle is active and accepting entries.
	 */
	public function is_active() {
		// A raffle that has been drawn (completed) or failed is no longer active,
		// even if the scheduled end date hasn't passed yet.
		$status = $this->get_meta( '_rfwc_status', true );
		if ( in_array( $status, array( 'completed', 'failed' ), true ) ) {
			return false;
		}

		return $this->has_started() && ! $this->has_ended();
	}

	/**
	 * Check if raffle has started.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if the raffle start time has passed.
	 */
	public function has_started() {
		$start_timestamp = $this->get_start_timestamp();

		if ( ! $start_timestamp ) {
			return true;
		}

		return $start_timestamp <= time();
	}

	/**
	 * Check if raffle has ended.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if the raffle end time has passed.
	 */
	public function has_ended() {
		$end_timestamp = $this->get_end_timestamp();

		if ( ! $end_timestamp ) {
			return false;
		}

		return $end_timestamp < time();
	}

	/**
	 * Get raffle start date.
	 *
	 * @since 1.0.0
	 *
	 * @return string Start date in YYYY-MM-DD format or empty string.
	 */
	public function get_start_date() {
		return $this->get_meta( '_rfwc_start_date', true );
	}

	/**
	 * Set raffle start date.
	 *
	 * @since 1.0.0
	 *
	 * @param string $date Start date in YYYY-MM-DD format.
	 */
	public function set_start_date( $date ) {
		$this->update_meta_data( '_rfwc_start_date', $date );
	}

	/**
	 * Get raffle start time.
	 *
	 * @since 1.0.0
	 *
	 * @return string Start time in HH:MM format or empty string.
	 */
	public function get_start_time() {
		return $this->get_meta( '_rfwc_start_time', true );
	}

	/**
	 * Set raffle start time.
	 *
	 * @since 1.0.0
	 *
	 * @param string $time Start time in HH:MM format.
	 */
	public function set_start_time( $time ) {
		$this->update_meta_data( '_rfwc_start_time', $time );
	}

	/**
	 * Get raffle start datetime as timestamp.
	 *
	 * @since 1.0.0
	 *
	 * @return int|null Unix timestamp or null if not set.
	 */
	public function get_start_timestamp() {
		$date = $this->get_start_date();

		if ( ! $date ) {
			return null;
		}

		$time     = $this->get_start_time();
		$time_str = $time ? $time : '00:00';
		$datetime = $date . ' ' . $time_str;

		// Parse in WordPress timezone to get a real UTC timestamp.
		try {
			$dt = new DateTime( $datetime, wp_timezone() );
			return $dt->getTimestamp();
		} catch ( Exception $e ) {
			return strtotime( $datetime );
		}
	}

	/**
	 * Get raffle end date.
	 *
	 * @since 1.0.0
	 *
	 * @return string End date in YYYY-MM-DD format or empty string.
	 */
	public function get_end_date() {
		return $this->get_meta( '_rfwc_end_date', true );
	}

	/**
	 * Set raffle end date.
	 *
	 * @since 1.0.0
	 *
	 * @param string $date End date in YYYY-MM-DD format.
	 */
	public function set_end_date( $date ) {
		$this->update_meta_data( '_rfwc_end_date', $date );
	}

	/**
	 * Get raffle end time.
	 *
	 * @since 1.0.0
	 *
	 * @return string End time in HH:MM format or empty string.
	 */
	public function get_end_time() {
		return $this->get_meta( '_rfwc_end_time', true );
	}

	/**
	 * Set raffle end time.
	 *
	 * @since 1.0.0
	 *
	 * @param string $time End time in HH:MM format.
	 */
	public function set_end_time( $time ) {
		$this->update_meta_data( '_rfwc_end_time', $time );
	}

	/**
	 * Get raffle end datetime as timestamp.
	 *
	 * @since 1.0.0
	 *
	 * @return int|null Unix timestamp or null if not set.
	 */
	public function get_end_timestamp() {
		$date = $this->get_end_date();

		if ( ! $date ) {
			return null;
		}

		$time = $this->get_end_time();
		// Default to end of day (23:59) if time not specified.
		$time_str = $time ? $time : '23:59';
		$datetime = $date . ' ' . $time_str;

		// Parse in WordPress timezone to get a real UTC timestamp.
		try {
			$dt = new DateTime( $datetime, wp_timezone() );
			return $dt->getTimestamp();
		} catch ( Exception $e ) {
			return strtotime( $datetime );
		}
	}

	/**
	 * Get total tickets available.
	 *
	 * @since 1.0.0
	 *
	 * @return int|string Total tickets or 'unlimited'.
	 */
	public function get_total_tickets() {
		$total = $this->get_meta( '_rfwc_total_tickets', true );
		return '' === $total ? 'unlimited' : absint( $total );
	}

	/**
	 * Set total tickets.
	 *
	 * @since 1.0.0
	 *
	 * @param int|string $count Total tickets or empty for unlimited.
	 */
	public function set_total_tickets( $count ) {
		$this->update_meta_data( '_rfwc_total_tickets', $count );
	}

	/**
	 * Get max tickets per customer.
	 *
	 * @since 1.0.0
	 *
	 * @return int Max tickets or 0 for unlimited.
	 */
	public function get_max_tickets_per_customer() {
		$max = $this->get_meta( '_rfwc_max_tickets_per_customer', true );
		return '' === $max ? 0 : absint( $max );
	}

	/**
	 * Set max tickets per customer.
	 *
	 * @since 1.0.0
	 *
	 * @param int $count Max tickets.
	 */
	public function set_max_tickets_per_customer( $count ) {
		$this->update_meta_data( '_rfwc_max_tickets_per_customer', $count );
	}

	/**
	 * Get the maximum quantity purchasable at once.
	 *
	 * Overrides WC_Product to enforce raffle ticket availability on the cart page,
	 * Block Cart, and Block Checkout (via the Store API).
	 *
	 * Returns the product-level cap (available tickets) — NOT the per-customer
	 * limit. Per-customer limits are enforced server-side by validate_add_to_cart()
	 * and validate_cart_update() in RFWC_Loader, which correctly distinguish
	 * between gift and non-gift purchases. The product page template already
	 * sets a tighter max_value on the quantity input for non-gift purchases.
	 *
	 * @since 1.0.5
	 *
	 * @return int Max quantity or -1 for unlimited.
	 */
	public function get_max_purchase_quantity() {
		$available = $this->get_available_tickets();

		if ( 'unlimited' !== $available ) {
			return max( 1, (int) $available );
		}

		return -1;
	}

	/**
	 * Get tickets sold count.
	 *
	 * @since 1.0.0
	 *
	 * @return int Tickets sold.
	 */
	public function get_tickets_sold() {
		// Use request-level cache to avoid repeated COUNT queries on the same page load.
		if ( isset( $this->tickets_sold_cache ) ) {
			return $this->tickets_sold_cache;
		}

		global $wpdb;

		$table = esc_sql( $wpdb->prefix . 'rfwc_tickets' );
		// Count both 'active' and 'winner' tickets as sold. Winner tickets are still
		// sold tickets — their status changes when drawn but they should remain in the count.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE raffle_id = %d AND status IN (%s, %s)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$this->get_id(),
				'active',
				'winner'
			)
		);

		$this->tickets_sold_cache = absint( $count );

		return $this->tickets_sold_cache;
	}

	/**
	 * Get available tickets count.
	 *
	 * @since 1.0.0
	 *
	 * @return int|string Available tickets or 'unlimited'.
	 */
	public function get_available_tickets() {
		$total = $this->get_total_tickets();

		if ( 'unlimited' === $total ) {
			return 'unlimited';
		}

		$sold = $this->get_tickets_sold();
		return max( 0, $total - $sold );
	}

	/**
	 * Check if gift purchasing is enabled for this raffle.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if enabled.
	 */
	public function is_gift_enabled() {
		$product_setting = $this->get_meta( '_rfwc_enable_gift', true );

		// Default to global setting if not set on product.
		if ( '' === $product_setting ) {
			return 'yes' === get_option( 'rfwc_enable_gift_purchase', 'yes' );
		}

		return 'yes' === $product_setting;
	}

	/**
	 * Set gift purchasing status.
	 *
	 * @since 1.0.0
	 *
	 * @param bool $enabled Enabled status.
	 */
	public function set_gift_enabled( $enabled ) {
		$this->update_meta_data( '_rfwc_enable_gift', $enabled ? 'yes' : 'no' );
	}

	/**
	 * Get number of winners for this raffle.
	 *
	 * @since 1.0.0
	 *
	 * @return int Number of winners.
	 */
	public function get_number_of_winners() {
		$winners = $this->get_meta( '_rfwc_number_of_winners', true );
		return '' === $winners ? 1 : absint( $winners );
	}

	/**
	 * Set number of winners.
	 *
	 * @since 1.0.0
	 *
	 * @param int $count Number of winners.
	 */
	public function set_number_of_winners( $count ) {
		$this->update_meta_data( '_rfwc_number_of_winners', absint( $count ) );
	}

	/**
	 * Get prize description.
	 *
	 * @since 1.0.0
	 *
	 * @param int $tier Prize tier (1-5) for multi-winner raffles.
	 *
	 * @return string Prize description.
	 */
	public function get_prize_description( $tier = 1 ) {
		$tier = max( 1, min( 5, absint( $tier ) ) );

		// Try to get tiered descriptions first.
		$prize_descriptions = $this->get_meta( '_rfwc_prize_descriptions', true );

		if ( is_array( $prize_descriptions ) && isset( $prize_descriptions[ $tier ] ) ) {
			return $prize_descriptions[ $tier ];
		}

		// Backward compatibility: fall back to single value.
		return $this->get_meta( '_rfwc_prize_description', true );
	}

	/**
	 * Set prize description.
	 *
	 * @since 1.0.0
	 *
	 * @param string $description Prize description.
	 * @param int    $tier        Prize tier (1-5) for multi-winner raffles.
	 */
	public function set_prize_description( $description, $tier = 1 ) {
		$tier               = max( 1, min( 5, absint( $tier ) ) );
		$prize_descriptions = $this->get_meta( '_rfwc_prize_descriptions', true );

		if ( ! is_array( $prize_descriptions ) ) {
			$prize_descriptions = array();
		}

		$prize_descriptions[ $tier ] = $description;
		$this->update_meta_data( '_rfwc_prize_descriptions', $prize_descriptions );
	}

	/**
	 * Get prize value.
	 *
	 * @since 1.0.0
	 *
	 * @param int $tier Prize tier (1-5) for multi-winner raffles.
	 *
	 * @return float Prize value.
	 */
	public function get_prize_value( $tier = 1 ) {
		$tier = max( 1, min( 5, absint( $tier ) ) );

		// Try to get tiered values first.
		$prize_values = $this->get_meta( '_rfwc_prize_values', true );

		if ( is_array( $prize_values ) && isset( $prize_values[ $tier ] ) ) {
			return floatval( $prize_values[ $tier ] );
		}

		// Backward compatibility: fall back to single value.
		$value = $this->get_meta( '_rfwc_prize_value', true );
		return '' === $value ? 0 : floatval( $value );
	}

	/**
	 * Set prize value.
	 *
	 * @since 1.0.0
	 *
	 * @param float $value Prize value.
	 * @param int   $tier  Prize tier (1-5) for multi-winner raffles.
	 */
	public function set_prize_value( $value, $tier = 1 ) {
		$tier         = max( 1, min( 5, absint( $tier ) ) );
		$prize_values = $this->get_meta( '_rfwc_prize_values', true );

		if ( ! is_array( $prize_values ) ) {
			$prize_values = array();
		}

		$prize_values[ $tier ] = floatval( $value );
		$this->update_meta_data( '_rfwc_prize_values', $prize_values );
	}

	/**
	 * Get prize type.
	 *
	 * @since 1.0.0
	 *
	 * @return string Prize type: 'custom', 'product', or 'store_credit'.
	 */
	public function get_prize_type() {
		$type = $this->get_meta( '_rfwc_prize_type', true );
		return $type ? $type : 'custom';
	}

	/**
	 * Set prize type.
	 *
	 * @since 1.0.0
	 *
	 * @param string $type Prize type.
	 */
	public function set_prize_type( $type ) {
		$this->update_meta_data( '_rfwc_prize_type', $type );
	}

	/**
	 * Get prize products for each tier.
	 *
	 * @since 1.0.0
	 *
	 * @return array Array of product IDs keyed by tier number.
	 */
	public function get_prize_products() {
		$products = $this->get_meta( '_rfwc_prize_products', true );
		return is_array( $products ) ? $products : array();
	}

	/**
	 * Get prize product for a specific tier.
	 *
	 * @since 1.0.0
	 *
	 * @param int $tier Prize tier (1, 2, 3...).
	 *
	 * @return WC_Product|null Product object or null.
	 */
	public function get_prize_product( $tier = 1 ) {
		$products   = $this->get_prize_products();
		$product_id = isset( $products[ $tier ] ) ? $products[ $tier ] : 0;

		if ( ! $product_id ) {
			return null;
		}

		return wc_get_product( $product_id );
	}

	/**
	 * Set prize products.
	 *
	 * @since 1.0.0
	 *
	 * @param array $products Array of product IDs keyed by tier.
	 */
	public function set_prize_products( $products ) {
		$this->update_meta_data( '_rfwc_prize_products', $products );
	}

	/**
	 * Get store credit prize amount.
	 *
	 * @since 1.0.0
	 *
	 * @param int $tier Prize tier (1-5) for multi-winner raffles.
	 *
	 * @return float Credit amount.
	 */
	public function get_prize_credit_amount( $tier = 1 ) {
		$tier = max( 1, min( 5, absint( $tier ) ) );

		// Try to get tiered credits first.
		$prize_credits = $this->get_meta( '_rfwc_prize_credits', true );

		if ( is_array( $prize_credits ) && isset( $prize_credits[ $tier ] ) ) {
			return floatval( $prize_credits[ $tier ] );
		}

		// Backward compatibility: fall back to single value.
		$amount = $this->get_meta( '_rfwc_prize_credit_amount', true );
		return '' === $amount ? 0 : floatval( $amount );
	}

	/**
	 * Set store credit prize amount.
	 *
	 * @since 1.0.0
	 *
	 * @param float $amount Credit amount.
	 * @param int   $tier   Prize tier (1-5) for multi-winner raffles.
	 */
	public function set_prize_credit_amount( $amount, $tier = 1 ) {
		$tier          = max( 1, min( 5, absint( $tier ) ) );
		$prize_credits = $this->get_meta( '_rfwc_prize_credits', true );

		if ( ! is_array( $prize_credits ) ) {
			$prize_credits = array();
		}

		$prize_credits[ $tier ] = floatval( $amount );
		$this->update_meta_data( '_rfwc_prize_credits', $prize_credits );
	}

	/**
	 * Check if auto-fulfill is enabled.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if auto-fulfill is enabled.
	 */
	public function is_auto_fulfill_enabled() {
		return 'yes' === $this->get_meta( '_rfwc_auto_fulfill', true );
	}

	/**
	 * Set auto-fulfill status.
	 *
	 * @since 1.0.0
	 *
	 * @param bool $enabled Enabled status.
	 */
	public function set_auto_fulfill( $enabled ) {
		$this->update_meta_data( '_rfwc_auto_fulfill', $enabled ? 'yes' : 'no' );
	}

	/**
	 * Get formatted prize display based on prize type.
	 *
	 * @since 1.0.0
	 *
	 * @param int $tier Prize tier (for multi-winner raffles).
	 *
	 * @return string Formatted prize display.
	 */
	public function get_formatted_prize( $tier = 1 ) {
		$prize_type = $this->get_prize_type();

		switch ( $prize_type ) {
			case 'product':
				$product = $this->get_prize_product( $tier );
				if ( $product ) {
					return sprintf(
						'<a href="%s">%s</a>',
						esc_url( get_permalink( $product->get_id() ) ),
						esc_html( $product->get_name() )
					);
				}
				break;

			case 'store_credit':
				$amount = $this->get_prize_credit_amount( $tier );
				if ( $amount > 0 ) {
					return sprintf(
						/* translators: %s: credit amount */
						__( '%s Store Credit', 'raffle-for-woocommerce' ),
						wc_price( $amount )
					);
				}
				break;
		}

		// Default to custom description.
		return $this->get_prize_description( $tier );
	}

	/**
	 * Get ticket number format.
	 *
	 * @since 1.0.0
	 *
	 * @return string Format: 'sequential' or 'random'.
	 */
	public function get_ticket_format() {
		$format = $this->get_meta( '_rfwc_ticket_format', true );
		return '' === $format ? get_option( 'rfwc_ticket_number_format', 'sequential' ) : $format;
	}

	/**
	 * Set ticket number format.
	 *
	 * @since 1.0.0
	 *
	 * @param string $format Format.
	 */
	public function set_ticket_format( $format ) {
		$this->update_meta_data( '_rfwc_ticket_format', $format );
	}

	/**
	 * Get ticket prefix.
	 *
	 * @since 1.0.0
	 *
	 * @return string Ticket prefix.
	 */
	public function get_ticket_prefix() {
		$prefix = $this->get_meta( '_rfwc_ticket_prefix', true );
		return '' === $prefix ? get_option( 'rfwc_ticket_prefix', '' ) : $prefix;
	}

	/**
	 * Set ticket prefix.
	 *
	 * @since 1.0.0
	 *
	 * @param string $prefix Prefix.
	 */
	public function set_ticket_prefix( $prefix ) {
		$this->update_meta_data( '_rfwc_ticket_prefix', sanitize_text_field( $prefix ) );
	}

	/**
	 * Get winner selection method.
	 *
	 * @since 1.0.0
	 *
	 * @return string Method: 'manual', 'auto', or 'random_org'.
	 */
	public function get_winner_selection_method() {
		$method = $this->get_meta( '_rfwc_winner_selection', true );
		return '' === $method ? 'manual' : $method;
	}

	/**
	 * Set winner selection method.
	 *
	 * @since 1.0.0
	 *
	 * @param string $method Selection method.
	 */
	public function set_winner_selection_method( $method ) {
		$this->update_meta_data( '_rfwc_winner_selection', $method );
	}

	/**
	 * Check if raffle is sold out.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if sold out.
	 */
	public function is_sold_out() {
		$available = $this->get_available_tickets();
		return 'unlimited' !== $available && $available <= 0;
	}

	/**
	 * Get progress percentage.
	 *
	 * @since 1.0.0
	 *
	 * @return int Progress percentage.
	 */
	public function get_progress_percentage() {
		$total = $this->get_total_tickets();

		if ( 'unlimited' === $total || 0 === $total ) {
			return 0;
		}

		$sold = $this->get_tickets_sold();
		return min( 100, round( ( $sold / $total ) * 100 ) );
	}

	/**
	 * Check if raffle has winners.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if raffle has at least one winner.
	 */
	public function has_winners() {
		return RFWC_Winner::get_winner_count( $this->get_id() ) > 0;
	}

	/**
	 * Get raffle winners.
	 *
	 * @since 1.0.0
	 *
	 * @return array Array of RFWC_Winner objects.
	 */
	public function get_winners() {
		return RFWC_Winner::get_by_raffle( $this->get_id() );
	}
}
