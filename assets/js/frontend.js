/**
 * Raffle for WooCommerce - Frontend Scripts
 *
 * Handles countdown timer functionality for raffle products.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

/* global jQuery, rfwc_params */

( function( $ ) {
	'use strict';

	/**
	 * Raffle frontend functionality.
	 */
	var RFWFrontend = {

		/**
		 * Initialize frontend features.
		 */
		init: function() {
			this.initCountdowns();
		},

		/**
		 * Initialize all countdown timers on the page.
		 */
		initCountdowns: function() {
			var self = this;

			$( '.rfwc-countdown' ).each( function() {
				var $countdown = $( this );
				var endTime = parseInt( $countdown.data( 'end' ), 10 ) * 1000;

				// Update immediately.
				self.updateCountdown( $countdown, endTime );

				// Update every second.
				var interval = setInterval( function() {
					var shouldStop = self.updateCountdown( $countdown, endTime );
					if ( shouldStop ) {
						clearInterval( interval );
					}
				}, 1000 );
			} );
		},

		/**
		 * Update countdown display.
		 *
		 * @param {jQuery} $countdown The countdown element.
		 * @param {number} endTime    End timestamp in milliseconds.
		 * @return {boolean} True if countdown should stop.
		 */
		updateCountdown: function( $countdown, endTime ) {
			var now = Date.now();
			var diff = endTime - now;

			if ( diff <= 0 ) {
				$countdown.html( '<div class="rfwc-countdown-ended">' + rfwc_params.i18n.ended + '</div>' );
				return true;
			}

			var days = Math.floor( diff / ( 1000 * 60 * 60 * 24 ) );
			var hours = Math.floor( ( diff % ( 1000 * 60 * 60 * 24 ) ) / ( 1000 * 60 * 60 ) );
			var minutes = Math.floor( ( diff % ( 1000 * 60 * 60 ) ) / ( 1000 * 60 ) );
			var seconds = Math.floor( ( diff % ( 1000 * 60 ) ) / 1000 );

			$countdown.find( '.rfwc-countdown-days' ).text( this.pad( days ) );
			$countdown.find( '.rfwc-countdown-hours' ).text( this.pad( hours ) );
			$countdown.find( '.rfwc-countdown-minutes' ).text( this.pad( minutes ) );
			$countdown.find( '.rfwc-countdown-seconds' ).text( this.pad( seconds ) );

			return false;
		},

		/**
		 * Pad single digit numbers with leading zero.
		 *
		 * @param {number} num Number to pad.
		 * @return {string} Padded number string.
		 */
		pad: function( num ) {
			return num < 10 ? '0' + num : num.toString();
		}
	};

	// Initialize on document ready.
	$( document ).ready( function() {
		RFWFrontend.init();
	} );

} )( jQuery );
