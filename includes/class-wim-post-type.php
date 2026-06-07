<?php
/**
 * Registers the wim_lead Custom Post Type and custom post statuses.
 *
 * @package WhatsAppInquiryManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WIM_Post_Type {

	/** Post type slug. */
	const POST_TYPE = 'wim_lead';

	/** Available lead statuses. */
	const STATUSES = [
		'wim_new'        => 'New',
		'wim_contacted'  => 'Contacted',
		'wim_followup'   => 'Follow Up',
		'wim_closed'     => 'Closed',
	];

	/**
	 * Register the wim_lead CPT.
	 *
	 * @return void
	 */
	public function register_post_type(): void {
		$labels = [
			'name'               => __( 'Leads', 'whatsapp-inquiry-manager' ),
			'singular_name'      => __( 'Lead', 'whatsapp-inquiry-manager' ),
			'menu_name'          => __( 'WIM Leads', 'whatsapp-inquiry-manager' ),
			'add_new'            => __( 'Add Lead', 'whatsapp-inquiry-manager' ),
			'add_new_item'       => __( 'Add New Lead', 'whatsapp-inquiry-manager' ),
			'edit_item'          => __( 'Edit Lead', 'whatsapp-inquiry-manager' ),
			'view_item'          => __( 'View Lead', 'whatsapp-inquiry-manager' ),
			'search_items'       => __( 'Search Leads', 'whatsapp-inquiry-manager' ),
			'not_found'          => __( 'No leads found.', 'whatsapp-inquiry-manager' ),
			'not_found_in_trash' => __( 'No leads found in Trash.', 'whatsapp-inquiry-manager' ),
		];

		$args = [
			'labels'              => $labels,
			'public'              => false,          // Not publicly queryable on frontend.
			'publicly_queryable'  => false,
			'show_ui'             => true,           // Show in WP Admin.
			'show_in_menu'        => false,          // We register our own menu.
			'show_in_nav_menus'   => false,
			'show_in_rest'        => false,          // No REST exposure needed.
			'query_var'           => false,
			'rewrite'             => false,
			'capability_type'     => 'post',
			'capabilities'        => [
				'create_posts'       => 'do_not_allow', // No manual creation from WP UI.
			],
			'map_meta_cap'        => true,
			'has_archive'         => false,
			'hierarchical'        => false,
			'menu_position'       => null,
			'supports'            => [ 'title', 'custom-fields' ],
			'menu_icon'           => 'dashicons-whatsapp',
		];

		register_post_type( self::POST_TYPE, $args );
	}

	/**
	 * Register custom post statuses for lead lifecycle management.
	 *
	 * @return void
	 */
	public function register_post_statuses(): void {
		$statuses = [
			'wim_new' => [
				'label'                     => _x( 'New', 'Lead status', 'whatsapp-inquiry-manager' ),
				'label_count'               => _n_noop( 'New <span class="count">(%s)</span>', 'New <span class="count">(%s)</span>', 'whatsapp-inquiry-manager' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
			],
			'wim_contacted' => [
				'label'                     => _x( 'Contacted', 'Lead status', 'whatsapp-inquiry-manager' ),
				'label_count'               => _n_noop( 'Contacted <span class="count">(%s)</span>', 'Contacted <span class="count">(%s)</span>', 'whatsapp-inquiry-manager' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
			],
			'wim_followup' => [
				'label'                     => _x( 'Follow Up', 'Lead status', 'whatsapp-inquiry-manager' ),
				'label_count'               => _n_noop( 'Follow Up <span class="count">(%s)</span>', 'Follow Up <span class="count">(%s)</span>', 'whatsapp-inquiry-manager' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
			],
			'wim_closed' => [
				'label'                     => _x( 'Closed', 'Lead status', 'whatsapp-inquiry-manager' ),
				'label_count'               => _n_noop( 'Closed <span class="count">(%s)</span>', 'Closed <span class="count">(%s)</span>', 'whatsapp-inquiry-manager' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
			],
		];

		foreach ( $statuses as $status => $args ) {
			register_post_status( $status, $args );
		}
	}

	/**
	 * Save a new lead from form submission data.
	 *
	 * @param array $data {
	 *     @type string $name    Lead's full name (already sanitized).
	 *     @type string $phone   Phone number (already sanitized).
	 *     @type string $email   Email address (already sanitized).
	 *     @type string $message Inquiry message (already sanitized).
	 *     @type string $source  Source page URL (already sanitized).
	 * }
	 * @return int|WP_Error New post ID on success, WP_Error on failure.
	 */
	public static function save_lead( array $data ): int|WP_Error {
		$post_id = wp_insert_post( [
			'post_type'   => self::POST_TYPE,
			'post_title'  => sanitize_text_field( $data['name'] ),
			'post_status' => 'wim_new',
			'meta_input'  => [
				'_wim_phone'     => sanitize_text_field( $data['phone'] ),
				'_wim_email'     => sanitize_email( $data['email'] ),
				'_wim_message'   => sanitize_textarea_field( $data['message'] ),
				'_wim_source'    => esc_url_raw( $data['source'] ),
				'_wim_submitted' => current_time( 'mysql' ),
			],
		], true ); // true = return WP_Error on failure.

		return $post_id;
	}

	/**
	 * Return human-readable label for a status slug.
	 *
	 * @param string $status_slug e.g. 'wim_new'.
	 * @return string Label, or the raw slug if not found.
	 */
	public static function get_status_label( string $status_slug ): string {
		return self::STATUSES[ $status_slug ] ?? $status_slug;
	}
}
