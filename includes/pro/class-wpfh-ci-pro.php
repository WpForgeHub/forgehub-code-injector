<?php
/**
 * Pro conditional snippets engine and admin panel for ForgeHub Header & Footer Scripts.
 *
 * @package ForgeHub_Code_Injector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_CI_Pro
 */
class WPFH_CI_Pro {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_CI_Pro|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_CI_Pro
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register Pro hooks.
	 */
	private function __construct() {
		add_action( 'wpfh_ci_render_pro_panel', array( $this, 'render_pro_panel' ) );
		add_action( 'admin_post_wpfh_ci_save_snippet', array( $this, 'handle_save_snippet' ) );
		add_action( 'admin_post_wpfh_ci_delete_snippet', array( $this, 'handle_delete_snippet' ) );
		add_action( 'admin_post_wpfh_ci_export_snippets', array( $this, 'handle_export_snippets' ) );
		add_action( 'admin_post_wpfh_ci_import_snippets', array( $this, 'handle_import_snippets' ) );

		if ( ! is_admin() ) {
			$this->register_frontend_hooks();
		}
	}

	/**
	 * Register front-end hooks for all active conditional snippets.
	 *
	 * @return void
	 */
	private function register_frontend_hooks() {
		$snippets = WPFH_CI_Settings::get_pro_snippets();
		foreach ( $snippets as $snippet ) {
			if ( empty( $snippet['enabled'] ) || '' === trim( (string) $snippet['code'] ) ) {
				continue;
			}
			$location = isset( $snippet['location'] ) ? $snippet['location'] : 'wp_head';
			if ( ! in_array( $location, WPFH_CI_Settings::allowed_locations(), true ) ) {
				continue;
			}
			$priority = isset( $snippet['priority'] ) ? (int) $snippet['priority'] : 10;

			add_action(
				$location,
				function () use ( $snippet ) {
					$this->maybe_output_snippet( $snippet );
				},
				$priority
			);
		}
	}

	/**
	 * Output a conditional snippet if all rules match.
	 *
	 * @param array $snippet Snippet configuration.
	 * @return void
	 */
	public function maybe_output_snippet( $snippet ) {
		$settings = WPFH_CI_Settings::get();
		if ( WPFH_CI_Engine::is_suppressed( $settings ) ) {
			return;
		}
		if ( ! self::matches_conditions( $snippet ) ) {
			return;
		}
		$label = 'Conditional: ' . ( isset( $snippet['name'] ) ? $snippet['name'] : 'Snippet' );
		WPFH_CI_Engine::emit( $label, $snippet['code'], ! empty( $settings['debug_comments'] ) );
	}

	/**
	 * Evaluate all conditional rules for a snippet (Page/WC + Device + User/Role).
	 *
	 * @param array      $snippet Snippet configuration.
	 * @param array|null $context Optional context overrides for deterministic testing.
	 * @return bool
	 */
	public static function matches_conditions( $snippet, $context = null ) {
		if ( ! self::matches_device( $snippet, $context ) ) {
			return false;
		}
		if ( ! self::matches_user( $snippet, $context ) ) {
			return false;
		}
		if ( ! self::matches_page( $snippet, $context ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Evaluate device rule.
	 *
	 * @param array      $snippet Snippet array.
	 * @param array|null $context Optional override context.
	 * @return bool
	 */
	public static function matches_device( $snippet, $context = null ) {
		$rule = isset( $snippet['device_rule'] ) ? $snippet['device_rule'] : 'all';
		if ( 'all' === $rule ) {
			return true;
		}
		$is_mobile = ( is_array( $context ) && array_key_exists( 'is_mobile', $context ) )
			? (bool) $context['is_mobile']
			: wp_is_mobile();

		if ( 'mobile' === $rule ) {
			return $is_mobile;
		}
		if ( 'desktop' === $rule ) {
			return ! $is_mobile;
		}
		return true;
	}

	/**
	 * Evaluate user login state and role rule.
	 *
	 * @param array      $snippet Snippet array.
	 * @param array|null $context Optional override context.
	 * @return bool
	 */
	public static function matches_user( $snippet, $context = null ) {
		$rule = isset( $snippet['user_rule'] ) ? $snippet['user_rule'] : 'all';
		if ( 'all' === $rule ) {
			return true;
		}

		$logged_in = ( is_array( $context ) && array_key_exists( 'is_logged_in', $context ) )
			? (bool) $context['is_logged_in']
			: is_user_logged_in();

		if ( 'logged_out' === $rule ) {
			return ! $logged_in;
		}
		if ( 'logged_in' === $rule ) {
			return $logged_in;
		}
		if ( 'specific_roles' === $rule ) {
			if ( ! $logged_in ) {
				return false;
			}
			$allowed_roles = isset( $snippet['roles'] ) && is_array( $snippet['roles'] ) ? $snippet['roles'] : array();
			if ( empty( $allowed_roles ) ) {
				return false;
			}
			if ( is_array( $context ) && isset( $context['user_roles'] ) && is_array( $context['user_roles'] ) ) {
				$user_roles = $context['user_roles'];
			} else {
				$user       = wp_get_current_user();
				$user_roles = is_array( $user->roles ) ? $user->roles : array();
			}
			return count( array_intersect( $allowed_roles, $user_roles ) ) > 0;
		}

		return true;
	}

	/**
	 * Evaluate page, URL, and WooCommerce context rule.
	 *
	 * @param array      $snippet Snippet array.
	 * @param array|null $context Optional override context.
	 * @return bool
	 */
	public static function matches_page( $snippet, $context = null ) {
		$rule   = isset( $snippet['page_rule'] ) ? $snippet['page_rule'] : 'all';
		$target = isset( $snippet['page_target'] ) ? (string) $snippet['page_target'] : '';

		if ( 'all' === $rule ) {
			return true;
		}

		if ( is_array( $context ) && isset( $context['page_type'] ) ) {
			if ( 'specific_ids' === $rule ) {
				$ids = array_filter( array_map( 'absint', explode( ',', $target ) ) );
				$cur = isset( $context['post_id'] ) ? absint( $context['post_id'] ) : 0;
				return $cur > 0 && in_array( $cur, $ids, true );
			}
			if ( 'url_contains' === $rule ) {
				$uri = isset( $context['request_uri'] ) ? (string) $context['request_uri'] : '';
				return '' !== $target && false !== stripos( $uri, $target );
			}
			return $context['page_type'] === $rule;
		}

		switch ( $rule ) {
			case 'front_page':
				return is_front_page();
			case 'blog_home':
				return is_home();
			case 'single_post':
				return is_singular( 'post' );
			case 'single_page':
				return is_page();
			case 'specific_ids':
				$ids = array_filter( array_map( 'absint', explode( ',', $target ) ) );
				$cur = get_queried_object_id();
				return $cur > 0 && in_array( $cur, $ids, true );
			case 'url_contains':
				$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
				return '' !== $target && false !== stripos( $uri, $target );
			case 'wc_shop':
				return function_exists( 'is_shop' ) && is_shop();
			case 'wc_product':
				return function_exists( 'is_product' ) && is_product();
			case 'wc_cart':
				return function_exists( 'is_cart' ) && is_cart();
			case 'wc_checkout':
				return function_exists( 'is_checkout' ) && is_checkout() && ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'order-received' ) );
			case 'wc_thankyou':
				return function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' );
			case 'wc_account':
				return function_exists( 'is_account_page' ) && is_account_page();
			default:
				return true;
		}
	}

	/**
	 * Handle saving (create or update) a Pro conditional snippet.
	 *
	 * @return void
	 */
	public function handle_save_snippet() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage conditional snippets.', 'forgehub-code-injector' ), 403 );
		}
		check_admin_referer( 'wpfh_ci_save_snippet', 'wpfh_ci_snippet_nonce' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in WPFH_CI_Settings::sanitize_snippet().
		$raw     = isset( $_POST['wpfh_ci_snippet'] ) && is_array( $_POST['wpfh_ci_snippet'] ) ? wp_unslash( $_POST['wpfh_ci_snippet'] ) : array();
		$snippet = WPFH_CI_Settings::sanitize_snippet( $raw );

		$snippets = WPFH_CI_Settings::get_pro_snippets();
		$updated  = false;
		foreach ( $snippets as $index => $existing ) {
			if ( isset( $existing['id'] ) && $existing['id'] === $snippet['id'] ) {
				$snippets[ $index ] = $snippet;
				$updated            = true;
				break;
			}
		}
		if ( ! $updated ) {
			$snippets[] = $snippet;
		}

		update_option( WPFH_CI_Settings::PRO_SNIPPETS_KEY, array_values( $snippets ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'forgehub-code-injector',
					'notice' => 'snippet_saved',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Handle deleting a Pro conditional snippet.
	 *
	 * @return void
	 */
	public function handle_delete_snippet() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to delete snippets.', 'forgehub-code-injector' ), 403 );
		}
		check_admin_referer( 'wpfh_ci_delete_snippet', 'wpfh_ci_delete_nonce' );

		$target_id = isset( $_POST['snippet_id'] ) ? sanitize_key( wp_unslash( $_POST['snippet_id'] ) ) : '';
		$snippets  = WPFH_CI_Settings::get_pro_snippets();
		$filtered  = array_values(
			array_filter(
				$snippets,
				function ( $item ) use ( $target_id ) {
					return ! isset( $item['id'] ) || $item['id'] !== $target_id;
				}
			)
		);

		update_option( WPFH_CI_Settings::PRO_SNIPPETS_KEY, $filtered );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'forgehub-code-injector',
					'notice' => 'snippet_deleted',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Export all global settings and Pro conditional snippets as JSON.
	 *
	 * @return void
	 */
	public function handle_export_snippets() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'forgehub-code-injector' ), 403 );
		}
		check_admin_referer( 'wpfh_ci_export_snippets', 'wpfh_ci_export_nonce' );

		$payload = array(
			'plugin'      => 'forgehub-code-injector',
			'version'     => WPFH_CI_VERSION,
			'exported_at' => gmdate( 'c' ),
			'settings'    => WPFH_CI_Settings::get(),
			'snippets'    => WPFH_CI_Settings::get_pro_snippets(),
		);

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="forgehub-code-injector-export-' . gmdate( 'Ymd' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT );
		exit;
	}

	/**
	 * Import global settings and/or Pro conditional snippets from JSON.
	 *
	 * @return void
	 */
	public function handle_import_snippets() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'forgehub-code-injector' ), 403 );
		}
		check_admin_referer( 'wpfh_ci_import_snippets', 'wpfh_ci_import_nonce' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated via json_decode and per-field sanitizers.
		$json_raw = isset( $_POST['wpfh_ci_import_json'] ) ? wp_unslash( $_POST['wpfh_ci_import_json'] ) : '';
		$decoded  = json_decode( (string) $json_raw, true );

		if ( ! is_array( $decoded ) || ( empty( $decoded['plugin'] ) || 'forgehub-code-injector' !== $decoded['plugin'] ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'   => 'forgehub-code-injector',
						'notice' => 'import_error',
					),
					admin_url( 'options-general.php' )
				)
			);
			exit;
		}

		if ( isset( $decoded['settings'] ) && is_array( $decoded['settings'] ) ) {
			update_option( WPFH_CI_Settings::OPTION_KEY, WPFH_CI_Settings::sanitize( $decoded['settings'] ) );
		}

		if ( isset( $decoded['snippets'] ) && is_array( $decoded['snippets'] ) ) {
			$clean = array();
			foreach ( $decoded['snippets'] as $raw_snip ) {
				if ( is_array( $raw_snip ) ) {
					$clean[] = WPFH_CI_Settings::sanitize_snippet( $raw_snip );
				}
			}
			update_option( WPFH_CI_Settings::PRO_SNIPPETS_KEY, $clean );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'forgehub-code-injector',
					'notice' => 'imported',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Return human-readable labels for page rules.
	 *
	 * @return array
	 */
	public static function page_rule_labels() {
		return array(
			'all'          => __( 'Entire Site (All Pages)', 'forgehub-code-injector' ),
			'front_page'   => __( 'Homepage / Front Page', 'forgehub-code-injector' ),
			'blog_home'    => __( 'Blog Posts Index', 'forgehub-code-injector' ),
			'single_post'  => __( 'Single Blog Posts', 'forgehub-code-injector' ),
			'single_page'  => __( 'Single Pages', 'forgehub-code-injector' ),
			'specific_ids' => __( 'Specific Post / Page IDs', 'forgehub-code-injector' ),
			'url_contains' => __( 'URL Path Contains', 'forgehub-code-injector' ),
			'wc_shop'      => __( 'WooCommerce: Shop Page', 'forgehub-code-injector' ),
			'wc_product'   => __( 'WooCommerce: Product Pages', 'forgehub-code-injector' ),
			'wc_cart'      => __( 'WooCommerce: Cart Page', 'forgehub-code-injector' ),
			'wc_checkout'  => __( 'WooCommerce: Checkout Page', 'forgehub-code-injector' ),
			'wc_thankyou'  => __( 'WooCommerce: Order Received (Thank You)', 'forgehub-code-injector' ),
			'wc_account'   => __( 'WooCommerce: My Account Page', 'forgehub-code-injector' ),
		);
	}

	/**
	 * Render the Pro Conditional Snippets Manager & JSON Import/Export cards.
	 *
	 * @return void
	 */
	public function render_pro_panel() {
		$snippets    = WPFH_CI_Settings::get_pro_snippets();
		$page_labels = self::page_rule_labels();
		?>
		<div class="wpfh-ci-card" id="wpfh-ci-pro-panel">
			<div class="wpfh-ci-card-head">
				<div>
					<h2><?php esc_html_e( 'Conditional Snippets Manager', 'forgehub-code-injector' ); ?></h2>
					<span class="wpfh-ci-pill wpfh-ci-pill--pro"><?php esc_html_e( 'PRO', 'forgehub-code-injector' ); ?></span>
				</div>
				<span class="wpfh-ci-hint"><?php esc_html_e( 'Target specific pages, WooCommerce funnel steps, devices, and user roles', 'forgehub-code-injector' ); ?></span>
			</div>

			<?php if ( ! empty( $snippets ) ) : ?>
				<table class="wpfh-ci-snippets-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Snippet Name', 'forgehub-code-injector' ); ?></th>
							<th><?php esc_html_e( 'Location', 'forgehub-code-injector' ); ?></th>
							<th><?php esc_html_e( 'Page / WC Rule', 'forgehub-code-injector' ); ?></th>
							<th><?php esc_html_e( 'Device & User', 'forgehub-code-injector' ); ?></th>
							<th><?php esc_html_e( 'Status', 'forgehub-code-injector' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'forgehub-code-injector' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $snippets as $snip ) : ?>
							<?php
							$p_label = isset( $page_labels[ $snip['page_rule'] ] ) ? $page_labels[ $snip['page_rule'] ] : $snip['page_rule'];
							if ( '' !== $snip['page_target'] ) {
								$p_label .= ' (' . $snip['page_target'] . ')';
							}
							?>
							<tr>
								<td><strong><?php echo esc_html( $snip['name'] ); ?></strong></td>
								<td><code><?php echo esc_html( $snip['location'] ); ?></code> (<?php echo esc_html( (string) $snip['priority'] ); ?>)</td>
								<td><?php echo esc_html( $p_label ); ?></td>
								<td><?php echo esc_html( ucfirst( $snip['device_rule'] ) . ' / ' . str_replace( '_', ' ', $snip['user_rule'] ) ); ?></td>
								<td>
									<?php if ( ! empty( $snip['enabled'] ) ) : ?>
										<span class="wpfh-ci-badge wpfh-ci-badge--ok"><?php esc_html_e( 'Active', 'forgehub-code-injector' ); ?></span>
									<?php else : ?>
										<span class="wpfh-ci-badge wpfh-ci-badge--warn"><?php esc_html_e( 'Paused', 'forgehub-code-injector' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
										<input type="hidden" name="action" value="wpfh_ci_delete_snippet" />
										<input type="hidden" name="snippet_id" value="<?php echo esc_attr( $snip['id'] ); ?>" />
										<?php wp_nonce_field( 'wpfh_ci_delete_snippet', 'wpfh_ci_delete_nonce' ); ?>
										<button type="submit" class="button button-small button-link-delete"><?php esc_html_e( 'Delete', 'forgehub-code-injector' ); ?></button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p class="wpfh-ci-desc"><?php esc_html_e( 'No conditional snippets created yet. Use the form below to add your first targeted script.', 'forgehub-code-injector' ); ?></p>
			<?php endif; ?>

			<h3 class="wpfh-ci-subhead"><?php esc_html_e( 'Add Conditional Snippet', 'forgehub-code-injector' ); ?></h3>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wpfh-ci-snippet-form">
				<input type="hidden" name="action" value="wpfh_ci_save_snippet" />
				<?php wp_nonce_field( 'wpfh_ci_save_snippet', 'wpfh_ci_snippet_nonce' ); ?>

				<div class="wpfh-ci-grid-2">
					<div>
						<label for="wpfh_ci_snip_name"><strong><?php esc_html_e( 'Snippet Name', 'forgehub-code-injector' ); ?></strong></label>
						<input type="text" id="wpfh_ci_snip_name" name="wpfh_ci_snippet[name]" class="regular-text" placeholder="e.g. WooCommerce Purchase Pixel" required />
					</div>
					<div>
						<label for="wpfh_ci_snip_location"><strong><?php esc_html_e( 'Injection Location', 'forgehub-code-injector' ); ?></strong></label>
						<select id="wpfh_ci_snip_location" name="wpfh_ci_snippet[location]">
							<option value="wp_head"><?php esc_html_e( 'Header (wp_head)', 'forgehub-code-injector' ); ?></option>
							<option value="wp_body_open"><?php esc_html_e( 'Body Open (wp_body_open)', 'forgehub-code-injector' ); ?></option>
							<option value="wp_footer"><?php esc_html_e( 'Footer (wp_footer)', 'forgehub-code-injector' ); ?></option>
						</select>
						<input type="number" name="wpfh_ci_snippet[priority]" min="1" max="999" value="10" class="small-text" aria-label="<?php esc_attr_e( 'Priority', 'forgehub-code-injector' ); ?>" />
					</div>
					<div>
						<label for="wpfh_ci_snip_page_rule"><strong><?php esc_html_e( 'Page / WooCommerce Rule', 'forgehub-code-injector' ); ?></strong></label>
						<select id="wpfh_ci_snip_page_rule" name="wpfh_ci_snippet[page_rule]">
							<?php foreach ( $page_labels as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div id="wpfh-ci-page-target-wrap" style="display:none;">
						<label for="wpfh_ci_snip_page_target"><strong><?php esc_html_e( 'Target IDs or URL Fragment', 'forgehub-code-injector' ); ?></strong></label>
						<input type="text" id="wpfh_ci_snip_page_target" name="wpfh_ci_snippet[page_target]" class="regular-text" placeholder="12,45 or /pricing/" />
					</div>
					<div>
						<label for="wpfh_ci_snip_device"><strong><?php esc_html_e( 'Device Target', 'forgehub-code-injector' ); ?></strong></label>
						<select id="wpfh_ci_snip_device" name="wpfh_ci_snippet[device_rule]">
							<option value="all"><?php esc_html_e( 'All Devices', 'forgehub-code-injector' ); ?></option>
							<option value="desktop"><?php esc_html_e( 'Desktop Only', 'forgehub-code-injector' ); ?></option>
							<option value="mobile"><?php esc_html_e( 'Mobile / Tablet Only', 'forgehub-code-injector' ); ?></option>
						</select>
					</div>
					<div>
						<label for="wpfh_ci_snip_user"><strong><?php esc_html_e( 'User / Role Target', 'forgehub-code-injector' ); ?></strong></label>
						<select id="wpfh_ci_snip_user" name="wpfh_ci_snippet[user_rule]">
							<option value="all"><?php esc_html_e( 'All Visitors', 'forgehub-code-injector' ); ?></option>
							<option value="logged_out"><?php esc_html_e( 'Guests Only (Logged Out)', 'forgehub-code-injector' ); ?></option>
							<option value="logged_in"><?php esc_html_e( 'Logged-In Users Only', 'forgehub-code-injector' ); ?></option>
							<option value="specific_roles"><?php esc_html_e( 'Specific Roles', 'forgehub-code-injector' ); ?></option>
						</select>
					</div>
					<div id="wpfh-ci-roles-wrap" style="display:none;">
						<label for="wpfh_ci_snip_roles"><strong><?php esc_html_e( 'Roles (comma-separated)', 'forgehub-code-injector' ); ?></strong></label>
						<input type="text" id="wpfh_ci_snip_roles" name="wpfh_ci_snippet[roles]" class="regular-text" placeholder="customer, subscriber" />
					</div>
				</div>

				<div class="wpfh-ci-zone" style="margin-top:14px;">
					<label for="wpfh_ci_snip_code"><strong><?php esc_html_e( 'Snippet Code (HTML / JS / CSS)', 'forgehub-code-injector' ); ?></strong></label>
					<textarea id="wpfh_ci_snip_code" name="wpfh_ci_snippet[code]" rows="4" class="large-text code wpfh-ci-editor" placeholder="&lt;script&gt;...&lt;/script&gt;" required></textarea>
				</div>

				<p>
					<label class="wpfh-ci-toggle" for="wpfh_ci_snip_enabled">
						<input type="checkbox" id="wpfh_ci_snip_enabled" name="wpfh_ci_snippet[enabled]" value="1" checked="checked" />
						<?php esc_html_e( 'Enable snippet immediately', 'forgehub-code-injector' ); ?>
					</label>
				</p>

				<p class="submit" style="margin-bottom:0;padding-bottom:0;">
					<button type="submit" class="button button-primary" id="wpfh-ci-add-snippet-btn"><?php esc_html_e( 'Save Conditional Snippet', 'forgehub-code-injector' ); ?></button>
				</p>
			</form>
		</div>

		<!-- JSON Import / Export Card -->
		<div class="wpfh-ci-card">
			<div class="wpfh-ci-card-head">
				<div>
					<h2><?php esc_html_e( 'JSON Import / Export', 'forgehub-code-injector' ); ?></h2>
					<span class="wpfh-ci-pill wpfh-ci-pill--pro"><?php esc_html_e( 'PRO', 'forgehub-code-injector' ); ?></span>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
					<input type="hidden" name="action" value="wpfh_ci_export_snippets" />
					<?php wp_nonce_field( 'wpfh_ci_export_snippets', 'wpfh_ci_export_nonce' ); ?>
					<button type="submit" class="button button-secondary" id="wpfh-ci-export-btn"><?php esc_html_e( 'Download JSON Backup', 'forgehub-code-injector' ); ?></button>
				</form>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="wpfh_ci_import_snippets" />
				<?php wp_nonce_field( 'wpfh_ci_import_snippets', 'wpfh_ci_import_nonce' ); ?>
				<label for="wpfh_ci_import_json"><strong><?php esc_html_e( 'Paste JSON Export to Restore or Migrate:', 'forgehub-code-injector' ); ?></strong></label>
				<textarea id="wpfh_ci_import_json" name="wpfh_ci_import_json" rows="3" class="large-text code" placeholder='{"plugin":"forgehub-code-injector","settings":{},"snippets":[]}'></textarea>
				<p class="submit" style="margin-bottom:0;padding-bottom:0;">
					<button type="submit" class="button button-secondary" id="wpfh-ci-import-btn"><?php esc_html_e( 'Import JSON', 'forgehub-code-injector' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}
}
