<?php
/**
 * Registers and renders the [wim_form] shortcode.
 *
 * @package WhatsAppInquiryManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WIM_Shortcode {

	/**
	 * Register the [wim_form] shortcode with WordPress.
	 *
	 * @return void
	 */
	public function register_shortcode(): void {
		add_shortcode( 'wim_form', [ $this, 'render_form' ] );
	}

	/**
	 * Render the inquiry form HTML.
	 * Output is buffered and returned (never echo'd directly from a shortcode).
	 *
	 * @param array  $atts    Shortcode attributes (unused in v1).
	 * @param string $content Inner content (unused).
	 * @return string         Form HTML.
	 */
	public function render_form( array $atts = [], string $content = '' ): string {
		ob_start();
		include WIM_PLUGIN_DIR . 'public/views/form.php';
		return ob_get_clean();
	}

	/**
	 * Enqueue frontend CSS and JS — only when a page contains the shortcode.
	 * Hooked to wp_enqueue_scripts.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		global $post;

		// Only load assets if the current page uses the shortcode.
		if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'wim_form' ) ) {
			return;
		}

		wp_enqueue_style(
			'wim-public',
			WIM_PLUGIN_URL . 'public/assets/css/wim-public.css',
			[],
			WIM_VERSION
		);

		wp_enqueue_script(
			'wim-public',
			WIM_PLUGIN_URL . 'public/assets/js/wim-public.js',
			[ 'jquery' ],
			WIM_VERSION,
			true // Load in footer.
		);

		// Pass AJAX URL and nonce to JS via wp_localize_script.
		wp_localize_script( 'wim-public', 'wim_params', [
			'ajax_url'   => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'wim_form_nonce' ),
			'source_page'=> get_permalink(),
			'i18n'       => [
				'sending'     => __( 'Sending...', 'whatsapp-inquiry-manager' ),
				'submit'      => __( 'Send Inquiry', 'whatsapp-inquiry-manager' ),
				'wa_btn'      => __( 'Chat on WhatsApp', 'whatsapp-inquiry-manager' ),
				'error_generic' => __( 'Something went wrong. Please try again.', 'whatsapp-inquiry-manager' ),
			],
		] );
	}
}
