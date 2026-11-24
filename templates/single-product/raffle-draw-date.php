<?php
/**
 * Raffle draw date template.
 *
 * Shows when the winners are drawn, for raffles whose draw date is later
 * than the end date.
 *
 * @package RaffleForWooCommerce
 * @since   1.1.20
 *
 * @var RFWC_Product_Raffle $product        The raffle product object.
 * @var int                 $draw_timestamp Scheduled draw timestamp.
 */

defined( 'ABSPATH' ) || exit;
?>
<p class="rfwc-scheduled-draw">
	<span class="rfwc-scheduled-draw-label"><?php esc_html_e( 'Draw date', 'raffle-for-woocommerce' ); ?></span>
	<span class="rfwc-scheduled-draw-value"><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $draw_timestamp ) ); ?></span>
</p>
