<?php
/**
 * Admin Dashboard View
 * Displays lead statistics cards.
 *
 * @package WhatsAppInquiryManager
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$counts      = WIM_Admin::get_lead_counts();
$wa_number   = get_option( 'wim_whatsapp_number', '' );
$export_url  = wp_nonce_url(
	admin_url( 'admin-post.php?action=wim_export_csv' ),
	'wim_export_csv'
);
?>
<div class="wrap wim-wrap">

	<h1 class="wp-heading-inline">
		<span class="dashicons dashicons-whatsapp wim-title-icon"></span>
		<?php esc_html_e( 'WhatsApp Inquiry Manager', 'whatsapp-inquiry-manager' ); ?>
	</h1>

	<?php if ( empty( $wa_number ) ) : ?>
	<div class="notice notice-warning">
		<p>
			<?php
			printf(
				/* translators: %s = settings page URL */
				esc_html__( 'WhatsApp number not configured. %s to get started.', 'whatsapp-inquiry-manager' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=wim-settings' ) ) . '">'
					. esc_html__( 'Go to Settings', 'whatsapp-inquiry-manager' )
				. '</a>'
			);
			?>
		</p>
	</div>
	<?php endif; ?>

	<!-- STAT CARDS -->
	<div class="wim-stats-grid">

		<div class="wim-stat-card wim-stat-total">
			<div class="wim-stat-number"><?php echo esc_html( $counts['total'] ); ?></div>
			<div class="wim-stat-label"><?php esc_html_e( 'Total Leads', 'whatsapp-inquiry-manager' ); ?></div>
		</div>

		<div class="wim-stat-card wim-stat-new">
			<div class="wim-stat-number"><?php echo esc_html( $counts['wim_new'] ?? 0 ); ?></div>
			<div class="wim-stat-label"><?php esc_html_e( 'New', 'whatsapp-inquiry-manager' ); ?></div>
		</div>

		<div class="wim-stat-card wim-stat-contacted">
			<div class="wim-stat-number"><?php echo esc_html( $counts['wim_contacted'] ?? 0 ); ?></div>
			<div class="wim-stat-label"><?php esc_html_e( 'Contacted', 'whatsapp-inquiry-manager' ); ?></div>
		</div>

		<div class="wim-stat-card wim-stat-followup">
			<div class="wim-stat-number"><?php echo esc_html( $counts['wim_followup'] ?? 0 ); ?></div>
			<div class="wim-stat-label"><?php esc_html_e( 'Follow Up', 'whatsapp-inquiry-manager' ); ?></div>
		</div>

		<div class="wim-stat-card wim-stat-closed">
			<div class="wim-stat-number"><?php echo esc_html( $counts['wim_closed'] ?? 0 ); ?></div>
			<div class="wim-stat-label"><?php esc_html_e( 'Closed', 'whatsapp-inquiry-manager' ); ?></div>
		</div>

	</div><!-- .wim-stats-grid -->

	<!-- QUICK ACTIONS -->
	<div class="wim-quick-actions">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wim-leads' ) ); ?>" class="button button-primary">
			<?php esc_html_e( 'View All Leads', 'whatsapp-inquiry-manager' ); ?>
		</a>
		<a href="<?php echo esc_url( $export_url ); ?>" class="button button-secondary">
			<?php esc_html_e( 'Export CSV', 'whatsapp-inquiry-manager' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wim-settings' ) ); ?>" class="button button-secondary">
			<?php esc_html_e( 'Settings', 'whatsapp-inquiry-manager' ); ?>
		</a>
	</div>

	<!-- SHORTCODE REFERENCE -->
	<div class="wim-info-box">
		<h3><?php esc_html_e( 'Add Inquiry Form to Any Page', 'whatsapp-inquiry-manager' ); ?></h3>
		<p><?php esc_html_e( 'Use the following shortcode to embed the inquiry form:', 'whatsapp-inquiry-manager' ); ?></p>
		<code>[wim_form]</code>
	</div>

</div><!-- .wrap -->
