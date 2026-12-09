<?php
/**
 * Limpieza al desinstalar.
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'pvcodi_api_url' );
delete_option( 'pvcodi_shared_secret' );
delete_option( 'pvcodi_mode' );
delete_option( 'pvc_api_url' );
delete_option( 'pvc_shared_secret' );
delete_option( 'pvc_mode' );
