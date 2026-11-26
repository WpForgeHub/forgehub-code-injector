<?php
/**
 * Front-end script injection engine for ForgeHub Header & Footer Scripts.
 *
 * @package ForgeHub_Code_Injector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_CI_Engine
 */
class WPFH_CI_Engine {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_CI_Engine|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_CI_Engine
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register front-end hooks.
	 */
	private function __construct() {
		if ( is_admin() ) {
			return;
		}

		$settings = WPFH_CI_Settings::get();

		if ( ! empty( $settings['head_enabled'] ) ) {
			add_action( 'wp_head', array( $this, 'output_head' ), (int) $settings['head_priority'] );
		}
		if ( ! empty( $settings['body_enabled'] ) ) {
			add_action( 'wp_body_open', array( $this, 'output_body' ), (int) $settings['body_priority'] );
		}
		if ( ! empty( $settings['footer_enabled'] ) ) {
			add_action( 'wp_footer', array( $this, 'output_footer' ), (int) $settings['footer_priority'] );
		}
	}

	/**
	 * Determine whether output should be suppressed for the current request.
	 *
	 * @param array $settings Global settings.
	 * @return bool
	 */
	public static function is_suppressed( $settings ) {
		if ( is_admin() || is_feed() || is_robots() || is_trackback() ) {
			return true;
		}
		if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return true;
		}
		if ( ! empty( $settings['safe_mode'] ) ) {
			return true;
		}
		// Emergency URL bypass for administrators: ?wpfh_ci_safe_mode=1.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only emergency safe-mode toggle restricted to administrators.
		if ( isset( $_GET['wpfh_ci_safe_mode'] ) && '1' === $_GET['wpfh_ci_safe_mode'] && current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( ! empty( $settings['exclude_admins'] ) && current_user_can( 'manage_options' ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Check if global scripts are disabled on the current singular post/page.
	 *
	 * @return bool
	 */
	private function is_global_disabled_on_post() {
		if ( ! is_singular() ) {
			return false;
		}
		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			return false;
		}
		return (bool) get_post_meta( $post_id, '_wpfh_ci_disable_global', true );
	}

	/**
	 * Emit raw code block with optional debug HTML comment markers.
	 *
	 * @param string $label    Location label.
	 * @param string $code     Raw administrator-saved snippet.
	 * @param bool   $comments Whether to wrap in HTML comments.
	 * @return void
	 */
	public static function emit( $label, $code, $comments = true ) {
		$code = trim( (string) $code );
		if ( '' === $code ) {
			return;
		}
		if ( $comments ) {
			echo "\n<!-- ForgeHub Header & Footer Scripts: " . esc_html( $label ) . " -->\n";
		} else {
			echo "\n";
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentionally outputs administrator-saved raw HTML/JS/CSS snippet (capability-gated with unfiltered_html).
		echo $code . "\n";
		if ( $comments ) {
			echo "<!-- /ForgeHub Header & Footer Scripts: " . esc_html( $label ) . " -->\n";
		}
	}

	/**
	 * Output Header scripts (wp_head).
	 *
	 * @return void
	 */
	public function output_head() {
		$settings = WPFH_CI_Settings::get();
		if ( self::is_suppressed( $settings ) ) {
			return;
		}
		$comments = ! empty( $settings['debug_comments'] );

		if ( ! $this->is_global_disabled_on_post() && '' !== trim( $settings['head_code'] ) ) {
			self::emit( 'Global Header', $settings['head_code'], $comments );
		}

		if ( is_singular() ) {
			$post_id   = get_queried_object_id();
			$post_code = $post_id ? (string) get_post_meta( $post_id, '_wpfh_ci_head', true ) : '';
			if ( '' !== trim( $post_code ) ) {
				self::emit( 'Page Header', $post_code, $comments );
			}
		}
	}

	/**
	 * Output Body Open scripts (wp_body_open).
	 *
	 * @return void
	 */
	public function output_body() {
		$settings = WPFH_CI_Settings::get();
		if ( self::is_suppressed( $settings ) ) {
			return;
		}
		if ( $this->is_global_disabled_on_post() ) {
			return;
		}
		if ( '' !== trim( $settings['body_code'] ) ) {
			self::emit( 'Global Body Open', $settings['body_code'], ! empty( $settings['debug_comments'] ) );
		}
	}

	/**
	 * Output Footer scripts (wp_footer).
	 *
	 * @return void
	 */
	public function output_footer() {
		$settings = WPFH_CI_Settings::get();
		if ( self::is_suppressed( $settings ) ) {
			return;
		}
		$comments = ! empty( $settings['debug_comments'] );

		if ( ! $this->is_global_disabled_on_post() && '' !== trim( $settings['footer_code'] ) ) {
			self::emit( 'Global Footer', $settings['footer_code'], $comments );
		}

		if ( is_singular() ) {
			$post_id   = get_queried_object_id();
			$post_code = $post_id ? (string) get_post_meta( $post_id, '_wpfh_ci_footer', true ) : '';
			if ( '' !== trim( $post_code ) ) {
				self::emit( 'Page Footer', $post_code, $comments );
			}
		}
	}
}
