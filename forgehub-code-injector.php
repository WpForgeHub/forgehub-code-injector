<?php
/**
 * Plugin Name:       ForgeHub Header & Footer Scripts
 * Plugin URI:        https://wpforgehub.com/product/code-injector/
 * Description:       Inject header, body-open, and footer scripts cleanly with per-page overrides, safe mode, and conditional page, WooCommerce, device, and role rules.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WPForgeHub
 * Author URI:        https://wpforgehub.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       forgehub-code-injector
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPFH_CI_VERSION', '1.0.0' );
define( 'WPFH_CI_FILE', __FILE__ );
define( 'WPFH_CI_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPFH_CI_URL', plugin_dir_url( __FILE__ ) );

// <wpfh-pro-only>
/**
 * Freemius SDK helper wrapper (included only in the Pro build).
 *
 * @return object
 */
if ( ! function_exists( 'wpfh_ci_fs' ) ) {
	function wpfh_ci_fs() {
		global $wpfh_ci_fs;

		if ( ! isset( $wpfh_ci_fs ) ) {
			$fs_config = apply_filters(
				'wpfh_ci_fs_config',
				array(
					'id'         => get_option( 'wpfh_ci_fs_id', '' ),
					'public_key' => get_option( 'wpfh_ci_fs_public_key', '' ),
				)
			);
			$force_pro = defined( 'WPFH_CI_FORCE_PRO' ) && WPFH_CI_FORCE_PRO;
			$fs_path   = WPFH_CI_PATH . 'freemius/start.php';

			if ( ! $force_pro && ! empty( $fs_config['id'] ) && ! empty( $fs_config['public_key'] ) && file_exists( $fs_path ) ) {
				require_once $fs_path;
				$wpfh_ci_fs = fs_dynamic_init(
					array(
						'id'             => (string) $fs_config['id'],
						'slug'           => 'forgehub-code-injector',
						'type'           => 'plugin',
						'public_key'     => (string) $fs_config['public_key'],
						'is_premium'     => false,
						'has_addons'     => false,
						'has_paid_plans' => true,
						'menu'           => array(
							'slug'       => 'forgehub-code-injector',
							'first-path' => 'options-general.php?page=forgehub-code-injector',
							'parent'     => array(
								'slug' => 'options-general.php',
							),
						),
					)
				);
				$wpfh_ci_fs->add_action( 'after_uninstall', 'wpfh_ci_uninstall_cleanup' );
			} else {
				$wpfh_ci_fs = new class( $force_pro ) {
					private $force_pro;

					public function __construct( $force_pro = false ) {
						$this->force_pro = (bool) $force_pro;
					}

					public function can_use_premium_code() {
						if ( $this->force_pro ) {
							return true;
						}
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_can_use_premium_code__forgehub-code-injector', false );
					}

					public function is__premium_only() {
						return $this->can_use_premium_code();
					}

					public function is_plan( $plan ) {
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_is_plan__forgehub-code-injector', false, $plan );
					}

					public function get_upgrade_url() {
						return 'https://wpforgehub.com/product/code-injector/#pricing';
					}
				};
			}
		}

		return $wpfh_ci_fs;
	}

	wpfh_ci_fs();
}

/**
 * Cleanup plugin data on uninstall (Pro build via after_uninstall hook).
 *
 * @return void
 */
function wpfh_ci_uninstall_cleanup() {
	delete_option( 'wpfh_ci_settings' );
	delete_option( 'wpfh_ci_pro_snippets' );
	delete_metadata( 'post', 0, '_wpfh_ci_head', '', true );
	delete_metadata( 'post', 0, '_wpfh_ci_footer', '', true );
	delete_metadata( 'post', 0, '_wpfh_ci_disable_global', '', true );
}
// </wpfh-pro-only>

/**
 * Return the canonical upgrade URL.
 *
 * @return string
 */
function wpfh_ci_get_upgrade_url() {
	$url = 'https://wpforgehub.com/product/code-injector/#pricing';
	// <wpfh-pro-only>
	if ( function_exists( 'wpfh_ci_fs' ) ) {
		$url = wpfh_ci_fs()->get_upgrade_url();
	}
	// </wpfh-pro-only>
	return $url;
}

/**
 * Check whether Pro features are available and licensed.
 *
 * @return bool
 */
function wpfh_ci_is_pro() {
	$is_pro = false;
	// <wpfh-pro-only>
	$is_pro = file_exists( WPFH_CI_PATH . 'includes/pro/class-wpfh-ci-pro.php' )
		&& function_exists( 'wpfh_ci_fs' )
		&& wpfh_ci_fs()->can_use_premium_code();
	// </wpfh-pro-only>
	return $is_pro;
}

/**
 * Main Plugin Bootstrap Class.
 */
final class WPFH_CI_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_CI_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_CI_Plugin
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
		add_action( 'plugins_loaded', array( $this, 'init' ), 10 );
		add_filter( 'plugin_action_links_' . plugin_basename( WPFH_CI_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Initialize plugin modules.
	 *
	 * @return void
	 */
	public function init() {
		require_once WPFH_CI_PATH . 'includes/class-wpfh-ci-settings.php';
		require_once WPFH_CI_PATH . 'includes/class-wpfh-ci-engine.php';
		require_once WPFH_CI_PATH . 'includes/class-wpfh-ci-metabox.php';
		require_once WPFH_CI_PATH . 'includes/class-wpfh-ci-admin.php';

		WPFH_CI_Engine::get_instance();
		WPFH_CI_Metabox::get_instance();
		WPFH_CI_Admin::get_instance();

		// <wpfh-pro-only>
		if ( wpfh_ci_is_pro() ) {
			$pro_file = WPFH_CI_PATH . 'includes/pro/class-wpfh-ci-pro.php';
			if ( file_exists( $pro_file ) ) {
				require_once $pro_file;
				WPFH_CI_Pro::get_instance();
			}
		}
		// </wpfh-pro-only>
	}

	/**
	 * Add Settings and Upgrade links to the Plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$settings_url = admin_url( 'options-general.php?page=forgehub-code-injector' );
		$custom_links = array(
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'forgehub-code-injector' ) . '</a>',
		);

		if ( ! wpfh_ci_is_pro() ) {
			$custom_links[] = '<a href="' . esc_url( wpfh_ci_get_upgrade_url() ) . '" target="_blank" rel="noopener noreferrer" style="color:#6d28d9;font-weight:600;">' . esc_html__( 'Upgrade to Pro', 'forgehub-code-injector' ) . '</a>';
		}

		return array_merge( $custom_links, $links );
	}
}

WPFH_CI_Plugin::get_instance();
