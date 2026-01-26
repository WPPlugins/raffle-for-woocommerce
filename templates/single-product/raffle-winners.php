<?php
/**
 * Raffle Winners Display.
 *
 * Shows winners on the raffle product page.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 *
 * @var RFWC_Product_Raffle $product Raffle product.
 * @var array             $winners Array of RFWC_Winner objects.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hooks.

if ( empty( $winners ) ) {
	return;
}

$show_winner_details = apply_filters( 'rfwc_show_winner_details', true, $product );
?>

<div class="rfwc-winners-section">
	<div class="rfwc-winners-announcement">
		<div class="rfwc-winners-header">
			<span class="rfwc-trophy-icon">🏆</span>
			<span class="rfwc-winners-title">
				<?php
				printf(
					esc_html(
						/* translators: %d: number of winners */
						_n(
							'Congratulations to our %d winner!',
							'Congratulations to our %d winners!',
							count( $winners ),
							'raffle-for-woocommerce'
						)
					),
					count( $winners )
				);
				?>
			</span>
		</div>

		<div class="rfwc-winners-list">
			<?php
			foreach ( $winners as $winner ) :
				$ticket = $winner->get_ticket();
				if ( ! $ticket ) {
					continue;
				}

				$holder_name = $ticket->get_holder_name();

				// Optionally mask part of the name for privacy.
				if ( apply_filters( 'rfwc_mask_winner_name', false, $winner ) ) {
					$parts = explode( ' ', $holder_name );
					if ( count( $parts ) > 1 ) {
						$last_name   = array_pop( $parts );
						$holder_name = implode( ' ', $parts ) . ' ' . substr( $last_name, 0, 1 ) . '.';
					}
				}
				?>
				<div class="rfwc-winner-item">
					<span class="rfwc-winner-tier">
						<?php if ( $winner->get_prize_tier() === 1 ) : ?>
							<span class="rfwc-medal rfwc-medal-gold">🥇</span>
						<?php elseif ( $winner->get_prize_tier() === 2 ) : ?>
							<span class="rfwc-medal rfwc-medal-silver">🥈</span>
						<?php elseif ( $winner->get_prize_tier() === 3 ) : ?>
							<span class="rfwc-medal rfwc-medal-bronze">🥉</span>
						<?php else : ?>
							<span class="rfwc-tier-number"><?php echo esc_html( $winner->get_prize_tier() ); ?></span>
						<?php endif; ?>
					</span>

					<div class="rfwc-winner-info">
						<?php if ( $show_winner_details ) : ?>
							<span class="rfwc-winner-name"><?php echo esc_html( $holder_name ); ?></span>
							<span class="rfwc-winner-ticket">
								<?php
								printf(
									/* translators: %s: ticket number */
									esc_html__( 'Ticket: %s', 'raffle-for-woocommerce' ),
									esc_html( $ticket->get_formatted_ticket_number() )
								);
								?>
							</span>
						<?php else : ?>
							<span class="rfwc-winner-name"><?php esc_html_e( 'Winner Selected', 'raffle-for-woocommerce' ); ?></span>
						<?php endif; ?>
					</div>

					<?php if ( $winner->is_claimed() ) : ?>
						<span class="rfwc-winner-claimed" title="<?php esc_attr_e( 'Prize Claimed', 'raffle-for-woocommerce' ); ?>">✓</span>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<?php
		$draw_date = $product->get_meta( '_rfwc_draw_date' );
		if ( $draw_date ) :
			?>
			<p class="rfwc-draw-date">
				<?php
				printf(
					/* translators: %s: date */
					esc_html__( 'Drawn on: %s', 'raffle-for-woocommerce' ),
					esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $draw_date ) ) )
				);
				?>
			</p>
		<?php endif; ?>
	</div>
</div>

