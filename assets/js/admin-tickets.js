/**
 * Raffle for WooCommerce - Admin Tickets Page Scripts
 *
 * Handles winner management (mark claimed, bulk claim, resend notification)
 * on the Raffle Tickets > Winners / Claimed tabs.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.4
 */

/* global jQuery, rfwcTickets */

( function( $ ) {
	'use strict';

	var RFWCAdminTickets = {

		init: function() {
			this.bindEvents();
		},

		bindEvents: function() {
			// Single claim.
			$( document ).on( 'click', '.rfwc-claim-btn', this.handleClaim );

			// Bulk claim.
			$( document ).on( 'click', '.rfwc-bulk-claim-btn', this.handleBulkClaim );

			// Resend notification.
			$( document ).on( 'click', '.rfwc-resend-btn', this.handleResend );

			// Select all checkbox.
			$( '#rfwc-select-all-winners' ).on( 'change', this.handleSelectAll );

			// Individual checkboxes toggle bulk button.
			$( document ).on( 'change', '.rfwc-winner-cb', this.toggleBulkButton );
		},

		handleClaim: function( e ) {
			e.preventDefault();
			var $btn = $( this );
			var winnerId = $btn.data( 'winner-id' );

			if ( ! confirm( rfwcTickets.confirmClaim ) ) {
				return;
			}

			$btn.prop( 'disabled', true ).text( '...' );

			$.post( rfwcTickets.ajaxUrl, {
				action: 'rfwc_tickets_mark_claimed',
				nonce: rfwcTickets.nonce,
				winner_id: winnerId
			}, function( response ) {
				if ( response.success ) {
					location.reload();
				} else {
					alert( response.data.message );
					$btn.prop( 'disabled', false ).text( 'Mark Claimed' );
				}
			} );
		},

		handleBulkClaim: function( e ) {
			e.preventDefault();
			var ids = [];

			$( '.rfwc-winner-cb:checked' ).each( function() {
				ids.push( $( this ).val() );
			} );

			if ( ids.length === 0 ) {
				alert( rfwcTickets.selectAtLeastOne );
				return;
			}

			if ( ! confirm( rfwcTickets.confirmBulkClaim ) ) {
				return;
			}

			var $btn = $( this );
			$btn.prop( 'disabled', true ).text( '...' );

			$.post( rfwcTickets.ajaxUrl, {
				action: 'rfwc_tickets_bulk_claim',
				nonce: rfwcTickets.nonce,
				winner_ids: ids
			}, function( response ) {
				if ( response.success ) {
					location.reload();
				} else {
					alert( response.data.message );
					$btn.prop( 'disabled', false );
				}
			} );
		},

		handleResend: function( e ) {
			e.preventDefault();
			var $btn = $( this );
			var winnerId = $btn.data( 'winner-id' );
			var originalText = $btn.text();

			$btn.prop( 'disabled', true ).text( rfwcTickets.sending );

			$.post( rfwcTickets.ajaxUrl, {
				action: 'rfwc_tickets_resend_notification',
				nonce: rfwcTickets.nonce,
				winner_id: winnerId
			}, function( response ) {
				if ( response.success ) {
					$btn.text( rfwcTickets.sent );
					setTimeout( function() {
						$btn.prop( 'disabled', false ).text( rfwcTickets.resend );
					}, 2000 );
				} else {
					alert( response.data.message );
					$btn.prop( 'disabled', false ).text( originalText );
				}
			} );
		},

		handleSelectAll: function() {
			var checked = $( this ).is( ':checked' );
			$( '.rfwc-winner-cb' ).prop( 'checked', checked );
			RFWCAdminTickets.toggleBulkButton();
		},

		toggleBulkButton: function() {
			var anyChecked = $( '.rfwc-winner-cb:checked' ).length > 0;
			$( '.rfwc-bulk-claim-btn' ).prop( 'disabled', ! anyChecked );
		}
	};

	$( document ).ready( function() {
		RFWCAdminTickets.init();
	} );

} )( jQuery );
