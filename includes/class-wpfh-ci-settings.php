<?php
/**
 * Settings schema and sanitization for ForgeHub Header & Footer Scripts.
 *
 * @package ForgeHub_Code_Injector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_CI_Settings
 */
class WPFH_CI_Settings {

	const OPTION_KEY       = 'wpfh_ci_settings';
	const PRO_SNIPPETS_KEY = 'wpfh_ci_pro_snippets';

	/**
	 * Default Free global settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'head_enabled'      => true,
			'head_priority'     => 10,
			'head_code'         => '',
			'body_enabled'      => true,
			'body_priority'     => 10,
			'body_code'         => '',
			'footer_enabled'    => true,
			'footer_priority'   => 10,
			'footer_code'       => '',
			'exclude_admins'    => false,
			'safe_mode'         => false,
			'debug_comments'    => true,
			'enable_metabox'    => true,
		);
	}

	/**
	 * Retrieve merged global settings.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * Sanitize code snippet string.
	 *
	 * Raw scripts are permitted only for users with unfiltered_html capability.
	 *
	 * @param mixed $raw Raw input.
	 * @return string
	 */
	public static function sanitize_code( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}
		$code = str_replace( "\r\n", "\n", $raw );
		if ( current_user_can( 'unfiltered_html' ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return trim( $code );
		}
		return trim( wp_kses_post( $code ) );
	}

	/**
	 * Sanitize hook priority (1-999).
	 *
	 * @param mixed $value Raw priority.
	 * @return int
	 */
	public static function sanitize_priority( $value ) {
		$p = absint( $value );
		if ( $p < 1 ) {
			return 10;
		}
		if ( $p > 999 ) {
			return 999;
		}
		return $p;
	}

	/**
	 * Sanitize global settings payload.
	 *
	 * @param array $input Raw form input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();

		return array(
			'head_enabled'    => ! empty( $input['head_enabled'] ),
			'head_priority'   => self::sanitize_priority( isset( $input['head_priority'] ) ? $input['head_priority'] : $defaults['head_priority'] ),
			'head_code'       => self::sanitize_code( isset( $input['head_code'] ) ? $input['head_code'] : '' ),
			'body_enabled'    => ! empty( $input['body_enabled'] ),
			'body_priority'   => self::sanitize_priority( isset( $input['body_priority'] ) ? $input['body_priority'] : $defaults['body_priority'] ),
			'body_code'       => self::sanitize_code( isset( $input['body_code'] ) ? $input['body_code'] : '' ),
			'footer_enabled'  => ! empty( $input['footer_enabled'] ),
			'footer_priority' => self::sanitize_priority( isset( $input['footer_priority'] ) ? $input['footer_priority'] : $defaults['footer_priority'] ),
			'footer_code'     => self::sanitize_code( isset( $input['footer_code'] ) ? $input['footer_code'] : '' ),
			'exclude_admins'  => ! empty( $input['exclude_admins'] ),
			'safe_mode'       => ! empty( $input['safe_mode'] ),
			'debug_comments'  => ! empty( $input['debug_comments'] ),
			'enable_metabox'  => ! empty( $input['enable_metabox'] ),
		);
	}

	/**
	 * Return saved Pro conditional snippets.
	 *
	 * @return array
	 */
	public static function get_pro_snippets() {
		$saved = get_option( self::PRO_SNIPPETS_KEY, array() );
		if ( ! is_array( $saved ) ) {
			return array();
		}
		return array_values( $saved );
	}

	/**
	 * Allowed snippet locations.
	 *
	 * @return array
	 */
	public static function allowed_locations() {
		return array( 'wp_head', 'wp_body_open', 'wp_footer' );
	}

	/**
	 * Allowed page context rules.
	 *
	 * @return array
	 */
	public static function allowed_page_rules() {
		return array(
			'all',
			'front_page',
			'blog_home',
			'single_post',
			'single_page',
			'specific_ids',
			'url_contains',
			'wc_shop',
			'wc_product',
			'wc_cart',
			'wc_checkout',
			'wc_thankyou',
			'wc_account',
		);
	}

	/**
	 * Allowed device targeting rules.
	 *
	 * @return array
	 */
	public static function allowed_device_rules() {
		return array( 'all', 'desktop', 'mobile' );
	}

	/**
	 * Allowed user targeting rules.
	 *
	 * @return array
	 */
	public static function allowed_user_rules() {
		return array( 'all', 'logged_out', 'logged_in', 'specific_roles' );
	}

	/**
	 * Sanitize a single Pro conditional snippet.
	 *
	 * @param array $raw Raw snippet array.
	 * @return array
	 */
	public static function sanitize_snippet( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();

		$id = isset( $raw['id'] ) ? sanitize_key( $raw['id'] ) : '';
		if ( '' === $id ) {
			$id = 'snip_' . wp_generate_password( 8, false, false );
		}

		$name = isset( $raw['name'] ) ? sanitize_text_field( $raw['name'] ) : '';
		if ( '' === $name ) {
			$name = __( 'Untitled Snippet', 'forgehub-code-injector' );
		}

		$location = isset( $raw['location'] ) ? sanitize_key( $raw['location'] ) : 'wp_head';
		if ( ! in_array( $location, self::allowed_locations(), true ) ) {
			$location = 'wp_head';
		}

		$page_rule = isset( $raw['page_rule'] ) ? sanitize_key( $raw['page_rule'] ) : 'all';
		if ( ! in_array( $page_rule, self::allowed_page_rules(), true ) ) {
			$page_rule = 'all';
		}

		$page_target = isset( $raw['page_target'] ) ? sanitize_text_field( $raw['page_target'] ) : '';
		if ( 'specific_ids' === $page_rule ) {
			$parts       = array_filter( array_map( 'absint', explode( ',', $page_target ) ) );
			$page_target = implode( ',', array_unique( $parts ) );
		}

		$device_rule = isset( $raw['device_rule'] ) ? sanitize_key( $raw['device_rule'] ) : 'all';
		if ( ! in_array( $device_rule, self::allowed_device_rules(), true ) ) {
			$device_rule = 'all';
		}

		$user_rule = isset( $raw['user_rule'] ) ? sanitize_key( $raw['user_rule'] ) : 'all';
		if ( ! in_array( $user_rule, self::allowed_user_rules(), true ) ) {
			$user_rule = 'all';
		}

		$roles = array();
		if ( isset( $raw['roles'] ) ) {
			$raw_roles = is_array( $raw['roles'] ) ? $raw['roles'] : explode( ',', (string) $raw['roles'] );
			foreach ( $raw_roles as $role ) {
				$clean = sanitize_key( trim( (string) $role ) );
				if ( '' !== $clean ) {
					$roles[] = $clean;
				}
			}
			$roles = array_values( array_unique( $roles ) );
		}

		return array(
			'id'          => $id,
			'name'        => $name,
			'enabled'     => ! empty( $raw['enabled'] ),
			'location'    => $location,
			'priority'    => self::sanitize_priority( isset( $raw['priority'] ) ? $raw['priority'] : 10 ),
			'page_rule'   => $page_rule,
			'page_target' => $page_target,
			'device_rule' => $device_rule,
			'user_rule'   => $user_rule,
			'roles'       => $roles,
			'code'        => self::sanitize_code( isset( $raw['code'] ) ? $raw['code'] : '' ),
		);
	}
}
