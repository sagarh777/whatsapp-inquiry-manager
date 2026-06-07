<?php
/**
 * Fired during plugin activation.
 *
 * @package WhatsAppInquiryManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WIM_Activator {

	/**
	 * Run on plugin activation.
	 * Seeds default options and flushes rewrite rules for the CPT.
	 *
	 * @return void
	 */
	public static function activate(): void {
		// Capability check — only admins can activate plugins, but be explicit.
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		// Seed default settings (only if not already set).
		$defaults = [
			'wim_whatsapp_number'       => '',
			'wim_country_code'          => '91',
			'wim_message_template'      => "New Lead Received!\nName: {name}\nPhone: {phone}\nEmail: {email}\nMessage: {message}",
			'wim_enable_email'          => '1',
			'wim_admin_email'           => get_option( 'admin_email', '' ),
		];

		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( $key ) ) {
				add_option( $key, $value );
			}
		}

		// Register CPT so rewrite rules include it.
		$post_type = new WIM_Post_Type();
		$post_type->register_post_type();
		$post_type->register_post_statuses();

		// Flush rewrite rules ONCE on activation.
		flush_rewrite_rules();

		// Store activation timestamp for admin notices or future migrations.
		update_option( 'wim_activated_at', time() );
	}
}
