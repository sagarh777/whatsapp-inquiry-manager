/**
 * WhatsApp Inquiry Manager — Admin JavaScript
 * Handles: inline status updates, delete confirmation.
 *
 * @package WhatsAppInquiryManager
 */

/* global wim_admin_params, jQuery */

( function ( $ ) {
	'use strict';

	// =========================================================================
	// INLINE STATUS UPDATE
	// When a status <select> changes, fire an AJAX call to update the lead.
	// =========================================================================

	$( document ).on( 'change', '.wim-status-select', function () {
		var $select  = $( this );
		var $row     = $select.closest( 'tr' );
		var $saving  = $row.find( '.wim-status-saving' );
		var leadId   = $select.data( 'lead-id' );
		var newStatus = $select.val();

		// Disable select while saving.
		$select.prop( 'disabled', true );
		$saving.show();

		$.ajax( {
			url    : wim_admin_params.ajax_url,
			method : 'POST',
			data   : {
				action  : 'wim_update_status',
				nonce   : wim_admin_params.nonce,
				post_id : leadId,
				status  : newStatus,
			},
			success: function ( response ) {
				if ( response.success ) {
					// Brief green flash to confirm save.
					$row.addClass( 'wim-saved' );
					setTimeout( function () {
						$row.removeClass( 'wim-saved' );
					}, 1200 );
				} else {
					// Revert to previous value if server rejected.
					alert( response.data.message || 'Error updating status.' );
					$select.val( $select.data( 'original-status' ) );
				}
			},
			error: function () {
				alert( 'Network error. Please try again.' );
				$select.val( $select.data( 'original-status' ) );
			},
			complete: function () {
				$select.prop( 'disabled', false );
				$saving.hide();
			},
		} );
	} );

	// Store original status value before any change so we can revert on error.
	$( '.wim-status-select' ).each( function () {
		$( this ).data( 'original-status', $( this ).val() );
	} );

	// =========================================================================
	// DELETE CONFIRMATION
	// =========================================================================

	$( document ).on( 'click', '.wim-btn-delete', function ( e ) {
		var confirmMsg = $( this ).data( 'confirm' ) || wim_admin_params.confirm_delete;
		if ( ! window.confirm( confirmMsg ) ) {
			e.preventDefault();
		}
	} );

	// =========================================================================
	// DISMISSIBLE NOTICES
	// =========================================================================

	$( document ).on( 'click', '.notice-dismiss', function () {
		$( this ).closest( '.notice' ).fadeOut( 200 );
	} );

	// =========================================================================
	// SAVED ROW FLASH ANIMATION
	// Add a brief background colour to a row that was just updated.
	// =========================================================================

	var style = document.createElement( 'style' );
	style.textContent = '.wim-saved { background-color: #edfaef !important; transition: background-color .4s ease; }';
	document.head.appendChild( style );

} )( jQuery );
