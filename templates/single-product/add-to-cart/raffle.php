<?php
/**
 * Raffle product add to cart template.
 *
 * Displays ticket quantity selector and add to cart button for raffle products.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 *
 * @var RFWC_Product_Raffle $product The raffle product object.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hooks.

global $product;

if ( ! $product->is_purchasable() ) {
	return;
}

// Get raffle status.
$has_started = $product->has_started();
$has_ended   = $product->has_ended();
$is_sold_out = $product->is_sold_out();

// Display status message if raffle is not available for purchase.
if ( ! $has_started ) {
	$start_timestamp = $product->get_start_timestamp();
	?>
	<div class="rfwc-raffle-notice rfwc-notice-not-started">
		<p>
			<?php
			if ( $start_timestamp ) {
				printf(
					/* translators: %s: raffle start date and time */
					esc_html__( 'This raffle starts on %s.', 'raffle-for-woocommerce' ),
					esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $start_timestamp ) )
				);
			} else {
				esc_html_e( 'This raffle has not started yet.', 'raffle-for-woocommerce' );
			}
			?>
		</p>
	</div>
	<?php
	return;
}

if ( $has_ended ) {
	?>
	<div class="rfwc-raffle-notice rfwc-notice-ended">
		<p><?php esc_html_e( 'This raffle has ended.', 'raffle-for-woocommerce' ); ?></p>
	</div>
	<?php
	return;
}

if ( $is_sold_out ) {
	?>
	<div class="rfwc-raffle-notice rfwc-notice-sold-out">
		<p><?php esc_html_e( 'Sorry, all tickets have been sold.', 'raffle-for-woocommerce' ); ?></p>
	</div>
	<?php
	return;
}

// Get ticket constraints.
$max_per_customer = $product->get_max_tickets_per_customer();
$available        = $product->get_available_tickets();

// Determine maximum quantity.
$max_qty = 999;
if ( $max_per_customer > 0 ) {
	$max_qty = min( $max_qty, $max_per_customer );
}
if ( 'unlimited' !== $available ) {
	$max_qty = min( $max_qty, (int) $available );
}

echo wc_get_stock_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
?>

<form class="cart" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype="multipart/form-data">
	<?php do_action( 'woocommerce_before_add_to_cart_quantity' ); ?>

	<?php
	woocommerce_quantity_input(
		array(
			'min_value'   => 1,
			'max_value'   => $max_qty,
			'input_value' => 1,
			'input_name'  => 'quantity',
		),
		$product
	);
	?>

	<?php do_action( 'woocommerce_after_add_to_cart_quantity' ); ?>

	<?php if ( $product->is_gift_enabled() ) : ?>
		<div class="rfwc-gift-toggle">
			<label for="rfwc_is_gift">
				<input type="checkbox" id="rfwc_is_gift" name="rfwc_is_gift" value="1" />
				<?php esc_html_e( 'This is a gift for someone else', 'raffle-for-woocommerce' ); ?>
			</label>
			<span class="rfwc-gift-toggle-hint">
				<?php esc_html_e( 'You can add recipient details at checkout.', 'raffle-for-woocommerce' ); ?>
			</span>
		</div>
	<?php endif; ?>

	<button type="submit" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>" class="single_add_to_cart_button button alt<?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ); ?>">
		<?php echo esc_html( $product->single_add_to_cart_text() ); ?>
	</button>

	<?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>

	<?php if ( $max_per_customer > 0 ) : ?>
		<span class="rfwc-max-tickets-notice">
			<?php
			printf(
				/* translators: %d: maximum tickets per customer */
				esc_html__( 'Maximum %d tickets per customer. Gift purchases do not count toward this limit.', 'raffle-for-woocommerce' ),
				absint( $max_per_customer )
			);
			?>
		</span>
	<?php endif; ?>
</form>
