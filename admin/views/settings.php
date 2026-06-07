<?php
/**
 * Admin Settings View
 * WhatsApp number, country code, message template, email notifications.
 *
 * @package WhatsAppInquiryManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Preview the WhatsApp URL with sample data.
$sample_data = [
	'name'    => __( 'John Doe', 'whatsapp-inquiry-manager' ),
	'phone'   => '+91 98765 43210',
	'email'   => 'john@example.com',
	'message' => __( 'I would like more information about your services.', 'whatsapp-inquiry-manager' ),
];
$preview_url = WIM_WhatsApp::build_url( $sample_data );
?>
<div class="wrap wim-wrap">

	<h1>
		<span class="dashicons dashicons-whatsapp wim-title-icon"></span>
		<?php esc_html_e( 'Settings', 'whatsapp-inquiry-manager' ); ?>
	</h1>

	<form method="post" action="options.php">
		<?php settings_fields( 'wim_settings_group' ); ?>

		<table class="form-table" role="presentation">

			<!-- WhatsApp Number -->
			<tr>
				<th scope="row">
					<label for="wim_whatsapp_number">
						<?php esc_html_e( 'WhatsApp Number', 'whatsapp-inquiry-manager' ); ?>
					</label>
				</th>
				<td>
					<input type="text" id="wim_whatsapp_number" name="wim_whatsapp_number"
						value="<?php echo esc_attr( get_option( 'wim_whatsapp_number', '' ) ); ?>"
						class="regular-text" placeholder="9876543210"
						pattern="[0-9]{7,15}"
						title="<?php esc_attr_e( 'Digits only, no country code', 'whatsapp-inquiry-manager' ); ?>">
					<p class="description">
						<?php esc_html_e( 'Enter digits only. Country code is set separately below.', 'whatsapp-inquiry-manager' ); ?>
					</p>
				</td>
			</tr>

			<!-- Country Code -->
			<tr>
				<th scope="row">
					<label for="wim_country_code">
						<?php esc_html_e( 'Country Code', 'whatsapp-inquiry-manager' ); ?>
					</label>
				</th>
				<td>
					<input type="text" id="wim_country_code" name="wim_country_code"
						value="<?php echo esc_attr( get_option( 'wim_country_code', '91' ) ); ?>"
						class="small-text" placeholder="91" maxlength="4"
						pattern="[0-9]{1,4}">
					<p class="description">
						<?php esc_html_e( 'Digits only. E.g., 91 for India, 1 for USA, 44 for UK.', 'whatsapp-inquiry-manager' ); ?>
					</p>
				</td>
			</tr>

			<!-- Message Template -->
			<tr>
				<th scope="row">
					<label for="wim_message_template">
						<?php esc_html_e( 'Message Template', 'whatsapp-inquiry-manager' ); ?>
					</label>
				</th>
				<td>
					<textarea id="wim_message_template" name="wim_message_template"
						rows="6" class="large-text"><?php
						echo esc_textarea( get_option(
							'wim_message_template',
							"New Lead Received!\nName: {name}\nPhone: {phone}\nEmail: {email}\nMessage: {message}"
						) );
					?></textarea>
					<p class="description">
						<?php
						printf(
							/* translators: placeholders for template tags */
							esc_html__( 'Available placeholders: %s', 'whatsapp-inquiry-manager' ),
							'<code>{name}</code>, <code>{phone}</code>, <code>{email}</code>, <code>{message}</code>'
						);
						?>
					</p>
				</td>
			</tr>

			<!-- WhatsApp URL Preview -->
			<?php if ( ! empty( get_option( 'wim_whatsapp_number' ) ) ) : ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Preview Link', 'whatsapp-inquiry-manager' ); ?></th>
				<td>
					<a href="<?php echo esc_url( $preview_url ); ?>" target="_blank"
						rel="noopener" class="button button-secondary">
						<?php esc_html_e( 'Test WhatsApp Link (sample data)', 'whatsapp-inquiry-manager' ); ?>
					</a>
					<p class="description"><?php esc_html_e( 'Opens WhatsApp with sample lead data.', 'whatsapp-inquiry-manager' ); ?></p>
				</td>
			</tr>
			<?php endif; ?>

			<!-- Enable Email Notification -->
			<tr>
				<th scope="row">
					<?php esc_html_e( 'Email Notification', 'whatsapp-inquiry-manager' ); ?>
				</th>
				<td>
					<label>
						<input type="checkbox" id="wim_enable_email" name="wim_enable_email"
							value="1" <?php checked( '1', get_option( 'wim_enable_email', '1' ) ); ?>>
						<?php esc_html_e( 'Send email to admin when a new lead is submitted', 'whatsapp-inquiry-manager' ); ?>
					</label>
				</td>
			</tr>

			<!-- Admin Email -->
			<tr>
				<th scope="row">
					<label for="wim_admin_email">
						<?php esc_html_e( 'Admin Email', 'whatsapp-inquiry-manager' ); ?>
					</label>
				</th>
				<td>
					<input type="email" id="wim_admin_email" name="wim_admin_email"
						value="<?php echo esc_attr( get_option( 'wim_admin_email', get_option( 'admin_email' ) ) ); ?>"
						class="regular-text">
					<p class="description">
						<?php esc_html_e( 'Notification emails will be sent to this address.', 'whatsapp-inquiry-manager' ); ?>
					</p>
				</td>
			</tr>

		</table>

		<?php submit_button( __( 'Save Settings', 'whatsapp-inquiry-manager' ) ); ?>
	</form>

	<!-- SHORTCODE HELPER -->
	<hr>
	<h2><?php esc_html_e( 'How to Use', 'whatsapp-inquiry-manager' ); ?></h2>
	<ol>
		<li><?php esc_html_e( 'Configure your WhatsApp number and country code above.', 'whatsapp-inquiry-manager' ); ?></li>
		<li>
			<?php esc_html_e( 'Embed the form on any page using:', 'whatsapp-inquiry-manager' ); ?>
			<code>[wim_form]</code>
		</li>
		<li><?php esc_html_e( 'When a visitor submits the form, a lead is created and you receive an email + WhatsApp notification.', 'whatsapp-inquiry-manager' ); ?></li>
		<li><?php esc_html_e( 'Manage and update lead status from the Leads page.', 'whatsapp-inquiry-manager' ); ?></li>
	</ol>

</div><!-- .wrap -->
