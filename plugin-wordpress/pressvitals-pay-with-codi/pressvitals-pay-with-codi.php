<?php
/**
 * Plugin Name:       PressVitals Pay with CoDi
 * Description:       Cobros CoDi® sin comisiones (API Pey + AWS Serverless) para WordPress y WooCommerce.
 * Version:           1.0.0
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

define( 'PVC_VERSION', '1.0.0' );
define( 'PVC_DIR', plugin_dir_path( __FILE__ ) );
define( 'PVC_URL', plugin_dir_url( __FILE__ ) );

require_once PVC_DIR . 'includes/class-pvc-aws-client.php';
require_once PVC_DIR . 'includes/class-pvc-rest-api.php';
require_once PVC_DIR . 'includes/class-pvc-shortcode.php';
require_once PVC_DIR . 'includes/class-pvc-admin-settings.php';

add_action(
	'plugins_loaded',
	static function () {
		PVC_Admin_Settings::init();
		PVC_REST_API::init();
		PVC_Shortcode::init();
		if ( class_exists( 'WooCommerce' ) && class_exists( 'WC_Payment_Gateway' ) ) {
			require_once PVC_DIR . 'includes/class-wc-gateway-pvc-codi.php';
			add_filter(
				'woocommerce_payment_gateways',
				static function ( $gateways ) {
					$gateways[] = 'WC_Gateway_PVC_CoDi';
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
		require_once PVC_DIR . 'includes/class-wc-gateway-pvc-codi-blocks.php';
		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			static function ( $registry ) {
				$registry->register( new WC_Gateway_PVC_CoDi_Blocks() );
			}
		);
	}
);
