<?php
/**
 * Hook Loader / Orchestrator
 *
 * Registers all actions and filters for the plugin, then executes them
 * via a single run() call. This pattern keeps every hook in one place,
 * making debugging and testing straightforward.
 *
 * Pattern credit: WordPress Plugin Boilerplate (wppb.me)
 *
 * @package WhatsAppInquiryManager
 * @since   1.0.0
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WIM_Loader
 *
 * Collects all hooks into two internal arrays ($actions, $filters),
 * then bulk-registers them with WordPress in run(). Nothing fires
 * until run() is called — gives full control over initialization order.
 */
class WIM_Loader {

	/**
	 * Queued action hooks.
	 * Each entry: [ hook, component, callback, priority, accepted_args ]
	 *
	 * @var array<int, array{hook: string, component: object, callback: string, priority: int, accepted_args: int}>
	 */
	private array $actions = [];

	/**
	 * Queued filter hooks.
	 * Same structure as $actions.
	 *
	 * @var array<int, array{hook: string, component: object, callback: string, priority: int, accepted_args: int}>
	 */
	private array $filters = [];

	/**
	 * WIM_Loader constructor.
	 *
	 * Instantiates every feature class and wires their hooks.
	 * Order matters: post type must register before admin menus.
	 */
	public function __construct() {
		$this->load_dependencies();
		$this->define_post_type_hooks();
		$this->define_shortcode_hooks();
		$this->define_form_handler_hooks();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	// -------------------------------------------------------------------------
	// DEPENDENCY INSTANTIATION
	// -------------------------------------------------------------------------

	/**
	 * Shared component instances.
	 * Stored as properties so hook-wiring methods can reference them.
	 */
	private WIM_Post_Type     $post_type;
	private WIM_Form_Handler  $form_handler;
	private WIM_Shortcode     $shortcode;
	private WIM_Admin         $admin;
	private WIM_Export        $export;

	/**
	 * Instantiate all feature classes.
	 * No hooks fire here — only object creation.
	 *
	 * @return void
	 */
	private function load_dependencies(): void {
		$this->post_type    = new WIM_Post_Type();
		$this->form_handler = new WIM_Form_Handler();
		$this->shortcode    = new WIM_Shortcode();
		$this->admin        = new WIM_Admin();
		$this->export       = new WIM_Export();
	}

	// -------------------------------------------------------------------------
	// HOOK WIRING — one method per feature area
	// -------------------------------------------------------------------------

	/**
	 * Register Custom Post Type hooks.
	 *
	 * @return void
	 */
	private function define_post_type_hooks(): void {
		// Register CPT on 'init' — required by WordPress core.
		$this->add_action( 'init', $this->post_type, 'register_post_type' );

		// Register custom post statuses (New, Contacted, Follow Up, Closed).
		$this->add_action( 'init', $this->post_type, 'register_post_statuses' );
	}

	/**
	 * Register shortcode hooks.
	 *
	 * @return void
	 */
	private function define_shortcode_hooks(): void {
		// Shortcodes must be registered on 'init'.
		$this->add_action( 'init', $this->shortcode, 'register_shortcode' );
	}

	/**
	 * Register AJAX form handler hooks.
	 * Both logged-in (wp_ajax_) and guest (wp_ajax_nopriv_) requests handled.
	 *
	 * @return void
	 */
	private function define_form_handler_hooks(): void {
		// AJAX: process inquiry form submission (guests).
		$this->add_action( 'wp_ajax_nopriv_wim_submit_form', $this->form_handler, 'handle_submission' );

		// AJAX: process inquiry form submission (logged-in users).
		$this->add_action( 'wp_ajax_wim_submit_form', $this->form_handler, 'handle_submission' );
	}

	/**
	 * Register all WP Admin hooks.
	 *
	 * @return void
	 */
	private function define_admin_hooks(): void {
		// Admin menu & submenus.
		$this->add_action( 'admin_menu', $this->admin, 'register_menus' );

		// Admin CSS & JS (only on our plugin pages).
		$this->add_action( 'admin_enqueue_scripts', $this->admin, 'enqueue_assets' );

		// Save plugin settings via Settings API.
		$this->add_action( 'admin_init', $this->admin, 'register_settings' );

		// Inline status update (AJAX from leads table).
		$this->add_action( 'wp_ajax_wim_update_status', $this->admin, 'ajax_update_status' );

		// CSV export handler — fires on admin_post_ hook (GET request).
		$this->add_action( 'admin_post_wim_export_csv', $this->export, 'export_csv' );

		// Add "Settings" link on the Plugins list page.
		$this->add_filter(
			'plugin_action_links_' . WIM_PLUGIN_BASE,
			$this->admin,
			'add_plugin_action_links'
		);
	}

	/**
	 * Register public (frontend) hooks.
	 *
	 * @return void
	 */
	private function define_public_hooks(): void {
		// Enqueue frontend CSS & JS only when shortcode is present.
		$this->add_action( 'wp_enqueue_scripts', $this->shortcode, 'enqueue_assets' );
	}

	// -------------------------------------------------------------------------
	// INTERNAL QUEUE HELPERS
	// -------------------------------------------------------------------------

	/**
	 * Queue an action hook for later registration.
	 *
	 * @param string $hook          WordPress action name.
	 * @param object $component     Object that owns the callback method.
	 * @param string $callback      Public method name on $component.
	 * @param int    $priority      Hook priority (default 10).
	 * @param int    $accepted_args Number of arguments passed to callback (default 1).
	 * @return void
	 */
	private function add_action(
		string $hook,
		object $component,
		string $callback,
		int $priority = 10,
		int $accepted_args = 1
	): void {
		$this->actions[] = compact( 'hook', 'component', 'callback', 'priority', 'accepted_args' );
	}

	/**
	 * Queue a filter hook for later registration.
	 *
	 * @param string $hook          WordPress filter name.
	 * @param object $component     Object that owns the callback method.
	 * @param string $callback      Public method name on $component.
	 * @param int    $priority      Hook priority (default 10).
	 * @param int    $accepted_args Number of arguments passed to callback (default 1).
	 * @return void
	 */
	private function add_filter(
		string $hook,
		object $component,
		string $callback,
		int $priority = 10,
		int $accepted_args = 1
	): void {
		$this->filters[] = compact( 'hook', 'component', 'callback', 'priority', 'accepted_args' );
	}

	// -------------------------------------------------------------------------
	// EXECUTE
	// -------------------------------------------------------------------------

	/**
	 * Bulk-register all queued actions and filters with WordPress.
	 *
	 * Called once from the wim() bootstrap function.
	 * After this, WordPress owns the callbacks.
	 *
	 * @return void
	 */
	public function run(): void {
		// Load plugin text domain for translations.
		load_plugin_textdomain(
			WIM_TEXT_DOMAIN,
			false,
			dirname( WIM_PLUGIN_BASE ) . '/languages/'
		);

		// Register every queued action.
		foreach ( $this->actions as $hook ) {
			add_action(
				$hook['hook'],
				[ $hook['component'], $hook['callback'] ],
				$hook['priority'],
				$hook['accepted_args']
			);
		}

		// Register every queued filter.
		foreach ( $this->filters as $hook ) {
			add_filter(
				$hook['hook'],
				[ $hook['component'], $hook['callback'] ],
				$hook['priority'],
				$hook['accepted_args']
			);
		}
	}
}
