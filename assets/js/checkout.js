/**
 * Raffle for WooCommerce - Checkout Scripts
 *
 * Handles gift purchase field toggle on checkout page.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

/* global jQuery */

( function( $ ) {
	'use strict';

	/**
	 * Gift checkout functionality.
	 */
	var RFWCheckout = {

		/**
		 * Initialize checkout features.
		 */
		init: function() {
			this.$isGiftCheckbox = $( '#rfwc_is_gift' );
			this.$recipientFields = $( '#rfwc-gift-recipient-fields' );

			if ( ! this.$isGiftCheckbox.length ) {
				return;
			}

			this.bindEvents();
			this.toggleRecipientFields();
		},

		/**
		 * Bind event handlers.
		 */
		bindEvents: function() {
			var self = this;

			this.$isGiftCheckbox.on( 'change', function() {
				self.toggleRecipientFields();
			} );
		},

		/**
		 * Toggle recipient fields visibility based on checkbox state.
		 */
		toggleRecipientFields: function() {
			var isChecked = this.$isGiftCheckbox.is( ':checked' );

			if ( isChecked ) {
				this.$recipientFields.slideDown( 200 );
				this.setFieldsRequired( true );
			} else {
				this.$recipientFields.slideUp( 200 );
				this.setFieldsRequired( false );
			}
		},

		/**
		 * Set recipient fields as required or not.
		 *
		 * @param {boolean} required Whether fields should be required.
		 */
		setFieldsRequired: function( required ) {
			var $fields = this.$recipientFields.find( 'input[type="text"], input[type="email"]' );

			$fields.each( function() {
				var $field = $( this );
				var $label = $field.closest( '.form-row' ).find( 'label' );

				if ( required ) {
					$field.attr( 'required', 'required' );
					if ( $label.find( '.required' ).length === 0 ) {
						$label.append( ' <abbr class="required" title="required">*</abbr>' );
					}
				} else {
					$field.removeAttr( 'required' );
					$label.find( '.required' ).remove();
				}
			} );
		}
	};

	// Initialize on document ready.
	$( document ).ready( function() {
		RFWCheckout.init();
	} );

	// Re-initialize after checkout update (for AJAX-based checkouts).
	$( document.body ).on( 'updated_checkout', function() {
		RFWCheckout.init();
	} );

} )( jQuery );

