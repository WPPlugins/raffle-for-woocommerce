<?php
/**
 * Admin order functionality.
 *
 * Handles displaying gift recipient information and ticket numbers in admin order details.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin order class.
 *
 * @since 1.0.0
 */
class RFWC_Admin_Order {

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
		// Add raffle info metabox.
		add_action( 'add_meta_boxes', array( $this, 'add_raffle_metabox' ) );

		// Add custom column to orders list.
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_order_columns' ) );
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_order_columns' ) );

		// Populate custom column.
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_order_columns' ), 10, 2 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'render_order_columns_hpos' ), 10, 2 );
	}

	/**
	 * Add raffle info metabox.
	 *
	 * @since 1.0.0
	 */
	public function add_raffle_metabox() {
		$screen = wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
			? wc_get_page_screen_id( 'shop-order' )
			: 'shop_order';

		add_meta_box(
			'rfwc-raffle-info',
			'<span class="rfwc-metabox-title"><span class="dashicons dashicons-tickets-alt"></span>' . __( 'Raffle Information', 'raffle-for-woocommerce' ) . '</span>',
			array( $this, 'render_raffle_metabox' ),
			$screen,
			'normal',
			'high'
		);
	}

	/**
	 * Render raffle metabox content.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_Post|WC_Order $post_or_order Post or order object.
	 */
	public function render_raffle_metabox( $post_or_order ) {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );

		if ( ! $order ) {
			echo '<p>' . esc_html__( 'Order not found.', 'raffle-for-woocommerce' ) . '</p>';
			return;
		}

		$this->display_raffle_info( $order );
	}

	/**
	 * Display raffle information in order details.
	 *
	 * Shows gift info and ticket numbers.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Order object.
	 */
	public function display_raffle_info( $order ) {
		// Check if order has raffle products.
		$has_raffle = false;
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( $product && 'raffle' === $product->get_type() ) {
				$has_raffle = true;
				break;
			}
		}

		if ( ! $has_raffle ) {
			echo '<p class="rfwc-no-raffle">' . esc_html__( 'This order does not contain raffle products.', 'raffle-for-woocommerce' ) . '</p>';
			return;
		}

		$is_gift         = 'yes' === $order->get_meta( '_rfwc_is_gift' );
		$recipient_name  = $order->get_meta( '_rfwc_recipient_name' );
		$recipient_email = $order->get_meta( '_rfwc_recipient_email' );
		$gift_message    = $order->get_meta( '_rfwc_gift_message' );

		// Get tickets for this order.
		$tickets = class_exists( 'RFWC_Ticket' ) ? RFWC_Ticket::get_by_order( $order->get_id() ) : array();

		// Build ticket numbers list.
		$ticket_numbers = array();
		foreach ( $tickets as $ticket ) {
			$ticket_numbers[] = $ticket->get_formatted_ticket_number();
		}
		?>
		<div class="rfwc-metabox-content">
			<?php if ( $is_gift ) : ?>
				<div class="rfwc-gift-badge">
					<span class="dashicons dashicons-heart"></span>
					<?php esc_html_e( 'Gift Purchase', 'raffle-for-woocommerce' ); ?>
				</div>
			<?php endif; ?>

			<table class="rfwc-info-table">
				<?php if ( ! empty( $ticket_numbers ) ) : ?>
					<tr>
						<th><?php esc_html_e( 'Ticket Numbers', 'raffle-for-woocommerce' ); ?></th>
						<td>
							<?php foreach ( $ticket_numbers as $num ) : ?>
								<code class="rfwc-ticket-code"><?php echo esc_html( $num ); ?></code>
							<?php endforeach; ?>
						</td>
					</tr>
				<?php endif; ?>

				<?php if ( $is_gift ) : ?>
					<tr>
						<th><?php esc_html_e( 'Ticket Holder', 'raffle-for-woocommerce' ); ?></th>
						<td><?php echo esc_html( $recipient_name ); ?></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Recipient Email', 'raffle-for-woocommerce' ); ?></th>
						<td><a href="mailto:<?php echo esc_attr( $recipient_email ); ?>"><?php echo esc_html( $recipient_email ); ?></a></td>
					</tr>
					<?php if ( ! empty( $gift_message ) ) : ?>
						<tr>
							<th><?php esc_html_e( 'Gift Message', 'raffle-for-woocommerce' ); ?></th>
							<td><em><?php echo esc_html( $gift_message ); ?></em></td>
						</tr>
					<?php endif; ?>
				<?php endif; ?>
			</table>
		</div>
		<?php
	}

	/**
	 * Add custom columns to orders list.
	 *
	 * @since 1.0.0
	 *
	 * @param array $columns Existing columns.
	 * @return array Modified columns.
	 */
	public function add_order_columns( $columns ) {
		$new_columns = array();

		foreach ( $columns as $key => $value ) {
			$new_columns[ $key ] = $value;

			// Add gift column after order status.
			if ( 'order_status' === $key ) {
				$new_columns['rfwc_gift'] = __( 'Gift', 'raffle-for-woocommerce' );
			}
		}

		return $new_columns;
	}

	/**
	 * Render custom order columns (legacy).
	 *
	 * @since 1.0.0
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 */
	public function render_order_columns( $column, $post_id ) {
		if ( 'rfwc_gift' !== $column ) {
			return;
		}

		$order = wc_get_order( $post_id );
		$this->render_gift_column( $order );
	}

	/**
	 * Render custom order columns (HPOS).
	 *
	 * @since 1.0.0
	 *
	 * @param string   $column Column name.
	 * @param WC_Order $order  Order object.
	 */
	public function render_order_columns_hpos( $column, $order ) {
		if ( 'rfwc_gift' !== $column ) {
			return;
		}

		$this->render_gift_column( $order );
	}

	/**
	 * Render gift column content.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order|false $order Order object.
	 */
	private function render_gift_column( $order ) {
		if ( ! $order ) {
			echo '—';
			return;
		}

		$is_gift = $order->get_meta( '_rfwc_is_gift' );

		if ( 'yes' !== $is_gift ) {
			echo '—';
			return;
		}

		$recipient_name = $order->get_meta( '_rfwc_recipient_name' );
		printf(
			'<span class="dashicons dashicons-heart rfwc-gift-icon" title="%s"></span> %s',
			esc_attr__( 'Gift Purchase', 'raffle-for-woocommerce' ),
			esc_html( $recipient_name )
		);
	}
}

