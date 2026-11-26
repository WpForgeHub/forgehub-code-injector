<?php
/**
 * Per-post / per-page script metabox for ForgeHub Header & Footer Scripts.
 *
 * @package ForgeHub_Code_Injector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_CI_Metabox
 */
class WPFH_CI_Metabox {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_CI_Metabox|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_CI_Metabox
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register_metabox' ) );
		add_action( 'save_post', array( $this, 'save_metabox' ), 10, 2 );
	}

	/**
	 * Register metabox on public post types if enabled and user can edit raw scripts.
	 *
	 * @return void
	 */
	public function register_metabox() {
		$settings = WPFH_CI_Settings::get();
		if ( empty( $settings['enable_metabox'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'unfiltered_html' ) ) {
			return;
		}

		$post_types = apply_filters( 'wpfh_ci_metabox_post_types', array( 'post', 'page' ) );
		foreach ( (array) $post_types as $post_type ) {
			add_meta_box(
				'wpfh_ci_page_scripts',
				__( 'ForgeHub Header & Footer Scripts', 'forgehub-code-injector' ),
				array( $this, 'render_metabox' ),
				$post_type,
				'normal',
				'low'
			);
		}
	}

	/**
	 * Render metabox fields.
	 *
	 * @param WP_Post $post Current post object.
	 * @return void
	 */
	public function render_metabox( $post ) {
		wp_nonce_field( 'wpfh_ci_metabox_save', 'wpfh_ci_metabox_nonce' );

		$head_code      = (string) get_post_meta( $post->ID, '_wpfh_ci_head', true );
		$footer_code    = (string) get_post_meta( $post->ID, '_wpfh_ci_footer', true );
		$disable_global = (bool) get_post_meta( $post->ID, '_wpfh_ci_disable_global', true );
		?>
		<p>
			<label for="wpfh_ci_disable_global">
				<input type="checkbox" id="wpfh_ci_disable_global" name="wpfh_ci_disable_global" value="1" <?php checked( $disable_global ); ?> />
				<?php esc_html_e( 'Disable site-wide global scripts on this page', 'forgehub-code-injector' ); ?>
			</label>
		</p>
		<p>
			<label for="wpfh_ci_post_head"><strong><?php esc_html_e( 'Page-Specific Header Script (wp_head)', 'forgehub-code-injector' ); ?></strong></label><br />
			<textarea id="wpfh_ci_post_head" name="wpfh_ci_post_head" rows="4" class="large-text code" placeholder="&lt;script&gt;...&lt;/script&gt;"><?php echo esc_textarea( $head_code ); ?></textarea>
		</p>
		<p>
			<label for="wpfh_ci_post_footer"><strong><?php esc_html_e( 'Page-Specific Footer Script (wp_footer)', 'forgehub-code-injector' ); ?></strong></label><br />
			<textarea id="wpfh_ci_post_footer" name="wpfh_ci_post_footer" rows="4" class="large-text code" placeholder="&lt;script&gt;...&lt;/script&gt;"><?php echo esc_textarea( $footer_code ); ?></textarea>
		</p>
		<?php
	}

	/**
	 * Save metabox fields.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public function save_metabox( $post_id, $post ) {
		if ( ! isset( $_POST['wpfh_ci_metabox_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpfh_ci_metabox_nonce'] ) ), 'wpfh_ci_metabox_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! $post ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'unfiltered_html' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$disable_global = ! empty( $_POST['wpfh_ci_disable_global'] );
		if ( $disable_global ) {
			update_post_meta( $post_id, '_wpfh_ci_disable_global', '1' );
		} else {
			delete_post_meta( $post_id, '_wpfh_ci_disable_global' );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized via WPFH_CI_Settings::sanitize_code (capability-gated with unfiltered_html).
		$head_code = isset( $_POST['wpfh_ci_post_head'] ) ? WPFH_CI_Settings::sanitize_code( wp_unslash( $_POST['wpfh_ci_post_head'] ) ) : '';
		if ( '' !== $head_code ) {
			update_post_meta( $post_id, '_wpfh_ci_head', $head_code );
		} else {
			delete_post_meta( $post_id, '_wpfh_ci_head' );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized via WPFH_CI_Settings::sanitize_code (capability-gated with unfiltered_html).
		$footer_code = isset( $_POST['wpfh_ci_post_footer'] ) ? WPFH_CI_Settings::sanitize_code( wp_unslash( $_POST['wpfh_ci_post_footer'] ) ) : '';
		if ( '' !== $footer_code ) {
			update_post_meta( $post_id, '_wpfh_ci_footer', $footer_code );
		} else {
			delete_post_meta( $post_id, '_wpfh_ci_footer' );
		}
	}
}
