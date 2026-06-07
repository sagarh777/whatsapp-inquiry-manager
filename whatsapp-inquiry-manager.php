<?php
/**
 * Plugin Name:       WhatsApp Inquiry Manager
 * Plugin URI:        https://github.com/your-repo/whatsapp-inquiry-manager
 * Description:       Help small businesses receive, manage, and respond to website inquiries through WhatsApp.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Your Name
 * Author URI:        https://yourwebsite.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       whatsapp-inquiry-manager
 * Domain Path:       /languages
 *
 * @package WhatsAppInquiryManager
 */

// Exit immediately if accessed directly — prevents direct file execution.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * -------------------------------------------------------------------------
 * PLUGIN CONSTANTS
 * -------------------------------------------------------------------------
 * Define once here; use everywhere else. Never hardcode paths or versions.
 */
define( 'WIM_VERSION',     '1.0.0' );
define( 'WIM_PLUGIN_FILE', __FILE__ );
define( 'WIM_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );  // Trailing slash included.
define( 'WIM_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );   // Trailing slash included.
define( 'WIM_PLUGIN_BASE', plugin_basename( __FILE__ ) );
define( 'WIM_TEXT_DOMAIN', 'whatsapp-inquiry-manager' );

/**
 * -------------------------------------------------------------------------
 * AUTOLOADER
 * -------------------------------------------------------------------------
 * Loads classes from /includes and /admin on demand.
 * Follows PSR-4-style naming: Class_Name → class-class-name.php.
 *
 * Example:
 *   WIM_Loader        → includes/class-wim-loader.php
 *   WIM_Admin         → admin/class-wim-admin.php
 */
spl_autoload_register( function ( string $class_name ): void {

	// Only handle our own classes (prefixed with WIM_).
	if ( 0 !== strpos( $class_name, 'WIM_' ) ) {
		return;
	}

	/*
	 * Convert class name to file name:
	 *   WIM_Lead_Table → class-wim-lead-table.php
	 */
	$file_name = 'class-' . str_replace( '_', '-', strtolower( $class_name ) ) . '.php';

	// Search paths in priority order.
	$search_paths = [
		WIM_PLUGIN_DIR . 'includes/' . $file_name,
		WIM_PLUGIN_DIR . 'admin/'    . $file_name,
	];

	foreach ( $search_paths as $path ) {
		if ( file_exists( $path ) ) {
			require_once $path;
			return;
		}
	}
} );

/**
 * -------------------------------------------------------------------------
 * ACTIVATION HOOK
 * -------------------------------------------------------------------------
 * Fires when the plugin is activated in WP Admin → Plugins.
 * Flushes rewrite rules so the CPT permalinks work immediately.
 */
register_activation_hook( WIM_PLUGIN_FILE, [ 'WIM_Activator', 'activate' ] );

/**
 * -------------------------------------------------------------------------
 * DEACTIVATION HOOK
 * -------------------------------------------------------------------------
 * Fires when the plugin is deactivated. Cleans up temporary data.
 * NOTE: Does NOT delete leads — only uninstall.php should do that.
 */
register_deactivation_hook( WIM_PLUGIN_FILE, [ 'WIM_Deactivator', 'deactivate' ] );

/**
 * -------------------------------------------------------------------------
 * BOOTSTRAP — wim()
 * -------------------------------------------------------------------------
 * Returns the single plugin instance. Using a function (instead of a global
 * variable) keeps the global namespace clean and makes unit-testing easier.
 *
 * @return WIM_Loader The main plugin loader/orchestrator.
 */
function wim(): WIM_Loader {
	static $instance = null;

	if ( null === $instance ) {
		$instance = new WIM_Loader();
		$instance->run();
	}

	return $instance;
}

/**
 * -------------------------------------------------------------------------
 * KICK OFF
 * -------------------------------------------------------------------------
 * Hook onto 'plugins_loaded' so all other plugins are available before
 * we initialize. This prevents race conditions with dependency plugins.
 */
add_action( 'plugins_loaded', 'wim' );
