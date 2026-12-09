<?php
/**
 * Plugin Name:       PressVitals Pay with CoDi
 * Description:       Cobros CoDi® sin comisiones (API Pey + AWS Serverless) para WordPress y WooCommerce.
 * Version:           1.0.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            PressVitals
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pressvitals-pay-with-codi
 * Domain Path:       /languages
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PVCODI_VERSION', '1.0.1' );
define( 'PVCODI_DIR', plugin_dir_path( __FILE__ ) );
define( 'PVCODI_URL', plugin_dir_url( __FILE__ ) );

require_once PVCODI_DIR . 'includes/class-pvcodi-aws-client.php';
require_once PVCODI_DIR . 'includes/class-pvcodi-rest-api.php';
require_once PVCODI_DIR . 'includes/class-pvcodi-shortcode.php';
require_once PVCODI_DIR . 'includes/class-pvcodi-admin-settings.php';

add_action(
	'plugins_loaded',
	static function () {
		PVCODI_Admin_Settings::maybe_migrate_options();
		PVCODI_Admin_Settings::init();
		PVCODI_REST_API::init();
		PVCODI_Shortcode::init();
		if ( class_exists( 'WooCommerce' ) && class_exists( 'WC_Payment_Gateway' ) ) {
			require_once PVCODI_DIR . 'includes/class-pvcodi-wc-gateway.php';
			add_filter(
				'woocommerce_payment_gateways',
				static function ( $gateways ) {
					$gateways[] = 'PVCODI_WC_Gateway';
					return $gateways;
				}
			);
		}
	}
);

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action(
	'woocommerce_blocks_loaded',
	static function () {
		if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
			return;
		}
		require_once PVCODI_DIR . 'includes/class-pvcodi-wc-gateway-blocks.php';
		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			static function ( $registry ) {
				$registry->register( new PVCODI_WC_Gateway_Blocks() );
			}
		);
	}
);
