<?php
/**
 * Fired during plugin deactivation.
 *
 * @package WhatsAppInquiryManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WIM_Deactivator {

	/**
	 * Run on plugin deactivation.
	 * Flushes rewrite rules to remove CPT slugs.
	 * Does NOT delete data — that belongs in uninstall.php.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		// Remove CPT rewrite rules cleanly.
		flush_rewrite_rules();
	}
}
