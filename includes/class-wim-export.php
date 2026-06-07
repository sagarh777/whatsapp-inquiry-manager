<?php
/**
 * Handles CSV export of leads.
 * Hooked to admin_post_wim_export_csv.
 *
 * @package WhatsAppInquiryManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WIM_Export {

	/**
	 * Stream a CSV file of all leads to the browser.
	 * Fires on: admin_post_wim_export_csv
	 *
	 * @return void
	 */
	public function export_csv(): void {
		// 1. Capability check.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to export leads.', 'whatsapp-inquiry-manager' ) );
		}

		// 2. Nonce verification.
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'wim_export_csv' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'whatsapp-inquiry-manager' ) );
		}

		// 3. Query all leads (no pagination — export is always complete).
		$query = new WP_Query( [
			'post_type'      => WIM_Post_Type::POST_TYPE,
			'post_status'    => array_keys( WIM_Post_Type::STATUSES ),
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true, // Skip COUNT(*) — faster for exports.
		] );

		// 4. Set CSV headers — force browser download.
		$filename = 'wim-leads-' . gmdate( 'Y-m-d' ) . '.csv';
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// 5. Open output stream.
		$output = fopen( 'php://output', 'wb' );

		// UTF-8 BOM — ensures Excel opens the file correctly.
		fwrite( $output, "\xEF\xBB\xBF" );

		// 6. Header row.
		fputcsv( $output, [
			'ID',
			__( 'Name', 'whatsapp-inquiry-manager' ),
			__( 'Phone', 'whatsapp-inquiry-manager' ),
			__( 'Email', 'whatsapp-inquiry-manager' ),
			__( 'Message', 'whatsapp-inquiry-manager' ),
			__( 'Source Page', 'whatsapp-inquiry-manager' ),
			__( 'Status', 'whatsapp-inquiry-manager' ),
			__( 'Date Submitted', 'whatsapp-inquiry-manager' ),
			__( 'WhatsApp Link', 'whatsapp-inquiry-manager' ),
		] );

		// 7. Data rows.
		if ( $query->have_posts() ) {
			foreach ( $query->posts as $post ) {
				$lead_data = [
					'name'    => get_the_title( $post ),
					'phone'   => get_post_meta( $post->ID, '_wim_phone', true ),
					'email'   => get_post_meta( $post->ID, '_wim_email', true ),
					'message' => get_post_meta( $post->ID, '_wim_message', true ),
				];

				fputcsv( $output, [
					$post->ID,
					$lead_data['name'],
					$lead_data['phone'],
					$lead_data['email'],
					$lead_data['message'],
					get_post_meta( $post->ID, '_wim_source', true ),
					WIM_Post_Type::get_status_label( $post->post_status ),
					get_post_meta( $post->ID, '_wim_submitted', true ),
					WIM_WhatsApp::build_url( $lead_data ),
				] );
			}
		}

		fclose( $output );
		exit;
	}
}
