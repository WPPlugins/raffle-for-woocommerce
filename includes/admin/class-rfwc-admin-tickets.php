<?php
/**
 * Admin ticket list and management page.
 *
 * Displays all raffle tickets with filtering by raffle, status, and date.
 * Supports CSV export for reporting and compliance.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce submenu page for viewing and exporting tickets.
 *
 * @since 1.0.0
 */
class RFWC_Admin_Tickets {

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
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ), 50 );
		add_action( 'admin_init', array( $this, 'handle_export' ) );
	}

	/**
	 * Add admin menu item under WooCommerce.
	 *
	 * @since 1.0.0
	 */
	public function add_admin_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Raffle Tickets', 'raffle-for-woocommerce' ),
			__( 'Raffle Tickets', 'raffle-for-woocommerce' ),
			'manage_woocommerce',
			'rfwc-tickets',
			array( $this, 'render_page' ),
			3
		);
	}

	/**
	 * Handle CSV export request.
	 *
	 * @since 1.0.0
	 */
	public function handle_export() {
		if ( ! isset( $_GET['rfwc_export'] ) || ! isset( $_GET['_wpnonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'rfwc_export_tickets' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'raffle-for-woocommerce' ) );
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to export tickets.', 'raffle-for-woocommerce' ) );
		}

		$raffle_id = isset( $_GET['raffle_id'] ) ? sanitize_text_field( wp_unslash( $_GET['raffle_id'] ) ) : 'all';
		$status    = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';
		$search    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		$this->export_tickets( $raffle_id, $status, $search );
	}

	/**
	 * Export tickets to CSV file.
	 *
	 * @since 1.0.0
	 *
	 * @param string $raffle_id Raffle ID or 'all'.
	 * @param string $status    Status filter.
	 * @param string $search    Search term.
	 */
	private function export_tickets( $raffle_id, $status, $search = '' ) {
		$tickets = $this->get_filtered_tickets(
			'all' === $raffle_id ? 0 : absint( $raffle_id ),
			$status,
			$search
		);

		$filename = sprintf( 'raffle-tickets-%s.csv', wp_date( 'Y-m-d-His' ) );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $filename );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Using php://output for streaming.
		fprintf( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );

		fputcsv(
			$output,
			array(
				__( 'Ticket Number', 'raffle-for-woocommerce' ),
				__( 'Raffle', 'raffle-for-woocommerce' ),
				__( 'Holder Name', 'raffle-for-woocommerce' ),
				__( 'Holder Email', 'raffle-for-woocommerce' ),
				__( 'Is Gift', 'raffle-for-woocommerce' ),
				__( 'Purchaser Name', 'raffle-for-woocommerce' ),
				__( 'Purchaser Email', 'raffle-for-woocommerce' ),
				__( 'Status', 'raffle-for-woocommerce' ),
				__( 'Order ID', 'raffle-for-woocommerce' ),
				__( 'Date', 'raffle-for-woocommerce' ),
			)
		);

		foreach ( $tickets as $ticket ) {
			$raffle      = wc_get_product( $ticket->get_raffle_id() );
			$raffle_name = $raffle ? $raffle->get_name() : __( 'Unknown', 'raffle-for-woocommerce' );

			fputcsv(
				$output,
				array(
					$ticket->get_formatted_ticket_number(),
					$raffle_name,
					$ticket->get_holder_name(),
					$ticket->get_holder_email(),
					$ticket->is_gift() ? __( 'Yes', 'raffle-for-woocommerce' ) : __( 'No', 'raffle-for-woocommerce' ),
					$ticket->get_purchaser_name(),
					$ticket->get_purchaser_email(),
					ucfirst( $ticket->get_status() ),
					$ticket->get_order_id(),
					wp_date( 'Y-m-d H:i:s', strtotime( $ticket->get_created_at() ) ),
				)
			);
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Using php://output for streaming.
		exit;
	}

	/**
	 * Render the tickets admin page.
	 *
	 * @since 1.0.0
	 */
	public function render_page() {
		$raffles = $this->get_raffles_with_tickets();

		// Get filter values - these are display filters, nonce not required for admin page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin page filter values.
		$current_raffle = isset( $_GET['raffle_id'] ) ? absint( $_GET['raffle_id'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin page filter values.
		$current_status = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin page search value.
		$search_query = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		// Search respects the current status tab -- users can search within
		// Winners, Cancelled, etc. On the "All" tab, search covers every status.
		$query_status = $current_status;

		$tickets  = $this->get_filtered_tickets( $current_raffle, $query_status, $search_query );
		$counts   = $this->get_status_counts( $current_raffle );
		$base_url = admin_url( 'admin.php?page=rfwc-tickets' );

		if ( $current_raffle ) {
			$base_url = add_query_arg( 'raffle_id', $current_raffle, $base_url );
		}

		// Clicking a tab gives a clean view -- strip any active search.
		$tab_url = remove_query_arg( 's', $base_url );
		?>
		<div class="wrap woocommerce">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Raffle Tickets', 'raffle-for-woocommerce' ); ?></h1>

			<?php if ( ! empty( $tickets ) ) : ?>
				<a href="
				<?php
				echo esc_url(
					wp_nonce_url(
						add_query_arg(
							array(
								'rfwc_export' => 1,
								'raffle_id'  => $current_raffle ? $current_raffle : 'all',
								'status'     => $query_status,
								's'          => $search_query,
							),
							$base_url
						),
						'rfwc_export_tickets'
					)
				);
				?>
							" class="page-title-action">
					<?php esc_html_e( 'Export CSV', 'raffle-for-woocommerce' ); ?>
				</a>
			<?php endif; ?>

			<?php if ( $search_query && ! empty( $tickets ) ) : ?>
				<span class="subtitle">
					<?php
					$status_labels = array(
						'active'    => __( 'Active', 'raffle-for-woocommerce' ),
						'cancelled' => __( 'Cancelled', 'raffle-for-woocommerce' ),
						'winner'    => __( 'Winners', 'raffle-for-woocommerce' ),
					);

					if ( $current_status && isset( $status_labels[ $current_status ] ) ) {
						printf(
							/* translators: 1: search term, 2: status label */
							esc_html__( 'Search results for %1$s in %2$s', 'raffle-for-woocommerce' ),
							'<strong>' . esc_html( $search_query ) . '</strong>',
							'<strong>' . esc_html( $status_labels[ $current_status ] ) . '</strong>'
						);
					} else {
						printf(
							/* translators: %s: search term */
							esc_html__( 'Search results for: %s', 'raffle-for-woocommerce' ),
							'<strong>' . esc_html( $search_query ) . '</strong>'
						);
					}
					?>
				</span>
			<?php endif; ?>

			<hr class="wp-header-end">

			<?php if ( ! empty( $raffles ) ) : ?>
				<ul class="subsubsub">
					<li class="all">
						<a href="<?php echo esc_url( remove_query_arg( 'status', $tab_url ) ); ?>" <?php echo empty( $current_status ) ? 'class="current"' : ''; ?>>
							<?php esc_html_e( 'All', 'raffle-for-woocommerce' ); ?>
							<span class="count">(<?php echo esc_html( $counts['all'] ); ?>)</span>
						</a> |
					</li>
					<li class="active">
						<a href="<?php echo esc_url( add_query_arg( 'status', 'active', $tab_url ) ); ?>" <?php echo 'active' === $current_status ? 'class="current"' : ''; ?>>
							<?php esc_html_e( 'Active', 'raffle-for-woocommerce' ); ?>
							<span class="count">(<?php echo esc_html( $counts['active'] ); ?>)</span>
						</a> |
					</li>
					<li class="cancelled">
						<a href="<?php echo esc_url( add_query_arg( 'status', 'cancelled', $tab_url ) ); ?>" <?php echo 'cancelled' === $current_status ? 'class="current"' : ''; ?>>
							<?php esc_html_e( 'Cancelled', 'raffle-for-woocommerce' ); ?>
							<span class="count">(<?php echo esc_html( $counts['cancelled'] ); ?>)</span>
						</a> |
					</li>
					<li class="winner">
						<a href="<?php echo esc_url( add_query_arg( 'status', 'winner', $tab_url ) ); ?>" <?php echo 'winner' === $current_status ? 'class="current"' : ''; ?>>
							<?php esc_html_e( 'Winners', 'raffle-for-woocommerce' ); ?>
							<span class="count">(<?php echo esc_html( $counts['winner'] ); ?>)</span>
						</a>
					</li>
				</ul>

				<div class="tablenav top">
					<div class="alignleft actions">
						<form method="get" action="">
							<input type="hidden" name="page" value="rfwc-tickets">
							<?php if ( $current_status ) : ?>
								<input type="hidden" name="status" value="<?php echo esc_attr( $current_status ); ?>">
							<?php endif; ?>
							<?php if ( $search_query ) : ?>
								<input type="hidden" name="s" value="<?php echo esc_attr( $search_query ); ?>">
							<?php endif; ?>
							<select name="raffle_id">
								<option value=""><?php esc_html_e( 'All raffles', 'raffle-for-woocommerce' ); ?></option>
								<?php foreach ( $raffles as $raffle ) : ?>
									<option value="<?php echo esc_attr( $raffle['id'] ); ?>" <?php selected( $current_raffle, $raffle['id'] ); ?>>
										<?php echo esc_html( $raffle['name'] ); ?> (<?php echo esc_html( $raffle['count'] ); ?>)
									</option>
								<?php endforeach; ?>
							</select>
							<input type="submit" class="button" value="<?php esc_attr_e( 'Filter', 'raffle-for-woocommerce' ); ?>">
						</form>
					</div>
					<div class="alignright">
						<form method="get" action="">
							<input type="hidden" name="page" value="rfwc-tickets">
							<?php if ( $current_raffle ) : ?>
								<input type="hidden" name="raffle_id" value="<?php echo esc_attr( $current_raffle ); ?>">
							<?php endif; ?>
							<?php if ( $current_status ) : ?>
								<input type="hidden" name="status" value="<?php echo esc_attr( $current_status ); ?>">
							<?php endif; ?>
							<label class="screen-reader-text" for="rfwc-ticket-search-input"><?php esc_html_e( 'Search tickets', 'raffle-for-woocommerce' ); ?></label>
							<input type="search" id="rfwc-ticket-search-input" name="s" value="<?php echo esc_attr( $search_query ); ?>" placeholder="<?php esc_attr_e( 'Search by ticket, name, or email...', 'raffle-for-woocommerce' ); ?>">
							<input type="submit" id="search-submit" class="button" value="<?php esc_attr_e( 'Search', 'raffle-for-woocommerce' ); ?>">
						</form>
					</div>
					<div class="tablenav-pages">
						<span class="displaying-num">
							<?php
							printf(
								/* translators: %s: number of items */
								esc_html( _n( '%s item', '%s items', count( $tickets ), 'raffle-for-woocommerce' ) ),
								esc_html( number_format_i18n( count( $tickets ) ) )
							);
							?>
						</span>
					</div>
					<br class="clear">
				</div>
			<?php endif; ?>

			<?php if ( empty( $tickets ) ) : ?>
				<div class="woocommerce-BlankState">
					<?php
					// Build a "clear search" URL that keeps the current tab.
					$clear_search_url = remove_query_arg( 's', $base_url );
					if ( $current_status ) {
						$clear_search_url = add_query_arg( 'status', $current_status, $clear_search_url );
					}
					?>
					<?php if ( $search_query && $current_status ) : ?>
						<h2 class="woocommerce-BlankState-message">
							<?php
							$status_labels_empty = array(
								'active'    => __( 'active tickets', 'raffle-for-woocommerce' ),
								'cancelled' => __( 'cancelled tickets', 'raffle-for-woocommerce' ),
								'winner'    => __( 'winning tickets', 'raffle-for-woocommerce' ),
							);
							$status_label_text = isset( $status_labels_empty[ $current_status ] ) ? $status_labels_empty[ $current_status ] : __( 'tickets', 'raffle-for-woocommerce' );
							printf(
								/* translators: 1: search term, 2: status context (e.g. "winning tickets") */
								esc_html__( 'No %2$s found matching "%1$s".', 'raffle-for-woocommerce' ),
								esc_html( $search_query ),
								esc_html( $status_label_text )
							);
							?>
						</h2>
						<p>
							<?php esc_html_e( 'Try a different search term, or switch to the "All" tab to search across all ticket statuses.', 'raffle-for-woocommerce' ); ?>
							<br><a href="<?php echo esc_url( $clear_search_url ); ?>"><?php esc_html_e( 'Clear search', 'raffle-for-woocommerce' ); ?></a>
						</p>
					<?php elseif ( $search_query ) : ?>
						<h2 class="woocommerce-BlankState-message">
							<?php
							printf(
								/* translators: %s: search term */
								esc_html__( 'No tickets found matching "%s".', 'raffle-for-woocommerce' ),
								esc_html( $search_query )
							);
							?>
						</h2>
						<p>
							<?php esc_html_e( 'Try a different search term, or search by ticket number, holder name, or email address.', 'raffle-for-woocommerce' ); ?>
							<br><a href="<?php echo esc_url( $clear_search_url ); ?>"><?php esc_html_e( 'Clear search and show all tickets', 'raffle-for-woocommerce' ); ?></a>
						</p>
					<?php elseif ( 'winner' === $current_status ) : ?>
						<h2 class="woocommerce-BlankState-message"><?php esc_html_e( 'No winners have been drawn yet.', 'raffle-for-woocommerce' ); ?></h2>
						<p><?php esc_html_e( 'Winners will appear here after a raffle draw is completed. You can draw winners from the raffle product edit screen.', 'raffle-for-woocommerce' ); ?></p>
					<?php elseif ( 'cancelled' === $current_status ) : ?>
						<h2 class="woocommerce-BlankState-message"><?php esc_html_e( 'No cancelled tickets.', 'raffle-for-woocommerce' ); ?></h2>
						<p><?php esc_html_e( 'Tickets are cancelled automatically when their order is cancelled or refunded.', 'raffle-for-woocommerce' ); ?></p>
					<?php elseif ( empty( $raffles ) ) : ?>
						<h2 class="woocommerce-BlankState-message"><?php esc_html_e( 'No raffle tickets yet.', 'raffle-for-woocommerce' ); ?></h2>
						<p><?php esc_html_e( 'Tickets will appear here once customers purchase them from your raffle products.', 'raffle-for-woocommerce' ); ?></p>
					<?php else : ?>
						<h2 class="woocommerce-BlankState-message"><?php esc_html_e( 'No tickets found.', 'raffle-for-woocommerce' ); ?></h2>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped posts rfwc-tickets-table">
					<thead>
						<tr>
							<th scope="col" class="manage-column column-ticket"><?php esc_html_e( 'Ticket', 'raffle-for-woocommerce' ); ?></th>
							<th scope="col" class="manage-column column-raffle"><?php esc_html_e( 'Raffle', 'raffle-for-woocommerce' ); ?></th>
							<th scope="col" class="manage-column column-holder"><?php esc_html_e( 'Ticket Holder', 'raffle-for-woocommerce' ); ?></th>
							<th scope="col" class="manage-column column-purchaser"><?php esc_html_e( 'Purchased By', 'raffle-for-woocommerce' ); ?></th>
							<th scope="col" class="manage-column column-order"><?php esc_html_e( 'Order', 'raffle-for-woocommerce' ); ?></th>
							<th scope="col" class="manage-column column-date"><?php esc_html_e( 'Date', 'raffle-for-woocommerce' ); ?></th>
						</tr>
					</thead>
					<tbody id="the-list">
						<?php foreach ( $tickets as $ticket ) : ?>
							<?php
							$raffle      = wc_get_product( $ticket->get_raffle_id() );
							$raffle_name = $raffle ? $raffle->get_name() : __( 'Unknown', 'raffle-for-woocommerce' );
							$order_id    = $ticket->get_order_id();
							$order_url   = admin_url( 'admin.php?page=wc-orders&action=edit&id=' . $order_id );
							$status      = $ticket->get_status();
							$is_gift     = $ticket->is_gift();
							?>
							<tr>
								<td class="column-ticket">
									<strong class="rfwc-ticket-number"><?php echo esc_html( $ticket->get_formatted_ticket_number() ); ?></strong>
								<?php if ( 'active' === $status ) : ?>
									<span class="rfwc-status-badge rfwc-status-active"><?php esc_html_e( 'Active', 'raffle-for-woocommerce' ); ?></span>
								<?php elseif ( 'winner' === $status ) : ?>
									<span class="rfwc-status-badge rfwc-status-winner"><?php esc_html_e( 'Winner', 'raffle-for-woocommerce' ); ?></span>
								<?php elseif ( 'cancelled' === $status ) : ?>
									<span class="rfwc-status-badge rfwc-status-cancelled"><?php esc_html_e( 'Cancelled', 'raffle-for-woocommerce' ); ?></span>
								<?php elseif ( 'expired' === $status ) : ?>
									<span class="rfwc-status-badge rfwc-status-cancelled"><?php esc_html_e( 'Expired', 'raffle-for-woocommerce' ); ?></span>
								<?php endif; ?>
								</td>
								<td class="column-raffle">
									<?php if ( $raffle ) : ?>
										<a href="<?php echo esc_url( get_edit_post_link( $raffle->get_id() ) ); ?>"><strong><?php echo esc_html( $raffle_name ); ?></strong></a>
									<?php else : ?>
										<?php echo esc_html( $raffle_name ); ?>
									<?php endif; ?>
								</td>
								<td class="column-holder">
									<strong><?php echo esc_html( $ticket->get_holder_name() ); ?></strong>
									<?php if ( $is_gift ) : ?>
										<span class="rfwc-gift-badge"><?php esc_html_e( 'Gift', 'raffle-for-woocommerce' ); ?></span>
									<?php endif; ?>
									<br><span class="rfwc-text-secondary"><?php echo esc_html( $ticket->get_holder_email() ); ?></span>
								</td>
								<td class="column-purchaser">
									<?php echo esc_html( $ticket->get_purchaser_name() ); ?>
									<br><span class="rfwc-text-secondary"><?php echo esc_html( $ticket->get_purchaser_email() ); ?></span>
								</td>
								<td class="column-order">
									<a href="<?php echo esc_url( $order_url ); ?>">#<?php echo esc_html( $order_id ); ?></a>
								</td>
								<td class="column-date">
									<?php echo esc_html( wp_date( 'M j, Y', strtotime( $ticket->get_created_at() ) ) ); ?>
									<br><span class="rfwc-text-secondary"><?php echo esc_html( wp_date( 'g:i a', strtotime( $ticket->get_created_at() ) ) ); ?></span>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<div class="tablenav bottom">
					<div class="tablenav-pages">
						<span class="displaying-num">
							<?php
							printf(
								/* translators: %s: number of items */
								esc_html( _n( '%s item', '%s items', count( $tickets ), 'raffle-for-woocommerce' ) ),
								esc_html( number_format_i18n( count( $tickets ) ) )
							);
							?>
						</span>
					</div>
					<br class="clear">
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Get all raffles that have tickets.
	 *
	 * @since 1.0.0
	 *
	 * @return array Array of raffle data with id, name, and count.
	 */
	private function get_raffles_with_tickets() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
		$results = $wpdb->get_results(
			'SELECT raffle_id, COUNT(*) as count FROM ' . esc_sql( $wpdb->prefix . 'rfwc_tickets' ) . ' GROUP BY raffle_id ORDER BY count DESC'
		);

		$raffles = array();
		foreach ( $results as $row ) {
			$product = wc_get_product( $row->raffle_id );
			if ( $product ) {
				$raffles[] = array(
					'id'    => $row->raffle_id,
					'name'  => $product->get_name(),
					'count' => $row->count,
				);
			}
		}

		return $raffles;
	}

	/**
	 * Get ticket counts by status.
	 *
	 * @since 1.0.0
	 *
	 * @param int $raffle_id Optional raffle ID to filter by.
	 *
	 * @return array Associative array of status counts.
	 */
	private function get_status_counts( $raffle_id = 0 ) {
		global $wpdb;

		$raffle_id_clean = absint( $raffle_id );

		if ( $raffle_id_clean ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
			$results = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT status, COUNT(*) as count FROM ' . esc_sql( $wpdb->prefix . 'rfwc_tickets' ) . ' WHERE raffle_id = %d GROUP BY status',
					$raffle_id_clean
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
			$results = $wpdb->get_results(
				'SELECT status, COUNT(*) as count FROM ' . esc_sql( $wpdb->prefix . 'rfwc_tickets' ) . ' GROUP BY status'
			);
		}

		$counts = array(
			'all'       => 0,
			'active'    => 0,
			'cancelled' => 0,
			'winner'    => 0,
			'expired'   => 0,
		);

		foreach ( $results as $row ) {
			if ( isset( $counts[ $row->status ] ) ) {
				$counts[ $row->status ] = (int) $row->count;
			}
			$counts['all'] += (int) $row->count;
		}

		return $counts;
	}

	/**
	 * Get tickets with optional filters.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $raffle_id Raffle ID to filter by (0 for all).
	 * @param string $status    Status to filter by (empty for all).
	 * @param string $search    Search term to filter by (empty for all).
	 *
	 * @return RFWC_Ticket[] Array of ticket objects.
	 */
	private function get_filtered_tickets( $raffle_id, $status, $search = '' ) {
		global $wpdb;

		$table_name      = esc_sql( $wpdb->prefix . 'rfwc_tickets' );
		$raffle_id_clean = absint( $raffle_id );
		$status_clean    = sanitize_text_field( $status );
		$search_clean    = sanitize_text_field( $search );

		$where  = array();
		$values = array();

		if ( $raffle_id_clean ) {
			$where[]  = 'raffle_id = %d';
			$values[] = $raffle_id_clean;
		}

		if ( $status_clean ) {
			$where[]  = 'status = %s';
			$values[] = $status_clean;
		}

		if ( $search_clean ) {
			$search_like = '%' . $wpdb->esc_like( $search_clean ) . '%';

			// The ticket_number column stores the raw number (e.g. "0001") without
			// the prefix. Users search using the formatted number (e.g. "TLD0001").
			// Build additional search terms by stripping known prefixes.
			$stripped_terms = $this->get_stripped_search_terms( $search_clean );

			$search_conditions = array(
				'ticket_number LIKE %s',
				'recipient_name LIKE %s',
				'recipient_email LIKE %s',
				'purchaser_name LIKE %s',
				'purchaser_email LIKE %s',
			);
			$search_values = array(
				$search_like,
				$search_like,
				$search_like,
				$search_like,
				$search_like,
			);

			// Add stripped prefix variants for ticket_number matching.
			foreach ( $stripped_terms as $stripped ) {
				$search_conditions[] = 'ticket_number LIKE %s';
				$search_values[]     = '%' . $wpdb->esc_like( $stripped ) . '%';
			}

			$where[] = '(' . implode( ' OR ', $search_conditions ) . ')';
			$values  = array_merge( $values, $search_values );
		}

		$sql = 'SELECT * FROM ' . $table_name;

		if ( ! empty( $where ) ) {
			$sql .= ' WHERE ' . implode( ' AND ', $where );
		}

		$sql .= ' ORDER BY created_at DESC LIMIT 200';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Dynamic SQL is built from sanitized/escaped parts above; table name via esc_sql(), values via $wpdb->prepare().
		if ( ! empty( $values ) ) {
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, $values ) );
		} else {
			$rows = $wpdb->get_results( $sql );
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter

		$tickets = array();
		foreach ( $rows as $row ) {
			$tickets[] = new RFWC_Ticket( $row );
		}

		return $tickets;
	}

	/**
	 * Strip known raffle ticket prefixes from a search term.
	 *
	 * The ticket_number column stores raw numbers without the prefix (e.g. "0001"),
	 * but users search with the formatted number (e.g. "TLD0001"). This method
	 * collects all known prefixes and returns additional search terms with
	 * those prefixes removed, so the SQL LIKE can match the raw number.
	 *
	 * @since 1.5.6
	 *
	 * @param string $search The original search term.
	 *
	 * @return string[] Additional search terms with prefixes stripped.
	 */
	private function get_stripped_search_terms( $search ) {
		$stripped = array();

		// Collect prefixes: global default + per-raffle overrides.
		$prefixes   = array();
		$global_pfx = get_option( 'rfwc_ticket_prefix', '' );

		if ( '' !== $global_pfx ) {
			$prefixes[] = $global_pfx;
		}

		// Get per-product prefixes from raffle products.
		$raffle_products = wc_get_products(
			array(
				'type'   => 'raffle',
				'limit'  => -1,
				'return' => 'ids',
			)
		);

		foreach ( $raffle_products as $product_id ) {
			$meta = get_post_meta( $product_id, '_rfwc_ticket_prefix', true );
			if ( '' !== $meta && ! in_array( $meta, $prefixes, true ) ) {
				$prefixes[] = $meta;
			}
		}

		// Try stripping each known prefix from the beginning of the search term.
		foreach ( $prefixes as $prefix ) {
			if ( '' !== $prefix && stripos( $search, $prefix ) === 0 ) {
				$remainder = substr( $search, strlen( $prefix ) );
				if ( '' !== $remainder && ! in_array( $remainder, $stripped, true ) ) {
					$stripped[] = $remainder;
				}
			}
		}

		return $stripped;
	}
}
