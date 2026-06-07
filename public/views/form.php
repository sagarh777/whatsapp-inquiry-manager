<?php
/**
 * Frontend Inquiry Form Template
 * Rendered by [wim_form] shortcode via WIM_Shortcode::render_form().
 *
 * @package WhatsAppInquiryManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wim-form-wrap" id="wim-inquiry-form-wrap">

	<!-- Success message (hidden by default) -->
	<div class="wim-alert wim-alert-success" id="wim-success-msg" style="display:none;" role="alert" aria-live="polite">
		<span class="wim-alert-icon">✅</span>
		<span class="wim-alert-text"></span>
		<!-- WhatsApp CTA rendered here by JS if URL is available -->
	</div>

	<!-- Error message (hidden by default) -->
	<div class="wim-alert wim-alert-error" id="wim-error-msg" style="display:none;" role="alert" aria-live="polite">
		<span class="wim-alert-icon">⚠️</span>
		<span class="wim-alert-text"></span>
	</div>

	<form id="wim-inquiry-form" class="wim-form" novalidate>

		<!-- Honeypot field — hidden from real users, filled by bots -->
		<div class="wim-hp-wrapper" aria-hidden="true" tabindex="-1" style="position:absolute;left:-9999px;visibility:hidden;">
			<label for="wim_hp_field"><?php esc_html_e( 'Leave this empty', 'whatsapp-inquiry-manager' ); ?></label>
			<input type="text" id="wim_hp_field" name="wim_hp_field" autocomplete="off" tabindex="-1">
		</div>

		<!-- Name -->
		<div class="wim-field-group">
			<label for="wim_name" class="wim-label">
				<?php esc_html_e( 'Your Name', 'whatsapp-inquiry-manager' ); ?>
				<span class="wim-required" aria-hidden="true">*</span>
			</label>
			<input
				type="text"
				id="wim_name"
				name="wim_name"
				class="wim-input"
				placeholder="<?php esc_attr_e( 'John Doe', 'whatsapp-inquiry-manager' ); ?>"
				maxlength="100"
				required
				autocomplete="name">
			<span class="wim-field-error" id="wim_name_error" role="alert"></span>
		</div>

		<!-- Phone -->
		<div class="wim-field-group">
			<label for="wim_phone" class="wim-label">
				<?php esc_html_e( 'Phone / WhatsApp Number', 'whatsapp-inquiry-manager' ); ?>
				<span class="wim-required" aria-hidden="true">*</span>
			</label>
			<input
				type="tel"
				id="wim_phone"
				name="wim_phone"
				class="wim-input"
				placeholder="<?php esc_attr_e( '+91 98765 43210', 'whatsapp-inquiry-manager' ); ?>"
				maxlength="20"
				required
				autocomplete="tel">
			<span class="wim-field-error" id="wim_phone_error" role="alert"></span>
		</div>

		<!-- Email -->
		<div class="wim-field-group">
			<label for="wim_email" class="wim-label">
				<?php esc_html_e( 'Email Address', 'whatsapp-inquiry-manager' ); ?>
				<span class="wim-optional"><?php esc_html_e( '(optional)', 'whatsapp-inquiry-manager' ); ?></span>
			</label>
			<input
				type="email"
				id="wim_email"
				name="wim_email"
				class="wim-input"
				placeholder="<?php esc_attr_e( 'john@example.com', 'whatsapp-inquiry-manager' ); ?>"
				maxlength="100"
				autocomplete="email">
			<span class="wim-field-error" id="wim_email_error" role="alert"></span>
		</div>

		<!-- Message -->
		<div class="wim-field-group">
			<label for="wim_message" class="wim-label">
				<?php esc_html_e( 'Your Message', 'whatsapp-inquiry-manager' ); ?>
				<span class="wim-required" aria-hidden="true">*</span>
			</label>
			<textarea
				id="wim_message"
				name="wim_message"
				class="wim-input wim-textarea"
				placeholder="<?php esc_attr_e( 'Tell us how we can help you…', 'whatsapp-inquiry-manager' ); ?>"
				rows="4"
				maxlength="1000"
				required></textarea>
			<span class="wim-char-count" id="wim_msg_count">0 / 1000</span>
			<span class="wim-field-error" id="wim_message_error" role="alert"></span>
		</div>

		<!-- Submit -->
		<div class="wim-field-group wim-submit-group">
			<button type="submit" id="wim-submit-btn" class="wim-submit-btn">
				<span class="wim-btn-icon">💬</span>
				<span class="wim-btn-text"><?php esc_html_e( 'Send Inquiry', 'whatsapp-inquiry-manager' ); ?></span>
			</button>
		</div>

	</form><!-- #wim-inquiry-form -->

</div><!-- .wim-form-wrap -->
