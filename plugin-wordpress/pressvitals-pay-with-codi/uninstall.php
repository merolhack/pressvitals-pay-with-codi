<?php
/**
 * Limpieza al desinstalar.
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'pvc_api_url' );
delete_option( 'pvc_shared_secret' );
delete_option( 'pvc_mode' );
