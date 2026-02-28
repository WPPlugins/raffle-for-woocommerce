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
$is_name_masked      = apply_filters( 'rfwc_mask_winner_name', false, null );
$show_avatar         = isset( $show_avatar ) ? $show_avatar : true;
$show_city           = isset( $show_city ) ? $show_city : apply_filters( 'rfwc_show_winner_city', true );
$show_ticket         = isset( $show_ticket ) ? $show_ticket : true;
$show_date           = isset( $show_date ) ? $show_date : true;
$show_link           = isset( $show_link ) ? $show_link : true;

if ( $is_name_masked ) {
	$show_city = false;
}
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

				$holder_name  = $ticket->get_holder_name();
				$holder_email = $ticket->get_holder_email();

				if ( apply_filters( 'rfwc_mask_winner_name', false, $winner ) ) {
					$parts = explode( ' ', $holder_name );
					if ( count( $parts ) > 1 ) {
						$last_name   = array_pop( $parts );
						$holder_name = implode( ' ', $parts ) . ' ' . substr( $last_name, 0, 1 ) . '.';
					}
				}

				$holder_city = ( $show_city && $show_winner_details ) ? $ticket->get_holder_city() : '';
				?>
				<div class="rfwc-winner-item">
					<?php if ( $show_avatar && $show_winner_details ) : ?>
						<span class="rfwc-winner-avatar">
							<?php echo get_avatar( $holder_email, 48, '', $holder_name ); ?>
						</span>
					<?php endif; ?>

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
							<?php if ( $holder_city ) : ?>
								<span class="rfwc-winner-city"><?php echo esc_html( $holder_city ); ?></span>
							<?php endif; ?>
							<?php if ( $show_ticket ) : ?>
								<span class="rfwc-winner-ticket">
									<?php
									printf(
										/* translators: %s: ticket number */
										esc_html__( 'Ticket: %s', 'raffle-for-woocommerce' ),
										esc_html( $ticket->get_formatted_ticket_number() )
									);
									?>
								</span>
							<?php endif; ?>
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
		if ( $show_date && $draw_date ) :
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

		<?php if ( $show_link ) : ?>
			<?php $product_url = get_permalink( $product->get_id() ); ?>
			<?php if ( $product_url ) : ?>
				<p class="rfwc-winner-product-link">
					<a href="<?php echo esc_url( $product_url ); ?>">
						<?php echo esc_html( $product->get_name() ); ?>
					</a>
				</p>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>

