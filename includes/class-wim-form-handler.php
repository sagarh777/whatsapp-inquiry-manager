<?php
/**
 * Handles frontend inquiry form submissions via AJAX.
 * Validates, sanitizes, saves the lead, and triggers notifications.
 *
 * @package WhatsAppInquiryManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WIM_Form_Handler {

	/**
	 * Process the AJAX form submission.
	 * Hooked to wp_ajax_wim_submit_form and wp_ajax_nopriv_wim_submit_form.
	 *
	 * @return void Outputs JSON and dies.
	 */
	public function handle_submission(): void {
		// 1. Verify nonce — prevents CSRF.
		if ( ! check_ajax_referer( 'wim_form_nonce', 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed. Please refresh and try again.', 'whatsapp-inquiry-manager' ) ], 403 );
		}

		// 2. Honeypot check — bots fill the hidden field; humans leave it empty.
		if ( ! empty( $_POST['wim_hp_field'] ) ) {
			// Return a fake success so bots don't know they were caught.
			wp_send_json_success( [ 'message' => __( 'Thank you! We will contact you shortly.', 'whatsapp-inquiry-manager' ) ] );
		}

		// 3. Rate limiting — max 3 submissions per IP per hour (stored in transients).
		$this->check_rate_limit();

		// 4. Collect and sanitize POST data.
		$data = $this->sanitize_input( $_POST );

		// 5. Validate required fields.
		$errors = $this->validate( $data );
		if ( ! empty( $errors ) ) {
			wp_send_json_error( [ 'message' => implode( ' ', $errors ) ], 422 );
		}

		// 6. Add source page URL.
		$data['source'] = isset( $_POST['source_page'] )
			? esc_url_raw( wp_unslash( $_POST['source_page'] ) )
			: '';

		// 7. Save lead as CPT.
		$post_id = WIM_Post_Type::save_lead( $data );

		if ( is_wp_error( $post_id ) ) {
			wp_send_json_error( [ 'message' => __( 'Could not save your inquiry. Please try again.', 'whatsapp-inquiry-manager' ) ], 500 );
		}

		// 8. Send email notification (non-blocking — failure doesn't stop the response).
		WIM_Email::send_new_lead_notification( $data, $post_id );

		// 9. Build WhatsApp URL to return to JS (so the thank-you message can include it).
		$wa_url = WIM_WhatsApp::build_url( $data );

		// 10. Return success.
		wp_send_json_success( [
			'message'       => __( 'Thank you! We will contact you on WhatsApp shortly.', 'whatsapp-inquiry-manager' ),
			'whatsapp_url'  => esc_url( $wa_url ),
		] );
	}

	// -------------------------------------------------------------------------
	// PRIVATE HELPERS
	// -------------------------------------------------------------------------

	/**
	 * Sanitize all expected POST fields.
	 *
	 * @param array $post Raw $_POST data.
	 * @return array Sanitized data array.
	 */
	private function sanitize_input( array $post ): array {
		return [
			'name'    => sanitize_text_field( wp_unslash( $post['wim_name']    ?? '' ) ),
			'phone'   => sanitize_text_field( wp_unslash( $post['wim_phone']   ?? '' ) ),
			'email'   => sanitize_email(      wp_unslash( $post['wim_email']   ?? '' ) ),
			'message' => sanitize_textarea_field( wp_unslash( $post['wim_message'] ?? '' ) ),
		];
	}

	/**
	 * Validate required fields and format rules.
	 *
	 * @param array $data Sanitized input.
	 * @return string[]   Array of error messages; empty = valid.
	 */
	private function validate( array $data ): array {
		$errors = [];

		if ( empty( $data['name'] ) ) {
			$errors[] = __( 'Name is required.', 'whatsapp-inquiry-manager' );
		} elseif ( mb_strlen( $data['name'] ) > 100 ) {
			$errors[] = __( 'Name must be under 100 characters.', 'whatsapp-inquiry-manager' );
		}

		if ( empty( $data['phone'] ) ) {
			$errors[] = __( 'Phone number is required.', 'whatsapp-inquiry-manager' );
		} elseif ( ! preg_match( '/^[0-9+\-\s()]{7,20}$/', $data['phone'] ) ) {
			$errors[] = __( 'Please enter a valid phone number.', 'whatsapp-inquiry-manager' );
		}

		if ( ! empty( $data['email'] ) && ! is_email( $data['email'] ) ) {
			$errors[] = __( 'Please enter a valid email address.', 'whatsapp-inquiry-manager' );
		}

		if ( empty( $data['message'] ) ) {
			$errors[] = __( 'Message is required.', 'whatsapp-inquiry-manager' );
		} elseif ( mb_strlen( $data['message'] ) > 1000 ) {
			$errors[] = __( 'Message must be under 1000 characters.', 'whatsapp-inquiry-manager' );
		}

		return $errors;
	}

	/**
	 * Simple IP-based rate limiting using WordPress transients.
	 * Sends a JSON error and exits if the limit is exceeded.
	 *
	 * Limit: 3 submissions per IP per hour.
	 *
	 * @return void
	 */
	private function check_rate_limit(): void {
		// Hash the IP for privacy (we don't store raw IPs).
		$ip_hash   = md5( $_SERVER['REMOTE_ADDR'] ?? 'unknown' );
		$key       = 'wim_rl_' . $ip_hash;
		$count     = (int) get_transient( $key );
		$max       = 3;
		$window    = HOUR_IN_SECONDS;

		if ( $count >= $max ) {
			wp_send_json_error(
				[ 'message' => __( 'Too many submissions. Please try again later.', 'whatsapp-inquiry-manager' ) ],
				429
			);
		}

		// First submission in this window — set transient with expiry.
		if ( 0 === $count ) {
			set_transient( $key, 1, $window );
		} else {
			// Increment without resetting the existing expiry.
			set_transient( $key, $count + 1, $window );
		}
	}
}
