<?php
/**
 * Storefront display for raffle products.
 *
 * Renders countdown timers, ticket progress bars, prize details,
 * and add to cart forms on raffle product pages.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Frontend class.
 *
 * @since 1.0.0
 */
class RFWC_Frontend {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks for frontend functionality.
	 *
	 * @since 1.0.0
	 */
	private function init_hooks() {
		// Enqueue frontend scripts and styles.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

		// Add raffle data to product page.
		add_action( 'woocommerce_single_product_summary', array( $this, 'display_raffle_countdown' ), 15 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'display_raffle_progress' ), 16 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'display_raffle_prize' ), 17 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'display_raffle_winners' ), 18 );

		// Use custom add to cart template for raffle products.
		add_action( 'woocommerce_raffle_add_to_cart', array( $this, 'add_to_cart_template' ) );

		// Modify add to cart button text.
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( $this, 'add_to_cart_text' ), 10, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'add_to_cart_text' ), 10, 2 );

		// Add body class for raffle products.
		add_filter( 'body_class', array( $this, 'add_body_class' ) );

		// Template loader for custom templates.
		add_filter( 'woocommerce_locate_template', array( $this, 'locate_template' ), 10, 3 );
	}

	/**
	 * Enqueue frontend scripts and styles.
	 *
	 * @since 1.0.0
	 */
	public function enqueue_scripts() {
		// Load CSS on WooCommerce pages (product, cart, checkout, and account).
		$load_css = is_product() || is_cart() || is_checkout() || is_account_page();

		if ( $load_css ) {
			wp_enqueue_style(
				'rfwc-frontend',
				RFWC_PLUGIN_URL . 'assets/css/frontend.css',
				array(),
				RFWC_VERSION
			);
		}

		// Load JS only on product pages for countdown functionality.
		if ( ! is_product() ) {
			return;
		}

		wp_enqueue_script(
			'rfwc-frontend',
			RFWC_PLUGIN_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			RFWC_VERSION,
			true
		);

		wp_localize_script(
			'rfwc-frontend',
			'rfwc_params',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'rfwc-frontend-nonce' ),
				'i18n'     => array(
					'days'    => __( 'Days', 'raffle-for-woocommerce' ),
					'hours'   => __( 'Hours', 'raffle-for-woocommerce' ),
					'minutes' => __( 'Minutes', 'raffle-for-woocommerce' ),
					'seconds' => __( 'Seconds', 'raffle-for-woocommerce' ),
					'ended'   => __( 'Raffle has ended', 'raffle-for-woocommerce' ),
					'started' => __( 'Raffle has started', 'raffle-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Display countdown timer on product page.
	 *
	 * Shows time remaining until raffle starts or ends, depending on current status.
	 *
	 * @since 1.0.0
	 */
	public function display_raffle_countdown() {
		global $product;

		if ( ! $product || 'raffle' !== $product->get_type() ) {
			return;
		}

		if ( 'yes' !== get_option( 'rfwc_show_countdown', 'yes' ) ) {
			return;
		}

		$end_timestamp   = $product->get_end_timestamp();
		$start_timestamp = $product->get_start_timestamp();
		$has_started     = $product->has_started();
		$has_ended       = $product->has_ended();

		// Pass variables to template.
		wc_get_template(
			'single-product/raffle-countdown.php',
			array(
				'product'         => $product,
				'end_timestamp'   => $end_timestamp,
				'start_timestamp' => $start_timestamp,
				'has_started'     => $has_started,
				'has_ended'       => $has_ended,
			),
			'',
			RFWC_PLUGIN_PATH . 'templates/'
		);
	}

	/**
	 * Display progress bar on product page.
	 *
	 * Shows ticket sales progress with sold and remaining counts.
	 *
	 * @since 1.0.0
	 */
	public function display_raffle_progress() {
		global $product;

		if ( ! $product || 'raffle' !== $product->get_type() ) {
			return;
		}

		if ( 'yes' !== get_option( 'rfwc_show_progress_bar', 'yes' ) ) {
			return;
		}

		$total      = $product->get_total_tickets();
		$sold       = $product->get_tickets_sold();
		$available  = $product->get_available_tickets();
		$percentage = $product->get_progress_percentage();

		wc_get_template(
			'single-product/raffle-progress.php',
			array(
				'product'    => $product,
				'total'      => $total,
				'sold'       => $sold,
				'available'  => $available,
				'percentage' => $percentage,
			),
			'',
			RFWC_PLUGIN_PATH . 'templates/'
		);
	}

	/**
	 * Display prize information on product page.
	 *
	 * Shows prize description and optional monetary value for all prize tiers.
	 *
	 * @since 1.0.0
	 */
	public function display_raffle_prize() {
		global $product;

		if ( ! $product || 'raffle' !== $product->get_type() ) {
			return;
		}

		$prize_type  = $product->get_prize_type();
		$num_winners = $product->get_number_of_winners();
		$show_value  = 'yes' === get_option( 'rfwc_show_prize_value', 'yes' );

		// Build prize data for all tiers.
		$prize_descriptions = array();
		$prize_values       = array();
		$prize_credits      = array();

		for ( $tier = 1; $tier <= $num_winners; $tier++ ) {
			$prize_descriptions[ $tier ] = $product->get_prize_description( $tier );
			$prize_values[ $tier ]       = $product->get_prize_value( $tier );
			$prize_credits[ $tier ]      = $product->get_prize_credit_amount( $tier );
		}

		// For backward compatibility, also pass single values (tier 1).
		$prize_description = $product->get_prize_description();
		$prize_value       = $product->get_prize_value();

		// Exit early if nothing to display for custom type.
		if ( 'custom' === $prize_type ) {
			$has_description = false;
			$has_value       = false;
			foreach ( $prize_descriptions as $desc ) {
				if ( ! empty( $desc ) ) {
					$has_description = true;
					break;
				}
			}
			foreach ( $prize_values as $val ) {
				if ( $val > 0 ) {
					$has_value = true;
					break;
				}
			}
			if ( ! $has_description && ( ! $show_value || ! $has_value ) ) {
				return;
			}
		}

		wc_get_template(
			'single-product/raffle-prize.php',
			array(
				'product'            => $product,
				'prize_description'  => $prize_description,
				'prize_value'        => $prize_value,
				'prize_descriptions' => $prize_descriptions,
				'prize_values'       => $prize_values,
				'prize_credits'      => $prize_credits,
				'show_value'         => $show_value,
			),
			'',
			RFWC_PLUGIN_PATH . 'templates/'
		);
	}

	/**
	 * Display raffle winners on product page.
	 *
	 * Shows the winners after a raffle has been drawn.
	 *
	 * @since 1.0.0
	 */
	public function display_raffle_winners() {
		global $product;

		if ( ! $product || 'raffle' !== $product->get_type() ) {
			return;
		}

		// Only show winners if raffle has ended and winners have been selected.
		if ( ! RFWC_Winner::raffle_has_winners( $product->get_id() ) ) {
			return;
		}

		$winners = RFWC_Winner::get_by_raffle( $product->get_id() );

		if ( empty( $winners ) ) {
			return;
		}

		wc_get_template(
			'single-product/raffle-winners.php',
			array(
				'product' => $product,
				'winners' => $winners,
			),
			'',
			RFWC_PLUGIN_PATH . 'templates/'
		);
	}

	/**
	 * Output the add to cart template for raffle products.
	 *
	 * This is hooked to woocommerce_raffle_add_to_cart action.
	 *
	 * @since 1.0.0
	 */
	public function add_to_cart_template() {
		global $product;

		wc_get_template(
			'single-product/add-to-cart/raffle.php',
			array( 'product' => $product ),
			'',
			RFWC_PLUGIN_PATH . 'templates/'
		);
	}

	/**
	 * Modify add to cart button text for raffle products.
	 *
	 * @since 1.0.0
	 *
	 * @param string     $text    Default button text.
	 * @param WC_Product $product Product object.
	 * @return string Modified button text for raffle products.
	 */
	public function add_to_cart_text( $text, $product ) {
		if ( 'raffle' === $product->get_type() ) {
			return __( 'Buy Ticket', 'raffle-for-woocommerce' );
		}
		return $text;
	}

	/**
	 * Add body class for raffle product pages.
	 *
	 * @since 1.0.0
	 *
	 * @param array $classes Existing body classes.
	 * @return array Modified body classes.
	 */
	public function add_body_class( $classes ) {
		if ( is_product() ) {
			global $post;

			// Get product object - global $product might not be set yet during body_class.
			$product = wc_get_product( $post );

			if ( $product && 'raffle' === $product->get_type() ) {
				$classes[] = 'rfwc-raffle-product';

				if ( $product->has_ended() ) {
					$classes[] = 'rfwc-raffle-ended';
				} elseif ( ! $product->has_started() ) {
					$classes[] = 'rfwc-raffle-not-started';
				} elseif ( $product->is_sold_out() ) {
					$classes[] = 'rfwc-raffle-sold-out';
				} else {
					$classes[] = 'rfwc-raffle-active';
				}
			}
		}
		return $classes;
	}

	/**
	 * Locate plugin templates before theme templates.
	 *
	 * Allows themes to override plugin templates by placing them in
	 * woocommerce/raffle-for-woocommerce/ directory.
	 *
	 * @since 1.0.0
	 *
	 * @param string $template      Located template path.
	 * @param string $template_name Template name.
	 * @param string $template_path Template path.
	 * @return string Modified template path.
	 */
	public function locate_template( $template, $template_name, $template_path ) {
		// Only handle our templates.
		if ( strpos( $template_name, 'raffle' ) === false ) {
			return $template;
		}

		// Check in theme first.
		$theme_template = locate_template(
			array(
				trailingslashit( $template_path ) . $template_name,
				'raffle-for-woocommerce/' . $template_name,
			)
		);

		if ( $theme_template ) {
			return $theme_template;
		}

		// Check in plugin.
		$plugin_template = RFWC_PLUGIN_PATH . 'templates/' . $template_name;

		if ( file_exists( $plugin_template ) ) {
			return $plugin_template;
		}

		return $template;
	}
}
