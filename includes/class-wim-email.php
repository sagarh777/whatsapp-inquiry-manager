<?php
/**
 * Sends email notifications to admin when a new lead is received.
 *
 * @package WhatsAppInquiryManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WIM_Email {

	/**
	 * Send a new lead notification email to the configured admin address.
	 *
	 * @param array  $lead_data Lead field values (name, phone, email, message, source).
	 * @param int    $post_id   The newly created wim_lead post ID.
	 * @return bool  True if the email was accepted for delivery, false otherwise.
	 */
	public static function send_new_lead_notification( array $lead_data, int $post_id ): bool {
		// Respect the admin toggle — exit early if email notifications are off.
		if ( '1' !== get_option( 'wim_enable_email', '1' ) ) {
			return false;
		}

		$admin_email = sanitize_email( get_option( 'wim_admin_email', get_option( 'admin_email' ) ) );

		if ( empty( $admin_email ) ) {
			return false;
		}

		$site_name   = get_bloginfo( 'name' );
		$wa_url      = WIM_WhatsApp::build_url( $lead_data );
		$lead_url    = admin_url( 'admin.php?page=wim-leads&action=view&id=' . $post_id );

		// --- Subject ---
		$subject = sprintf(
			/* translators: %s = site name */
			__( '[%s] New WhatsApp Inquiry Received', 'whatsapp-inquiry-manager' ),
			$site_name
		);

		// --- Plain-text body ---
		$body  = sprintf( __( 'You have received a new inquiry on %s.', 'whatsapp-inquiry-manager' ), $site_name ) . "\n\n";
		$body .= "-------------------------------------------\n";
		$body .= sprintf( __( 'Name    : %s', 'whatsapp-inquiry-manager' ), sanitize_text_field( $lead_data['name'] ?? '' ) )    . "\n";
		$body .= sprintf( __( 'Phone   : %s', 'whatsapp-inquiry-manager' ), sanitize_text_field( $lead_data['phone'] ?? '' ) )   . "\n";
		$body .= sprintf( __( 'Email   : %s', 'whatsapp-inquiry-manager' ), sanitize_email( $lead_data['email'] ?? '' ) )        . "\n";
		$body .= sprintf( __( 'Message : %s', 'whatsapp-inquiry-manager' ), sanitize_textarea_field( $lead_data['message'] ?? '' ) ) . "\n";
		$body .= sprintf( __( 'Source  : %s', 'whatsapp-inquiry-manager' ), esc_url( $lead_data['source'] ?? '' ) )              . "\n";
		$body .= "-------------------------------------------\n\n";

		if ( ! empty( $wa_url ) ) {
			$body .= __( 'Reply via WhatsApp:', 'whatsapp-inquiry-manager' ) . "\n";
			$body .= esc_url( $wa_url ) . "\n\n";
		}

		$body .= __( 'View lead in dashboard:', 'whatsapp-inquiry-manager' ) . "\n";
		$body .= esc_url( $lead_url ) . "\n";

		$headers = [ 'Content-Type: text/plain; charset=UTF-8' ];

		return wp_mail( $admin_email, $subject, $body, $headers );
	}
}
