<?php
/**
 * Raffle analytics dashboard.
 *
 * Displays ticket sales charts, revenue metrics, and top purchasers.
 * Uses Chart.js for data visualization.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce submenu page showing raffle performance data.
 *
 * @since 1.0.0
 */
class RFWC_Admin_Analytics {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_analytics_page' ), 52 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'wp_ajax_rfwc_get_analytics_data', array( $this, 'ajax_get_analytics_data' ) );
		add_action( 'wp_ajax_rfwc_export_analytics', array( $this, 'ajax_export_analytics' ) );
	}

	/**
	 * Add analytics admin page.
	 *
	 * @since 1.0.0
	 */
	public function add_analytics_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Raffle Analytics', 'raffle-for-woocommerce' ),
			__( 'Raffle Analytics', 'raffle-for-woocommerce' ),
			'manage_woocommerce',
			'rfwc-analytics',
			array( $this, 'render_analytics_page' ),
			5
		);
	}

	/**
	 * Enqueue scripts for analytics page.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook Current admin page.
	 */
	public function enqueue_scripts( $hook ) {
		if ( 'woocommerce_page_rfwc-analytics' !== $hook ) {
			return;
		}

		// Chart.js for visualizations (bundled locally).
		wp_enqueue_script(
			'chartjs',
			RFWC_PLUGIN_URL . 'assets/js/lib/chart.min.js',
			array(),
			'4.5.1',
			true
		);

		wp_enqueue_style(
			'rfwc-analytics',
			RFWC_PLUGIN_URL . 'assets/css/admin-analytics.css',
			array(),
			RFWC_VERSION
		);

		wp_enqueue_script(
			'rfwc-analytics',
			RFWC_PLUGIN_URL . 'assets/js/admin-analytics.js',
			array( 'jquery', 'chartjs' ),
			RFWC_VERSION,
			true
		);

		wp_localize_script(
			'rfwc-analytics',
			'rfwc_analytics',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'rfwc_analytics_nonce' ),
				'i18n'     => array(
					'tickets_sold'   => __( 'Tickets Sold', 'raffle-for-woocommerce' ),
					'revenue'        => __( 'Revenue', 'raffle-for-woocommerce' ),
					'gift_purchases' => __( 'Gift Purchases', 'raffle-for-woocommerce' ),
					'self_purchases' => __( 'Self Purchases', 'raffle-for-woocommerce' ),
					'loading'        => __( 'Loading...', 'raffle-for-woocommerce' ),
					'no_data'        => __( 'No data available for this period.', 'raffle-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Render the analytics page.
	 *
	 * @since 1.0.0
	 */
	public function render_analytics_page() {
		$raffles = $this->get_all_raffles();
		?>
		<div class="wrap rfwc-analytics-page">
			<h1><?php esc_html_e( 'Raffle Analytics', 'raffle-for-woocommerce' ); ?></h1>

			<div class="rfwc-analytics-filters">
				<select id="rfwc-raffle-filter">
					<option value=""><?php esc_html_e( 'All Raffles', 'raffle-for-woocommerce' ); ?></option>
					<?php foreach ( $raffles as $raffle ) : ?>
						<option value="<?php echo esc_attr( $raffle->get_id() ); ?>">
							<?php echo esc_html( $raffle->get_name() ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<select id="rfwc-date-range-filter">
					<option value="7"><?php esc_html_e( 'Last 7 Days', 'raffle-for-woocommerce' ); ?></option>
					<option value="30" selected><?php esc_html_e( 'Last 30 Days', 'raffle-for-woocommerce' ); ?></option>
					<option value="90"><?php esc_html_e( 'Last 90 Days', 'raffle-for-woocommerce' ); ?></option>
					<option value="365"><?php esc_html_e( 'Last Year', 'raffle-for-woocommerce' ); ?></option>
					<option value="all"><?php esc_html_e( 'All Time', 'raffle-for-woocommerce' ); ?></option>
				</select>

				<button type="button" id="rfwc-refresh-analytics" class="button">
					<?php esc_html_e( 'Refresh', 'raffle-for-woocommerce' ); ?>
				</button>

				<button type="button" id="rfwc-export-csv" class="button">
					<?php esc_html_e( 'Export CSV', 'raffle-for-woocommerce' ); ?>
				</button>
			</div>

			<div class="rfwc-analytics-overview">
				<div class="rfwc-stat-card">
					<span class="rfwc-stat-icon dashicons dashicons-tickets-alt"></span>
					<div class="rfwc-stat-content">
						<span class="rfwc-stat-value" id="stat-total-tickets">-</span>
						<span class="rfwc-stat-label"><?php esc_html_e( 'Total Tickets', 'raffle-for-woocommerce' ); ?></span>
					</div>
				</div>

				<div class="rfwc-stat-card">
					<span class="rfwc-stat-icon dashicons dashicons-money-alt"></span>
					<div class="rfwc-stat-content">
						<span class="rfwc-stat-value" id="stat-total-revenue">-</span>
						<span class="rfwc-stat-label"><?php esc_html_e( 'Total Revenue', 'raffle-for-woocommerce' ); ?></span>
					</div>
				</div>

				<div class="rfwc-stat-card">
					<span class="rfwc-stat-icon dashicons dashicons-heart"></span>
					<div class="rfwc-stat-content">
						<span class="rfwc-stat-value" id="stat-gift-tickets">-</span>
						<span class="rfwc-stat-label"><?php esc_html_e( 'Gift Purchases', 'raffle-for-woocommerce' ); ?></span>
					</div>
				</div>

				<div class="rfwc-stat-card">
					<span class="rfwc-stat-icon dashicons dashicons-groups"></span>
					<div class="rfwc-stat-content">
						<span class="rfwc-stat-value" id="stat-unique-customers">-</span>
						<span class="rfwc-stat-label"><?php esc_html_e( 'Unique Customers', 'raffle-for-woocommerce' ); ?></span>
					</div>
				</div>
			</div>

			<div class="rfwc-analytics-charts">
				<div class="rfwc-chart-container">
					<h3><?php esc_html_e( 'Tickets Sold Over Time', 'raffle-for-woocommerce' ); ?></h3>
					<canvas id="tickets-chart"></canvas>
				</div>

				<div class="rfwc-chart-container rfwc-chart-small">
					<h3><?php esc_html_e( 'Gift vs Self Purchases', 'raffle-for-woocommerce' ); ?></h3>
					<canvas id="gift-chart"></canvas>
				</div>
			</div>

			<div class="rfwc-analytics-tables">
				<div class="rfwc-table-container">
					<h3><?php esc_html_e( 'Top Raffles', 'raffle-for-woocommerce' ); ?></h3>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Raffle', 'raffle-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Tickets', 'raffle-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Revenue', 'raffle-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Status', 'raffle-for-woocommerce' ); ?></th>
							</tr>
						</thead>
						<tbody id="top-raffles-table">
							<tr><td colspan="4"><?php esc_html_e( 'Loading...', 'raffle-for-woocommerce' ); ?></td></tr>
						</tbody>
					</table>
				</div>

				<div class="rfwc-table-container">
					<h3><?php esc_html_e( 'Top Purchasers', 'raffle-for-woocommerce' ); ?></h3>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Customer', 'raffle-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Tickets', 'raffle-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Spent', 'raffle-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Gifts', 'raffle-for-woocommerce' ); ?></th>
							</tr>
						</thead>
						<tbody id="top-purchasers-table">
							<tr><td colspan="4"><?php esc_html_e( 'Loading...', 'raffle-for-woocommerce' ); ?></td></tr>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get all raffle products.
	 *
	 * @since 1.0.0
	 *
	 * @return array Array of RFWC_Product_Raffle objects.
	 */
	private function get_all_raffles() {
		$args = array(
			'type'   => 'raffle',
			'status' => 'publish',
			'limit'  => -1,
		);

		return wc_get_products( $args );
	}

	/**
	 * AJAX handler for getting analytics data.
	 *
	 * @since 1.0.0
	 */
	public function ajax_get_analytics_data() {
		check_ajax_referer( 'rfwc_analytics_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'raffle-for-woocommerce' ) ) );
		}

		$raffle_id  = isset( $_POST['raffle_id'] ) ? absint( $_POST['raffle_id'] ) : 0;
		$date_range = isset( $_POST['date_range'] ) ? sanitize_text_field( wp_unslash( $_POST['date_range'] ) ) : '30';

		// Calculate date range.
		$end_date   = current_time( 'Y-m-d' );
		$start_date = 'all' === $date_range ? '2000-01-01' : gmdate( 'Y-m-d', strtotime( "-{$date_range} days" ) );

		// Get statistics.
		$stats = $this->get_statistics( $raffle_id, $start_date, $end_date );

		// Get chart data.
		$chart_data = $this->get_chart_data( $raffle_id, $start_date, $end_date );

		// Get top raffles.
		$top_raffles = $this->get_top_raffles( $start_date, $end_date );

		// Get top purchasers.
		$top_purchasers = $this->get_top_purchasers( $raffle_id, $start_date, $end_date );

		wp_send_json_success(
			array(
				'stats'          => $stats,
				'chart_data'     => $chart_data,
				'top_raffles'    => $top_raffles,
				'top_purchasers' => $top_purchasers,
			)
		);
	}

	/**
	 * Get general statistics.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $raffle_id  Optional raffle ID filter.
	 * @param string $start_date Start date.
	 * @param string $end_date   End date.
	 * @return array
	 */
	private function get_statistics( $raffle_id, $start_date, $end_date ) {
		global $wpdb;
		$table_name       = esc_sql( $wpdb->prefix . 'rfwc_tickets' );
		$start_date_clean = sanitize_text_field( $start_date );
		$end_date_clean   = sanitize_text_field( $end_date );
		$raffle_id_clean  = absint( $raffle_id );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared

		// Total tickets.
		if ( $raffle_id_clean ) {
			$total_tickets = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM ' . $table_name . " WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled' AND raffle_id = %d",
					$start_date_clean,
					$end_date_clean,
					$raffle_id_clean
				)
			);
		} else {
			$total_tickets = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM ' . $table_name . " WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled'",
					$start_date_clean,
					$end_date_clean
				)
			);
		}

		// Gift tickets.
		if ( $raffle_id_clean ) {
			$gift_tickets = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM ' . $table_name . " WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled' AND is_gift = 1 AND raffle_id = %d",
					$start_date_clean,
					$end_date_clean,
					$raffle_id_clean
				)
			);
		} else {
			$gift_tickets = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM ' . $table_name . " WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled' AND is_gift = 1",
					$start_date_clean,
					$end_date_clean
				)
			);
		}

		// Unique customers.
		if ( $raffle_id_clean ) {
			$unique_customers = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(DISTINCT purchaser_email) FROM ' . $table_name . " WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled' AND raffle_id = %d",
					$start_date_clean,
					$end_date_clean,
					$raffle_id_clean
				)
			);
		} else {
			$unique_customers = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(DISTINCT purchaser_email) FROM ' . $table_name . " WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled'",
					$start_date_clean,
					$end_date_clean
				)
			);
		}

		// Calculate revenue (tickets * price).
		$revenue = 0;
		if ( $raffle_id_clean ) {
			$tickets_by_raffle = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT raffle_id, COUNT(*) as count FROM ' . $table_name . " WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled' AND raffle_id = %d GROUP BY raffle_id",
					$start_date_clean,
					$end_date_clean,
					$raffle_id_clean
				)
			);
		} else {
			$tickets_by_raffle = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT raffle_id, COUNT(*) as count FROM ' . $table_name . " WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled' GROUP BY raffle_id",
					$start_date_clean,
					$end_date_clean
				)
			);
		}

		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared

		foreach ( $tickets_by_raffle as $row ) {
			$raffle = wc_get_product( $row->raffle_id );
			if ( $raffle ) {
				$revenue += $row->count * floatval( $raffle->get_price() );
			}
		}

		return array(
			'total_tickets'    => (int) $total_tickets,
			'gift_tickets'     => (int) $gift_tickets,
			'self_tickets'     => (int) $total_tickets - (int) $gift_tickets,
			'unique_customers' => (int) $unique_customers,
			'total_revenue'    => wc_price( $revenue ),
			'revenue_raw'      => $revenue,
			'gift_percentage'  => $total_tickets > 0 ? round( ( $gift_tickets / $total_tickets ) * 100, 1 ) : 0,
		);
	}

	/**
	 * Get chart data for tickets over time.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $raffle_id  Optional raffle ID filter.
	 * @param string $start_date Start date.
	 * @param string $end_date   End date.
	 * @return array
	 */
	private function get_chart_data( $raffle_id, $start_date, $end_date ) {
		global $wpdb;
		$table_name       = esc_sql( $wpdb->prefix . 'rfwc_tickets' );
		$start_date_clean = sanitize_text_field( $start_date );
		$end_date_clean   = sanitize_text_field( $end_date );
		$raffle_id_clean  = absint( $raffle_id );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
		// Get daily ticket counts.
		if ( $raffle_id_clean ) {
			$daily_data = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT DATE(created_at) as date, COUNT(*) as total, SUM(is_gift) as gifts 
					FROM ' . $table_name . " 
					WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled' AND raffle_id = %d
					GROUP BY DATE(created_at) 
					ORDER BY date ASC",
					$start_date_clean,
					$end_date_clean,
					$raffle_id_clean
				)
			);
		} else {
			$daily_data = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT DATE(created_at) as date, COUNT(*) as total, SUM(is_gift) as gifts 
					FROM ' . $table_name . " 
					WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled'
					GROUP BY DATE(created_at) 
					ORDER BY date ASC",
					$start_date_clean,
					$end_date_clean
				)
			);
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared

		// Index data by date for quick lookup.
		$data_by_date = array();
		foreach ( $daily_data as $row ) {
			$data_by_date[ $row->date ] = array(
				'total' => (int) $row->total,
				'gifts' => (int) $row->gifts,
			);
		}

		// Generate complete date range to fill gaps with zeros.
		$labels = array();
		$totals = array();
		$gifts  = array();

		$current = new DateTime( $start_date_clean );
		$end     = new DateTime( $end_date_clean );
		$end->modify( '+1 day' ); // Include end date.

		// Limit to reasonable number of data points (max 60 for readability).
		$interval    = $current->diff( $end );
		$total_days  = $interval->days;
		$step        = max( 1, ceil( $total_days / 60 ) );
		$day_counter = 0;

		while ( $current < $end ) {
			$date_str = $current->format( 'Y-m-d' );

			// Only add every nth day if range is large.
			if ( 0 === $day_counter % $step ) {
				$labels[] = wp_date( 'M j', strtotime( $date_str ) );

				if ( isset( $data_by_date[ $date_str ] ) ) {
					$totals[] = $data_by_date[ $date_str ]['total'];
					$gifts[]  = $data_by_date[ $date_str ]['gifts'];
				} else {
					$totals[] = 0;
					$gifts[]  = 0;
				}
			}

			$current->modify( '+1 day' );
			++$day_counter;
		}

		return array(
			'labels' => $labels,
			'totals' => $totals,
			'gifts'  => $gifts,
		);
	}

	/**
	 * Get top raffles by ticket sales.
	 *
	 * @since 1.0.0
	 *
	 * @param string $start_date Start date.
	 * @param string $end_date   End date.
	 * @return array
	 */
	private function get_top_raffles( $start_date, $end_date ) {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'rfwc_tickets' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT raffle_id, COUNT(*) as ticket_count 
				FROM {$table} 
				WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled'
				GROUP BY raffle_id 
				ORDER BY ticket_count DESC 
				LIMIT 10",
				$start_date,
				$end_date
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$top_raffles = array();
		foreach ( $results as $row ) {
			$raffle = wc_get_product( $row->raffle_id );
			if ( ! $raffle ) {
				continue;
			}

			$revenue = $row->ticket_count * $raffle->get_price();
			$status  = $this->get_raffle_status( $raffle );

			$top_raffles[] = array(
				'id'           => $row->raffle_id,
				'name'         => $raffle->get_name(),
				'ticket_count' => (int) $row->ticket_count,
				'revenue'      => wc_price( $revenue ),
				'status'       => $status,
				'edit_url'     => get_edit_post_link( $row->raffle_id, 'raw' ),
			);
		}

		return $top_raffles;
	}

	/**
	 * Get raffle status.
	 *
	 * @since 1.0.0
	 *
	 * @param RFWC_Product_Raffle $raffle The raffle product.
	 * @return array Status info.
	 */
	private function get_raffle_status( $raffle ) {
		$now       = current_time( 'timestamp' );
		$start     = $raffle->get_start_timestamp();
		$end       = $raffle->get_end_timestamp();
		$has_ended = $end && $end < $now;

		if ( $raffle->has_winners() ) {
			return array(
				'label' => __( 'Completed', 'raffle-for-woocommerce' ),
				'class' => 'status-completed',
			);
		} elseif ( $has_ended ) {
			return array(
				'label' => __( 'Ended', 'raffle-for-woocommerce' ),
				'class' => 'status-ended',
			);
		} elseif ( $start && $start > $now ) {
			return array(
				'label' => __( 'Scheduled', 'raffle-for-woocommerce' ),
				'class' => 'status-scheduled',
			);
		} else {
			return array(
				'label' => __( 'Active', 'raffle-for-woocommerce' ),
				'class' => 'status-active',
			);
		}
	}

	/**
	 * Get top purchasers.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $raffle_id  Optional raffle ID filter.
	 * @param string $start_date Start date.
	 * @param string $end_date   End date.
	 * @return array
	 */
	private function get_top_purchasers( $raffle_id, $start_date, $end_date ) {
		global $wpdb;
		$table_name       = esc_sql( $wpdb->prefix . 'rfwc_tickets' );
		$start_date_clean = sanitize_text_field( $start_date );
		$end_date_clean   = sanitize_text_field( $end_date );
		$raffle_id_clean  = absint( $raffle_id );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
		if ( $raffle_id_clean ) {
			$results = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT purchaser_email, purchaser_name, 
					COUNT(*) as ticket_count, 
					SUM(is_gift) as gift_count,
					GROUP_CONCAT(DISTINCT raffle_id) as raffle_ids
					FROM ' . $table_name . " 
					WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled' AND raffle_id = %d
					GROUP BY purchaser_email 
					ORDER BY ticket_count DESC 
					LIMIT 10",
					$start_date_clean,
					$end_date_clean,
					$raffle_id_clean
				)
			);
		} else {
			$results = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT purchaser_email, purchaser_name, 
					COUNT(*) as ticket_count, 
					SUM(is_gift) as gift_count,
					GROUP_CONCAT(DISTINCT raffle_id) as raffle_ids
					FROM ' . $table_name . " 
					WHERE DATE(created_at) BETWEEN %s AND %s AND status != 'cancelled'
					GROUP BY purchaser_email 
					ORDER BY ticket_count DESC 
					LIMIT 10",
					$start_date_clean,
					$end_date_clean
				)
			);
		}

		$top_purchasers = array();
		foreach ( $results as $row ) {
			// Calculate total spent.
			$spent = 0;
			if ( ! empty( $row->raffle_ids ) ) {
				$raffle_ids = explode( ',', $row->raffle_ids );
				foreach ( $raffle_ids as $rid ) {
					$raffle = wc_get_product( absint( $rid ) );
					if ( $raffle ) {
						// Count tickets for this specific raffle.
						$ticket_count = $wpdb->get_var(
							$wpdb->prepare(
								'SELECT COUNT(*) FROM ' . $table_name . " WHERE purchaser_email = %s AND raffle_id = %d AND status != 'cancelled'",
								sanitize_email( $row->purchaser_email ),
								absint( $rid )
							)
						);
						$spent       += $ticket_count * floatval( $raffle->get_price() );
					}
				}
			}

			$top_purchasers[] = array(
				'name'         => $row->purchaser_name ? $row->purchaser_name : $row->purchaser_email,
				'email'        => $row->purchaser_email,
				'ticket_count' => (int) $row->ticket_count,
				'gift_count'   => (int) $row->gift_count,
				'spent'        => wc_price( $spent ),
			);
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared

		return $top_purchasers;
	}

	/**
	 * AJAX handler for exporting analytics.
	 *
	 * @since 1.0.0
	 */
	public function ajax_export_analytics() {
		check_ajax_referer( 'rfwc_analytics_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'raffle-for-woocommerce' ) ) );
		}

		$raffle_id  = isset( $_POST['raffle_id'] ) ? absint( $_POST['raffle_id'] ) : 0;
		$date_range = isset( $_POST['date_range'] ) ? sanitize_text_field( wp_unslash( $_POST['date_range'] ) ) : '30';

		$end_date   = current_time( 'Y-m-d' );
		$start_date = 'all' === $date_range ? '2000-01-01' : gmdate( 'Y-m-d', strtotime( "-{$date_range} days" ) );

		// Get all data.
		$stats          = $this->get_statistics( $raffle_id, $start_date, $end_date );
		$top_raffles    = $this->get_top_raffles( $start_date, $end_date );
		$top_purchasers = $this->get_top_purchasers( $raffle_id, $start_date, $end_date );

		// Build CSV content.
		$csv = array();

		// Summary section.
		$csv[] = array( 'RAFFLE ANALYTICS REPORT' );
		$csv[] = array( 'Generated:', current_time( 'Y-m-d H:i:s' ) );
		$csv[] = array( 'Period:', $start_date . ' to ' . $end_date );
		$csv[] = array( '' );

		// Stats.
		$csv[] = array( 'SUMMARY' );
		$csv[] = array( 'Total Tickets:', $stats['total_tickets'] );
		$csv[] = array( 'Total Revenue:', wp_strip_all_tags( $stats['total_revenue'] ) );
		$csv[] = array( 'Gift Purchases:', $stats['gift_tickets'] );
		$csv[] = array( 'Self Purchases:', $stats['self_tickets'] );
		$csv[] = array( 'Unique Customers:', $stats['unique_customers'] );
		$csv[] = array( 'Gift Percentage:', $stats['gift_percentage'] . '%' );
		$csv[] = array( '' );

		// Top raffles.
		$csv[] = array( 'TOP RAFFLES' );
		$csv[] = array( 'Raffle Name', 'Tickets Sold', 'Revenue', 'Status' );
		foreach ( $top_raffles as $raffle ) {
			$csv[] = array(
				$raffle['name'],
				$raffle['ticket_count'],
				wp_strip_all_tags( $raffle['revenue'] ),
				$raffle['status']['label'],
			);
		}
		$csv[] = array( '' );

		// Top purchasers.
		$csv[] = array( 'TOP PURCHASERS' );
		$csv[] = array( 'Customer', 'Email', 'Tickets', 'Spent', 'Gifts' );
		foreach ( $top_purchasers as $purchaser ) {
			$csv[] = array(
				$purchaser['name'],
				$purchaser['email'],
				$purchaser['ticket_count'],
				wp_strip_all_tags( $purchaser['spent'] ),
				$purchaser['gift_count'],
			);
		}

		// Generate CSV content.
		$csv_content = '';
		foreach ( $csv as $row ) {
			$csv_content .= implode(
				',',
				array_map(
					function ( $value ) {
						return '"' . str_replace( '"', '""', $value ) . '"';
					},
					$row
				)
			) . "\n";
		}

		// Use WP_Filesystem to write the file.
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		WP_Filesystem();

		$upload_dir   = wp_upload_dir();
		$filename     = sprintf( 'raffle-analytics-%s.csv', gmdate( 'Y-m-d-His' ) );
		$filepath     = $upload_dir['basedir'] . '/' . $filename;
		$download_url = $upload_dir['baseurl'] . '/' . $filename;

		$wp_filesystem->put_contents( $filepath, $csv_content, FS_CHMOD_FILE );

		wp_send_json_success(
			array(
				'download_url' => $download_url,
				'filename'     => $filename,
			)
		);
	}
}

