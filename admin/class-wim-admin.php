<?php
/**
 * All WordPress Admin functionality:
 * menus, settings registration, asset enqueuing, AJAX status update.
 *
 * @package WhatsAppInquiryManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WIM_Admin {

	/** Slug for the top-level admin menu. */
	const MENU_SLUG = 'whatsapp-inquiry-manager';

	// -------------------------------------------------------------------------
	// MENUS
	// -------------------------------------------------------------------------

	/**
	 * Register top-level menu and submenus.
	 * Hooked to admin_menu.
	 *
	 * @return void
	 */
	public function register_menus(): void {
		// Top-level menu.
		add_menu_page(
			__( 'WhatsApp Inquiry Manager', 'whatsapp-inquiry-manager' ),
			__( 'WA Inquiries', 'whatsapp-inquiry-manager' ),
			'manage_options',
			self::MENU_SLUG,
			[ $this, 'render_dashboard' ],
			'dashicons-whatsapp',
			30
		);

		// Dashboard submenu (mirrors parent to rename the first item).
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Dashboard', 'whatsapp-inquiry-manager' ),
			__( 'Dashboard', 'whatsapp-inquiry-manager' ),
			'manage_options',
			self::MENU_SLUG,
			[ $this, 'render_dashboard' ]
		);

		// Leads submenu.
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Leads', 'whatsapp-inquiry-manager' ),
			__( 'Leads', 'whatsapp-inquiry-manager' ),
			'manage_options',
			'wim-leads',
			[ $this, 'render_leads' ]
		);

		// Settings submenu.
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', 'whatsapp-inquiry-manager' ),
			__( 'Settings', 'whatsapp-inquiry-manager' ),
			'manage_options',
			'wim-settings',
			[ $this, 'render_settings' ]
		);
	}

	// -------------------------------------------------------------------------
	// PAGE RENDERERS
	// -------------------------------------------------------------------------

	/**
	 * Render the Dashboard page.
	 *
	 * @return void
	 */
	public function render_dashboard(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		include WIM_PLUGIN_DIR . 'admin/views/dashboard.php';
	}

	/**
	 * Render the Leads management page.
	 *
	 * @return void
	 */
	public function render_leads(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle single lead deletion.
		if ( isset( $_GET['action'], $_GET['id'], $_GET['_wpnonce'] )
			&& 'delete' === $_GET['action']
			&& wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'wim_delete_lead_' . absint( $_GET['id'] ) )
		) {
			wp_delete_post( absint( $_GET['id'] ), true );
			wp_safe_redirect( admin_url( 'admin.php?page=wim-leads&deleted=1' ) );
			exit;
		}

		include WIM_PLUGIN_DIR . 'admin/views/leads.php';
	}

	/**
	 * Render the Settings page.
	 *
	 * @return void
	 */
	public function render_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		include WIM_PLUGIN_DIR . 'admin/views/settings.php';
	}

	// -------------------------------------------------------------------------
	// SETTINGS API
	// -------------------------------------------------------------------------

	/**
	 * Register settings, sections, and fields via WordPress Settings API.
	 * Hooked to admin_init.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		// Register each option with sanitization callbacks.
		register_setting( 'wim_settings_group', 'wim_whatsapp_number',  [ 'sanitize_callback' => 'sanitize_text_field' ] );
		register_setting( 'wim_settings_group', 'wim_country_code',     [ 'sanitize_callback' => 'sanitize_text_field' ] );
		register_setting( 'wim_settings_group', 'wim_message_template', [ 'sanitize_callback' => 'sanitize_textarea_field' ] );
		register_setting( 'wim_settings_group', 'wim_enable_email',     [ 'sanitize_callback' => 'sanitize_text_field' ] );
		register_setting( 'wim_settings_group', 'wim_admin_email',      [ 'sanitize_callback' => 'sanitize_email' ] );
	}

	// -------------------------------------------------------------------------
	// AJAX — STATUS UPDATE
	// -------------------------------------------------------------------------

	/**
	 * Handle inline status update AJAX request from the leads table.
	 * Hooked to wp_ajax_wim_update_status.
	 *
	 * @return void Outputs JSON and dies.
	 */
	public function ajax_update_status(): void {
		// Capability check.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'whatsapp-inquiry-manager' ) ], 403 );
		}

		// Nonce check.
		if ( ! check_ajax_referer( 'wim_admin_nonce', 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed.', 'whatsapp-inquiry-manager' ) ], 403 );
		}

		$post_id    = absint( $_POST['post_id'] ?? 0 );
		$new_status = sanitize_key( $_POST['status'] ?? '' );

		// Validate the status is one we recognise.
		if ( ! $post_id || ! array_key_exists( $new_status, WIM_Post_Type::STATUSES ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid data.', 'whatsapp-inquiry-manager' ) ], 422 );
		}

		// Verify the post exists and is our CPT.
		$post = get_post( $post_id );
		if ( ! $post || WIM_Post_Type::POST_TYPE !== $post->post_type ) {
			wp_send_json_error( [ 'message' => __( 'Lead not found.', 'whatsapp-inquiry-manager' ) ], 404 );
		}

		// Update status.
		wp_update_post( [
			'ID'          => $post_id,
			'post_status' => $new_status,
		] );

		wp_send_json_success( [
			'message'       => __( 'Status updated.', 'whatsapp-inquiry-manager' ),
			'status_label'  => WIM_Post_Type::get_status_label( $new_status ),
		] );
	}

	// -------------------------------------------------------------------------
	// ASSETS
	// -------------------------------------------------------------------------

	/**
	 * Enqueue admin CSS and JS — only on WIM plugin pages.
	 * Hooked to admin_enqueue_scripts.
	 *
	 * @param string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook ): void {
		// Only load on our plugin pages.
		$wim_pages = [
			'toplevel_page_' . self::MENU_SLUG,
			'wa-inquiries_page_wim-leads',
			'wa-inquiries_page_wim-settings',
		];

		if ( ! in_array( $hook, $wim_pages, true ) ) {
			return;
		}

		wp_enqueue_style(
			'wim-admin',
			WIM_PLUGIN_URL . 'admin/assets/css/wim-admin.css',
			[],
			WIM_VERSION
		);

		wp_enqueue_script(
			'wim-admin',
			WIM_PLUGIN_URL . 'admin/assets/js/wim-admin.js',
			[ 'jquery' ],
			WIM_VERSION,
			true
		);

		wp_localize_script( 'wim-admin', 'wim_admin_params', [
			'ajax_url'        => admin_url( 'admin-ajax.php' ),
			'nonce'           => wp_create_nonce( 'wim_admin_nonce' ),
			'confirm_delete'  => __( 'Are you sure you want to delete this lead? This cannot be undone.', 'whatsapp-inquiry-manager' ),
			'statuses'        => WIM_Post_Type::STATUSES,
		] );
	}

	// -------------------------------------------------------------------------
	// PLUGIN ACTION LINKS
	// -------------------------------------------------------------------------

	/**
	 * Add a "Settings" shortcut link on the Plugins list page.
	 *
	 * @param array $links Existing action links.
	 * @return array Modified links.
	 */
	public function add_plugin_action_links( array $links ): array {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=wim-settings' ) ),
			esc_html__( 'Settings', 'whatsapp-inquiry-manager' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	// -------------------------------------------------------------------------
	// STATIC HELPERS (used by views)
	// -------------------------------------------------------------------------

	/**
	 * Get lead counts grouped by status.
	 *
	 * @return array<string, int> Keys are status slugs; values are post counts.
	 */
	public static function get_lead_counts(): array {
		$counts = [];

		foreach ( array_keys( WIM_Post_Type::STATUSES ) as $status ) {
			$query = new WP_Query( [
				'post_type'      => WIM_Post_Type::POST_TYPE,
				'post_status'    => $status,
				'posts_per_page' => 1,       // We only need the count.
				'fields'         => 'ids',   // Don't load full post objects.
			] );
			$counts[ $status ] = $query->found_posts;
		}

		// Total across all statuses.
		$counts['total'] = array_sum( $counts );

		return $counts;
	}

	/**
	 * Query leads with optional search and status filter.
	 *
	 * @param string $search      Search term (matches title/meta).
	 * @param string $status      Status slug filter, or 'all'.
	 * @param int    $per_page    Results per page.
	 * @param int    $paged       Current page number.
	 * @return WP_Query
	 */
	public static function get_leads(
		string $search = '',
		string $status = 'all',
		int $per_page = 20,
		int $paged = 1
	): WP_Query {
		$args = [
			'post_type'      => WIM_Post_Type::POST_TYPE,
			'post_status'    => ( 'all' === $status )
				? array_keys( WIM_Post_Type::STATUSES )
				: [ sanitize_key( $status ) ],
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		];

		// Add search across title and meta fields.
		if ( ! empty( $search ) ) {
			$args['s'] = sanitize_text_field( $search );
		}

		return new WP_Query( $args );
	}
}
