<?php
/**
 * Shortcode [pressvitals_codi_pay].
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PVCODI_Shortcode {

	/**
	 * Registra el shortcode del plugin.
	 */
	public static function init(): void {
		add_shortcode( 'pressvitals_codi_pay', array( __CLASS__, 'render' ) );
	}

	/**
	 * Renderiza el widget de pago CoDi standalone.
	 *
	 * @param array|string $atts Atributos del shortcode.
	 */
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

		$amount   = number_format( (float) $atts['amount'], 2, '.', '' );
		$currency = 'MXN';
		$concept  = sanitize_text_field( $atts['concept'] );
		$ref      = sanitize_text_field( $atts['reference'] );
		$expires  = time() + PVCODI_REST_API::CREATE_TOKEN_TTL;
		$token    = PVCODI_REST_API::create_token( $amount, $currency, $concept, $ref, $expires, 0 );

		wp_enqueue_style( 'pvcodi-checkout', PVCODI_URL . 'assets/css/pvcodi-checkout.css', array(), PVCODI_VERSION );
		wp_enqueue_script( 'pvcodi-checkout', PVCODI_URL . 'assets/js/pvcodi-checkout.js', array(), PVCODI_VERSION, true );
		wp_localize_script(
			'pvcodi-checkout',
			'pvcodiConfig',
			array(
				'restUrl' => esc_url_raw( rest_url( PVCODI_REST_API::NS ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'push'    => 'push' === get_option( 'pvcodi_mode', 'qr' ),
				'i18n'    => array(
					'scan'      => __( 'Escanea el QR con la app de tu banco (CoDi®).', 'pressvitals-pay-with-codi' ),
					'push'      => __( 'Revisa la notificación en tu celular.', 'pressvitals-pay-with-codi' ),
					'paid'      => __( '¡Pago recibido!', 'pressvitals-pay-with-codi' ),
					'expired'   => __( 'El cobro expiró. Intenta de nuevo.', 'pressvitals-pay-with-codi' ),
					'error'     => __( 'No se pudo crear el cobro.', 'pressvitals-pay-with-codi' ),
					'phone'     => __( 'Celular (10 dígitos)', 'pressvitals-pay-with-codi' ),
					'remaining' => __( 'Tiempo restante: ', 'pressvitals-pay-with-codi' ),
				),
			)
		);

		ob_start();
		?>
		<div class="pvcodi-box" data-amount="<?php echo esc_attr( $amount ); ?>" data-currency="<?php echo esc_attr( $currency ); ?>" data-concept="<?php echo esc_attr( $concept ); ?>" data-reference="<?php echo esc_attr( $ref ); ?>" data-expires="<?php echo esc_attr( (string) $expires ); ?>" data-token="<?php echo esc_attr( $token ); ?>">
			<p class="pvcodi-price"><?php echo esc_html( $concept . ' — $' . $amount . ' MXN' ); ?></p>
			<button type="button" class="pvcodi-btn"><?php echo esc_html( $atts['label'] ); ?></button>
			<div class="pvcodi-panel" aria-live="polite"></div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
