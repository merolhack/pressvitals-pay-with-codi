<?php
/**
 * Shortcode [pressvitals_codi_pay].
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PVC_Shortcode {

	public static function init(): void {
		add_shortcode( 'pressvitals_codi_pay', array( __CLASS__, 'render' ) );
	}

	public static function render( $atts ): string {
		$atts = shortcode_atts(
			array(
				'amount'    => '99.00',
				'concept'   => __( 'Pago', 'pressvitals-pay-with-codi' ),
				'reference' => '',
				'label'     => __( 'Pagar con CoDi®', 'pressvitals-pay-with-codi' ),
			),
			$atts,
			'pressvitals_codi_pay'
		);

		$amount  = number_format( (float) $atts['amount'], 2, '.', '' );
		$concept = sanitize_text_field( $atts['concept'] );
		$ref     = sanitize_text_field( $atts['reference'] );

		wp_enqueue_style( 'pvc-checkout', PVC_URL . 'assets/css/pvc-checkout.css', array(), PVC_VERSION );
		wp_enqueue_script( 'pvc-checkout', PVC_URL . 'assets/js/pvc-checkout.js', array(), PVC_VERSION, true );
		wp_localize_script(
			'pvc-checkout',
			'PVC',
			array(
				'restUrl' => esc_url_raw( rest_url( PVC_REST_API::NS ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'push'    => 'push' === get_option( 'pvc_mode', 'qr' ),
				'i18n'    => array(
					'scan'    => __( 'Escanea el QR con la app de tu banco (CoDi®).', 'pressvitals-pay-with-codi' ),
					'push'    => __( 'Revisa la notificación en tu celular.', 'pressvitals-pay-with-codi' ),
					'paid'    => __( '¡Pago recibido!', 'pressvitals-pay-with-codi' ),
					'expired'   => __( 'El cobro expiró. Intenta de nuevo.', 'pressvitals-pay-with-codi' ),
					'error'     => __( 'No se pudo crear el cobro.', 'pressvitals-pay-with-codi' ),
					'phone'     => __( 'Celular (10 dígitos)', 'pressvitals-pay-with-codi' ),
					'remaining' => __( 'Tiempo restante: ', 'pressvitals-pay-with-codi' ),
				),
			)
		);

		ob_start();
		?>
		<div class="pvc-box" data-amount="<?php echo esc_attr( $amount ); ?>" data-concept="<?php echo esc_attr( $concept ); ?>" data-reference="<?php echo esc_attr( $ref ); ?>" data-token="<?php echo esc_attr( PVC_REST_API::token( $amount, $concept, $ref ) ); ?>">
			<p class="pvc-price"><?php echo esc_html( $concept . ' — $' . $amount . ' MXN' ); ?></p>
			<button type="button" class="pvc-btn"><?php echo esc_html( $atts['label'] ); ?></button>
			<div class="pvc-panel" aria-live="polite"></div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
