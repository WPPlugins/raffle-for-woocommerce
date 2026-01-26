/**
 * Raffle for WooCommerce - Block Checkout Integration
 *
 * Adds gift purchase fields to the WooCommerce Block checkout
 * in the main form area (left side), not the order summary.
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

( function() {
	'use strict';

	const i18n = window.rfwcBlocksCheckout?.i18n || {};
	let isInitialized = false;
	let giftData = {
		isGift: false,
		recipientFirstName: '',
		recipientLastName: '',
		recipientEmail: '',
		giftMessage: '',
	};

	/**
	 * Create the gift purchase HTML.
	 */
	function createGiftPurchaseHTML() {
		return `
			<div id="rfwc-gift-checkout-block" class="rfwc-gift-checkout-block">
				<h3 class="rfwc-gift-title">${ escapeHTML( i18n.title ) }</h3>
				<p class="rfwc-gift-description">${ escapeHTML( i18n.description ) }</p>
				<div class="rfwc-is-gift-field">
					<label class="rfwc-checkbox-label">
						<input type="checkbox" id="rfwc-is-gift" class="rfwc-is-gift-checkbox">
						<span>${ escapeHTML( i18n.isGiftLabel ) }</span>
					</label>
				</div>
				<div id="rfwc-gift-recipient-fields" class="rfwc-gift-recipient-fields rfwc-hidden">
					<div class="rfwc-gift-name-row">
						<div class="rfwc-field rfwc-field-first-name">
							<label for="rfwc-recipient-first-name">${ escapeHTML( i18n.firstNameLabel ) }</label>
							<input type="text" id="rfwc-recipient-first-name" placeholder="${ escapeHTML( i18n.firstNamePlaceholder ) }">
							<span class="rfwc-field-error" id="rfwc-error-first-name"></span>
						</div>
						<div class="rfwc-field rfwc-field-last-name">
							<label for="rfwc-recipient-last-name">${ escapeHTML( i18n.lastNameLabel ) }</label>
							<input type="text" id="rfwc-recipient-last-name" placeholder="${ escapeHTML( i18n.lastNamePlaceholder ) }">
							<span class="rfwc-field-error" id="rfwc-error-last-name"></span>
						</div>
					</div>
					<div class="rfwc-field rfwc-field-email">
						<label for="rfwc-recipient-email">${ escapeHTML( i18n.emailLabel ) }</label>
						<input type="email" id="rfwc-recipient-email" placeholder="${ escapeHTML( i18n.emailPlaceholder ) }">
						<span class="rfwc-field-help">${ escapeHTML( i18n.emailDescription ) }</span>
						<span class="rfwc-field-error" id="rfwc-error-email"></span>
					</div>
					<div class="rfwc-field rfwc-field-message">
						<label for="rfwc-gift-message">${ escapeHTML( i18n.messageLabel ) }</label>
						<textarea id="rfwc-gift-message" rows="3" placeholder="${ escapeHTML( i18n.messagePlaceholder ) }"></textarea>
					</div>
				</div>
			</div>
		`;
	}

	/**
	 * Escape HTML to prevent XSS.
	 */
	function escapeHTML( str ) {
		if ( ! str ) return '';
		const div = document.createElement( 'div' );
		div.textContent = str;
		return div.innerHTML;
	}

	/**
	 * Initialize gift checkout fields.
	 */
	function initGiftCheckout() {
		if ( isInitialized ) return;

		// Find the main checkout form area.
		const checkoutForm = document.querySelector( '.wc-block-checkout__form' );
		if ( ! checkoutForm ) {
			// Retry initialization after DOM is ready.
			setTimeout( initGiftCheckout, 500 );
			return;
		}

		// Check if already added.
		if ( document.getElementById( 'rfwc-gift-checkout-block' ) ) {
			isInitialized = true;
			return;
		}

		// Find a good place to insert - after the "Add a note to your order" section or at the end of the form.
		const orderNotesSection = checkoutForm.querySelector( '.wc-block-checkout__add-note' );
		const billingSection = checkoutForm.querySelector( '.wp-block-woocommerce-checkout-billing-address-block' );
		
		// Create container.
		const container = document.createElement( 'div' );
		container.innerHTML = createGiftPurchaseHTML();
		const giftBlock = container.firstElementChild;

		// Insert after order notes if exists, otherwise after billing.
		if ( orderNotesSection ) {
			orderNotesSection.parentNode.insertBefore( giftBlock, orderNotesSection.nextSibling );
		} else if ( billingSection ) {
			billingSection.parentNode.insertBefore( giftBlock, billingSection.nextSibling );
		} else {
			checkoutForm.appendChild( giftBlock );
		}

		// Bind events.
		bindEvents();
		isInitialized = true;
	}

	/**
	 * Bind event handlers.
	 */
	function bindEvents() {
		const isGiftCheckbox = document.getElementById( 'rfwc-is-gift' );
		const recipientFields = document.getElementById( 'rfwc-gift-recipient-fields' );
		const firstNameInput = document.getElementById( 'rfwc-recipient-first-name' );
		const lastNameInput = document.getElementById( 'rfwc-recipient-last-name' );
		const emailInput = document.getElementById( 'rfwc-recipient-email' );
		const messageInput = document.getElementById( 'rfwc-gift-message' );

		if ( ! isGiftCheckbox ) return;

		// Toggle recipient fields.
		isGiftCheckbox.addEventListener( 'change', function() {
			giftData.isGift = this.checked;
			recipientFields.classList.toggle( 'rfwc-hidden', ! this.checked );
			
			if ( ! this.checked ) {
				clearErrors();
			}
			
			updateServerData();
		} );

		// Update data on input change.
		firstNameInput?.addEventListener( 'input', function() {
			giftData.recipientFirstName = this.value;
			debouncedUpdate();
		} );

		lastNameInput?.addEventListener( 'input', function() {
			giftData.recipientLastName = this.value;
			debouncedUpdate();
		} );

		emailInput?.addEventListener( 'input', function() {
			giftData.recipientEmail = this.value;
			debouncedUpdate();
		} );

		messageInput?.addEventListener( 'input', function() {
			giftData.giftMessage = this.value;
			debouncedUpdate();
		} );

		// Validate on blur.
		firstNameInput?.addEventListener( 'blur', function() {
			validateField( 'firstName', this.value );
		} );

		lastNameInput?.addEventListener( 'blur', function() {
			validateField( 'lastName', this.value );
		} );

		emailInput?.addEventListener( 'blur', function() {
			validateField( 'email', this.value );
		} );
	}

	/**
	 * Validate a field.
	 */
	function validateField( field, value ) {
		const errorEl = document.getElementById( `rfwc-error-${ field.replace( /([A-Z])/g, '-$1' ).toLowerCase() }` );
		
		if ( ! giftData.isGift ) {
			if ( errorEl ) errorEl.textContent = '';
			return true;
		}

		let error = '';
		
		if ( field === 'firstName' && ! value.trim() ) {
			error = i18n.firstNameRequired;
		} else if ( field === 'lastName' && ! value.trim() ) {
			error = i18n.lastNameRequired;
		} else if ( field === 'email' ) {
			if ( ! value.trim() ) {
				error = i18n.emailRequired;
			} else if ( ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( value ) ) {
				error = i18n.emailInvalid;
			}
		}

		if ( errorEl ) {
			errorEl.textContent = error;
		}

		// Add/remove error class.
		const inputEl = document.getElementById( `rfwc-recipient-${ field.replace( /([A-Z])/g, '-$1' ).toLowerCase() }` );
		if ( inputEl ) {
			inputEl.classList.toggle( 'has-error', !! error );
		}

		return ! error;
	}

	/**
	 * Clear all error messages.
	 */
	function clearErrors() {
		document.querySelectorAll( '.rfwc-field-error' ).forEach( el => el.textContent = '' );
		document.querySelectorAll( '.rfwc-gift-checkout-block input.has-error' ).forEach( el => el.classList.remove( 'has-error' ) );
	}

	/**
	 * Debounced update to server.
	 */
	let updateTimeout;
	function debouncedUpdate() {
		clearTimeout( updateTimeout );
		updateTimeout = setTimeout( updateServerData, 500 );
	}

	/**
	 * Update server with gift data via extensionCartUpdate.
	 */
	function updateServerData() {
		if ( ! window.wc?.blocksCheckout?.extensionCartUpdate ) {
			// Store in session storage as fallback.
			sessionStorage.setItem( 'rfwc_gift_data', JSON.stringify( giftData ) );
			return;
		}

		window.wc.blocksCheckout.extensionCartUpdate( {
			namespace: 'raffle-for-woocommerce',
			data: giftData,
		} ).catch( function( error ) {
			// Fallback to session storage if Store API fails.
			console.log( 'RFW: Using session storage fallback for gift data.' );
			sessionStorage.setItem( 'rfwc_gift_data', JSON.stringify( giftData ) );
		} );
	}

	/**
	 * Initialize when DOM is ready and checkout is loaded.
	 */
	function init() {
		// Initialize after DOM is ready.
		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', initGiftCheckout );
		} else {
			initGiftCheckout();
		}

		// Watch for dynamic content changes in block-based checkout.
		const observer = new MutationObserver( function( mutations ) {
			if ( ! isInitialized && document.querySelector( '.wc-block-checkout__form' ) ) {
				initGiftCheckout();
			}
		} );

		observer.observe( document.body, {
			childList: true,
			subtree: true,
		} );
	}

	// Initialize the gift checkout functionality.
	init();

} )();
