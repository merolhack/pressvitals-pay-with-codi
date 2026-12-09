<?php
/**
 * Integración de WooCommerce Checkout Blocks para Pagar con CoDi® (Pey).
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class WC_Gateway_PVC_CoDi_Blocks extends AbstractPaymentMethodType {

	/**
	 * Identificador del método de pago.
	 *
	 * @var string
	 */
	protected $name = 'pvc_codi';

	/**
	 * Inicializa los ajustes de la pasarela.
	 */
	public function initialize(): void {
		$this->settings = get_option( 'woocommerce_pvc_codi_settings', array() );
	}

	/**
	 * Indica si la pasarela está activa.
	 */
	public function is_active(): bool {
		return 'yes' === ( $this->settings['enabled'] ?? 'no' );
	}

	/**
	 * Registra y devuelve los scripts para WooCommerce Blocks.
	 *
	 * @return array<int, string>
	 */
	public function get_payment_method_script_handles(): array {
		wp_register_script(
			'pvc-wc-blocks',
			PVC_URL . 'assets/js/pvc-wc-blocks.js',
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
			PVC_VERSION,
			true
		);
		return array( 'pvc-wc-blocks' );
	}

	/**
	 * Datos expuestos al frontend de Checkout Blocks.
	 *
	 * @return array<string, mixed>
	 */
	public function get_payment_method_data(): array {
		return array(
			'title'       => ! empty( $this->settings['title'] )
				? $this->settings['title']
				: __( 'Pagar con CoDi®', 'pressvitals-pay-with-codi' ),
			'description' => ! empty( $this->settings['description'] )
				? $this->settings['description']
				: __( 'Paga escaneando un QR con tu app bancaria.', 'pressvitals-pay-with-codi' ),
			'supports'    => array( 'products' ),
		);
	}
}
