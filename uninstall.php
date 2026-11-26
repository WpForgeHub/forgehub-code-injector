<?php
/**
 * Uninstall cleanup for ForgeHub Header & Footer Scripts.
 *
 * @package ForgeHub_Code_Injector
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wpfh_ci_settings' );
delete_option( 'wpfh_ci_pro_snippets' );
delete_metadata( 'post', 0, '_wpfh_ci_head', '', true );
delete_metadata( 'post', 0, '_wpfh_ci_footer', '', true );
delete_metadata( 'post', 0, '_wpfh_ci_disable_global', '', true );
