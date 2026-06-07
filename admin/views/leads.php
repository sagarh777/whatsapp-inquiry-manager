<?php
/**
 * Admin Leads List View
 * Search, filter by status, inline status update, delete, export.
 *
 * @package WhatsAppInquiryManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Collect URL parameters (sanitized).
$current_status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'all';
$search_term    = isset( $_GET['s'] )      ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$paged          = isset( $_GET['paged'] )  ? max( 1, absint( $_GET['paged'] ) ) : 1;
$per_page       = 20;

// Fetch leads.
$query      = WIM_Admin::get_leads( $search_term, $current_status, $per_page, $paged );
$leads      = $query->posts;
$total      = $query->found_posts;
$num_pages  = ceil( $total / $per_page );
$counts     = WIM_Admin::get_lead_counts();

$export_url = wp_nonce_url(
	admin_url( 'admin-post.php?action=wim_export_csv' ),
	'wim_export_csv'
);
?>
<div class="wrap wim-wrap">

	<h1 class="wp-heading-inline">
		<span class="dashicons dashicons-whatsapp wim-title-icon"></span>
		<?php esc_html_e( 'Leads', 'whatsapp-inquiry-manager' ); ?>
	</h1>

	<a href="<?php echo esc_url( $export_url ); ?>" class="page-title-action">
		<?php esc_html_e( 'Export CSV', 'whatsapp-inquiry-manager' ); ?>
	</a>

	<hr class="wp-header-end">

	<?php if ( isset( $_GET['deleted'] ) ) : ?>
	<div class="notice notice-success is-dismissible">
		<p><?php esc_html_e( 'Lead deleted successfully.', 'whatsapp-inquiry-manager' ); ?></p>
	</div>
	<?php endif; ?>

	<!-- STATUS FILTER TABS -->
	<ul class="subsubsub">
		<?php
		$all_statuses = [ 'all' => __( 'All', 'whatsapp-inquiry-manager' ) ] + WIM_Post_Type::STATUSES;
		$tab_links    = [];

		foreach ( $all_statuses as $slug => $label ) {
			$count = ( 'all' === $slug ) ? $counts['total'] : ( $counts[ $slug ] ?? 0 );
			$url   = add_query_arg( [ 'page' => 'wim-leads', 'status' => $slug ], admin_url( 'admin.php' ) );
			$class = ( $current_status === $slug ) ? 'current' : '';

			$tab_links[] = sprintf(
				'<li><a href="%s" class="%s">%s <span class="count">(%d)</span></a></li>',
				esc_url( $url ),
				esc_attr( $class ),
				esc_html( $label ),
				absint( $count )
			);
		}

		echo implode( ' | ', $tab_links ); // phpcs:ignore WordPress.Security.EscapeOutput -- items are already escaped above.
		?>
	</ul>

	<!-- SEARCH BOX -->
	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
		<input type="hidden" name="page" value="wim-leads">
		<?php if ( 'all' !== $current_status ) : ?>
		<input type="hidden" name="status" value="<?php echo esc_attr( $current_status ); ?>">
		<?php endif; ?>
		<p class="search-box">
			<label class="screen-reader-text" for="wim-search-input">
				<?php esc_html_e( 'Search Leads', 'whatsapp-inquiry-manager' ); ?>
			</label>
			<input type="search" id="wim-search-input" name="s"
				value="<?php echo esc_attr( $search_term ); ?>"
				placeholder="<?php esc_attr_e( 'Search by name, email…', 'whatsapp-inquiry-manager' ); ?>">
			<input type="submit" class="button" value="<?php esc_attr_e( 'Search', 'whatsapp-inquiry-manager' ); ?>">
		</p>
	</form>

	<!-- LEADS TABLE -->
	<table class="wp-list-table widefat fixed striped wim-leads-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'ID', 'whatsapp-inquiry-manager' ); ?></th>
				<th><?php esc_html_e( 'Name', 'whatsapp-inquiry-manager' ); ?></th>
				<th><?php esc_html_e( 'Phone', 'whatsapp-inquiry-manager' ); ?></th>
				<th><?php esc_html_e( 'Email', 'whatsapp-inquiry-manager' ); ?></th>
				<th><?php esc_html_e( 'Message', 'whatsapp-inquiry-manager' ); ?></th>
				<th><?php esc_html_e( 'Source', 'whatsapp-inquiry-manager' ); ?></th>
				<th><?php esc_html_e( 'Status', 'whatsapp-inquiry-manager' ); ?></th>
				<th><?php esc_html_e( 'Date', 'whatsapp-inquiry-manager' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'whatsapp-inquiry-manager' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $leads ) ) : ?>
			<tr>
				<td colspan="9" class="wim-no-leads">
					<?php esc_html_e( 'No leads found.', 'whatsapp-inquiry-manager' ); ?>
				</td>
			</tr>
		<?php else : ?>
			<?php foreach ( $leads as $lead ) :
				$lead_data = [
					'name'    => get_the_title( $lead ),
					'phone'   => get_post_meta( $lead->ID, '_wim_phone', true ),
					'email'   => get_post_meta( $lead->ID, '_wim_email', true ),
					'message' => get_post_meta( $lead->ID, '_wim_message', true ),
				];
				$source    = get_post_meta( $lead->ID, '_wim_source', true );
				$submitted = get_post_meta( $lead->ID, '_wim_submitted', true );
				$wa_url    = WIM_WhatsApp::build_url( $lead_data );
				$del_url   = wp_nonce_url(
					add_query_arg( [
						'page'   => 'wim-leads',
						'action' => 'delete',
						'id'     => $lead->ID,
					], admin_url( 'admin.php' ) ),
					'wim_delete_lead_' . $lead->ID
				);
			?>
			<tr data-lead-id="<?php echo absint( $lead->ID ); ?>">
				<td><?php echo absint( $lead->ID ); ?></td>
				<td><strong><?php echo esc_html( $lead_data['name'] ); ?></strong></td>
				<td><?php echo esc_html( $lead_data['phone'] ); ?></td>
				<td><?php echo esc_html( $lead_data['email'] ); ?></td>
				<td class="wim-message-cell" title="<?php echo esc_attr( $lead_data['message'] ); ?>">
					<?php echo esc_html( wp_trim_words( $lead_data['message'], 10, '…' ) ); ?>
				</td>
				<td>
					<?php if ( ! empty( $source ) ) : ?>
					<a href="<?php echo esc_url( $source ); ?>" target="_blank" rel="noopener">
						<?php echo esc_html( wp_parse_url( $source, PHP_URL_PATH ) ?: $source ); ?>
					</a>
					<?php else : ?>
					—
					<?php endif; ?>
				</td>
				<td>
					<!-- Inline status dropdown -->
					<select class="wim-status-select" data-lead-id="<?php echo absint( $lead->ID ); ?>">
						<?php foreach ( WIM_Post_Type::STATUSES as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>"
							<?php selected( $lead->post_status, $slug ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
						<?php endforeach; ?>
					</select>
					<span class="wim-status-saving" style="display:none;">
						<?php esc_html_e( 'Saving…', 'whatsapp-inquiry-manager' ); ?>
					</span>
				</td>
				<td>
					<?php echo esc_html( $submitted ? wp_date( 'd M Y', strtotime( $submitted ) ) : '—' ); ?>
				</td>
				<td class="wim-actions">
					<?php if ( ! empty( $wa_url ) ) : ?>
					<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener"
						class="button button-small wim-btn-wa" title="<?php esc_attr_e( 'Open WhatsApp', 'whatsapp-inquiry-manager' ); ?>">
						<span class="dashicons dashicons-whatsapp"></span>
					</a>
					<?php endif; ?>
					<a href="<?php echo esc_url( $del_url ); ?>"
						class="button button-small wim-btn-delete"
						data-confirm="<?php esc_attr_e( 'Delete this lead?', 'whatsapp-inquiry-manager' ); ?>">
						<span class="dashicons dashicons-trash"></span>
					</a>
				</td>
			</tr>
			<?php endforeach; ?>
		<?php endif; ?>
		</tbody>
	</table>

	<!-- PAGINATION -->
	<?php if ( $num_pages > 1 ) : ?>
	<div class="tablenav bottom">
		<div class="tablenav-pages">
			<?php
			echo paginate_links( [ // phpcs:ignore WordPress.Security.EscapeOutput
				'base'      => add_query_arg( 'paged', '%#%' ),
				'format'    => '',
				'prev_text' => '&laquo;',
				'next_text' => '&raquo;',
				'total'     => $num_pages,
				'current'   => $paged,
			] );
			?>
		</div>
	</div>
	<?php endif; ?>

</div><!-- .wrap -->
