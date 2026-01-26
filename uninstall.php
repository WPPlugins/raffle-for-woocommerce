<?php
/**
 * Uninstall Raffle for WooCommerce.
 *
 * Removes all plugin data when uninstalled.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

// Exit if accessed directly or not uninstalling.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Only remove all data if the option is set.
$rfwc_remove_data = get_option( 'rfwc_remove_data_on_uninstall', 'no' );

if ( 'yes' !== $rfwc_remove_data ) {
	return;
}

// Delete options.
$rfwc_options = array(
	'rfwc_version',
	'rfwc_db_version',
	'rfwc_enable_gift_purchase',
	'rfwc_ticket_number_format',
	'rfwc_ticket_prefix',
	'rfwc_ticket_start_number',
	'rfwc_ticket_number_padding',
	'rfwc_enable_recipient_email',
	'rfwc_auto_generate_on_payment',
	'rfwc_generate_tickets_on',
	'rfwc_auto_close_sold_out',
	'rfwc_show_countdown',
	'rfwc_show_progress_bar',
	'rfwc_show_participants_count',
	'rfwc_show_tickets_sold',
	'rfwc_show_prize_value',
	'rfwc_email_ticket_confirmation',
	'rfwc_email_gift_notification',
	'rfwc_email_winner_notification',
	'rfwc_email_admin_winner',
	'rfwc_welcome_notice_dismissed',
	'rfwc_remove_data_on_uninstall',
);

foreach ( $rfwc_options as $rfwc_option ) {
	delete_option( $rfwc_option );
}

// Delete post meta.
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_rfwc_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

// Delete order meta.
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_rfwc_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

// Drop custom tables.
$rfwc_tables = array(
	esc_sql( $wpdb->prefix . 'rfwc_tickets' ),
	esc_sql( $wpdb->prefix . 'rfwc_winners' ),
	esc_sql( $wpdb->prefix . 'rfwc_log' ),
);

foreach ( $rfwc_tables as $rfwc_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$rfwc_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

// Delete transients.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_rfwc_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_rfwc_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

// Clear any cached data.
wp_cache_flush();
