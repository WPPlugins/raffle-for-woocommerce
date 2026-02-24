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
			this.initComplianceTabs();
			this.initBulkPricing();
		},

		/**
		 * Initialize compliance tab toggle (Paid Entry / Free Entry).
		 */
		initComplianceTabs: function() {
			if ( ! $( '.rfwc-compliance-tabs' ).length ) {
				return;
			}

			$( document ).on( 'click', '.rfwc-compliance-tab', function( e ) {
				e.preventDefault();

				var $tab = $( this );
				var target = $tab.data( 'tab' );
				var $container = $tab.closest( '.rfwc-compliance-tabs' );

				if ( ! target || ! $container.length ) {
					return;
				}

				// Update active tab.
				$tab.siblings().removeClass( 'rfwc-compliance-tab--active' );
				$tab.addClass( 'rfwc-compliance-tab--active' );

				// Show the target panel, hide others.
				$container.siblings( '.rfwc-compliance-panel' )
					.removeClass( 'rfwc-compliance-panel--active' );

				$container.siblings( '.rfwc-compliance-panel--' + target )
					.addClass( 'rfwc-compliance-panel--active' );
			} );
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
				var endedText = ( typeof rfwc_params !== 'undefined' && rfwc_params.i18n ) ? rfwc_params.i18n.ended : 'Ended';
				$countdown.html( '<div class="rfwc-countdown-ended">' + endedText + '</div>' );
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
		 * Initialize bulk pricing dynamic preview.
		 */
		initBulkPricing: function() {
			var $tiers = $( '.rfwc-bulk-tiers' );

			if ( ! $tiers.length ) {
				return;
			}

			var tiers     = $tiers.data( 'tiers' );
			var basePrice = parseFloat( $tiers.data( 'base-price' ) );
			var decimals  = parseInt( $tiers.data( 'decimals' ), 10 ) || 2;
			var $preview  = $tiers.find( '.rfwc-bulk-price-preview' );
			var $items    = $tiers.find( '.rfwc-bulk-tier-item' );
			var currency  = ( typeof rfwc_params !== 'undefined' && rfwc_params.currency_symbol ) ? rfwc_params.currency_symbol : '';

			if ( ! tiers || ! tiers.length || ! basePrice ) {
				return;
			}

			function formatPrice( amount ) {
				return currency + amount.toFixed( decimals );
			}

			function update( qty ) {
				var discount = 0;

				$items.removeClass( 'rfwc-bulk-tier-active' );

				for ( var i = 0; i < tiers.length; i++ ) {
					if ( qty >= tiers[ i ].min_qty ) {
						discount = tiers[ i ].discount_pct;
						$items.eq( i ).addClass( 'rfwc-bulk-tier-active' );
					}
				}

				if ( discount > 0 && qty > 1 ) {
					var unitPrice = Math.round( basePrice * ( 1 - discount / 100 ) * Math.pow( 10, decimals ) ) / Math.pow( 10, decimals );
					var total     = unitPrice * qty;
					var savings   = ( basePrice * qty ) - total;

					$preview.html(
						'<strong>' + qty + ' &times; ' + formatPrice( unitPrice ) + ' = ' + formatPrice( total ) + '</strong>' +
						' <span class="rfwc-bulk-savings">' +
						( ( typeof rfwc_params !== 'undefined' && rfwc_params.i18n && rfwc_params.i18n.you_save ) ? rfwc_params.i18n.you_save : 'You save' ) +
						' ' + formatPrice( savings ) +
						'</span>'
					).removeClass( 'rfwc-hidden' );
				} else {
					$preview.addClass( 'rfwc-hidden' );
				}
			}

			$( document ).on( 'change input', '.cart .qty, .rfwc-compliance-panel .qty', function() {
				update( parseInt( $( this ).val(), 10 ) || 1 );
			} );

			// Run once on load in case qty is pre-set.
			var $qty = $( '.cart .qty, .rfwc-compliance-panel .qty' ).first();
			if ( $qty.length ) {
				update( parseInt( $qty.val(), 10 ) || 1 );
			}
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
