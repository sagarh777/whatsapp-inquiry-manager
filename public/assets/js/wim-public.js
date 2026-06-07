/**
 * WhatsApp Inquiry Manager — Public Form JS
 * Handles: client-side validation, AJAX submission, success/error UI.
 *
 * @package WhatsAppInquiryManager
 */

/* global wim_params, jQuery */

( function ( $ ) {
	'use strict';

	var $form       = $( '#wim-inquiry-form' );
	var $submitBtn  = $( '#wim-submit-btn' );
	var $btnText    = $submitBtn.find( '.wim-btn-text' );
	var $successMsg = $( '#wim-success-msg' );
	var $errorMsg   = $( '#wim-error-msg' );

	if ( ! $form.length ) {
		return; // Shortcode not present on this page.
	}

	// =========================================================================
	// CHARACTER COUNTER FOR MESSAGE FIELD
	// =========================================================================

	var $msgField  = $( '#wim_message' );
	var $charCount = $( '#wim_msg_count' );
	var maxChars   = 1000;

	$msgField.on( 'input', function () {
		var len = $( this ).val().length;
		$charCount.text( len + ' / ' + maxChars );
		if ( len >= maxChars ) {
			$charCount.css( 'color', '#e74c3c' );
		} else {
			$charCount.css( 'color', '' );
		}
	} );

	// =========================================================================
	// CLIENT-SIDE VALIDATION
	// Returns true if valid, false if errors found.
	// =========================================================================

	function validateForm() {
		var valid = true;

		// Clear previous errors.
		$( '.wim-input' ).removeClass( 'wim-input-error' );
		$( '.wim-field-error' ).text( '' );

		// Name.
		var name = $.trim( $( '#wim_name' ).val() );
		if ( ! name ) {
			showFieldError( 'wim_name', 'Name is required.' );
			valid = false;
		} else if ( name.length > 100 ) {
			showFieldError( 'wim_name', 'Name must be under 100 characters.' );
			valid = false;
		}

		// Phone.
		var phone = $.trim( $( '#wim_phone' ).val() );
		var phoneRegex = /^[0-9+\-\s()]{7,20}$/;
		if ( ! phone ) {
			showFieldError( 'wim_phone', 'Phone number is required.' );
			valid = false;
		} else if ( ! phoneRegex.test( phone ) ) {
			showFieldError( 'wim_phone', 'Please enter a valid phone number.' );
			valid = false;
		}

		// Email (optional, but validate format if provided).
		var email = $.trim( $( '#wim_email' ).val() );
		var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
		if ( email && ! emailRegex.test( email ) ) {
			showFieldError( 'wim_email', 'Please enter a valid email address.' );
			valid = false;
		}

		// Message.
		var message = $.trim( $( '#wim_message' ).val() );
		if ( ! message ) {
			showFieldError( 'wim_message', 'Message is required.' );
			valid = false;
		} else if ( message.length > 1000 ) {
			showFieldError( 'wim_message', 'Message must be under 1000 characters.' );
			valid = false;
		}

		return valid;
	}

	function showFieldError( fieldId, message ) {
		$( '#' + fieldId ).addClass( 'wim-input-error' );
		$( '#' + fieldId + '_error' ).text( message );
	}

	// =========================================================================
	// FORM SUBMISSION
	// =========================================================================

	$form.on( 'submit', function ( e ) {
		e.preventDefault();

		// Hide previous messages.
		$successMsg.hide();
		$errorMsg.hide();

		// Client-side validation.
		if ( ! validateForm() ) {
			// Scroll to first error.
			var $firstError = $( '.wim-input-error' ).first();
			if ( $firstError.length ) {
				$( 'html, body' ).animate( {
					scrollTop: $firstError.offset().top - 80,
				}, 300 );
			}
			return;
		}

		// Disable button, show loading state.
		$submitBtn.prop( 'disabled', true );
		$btnText.text( wim_params.i18n.sending );

		// Build AJAX payload.
		var formData = {
			action      : 'wim_submit_form',
			nonce       : wim_params.nonce,
			wim_name    : $( '#wim_name' ).val(),
			wim_phone   : $( '#wim_phone' ).val(),
			wim_email   : $( '#wim_email' ).val(),
			wim_message : $( '#wim_message' ).val(),
			wim_hp_field: $( '#wim_hp_field' ).val(),
			source_page : wim_params.source_page,
		};

		$.ajax( {
			url    : wim_params.ajax_url,
			method : 'POST',
			data   : formData,
			success: function ( response ) {
				if ( response.success ) {
					handleSuccess( response.data );
				} else {
					handleError( response.data.message || wim_params.i18n.error_generic );
				}
			},
			error: function () {
				handleError( wim_params.i18n.error_generic );
			},
			complete: function () {
				// Re-enable button regardless of result.
				$submitBtn.prop( 'disabled', false );
				$btnText.text( wim_params.i18n.submit );
			},
		} );
	} );

	// =========================================================================
	// SUCCESS HANDLER
	// =========================================================================

	function handleSuccess( data ) {
		var $alertText = $successMsg.find( '.wim-alert-text' );

		// Build inner HTML — message + optional WhatsApp CTA.
		var html = '<p>' + escHtml( data.message ) + '</p>';

		if ( data.whatsapp_url ) {
			html += '<a href="' + escHtml( data.whatsapp_url ) + '" target="_blank" rel="noopener" class="wim-wa-cta">'
				+ '<span>📱</span>'
				+ '<span>' + escHtml( wim_params.i18n.wa_btn ) + '</span>'
				+ '</a>';
		}

		$alertText.html( html );
		$successMsg.show();

		// Hide the form after success.
		$form.fadeOut( 300 );

		// Scroll to success message.
		$( 'html, body' ).animate( {
			scrollTop: $successMsg.offset().top - 60,
		}, 400 );
	}

	// =========================================================================
	// ERROR HANDLER
	// =========================================================================

	function handleError( message ) {
		$errorMsg.find( '.wim-alert-text' ).text( message );
		$errorMsg.show();

		$( 'html, body' ).animate( {
			scrollTop: $errorMsg.offset().top - 60,
		}, 300 );
	}

	// =========================================================================
	// UTILITY — basic HTML escaping to safely render server strings
	// =========================================================================

	function escHtml( str ) {
		return String( str )
			.replace( /&/g,  '&amp;'  )
			.replace( /</g,  '&lt;'   )
			.replace( />/g,  '&gt;'   )
			.replace( /"/g,  '&quot;' )
			.replace( /'/g,  '&#039;' );
	}

} )( jQuery );
