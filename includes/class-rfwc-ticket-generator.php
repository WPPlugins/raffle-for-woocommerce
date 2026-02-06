<?php
/**
 * Automatic ticket creation on order completion.
 *
 * Generates raffle tickets when WooCommerce orders containing
 * raffle products are marked as completed or processing.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates tickets when orders with raffle products are paid.
 *
 * @since 1.0.0
 */
class RFWC_Ticket_Generator {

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
		// Generate tickets when order is completed or processing.
		add_action( 'woocommerce_order_status_completed', array( $this, 'generate_tickets_for_order' ), 10, 1 );
		add_action( 'woocommerce_order_status_processing', array( $this, 'maybe_generate_tickets_for_order' ), 10, 1 );

		// Cancel tickets when order is cancelled or refunded.
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'cancel_tickets_for_order' ), 10, 1 );
		add_action( 'woocommerce_order_status_refunded', array( $this, 'cancel_tickets_for_order' ), 10, 1 );

		// Display tickets in order details (admin and frontend).
		add_action( 'woocommerce_order_item_meta_end', array( $this, 'display_tickets_in_order' ), 10, 3 );

		// Hide raw meta data from order item display.
		add_filter( 'woocommerce_hidden_order_itemmeta', array( $this, 'hide_order_item_meta' ) );

		// Display gift info on frontend order details.
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'display_gift_info_frontend' ), 10, 1 );
	}

	/**
	 * Maybe generate tickets for order on processing status.
	 *
	 * Only generates if auto-generate on payment is enabled.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Order ID.
	 */
	public function maybe_generate_tickets_for_order( $order_id ) {
		if ( 'yes' === get_option( 'rfwc_auto_generate_on_payment', 'yes' ) ) {
			$this->generate_tickets_for_order( $order_id );
		}
	}

	/**
	 * Generate tickets for an order.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return array Array of generated ticket IDs.
	 */
	public function generate_tickets_for_order( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return array();
		}

		// Check if tickets already generated for this order.
		$tickets_generated = $order->get_meta( '_rfwc_tickets_generated', true );
		if ( 'yes' === $tickets_generated ) {
			return array();
		}

		$generated_tickets = array();

		// Get gift information from order.
		$is_gift              = 'yes' === $order->get_meta( '_rfwc_is_gift', true );
		$recipient_first_name = $order->get_meta( '_rfwc_recipient_first_name', true );
		$recipient_last_name  = $order->get_meta( '_rfwc_recipient_last_name', true );
		$recipient_email      = $order->get_meta( '_rfwc_recipient_email', true );
		$gift_message         = $order->get_meta( '_rfwc_gift_message', true );
		$recipient_name       = trim( $recipient_first_name . ' ' . $recipient_last_name );

		// Get purchaser information.
		$purchaser_id    = $order->get_customer_id();
		$purchaser_name  = $order->get_formatted_billing_full_name();
		$purchaser_email = $order->get_billing_email();

		// Process each order item.
		foreach ( $order->get_items() as $item_id => $item ) {
			$product = $item->get_product();

			if ( ! $product || 'raffle' !== $product->get_type() ) {
				continue;
			}

			$raffle_id = $product->get_id();
			$quantity  = $item->get_quantity();

			// Generate tickets for each quantity.
			for ( $i = 0; $i < $quantity; $i++ ) {
				$ticket_number = $this->generate_ticket_number( $raffle_id, $product );

				$ticket = new RFWC_Ticket();
				$ticket->set_ticket_number( $ticket_number );
				$ticket->set_raffle_id( $raffle_id );
				$ticket->set_order_id( $order_id );
				$ticket->set_order_item_id( $item_id );
				$ticket->set_purchaser_id( $purchaser_id );
				$ticket->set_purchaser_name( $purchaser_name );
				$ticket->set_purchaser_email( $purchaser_email );

				// Set recipient based on gift status.
				if ( $is_gift && ! empty( $recipient_name ) ) {
					$ticket->set_recipient_name( $recipient_name );
					$ticket->set_recipient_email( $recipient_email );
					$ticket->set_is_gift( true );
					$ticket->set_gift_message( $gift_message );
				} else {
					// Non-gift: purchaser is the recipient.
					$ticket->set_recipient_name( $purchaser_name );
					$ticket->set_recipient_email( $purchaser_email );
					$ticket->set_is_gift( false );
				}

				$ticket->set_status( 'active' );

				$ticket_id = $ticket->save();

				if ( $ticket_id ) {
					$generated_tickets[] = $ticket_id;

					/**
					 * Fires after a ticket is generated.
					 *
					 * @since 1.0.0
					 *
					 * @param RFWC_Ticket $ticket   The generated ticket.
					 * @param WC_Order   $order    The order object.
					 * @param bool       $is_gift  Whether this is a gift ticket.
					 */
					do_action( 'rfwc_ticket_generated', $ticket, $order, $is_gift );
				}
			}

			// Store ticket count on order item.
			wc_update_order_item_meta( $item_id, '_rfwc_ticket_count', $quantity );
		}

		// Mark order as having tickets generated.
		if ( ! empty( $generated_tickets ) ) {
			$order->update_meta_data( '_rfwc_tickets_generated', 'yes' );
			$order->update_meta_data( '_rfwc_ticket_ids', $generated_tickets );
			$order->save();

			/**
			 * Fires after tickets are generated for an order.
			 *
			 * @since 1.0.0
			 *
			 * @param int   $order_id          Order ID.
			 * @param array $generated_tickets Array of ticket IDs.
			 */
			do_action( 'rfwc_order_tickets_generated', $order_id, $generated_tickets );

			// Log the generation.
			$this->log_ticket_generation( $order_id, count( $generated_tickets ) );

			// Trigger email notifications.
			$this->trigger_ticket_emails( $order, $generated_tickets );
		}

		return $generated_tickets;
	}

	/**
	 * Trigger email notifications for generated tickets.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order   Order object.
	 * @param array    $ticket_ids Array of generated ticket IDs.
	 */
	private function trigger_ticket_emails( $order, $ticket_ids ) {
		// Group tickets by raffle and type (gift vs non-gift).
		$tickets_by_raffle = array();

		foreach ( $ticket_ids as $ticket_id ) {
			$ticket = new RFWC_Ticket( $ticket_id );

			if ( ! $ticket->get_id() ) {
				continue;
			}

			$raffle_id = $ticket->get_raffle_id();
			$is_gift   = $ticket->is_gift();

			if ( ! isset( $tickets_by_raffle[ $raffle_id ] ) ) {
				$tickets_by_raffle[ $raffle_id ] = array(
					'gift'     => array(),
					'non_gift' => array(),
				);
			}

			if ( $is_gift ) {
				$tickets_by_raffle[ $raffle_id ]['gift'][] = $ticket;
			} else {
				$tickets_by_raffle[ $raffle_id ]['non_gift'][] = $ticket;
			}
		}

		// Trigger emails for each raffle.
		foreach ( $tickets_by_raffle as $raffle_id => $ticket_groups ) {
			// Non-gift tickets: send confirmation to purchaser.
			if ( ! empty( $ticket_groups['non_gift'] ) ) {
				/**
				 * Triggers ticket confirmation email to purchaser.
				 *
				 * @since 1.0.0
				 *
				 * @param int   $order_id  Order ID.
				 * @param array $tickets   Array of RFWC_Ticket objects.
				 * @param int   $raffle_id Raffle product ID.
				 */
				do_action( 'rfwc_tickets_generated', $order->get_id(), $ticket_groups['non_gift'], $raffle_id );
			}

			// Gift tickets: send notification to recipient.
			if ( ! empty( $ticket_groups['gift'] ) ) {
				$first_ticket    = reset( $ticket_groups['gift'] );
				$recipient_email = $first_ticket->get_recipient_email();

				if ( ! empty( $recipient_email ) ) {
					/**
					 * Triggers gift received email to recipient.
					 *
					 * @since 1.0.0
					 *
					 * @param int    $order_id        Order ID.
					 * @param array  $tickets         Array of RFWC_Ticket objects.
					 * @param int    $raffle_id       Raffle product ID.
					 * @param string $recipient_email Recipient email address.
					 */
					do_action( 'rfwc_gift_tickets_generated', $order->get_id(), $ticket_groups['gift'], $raffle_id, $recipient_email );
				}
			}
		}
	}

	/**
	 * Generate a ticket number.
	 *
	 * @since 1.0.0
	 *
	 * @param int               $raffle_id Raffle ID.
	 * @param RFWC_Product_Raffle $product   Raffle product.
	 *
	 * @return string Ticket number.
	 */
	private function generate_ticket_number( $raffle_id, $product ) {
		$format = $product->get_ticket_format();

		if ( 'random' === $format ) {
			return $this->generate_random_number( $raffle_id );
		}

		return $this->generate_sequential_number( $raffle_id );
	}

	/**
	 * Generate a sequential ticket number.
	 *
	 * @since 1.0.0
	 *
	 * @param int $raffle_id Raffle ID.
	 *
	 * @return string Ticket number.
	 */
	private function generate_sequential_number( $raffle_id ) {
		$next_number = RFWC_Ticket::get_next_number( $raffle_id );

		// Pad number with zeros based on total tickets.
		$product       = wc_get_product( $raffle_id );
		$total_tickets = $product ? $product->get_total_tickets() : 'unlimited';

		if ( 'unlimited' !== $total_tickets && $total_tickets > 0 ) {
			$padding = strlen( (string) $total_tickets );
			return str_pad( $next_number, max( $padding, 4 ), '0', STR_PAD_LEFT );
		}

		return str_pad( $next_number, 6, '0', STR_PAD_LEFT );
	}

	/**
	 * Generate a random ticket number.
	 *
	 * @since 1.0.0
	 *
	 * @param int $raffle_id Raffle ID.
	 *
	 * @return string Ticket number.
	 */
	private function generate_random_number( $raffle_id ) {
		$max_attempts = 100;
		$attempts     = 0;

		do {
			// Generate a random alphanumeric string.
			$number = strtoupper( wp_generate_password( 8, false, false ) );
			$exists = RFWC_Ticket::number_exists( $raffle_id, $number );
			++$attempts;
		} while ( $exists && $attempts < $max_attempts );

		// Fallback to sequential if too many collisions.
		if ( $exists ) {
			return $this->generate_sequential_number( $raffle_id );
		}

		return $number;
	}

	/**
	 * Cancel tickets for an order.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Order ID.
	 */
	public function cancel_tickets_for_order( $order_id ) {
		$tickets = RFWC_Ticket::get_by_order( $order_id );

		foreach ( $tickets as $ticket ) {
			$ticket->set_status( 'cancelled' );
			$ticket->save();

			/**
			 * Fires after a ticket is cancelled.
			 *
			 * @since 1.0.0
			 *
			 * @param RFWC_Ticket $ticket   The cancelled ticket.
			 * @param int        $order_id Order ID.
			 */
			do_action( 'rfwc_ticket_cancelled', $ticket, $order_id );
		}

		// Update order meta.
		$order = wc_get_order( $order_id );
		if ( $order ) {
			$order->update_meta_data( '_rfwc_tickets_cancelled', 'yes' );
			$order->save();
		}

		// Log the cancellation.
		$this->log_ticket_cancellation( $order_id, count( $tickets ) );
	}

	/**
	 * Display tickets in order item details.
	 *
	 * @since 1.0.0
	 *
	 * @param int           $item_id Item ID.
	 * @param WC_Order_Item $item    Order item.
	 * @param WC_Order      $order   Order object.
	 */
	public function display_tickets_in_order( $item_id, $item, $order ) {
		$product = $item->get_product();

		if ( ! $product || 'raffle' !== $product->get_type() ) {
			return;
		}

		$tickets = $this->get_tickets_for_order_item( $order->get_id(), $item_id );

		if ( empty( $tickets ) ) {
			return;
		}

		echo '<div class="rfwc-order-tickets">';
		echo '<strong>' . esc_html__( 'Ticket Numbers:', 'raffle-for-woocommerce' ) . '</strong> ';

		$ticket_numbers = array();
		foreach ( $tickets as $ticket ) {
			$ticket_numbers[] = esc_html( $ticket->get_formatted_ticket_number() );
		}

		echo wp_kses_post( implode( ', ', $ticket_numbers ) );
		echo '</div>';
	}

	/**
	 * Get tickets for a specific order item.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Order ID.
	 * @param int $item_id  Order item ID.
	 *
	 * @return RFWC_Ticket[] Array of tickets.
	 */
	public function get_tickets_for_order_item( $order_id, $item_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . esc_sql( $wpdb->prefix . 'rfwc_tickets' ) . ' WHERE order_id = %d AND order_item_id = %d ORDER BY id ASC',
				absint( $order_id ),
				absint( $item_id )
			)
		);

		$tickets = array();
		if ( $rows ) {
			foreach ( $rows as $row ) {
				$tickets[] = new RFWC_Ticket( $row );
			}
		}

		return $tickets;
	}

	/**
	 * Log ticket generation.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id     Order ID.
	 * @param int $ticket_count Number of tickets generated.
	 */
	private function log_ticket_generation( $order_id, $ticket_count ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// Find raffle IDs from tickets.
		$tickets    = RFWC_Ticket::get_by_order( $order_id );
		$raffle_ids = array_unique(
			wp_list_pluck(
				array_map(
					function ( $t ) {
						return (object) array( 'raffle_id' => $t->get_raffle_id() );
					},
					$tickets
				),
				'raffle_id'
			)
		);

		foreach ( $raffle_ids as $raffle_id ) {
			$this->add_log_entry(
				$raffle_id,
				'tickets_generated',
				sprintf(
					/* translators: 1: ticket count, 2: order ID */
					__( '%1$d tickets generated for order #%2$d', 'raffle-for-woocommerce' ),
					$ticket_count,
					$order_id
				)
			);
		}
	}

	/**
	 * Log ticket cancellation.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id     Order ID.
	 * @param int $ticket_count Number of tickets cancelled.
	 */
	private function log_ticket_cancellation( $order_id, $ticket_count ) {
		$tickets    = RFWC_Ticket::get_by_order( $order_id );
		$raffle_ids = array_unique(
			wp_list_pluck(
				array_map(
					function ( $t ) {
						return (object) array( 'raffle_id' => $t->get_raffle_id() );
					},
					$tickets
				),
				'raffle_id'
			)
		);

		foreach ( $raffle_ids as $raffle_id ) {
			$this->add_log_entry(
				$raffle_id,
				'tickets_cancelled',
				sprintf(
					/* translators: 1: ticket count, 2: order ID */
					__( '%1$d tickets cancelled for order #%2$d', 'raffle-for-woocommerce' ),
					$ticket_count,
					$order_id
				)
			);
		}
	}

	/**
	 * Add a log entry.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $raffle_id Raffle ID.
	 * @param string $action    Action performed.
	 * @param string $message   Log message.
	 */
	private function add_log_entry( $raffle_id, $action, $message ) {
		global $wpdb;

		$table = esc_sql( $wpdb->prefix . 'rfwc_log' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$table,
			array(
				'raffle_id' => $raffle_id,
				'action'    => $action,
				'message'   => $message,
				'user_id'   => get_current_user_id(),
			),
			array( '%d', '%s', '%s', '%d' )
		);
	}

	/**
	 * Get tickets for a user (by email).
	 *
	 * @since 1.0.0
	 *
	 * @param string $email User email.
	 * @param string $type  Type: 'purchased', 'received', or 'all'.
	 *
	 * @return RFWC_Ticket[] Array of tickets.
	 */
	public static function get_user_tickets( $email, $type = 'all' ) {
		if ( 'purchased' === $type ) {
			return RFWC_Ticket::get_by_purchaser_email( $email );
		}

		if ( 'received' === $type ) {
			return RFWC_Ticket::get_by_recipient_email( $email );
		}

		// Get all tickets (purchased and received).
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . esc_sql( $wpdb->prefix . 'rfwc_tickets' ) . ' WHERE purchaser_email = %s OR recipient_email = %s ORDER BY created_at DESC',
				sanitize_email( $email ),
				sanitize_email( $email )
			)
		);

		$tickets = array();
		if ( $rows ) {
			foreach ( $rows as $row ) {
				$tickets[] = new RFWC_Ticket( $row );
			}
		}

		return $tickets;
	}

	/**
	 * Hide internal order item meta from display.
	 *
	 * This prevents raw meta keys like _rfwc_ticket_count from showing
	 * in admin and frontend order details.
	 *
	 * @since 1.0.0
	 *
	 * @param array $hidden_meta Array of hidden meta keys.
	 *
	 * @return array Modified array of hidden meta keys.
	 */
	public function hide_order_item_meta( $hidden_meta ) {
		$hidden_meta[] = '_rfwc_ticket_count';
		$hidden_meta[] = '_rfwc_tickets_generated';
		return $hidden_meta;
	}

	/**
	 * Display gift information on frontend order details.
	 *
	 * Shows the customer who they bought the gift for.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Order object.
	 */
	public function display_gift_info_frontend( $order ) {
		// Only show on frontend.
		if ( is_admin() ) {
			return;
		}

		$is_gift = $order->get_meta( '_rfwc_is_gift' );

		if ( 'yes' !== $is_gift ) {
			return;
		}

		$recipient_name  = $order->get_meta( '_rfwc_recipient_name' );
		$recipient_email = $order->get_meta( '_rfwc_recipient_email' );
		$gift_message    = $order->get_meta( '_rfwc_gift_message' );
		?>
		<section class="rfwc-gift-details">
			<h2><?php esc_html_e( 'Gift Details', 'raffle-for-woocommerce' ); ?></h2>
			<table class="woocommerce-table woocommerce-table--gift-details shop_table gift_details">
				<tbody>
					<tr>
						<th><?php esc_html_e( 'Recipient:', 'raffle-for-woocommerce' ); ?></th>
						<td><?php echo esc_html( $recipient_name ); ?></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Recipient Email:', 'raffle-for-woocommerce' ); ?></th>
						<td><?php echo esc_html( $recipient_email ); ?></td>
					</tr>
					<?php if ( ! empty( $gift_message ) ) : ?>
						<tr>
							<th><?php esc_html_e( 'Gift Message:', 'raffle-for-woocommerce' ); ?></th>
							<td><?php echo esc_html( $gift_message ); ?></td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
			<p class="rfwc-gift-note">
				<em><?php esc_html_e( 'The raffle tickets have been assigned to the recipient. They can view them by logging in with their email address.', 'raffle-for-woocommerce' ); ?></em>
			</p>
		</section>
		<?php
	}
}

