<?php
/**
 * Admin UI and settings handler for ForgeHub Header & Footer Scripts.
 *
 * @package ForgeHub_Code_Injector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_CI_Admin
 */
class WPFH_CI_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_CI_Admin|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_CI_Admin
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
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_wpfh_ci_save_settings', array( $this, 'handle_save_settings' ) );
	}

	/**
	 * Register Settings submenu page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_options_page(
			__( 'ForgeHub Header & Footer Scripts', 'forgehub-code-injector' ),
			__( 'Header & Footer Scripts', 'forgehub-code-injector' ),
			'manage_options',
			'forgehub-code-injector',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue admin CSS and JS with filemtime cache-busting.
	 *
	 * @param string $hook Current admin screen hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( 'settings_page_forgehub-code-injector' !== $hook ) {
			return;
		}

		$css_path = WPFH_CI_PATH . 'assets/admin.css';
		$js_path  = WPFH_CI_PATH . 'assets/admin.js';

		wp_enqueue_style(
			'wpfh-ci-admin',
			WPFH_CI_URL . 'assets/admin.css',
			array(),
			file_exists( $css_path ) ? (string) filemtime( $css_path ) : WPFH_CI_VERSION
		);

		wp_enqueue_script(
			'wpfh-ci-admin',
			WPFH_CI_URL . 'assets/admin.js',
			array(),
			file_exists( $js_path ) ? (string) filemtime( $js_path ) : WPFH_CI_VERSION,
			true
		);
	}

	/**
	 * Handle global settings form save.
	 *
	 * @return void
	 */
	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'forgehub-code-injector' ), 403 );
		}
		check_admin_referer( 'wpfh_ci_save_settings', 'wpfh_ci_nonce' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized field-by-field in WPFH_CI_Settings::sanitize().
		$raw       = isset( $_POST['wpfh_ci'] ) && is_array( $_POST['wpfh_ci'] ) ? wp_unslash( $_POST['wpfh_ci'] ) : array();
		$sanitized = WPFH_CI_Settings::sanitize( $raw );

		update_option( WPFH_CI_Settings::OPTION_KEY, $sanitized );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'forgehub-code-injector',
					'notice' => 'saved',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Render admin notices.
	 *
	 * @return void
	 */
	private function render_notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status notice query parameter.
		$notice = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '';

		if ( 'saved' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Header & Footer script settings saved.', 'forgehub-code-injector' ) . '</p></div>';
		} elseif ( 'snippet_saved' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Conditional snippet saved.', 'forgehub-code-injector' ) . '</p></div>';
		} elseif ( 'snippet_deleted' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Conditional snippet deleted.', 'forgehub-code-injector' ) . '</p></div>';
		} elseif ( 'imported' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Snippets imported successfully.', 'forgehub-code-injector' ) . '</p></div>';
		} elseif ( 'import_error' === $notice ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Import failed: please provide a valid ForgeHub Header & Footer Scripts JSON export.', 'forgehub-code-injector' ) . '</p></div>';
		}

		if ( ! current_user_can( 'unfiltered_html' ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Your account does not have the unfiltered_html capability. Raw <script> tags will be stripped on save.', 'forgehub-code-injector' ) . '</p></div>';
		}
	}

	/**
	 * Render the settings screen.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings   = WPFH_CI_Settings::get();
		$is_pro     = wpfh_ci_is_pro();
		$active_loc = 0;
		if ( ! empty( $settings['head_enabled'] ) && '' !== trim( $settings['head_code'] ) ) {
			++$active_loc;
		}
		if ( ! empty( $settings['body_enabled'] ) && '' !== trim( $settings['body_code'] ) ) {
			++$active_loc;
		}
		if ( ! empty( $settings['footer_enabled'] ) && '' !== trim( $settings['footer_code'] ) ) {
			++$active_loc;
		}
		$pro_snippets = WPFH_CI_Settings::get_pro_snippets();
		$pro_active   = count(
			array_filter(
				$pro_snippets,
				function ( $item ) {
					return ! empty( $item['enabled'] );
				}
			)
		);
		?>
		<div class="wrap wpfh-ci-wrap">
			<div class="wpfh-ci-header">
				<div>
					<h1><?php esc_html_e( 'ForgeHub Header & Footer Scripts', 'forgehub-code-injector' ); ?></h1>
					<p class="wpfh-ci-subtitle"><?php esc_html_e( 'Inject Google Analytics, Tag Manager, Meta Pixel, verification meta tags, and conditional scripts with zero bloat and Safe Mode protection.', 'forgehub-code-injector' ); ?></p>
				</div>
				<div class="wpfh-ci-header-badges">
					<span class="wpfh-ci-pill">v<?php echo esc_html( WPFH_CI_VERSION ); ?></span>
					<?php if ( $is_pro ) : ?>
						<span class="wpfh-ci-pill wpfh-ci-pill--pro"><?php esc_html_e( 'PRO ACTIVE', 'forgehub-code-injector' ); ?></span>
					<?php else : ?>
						<a class="wpfh-ci-btn wpfh-ci-btn--primary" href="<?php echo esc_url( wpfh_ci_get_upgrade_url() ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Upgrade to Pro', 'forgehub-code-injector' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>

			<?php $this->render_notices(); ?>

			<!-- Overview Metrics Card -->
			<div class="wpfh-ci-card">
				<div class="wpfh-ci-card-head">
					<div>
						<h2><?php esc_html_e( 'Script Delivery Status', 'forgehub-code-injector' ); ?></h2>
						<?php if ( ! empty( $settings['safe_mode'] ) ) : ?>
							<span class="wpfh-ci-badge wpfh-ci-badge--warn"><?php esc_html_e( 'Safe Mode Active (Output Paused)', 'forgehub-code-injector' ); ?></span>
						<?php else : ?>
							<span class="wpfh-ci-badge wpfh-ci-badge--ok"><?php esc_html_e( 'Live Output Active', 'forgehub-code-injector' ); ?></span>
						<?php endif; ?>
					</div>
					<span class="wpfh-ci-hint"><?php esc_html_e( 'Emergency bypass: append ?wpfh_ci_safe_mode=1 while logged in as admin', 'forgehub-code-injector' ); ?></span>
				</div>
				<div class="wpfh-ci-metrics">
					<div class="wpfh-ci-metric">
						<span class="wpfh-ci-metric-label"><?php esc_html_e( 'Active Global Zones', 'forgehub-code-injector' ); ?></span>
						<strong>
							<?php
							/* translators: %d: number of active global injection zones out of 3. */
							echo esc_html( sprintf( __( '%d / 3 Zones', 'forgehub-code-injector' ), $active_loc ) );
							?>
						</strong>
					</div>
					<div class="wpfh-ci-metric">
						<span class="wpfh-ci-metric-label"><?php esc_html_e( 'Admin Exclusion', 'forgehub-code-injector' ); ?></span>
						<strong><?php echo ! empty( $settings['exclude_admins'] ) ? esc_html__( 'Excluded (Clean Analytics)', 'forgehub-code-injector' ) : esc_html__( 'Included', 'forgehub-code-injector' ); ?></strong>
					</div>
					<div class="wpfh-ci-metric">
						<span class="wpfh-ci-metric-label"><?php esc_html_e( 'Per-Page Metabox', 'forgehub-code-injector' ); ?></span>
						<strong><?php echo ! empty( $settings['enable_metabox'] ) ? esc_html__( 'Enabled', 'forgehub-code-injector' ) : esc_html__( 'Disabled', 'forgehub-code-injector' ); ?></strong>
					</div>
					<div class="wpfh-ci-metric">
						<span class="wpfh-ci-metric-label"><?php esc_html_e( 'Conditional Snippets (Pro)', 'forgehub-code-injector' ); ?></span>
						<strong>
							<?php
							if ( $is_pro ) {
								/* translators: 1: active snippets count, 2: total snippets count. */
								echo esc_html( sprintf( __( '%1$d Active / %2$d Total', 'forgehub-code-injector' ), $pro_active, count( $pro_snippets ) ) );
							} else {
								esc_html_e( 'Pro Feature', 'forgehub-code-injector' );
							}
							?>
						</strong>
					</div>
				</div>
			</div>

			<!-- Site-Wide Scripts Form -->
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="wpfh_ci_save_settings" />
				<?php wp_nonce_field( 'wpfh_ci_save_settings', 'wpfh_ci_nonce' ); ?>

				<div class="wpfh-ci-card">
					<div class="wpfh-ci-card-head">
						<h2><?php esc_html_e( 'Site-Wide Injection Zones (Free)', 'forgehub-code-injector' ); ?></h2>
						<div class="wpfh-ci-quick-templates">
							<span class="wpfh-ci-hint"><?php esc_html_e( 'Quick Insert:', 'forgehub-code-injector' ); ?></span>
							<button type="button" class="button button-small wpfh-ci-tpl-btn" data-target="wpfh_ci_head_code" data-template="ga4"><?php esc_html_e( '+ GA4 Tag', 'forgehub-code-injector' ); ?></button>
							<button type="button" class="button button-small wpfh-ci-tpl-btn" data-target="wpfh_ci_head_code" data-template="gtm_head"><?php esc_html_e( '+ GTM Head', 'forgehub-code-injector' ); ?></button>
							<button type="button" class="button button-small wpfh-ci-tpl-btn" data-target="wpfh_ci_body_code" data-template="gtm_body"><?php esc_html_e( '+ GTM Body', 'forgehub-code-injector' ); ?></button>
							<button type="button" class="button button-small wpfh-ci-tpl-btn" data-target="wpfh_ci_head_code" data-template="meta_verify"><?php esc_html_e( '+ Site Verify Meta', 'forgehub-code-injector' ); ?></button>
						</div>
					</div>

					<!-- Header Zone -->
					<div class="wpfh-ci-zone">
						<div class="wpfh-ci-zone-bar">
							<label class="wpfh-ci-toggle" for="wpfh_ci_head_enabled">
								<input type="checkbox" id="wpfh_ci_head_enabled" name="wpfh_ci[head_enabled]" value="1" <?php checked( ! empty( $settings['head_enabled'] ) ); ?> />
								<strong><?php esc_html_e( 'Header Scripts', 'forgehub-code-injector' ); ?></strong>
								<code>wp_head</code>
							</label>
							<label class="wpfh-ci-priority" for="wpfh_ci_head_priority">
								<?php esc_html_e( 'Priority:', 'forgehub-code-injector' ); ?>
								<input type="number" id="wpfh_ci_head_priority" name="wpfh_ci[head_priority]" min="1" max="999" value="<?php echo esc_attr( (string) $settings['head_priority'] ); ?>" class="small-text" />
							</label>
						</div>
						<textarea id="wpfh_ci_head_code" name="wpfh_ci[head_code]" rows="5" class="large-text code wpfh-ci-editor" placeholder="&lt;!-- Paste scripts, meta verification tags, or styles for &lt;head&gt; --&gt;"><?php echo esc_textarea( $settings['head_code'] ); ?></textarea>
					</div>

					<!-- Body Open Zone -->
					<div class="wpfh-ci-zone">
						<div class="wpfh-ci-zone-bar">
							<label class="wpfh-ci-toggle" for="wpfh_ci_body_enabled">
								<input type="checkbox" id="wpfh_ci_body_enabled" name="wpfh_ci[body_enabled]" value="1" <?php checked( ! empty( $settings['body_enabled'] ) ); ?> />
								<strong><?php esc_html_e( 'Body Open Scripts', 'forgehub-code-injector' ); ?></strong>
								<code>wp_body_open</code>
							</label>
							<label class="wpfh-ci-priority" for="wpfh_ci_body_priority">
								<?php esc_html_e( 'Priority:', 'forgehub-code-injector' ); ?>
								<input type="number" id="wpfh_ci_body_priority" name="wpfh_ci[body_priority]" min="1" max="999" value="<?php echo esc_attr( (string) $settings['body_priority'] ); ?>" class="small-text" />
							</label>
						</div>
						<textarea id="wpfh_ci_body_code" name="wpfh_ci[body_code]" rows="4" class="large-text code wpfh-ci-editor" placeholder="&lt;!-- Paste scripts right after &lt;body&gt; (e.g., Google Tag Manager noscript) --&gt;"><?php echo esc_textarea( $settings['body_code'] ); ?></textarea>
					</div>

					<!-- Footer Zone -->
					<div class="wpfh-ci-zone">
						<div class="wpfh-ci-zone-bar">
							<label class="wpfh-ci-toggle" for="wpfh_ci_footer_enabled">
								<input type="checkbox" id="wpfh_ci_footer_enabled" name="wpfh_ci[footer_enabled]" value="1" <?php checked( ! empty( $settings['footer_enabled'] ) ); ?> />
								<strong><?php esc_html_e( 'Footer Scripts', 'forgehub-code-injector' ); ?></strong>
								<code>wp_footer</code>
							</label>
							<label class="wpfh-ci-priority" for="wpfh_ci_footer_priority">
								<?php esc_html_e( 'Priority:', 'forgehub-code-injector' ); ?>
								<input type="number" id="wpfh_ci_footer_priority" name="wpfh_ci[footer_priority]" min="1" max="999" value="<?php echo esc_attr( (string) $settings['footer_priority'] ); ?>" class="small-text" />
							</label>
						</div>
						<textarea id="wpfh_ci_footer_code" name="wpfh_ci[footer_code]" rows="5" class="large-text code wpfh-ci-editor" placeholder="&lt;!-- Paste chat widgets or deferred scripts before &lt;/body&gt; --&gt;"><?php echo esc_textarea( $settings['footer_code'] ); ?></textarea>
					</div>
				</div>

				<!-- Delivery & Safety Controls -->
				<div class="wpfh-ci-card">
					<div class="wpfh-ci-card-head">
						<h2><?php esc_html_e( 'Delivery & Safety Controls', 'forgehub-code-injector' ); ?></h2>
					</div>
					<table class="form-table wpfh-ci-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Exclude Administrators', 'forgehub-code-injector' ); ?></th>
							<td>
								<label class="wpfh-ci-toggle" for="wpfh_ci_exclude_admins">
									<input type="checkbox" id="wpfh_ci_exclude_admins" name="wpfh_ci[exclude_admins]" value="1" <?php checked( ! empty( $settings['exclude_admins'] ) ); ?> />
									<?php esc_html_e( 'Do not output scripts for logged-in administrators (keeps GA4 & ad pixels clean)', 'forgehub-code-injector' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Per-Page Script Metabox', 'forgehub-code-injector' ); ?></th>
							<td>
								<label class="wpfh-ci-toggle" for="wpfh_ci_enable_metabox">
									<input type="checkbox" id="wpfh_ci_enable_metabox" name="wpfh_ci[enable_metabox]" value="1" <?php checked( ! empty( $settings['enable_metabox'] ) ); ?> />
									<?php esc_html_e( 'Enable page/post script override metabox in the editor', 'forgehub-code-injector' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'HTML Debug Comments', 'forgehub-code-injector' ); ?></th>
							<td>
								<label class="wpfh-ci-toggle" for="wpfh_ci_debug_comments">
									<input type="checkbox" id="wpfh_ci_debug_comments" name="wpfh_ci[debug_comments]" value="1" <?php checked( ! empty( $settings['debug_comments'] ) ); ?> />
									<?php esc_html_e( 'Wrap injected blocks with HTML comment markers for easy View Source debugging', 'forgehub-code-injector' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Safe Mode (Kill Switch)', 'forgehub-code-injector' ); ?></th>
							<td>
								<label class="wpfh-ci-toggle" for="wpfh_ci_safe_mode">
									<input type="checkbox" id="wpfh_ci_safe_mode" name="wpfh_ci[safe_mode]" value="1" <?php checked( ! empty( $settings['safe_mode'] ) ); ?> />
									<?php esc_html_e( 'Temporarily pause all script output across the entire site without losing saved snippets', 'forgehub-code-injector' ); ?>
								</label>
							</td>
						</tr>
					</table>

					<p class="submit">
						<button type="submit" class="button button-primary button-large" id="wpfh-ci-save-btn">
							<?php esc_html_e( 'Save Script Settings', 'forgehub-code-injector' ); ?>
						</button>
					</p>
				</div>
			</form>

			<?php
			if ( $is_pro ) {
				do_action( 'wpfh_ci_render_pro_panel' );
			} else {
				$this->render_pro_upsell();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Render Pro upgrade card in Free edition.
	 *
	 * @return void
	 */
	private function render_pro_upsell() {
		?>
		<div class="wpfh-ci-card wpfh-ci-card--locked">
			<div class="wpfh-ci-card-head">
				<div>
					<h2><?php esc_html_e( 'Conditional Snippets & Targeting Engine', 'forgehub-code-injector' ); ?></h2>
					<span class="wpfh-ci-pill wpfh-ci-pill--pro"><?php esc_html_e( 'PRO', 'forgehub-code-injector' ); ?></span>
				</div>
				<a class="wpfh-ci-btn wpfh-ci-btn--primary" href="<?php echo esc_url( wpfh_ci_get_upgrade_url() ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Unlock Pro Rules', 'forgehub-code-injector' ); ?>
				</a>
			</div>
			<p class="wpfh-ci-desc"><?php esc_html_e( 'Upgrade to ForgeHub Header & Footer Scripts Pro to manage unlimited named snippets with granular conditional loading rules:', 'forgehub-code-injector' ); ?></p>
			<ul class="wpfh-ci-pro-list">
				<li><strong><?php esc_html_e( 'Page & URL Rules:', 'forgehub-code-injector' ); ?></strong> <?php esc_html_e( 'Target Homepage, Blog Archive, Single Posts/Pages, Specific Post IDs, or URL path patterns.', 'forgehub-code-injector' ); ?></li>
				<li><strong><?php esc_html_e( 'WooCommerce Funnel Rules:', 'forgehub-code-injector' ); ?></strong> <?php esc_html_e( 'Fire conversion pixels exclusively on Shop, Product, Cart, Checkout, Order Received (Thank You), or My Account pages.', 'forgehub-code-injector' ); ?></li>
				<li><strong><?php esc_html_e( 'Device & User Role Targeting:', 'forgehub-code-injector' ); ?></strong> <?php esc_html_e( 'Load scripts only on Desktop or Mobile, and filter by Guests, Logged-In Users, or specific WordPress roles.', 'forgehub-code-injector' ); ?></li>
				<li><strong><?php esc_html_e( 'JSON Import / Export:', 'forgehub-code-injector' ); ?></strong> <?php esc_html_e( 'Migrate all global and conditional snippets between staging and production in one click.', 'forgehub-code-injector' ); ?></li>
			</ul>
		</div>
		<?php
	}
}
