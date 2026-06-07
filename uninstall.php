<?php
/**
 * Fired when the plugin is deleted (not just deactivated).
 * Removes all plugin options and lead posts from the database.
 *
 * WordPress calls this file directly — it does NOT load the plugin,
 * so we cannot use plugin classes here.
 *
 * @package WhatsAppInquiryManager
 */

// WordPress sets WP_UNINSTALL_PLUGIN before calling this file.
// If it's not set, someone is trying to access this file directly.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// -------------------------------------------------------------------------
// 1. DELETE ALL wim_lead POSTS AND THEIR META
// -------------------------------------------------------------------------

$leads = get_posts( [
	'post_type'      => 'wim_lead',
	'post_status'    => [ 'wim_new', 'wim_contacted', 'wim_followup', 'wim_closed' ],
	'posts_per_page' => -1,
	'fields'         => 'ids',
] );

foreach ( $leads as $lead_id ) {
	wp_delete_post( (int) $lead_id, true ); // true = force delete, skip trash.
}

// -------------------------------------------------------------------------
// 2. DELETE ALL PLUGIN OPTIONS
// -------------------------------------------------------------------------

$options = [
	'wim_whatsapp_number',
	'wim_country_code',
	'wim_message_template',
	'wim_enable_email',
	'wim_admin_email',
	'wim_activated_at',
];

foreach ( $options as $option ) {
	delete_option( $option );
}

// -------------------------------------------------------------------------
// 3. FLUSH REWRITE RULES
// -------------------------------------------------------------------------

flush_rewrite_rules();
