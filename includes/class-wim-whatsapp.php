<?php
/**
 * Generates WhatsApp click-to-chat URLs from lead data and admin template.
 *
 * @package WhatsAppInquiryManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WIM_WhatsApp {

	/**
	 * Build a WhatsApp click-to-chat URL pre-filled with the lead message.
	 *
	 * @param array $lead_data {
	 *     @type string $name    Lead name.
	 *     @type string $phone   Lead phone.
	 *     @type string $email   Lead email.
	 *     @type string $message Lead message.
	 * }
	 * @return string Full WhatsApp URL, or empty string if no number configured.
	 */
	public static function build_url( array $lead_data ): string {
		$country_code = get_option( 'wim_country_code', '91' );
		$wa_number    = get_option( 'wim_whatsapp_number', '' );

		// Strip any non-digit characters from the WhatsApp number.
		$wa_number = preg_replace( '/\D/', '', $wa_number );

		if ( empty( $wa_number ) ) {
			return '';
		}

		// Build the full international number (no + sign — wa.me handles it).
		$full_number = preg_replace( '/\D/', '', $country_code ) . $wa_number;

		// Render the message template with lead data placeholders.
		$message = self::render_template( $lead_data );

		// URL-encode the message for safe inclusion in the query string.
		$encoded_message = rawurlencode( $message );

		return "https://wa.me/{$full_number}?text={$encoded_message}";
	}

	/**
	 * Replace {name}, {phone}, {email}, {message} placeholders
	 * in the admin-configured template.
	 *
	 * @param array $lead_data Lead field values.
	 * @return string Rendered message string.
	 */
	public static function render_template( array $lead_data ): string {
		$template = get_option(
			'wim_message_template',
			"New Lead Received!\nName: {name}\nPhone: {phone}\nEmail: {email}\nMessage: {message}"
		);

		$replacements = [
			'{name}'    => sanitize_text_field( $lead_data['name']    ?? '' ),
			'{phone}'   => sanitize_text_field( $lead_data['phone']   ?? '' ),
			'{email}'   => sanitize_email(      $lead_data['email']   ?? '' ),
			'{message}' => sanitize_textarea_field( $lead_data['message'] ?? '' ),
		];

		return str_replace(
			array_keys( $replacements ),
			array_values( $replacements ),
			$template
		);
	}
}
