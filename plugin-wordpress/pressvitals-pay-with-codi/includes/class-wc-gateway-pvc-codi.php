<?php
/**
 * Pasarela WooCommerce "Pagar con CoDi® (Pey)".
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WC_Gateway_PVC_CoDi extends WC_Payment_Gateway {

	public function __construct() {
		$this->id                 = 'pvc_codi';
		$this->method_title       = __( 'Pagar con CoDi® (Pey)', 'pressvitals-pay-with-codi' );
		$this->method_description = __( 'Cobros CoDi® sin comisiones vía AWS + Pey.', 'pressvitals-pay-with-codi' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );
		$this->init_form_fields();
		$this->init_settings();
		$this->title       = $this->get_option( 'title', __( 'Pagar con CoDi®', 'pressvitals-pay-with-codi' ) );
		$this->description = $this->get_option( 'description', __( 'Paga escaneando un QR con tu app bancaria.', 'pressvitals-pay-with-codi' ) );
		$this->enabled     = $this->get_option( 'enabled', 'no' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );
		add_action( 'pressvitals_codi_payment_completed', array( __CLASS__, 'on_payment' ) );
	}

	public function init_form_fields(): void {
		$this->form_fields = array(
			'enabled'     => array(
				'title'   => __( 'Activar', 'pressvitals-pay-with-codi' ),
				'type'    => 'checkbox',
				'label'   => __( 'CoDi®', 'pressvitals-pay-with-codi' ),
				'default' => 'no',
			),
			'title'       => array(
				'title'   => __( 'Título', 'pressvitals-pay-with-codi' ),
				'type'    => 'text',
				'default' => __( 'Pagar con CoDi®', 'pressvitals-pay-with-codi' ),
			),
			'description' => array(
				'title'   => __( 'Descripción', 'pressvitals-pay-with-codi' ),
				'type'    => 'textarea',
				'default' => '',
			),
		);
	}

	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		$res   = PVC_AWS_Client::create_charge(
			array(
				'amount'      => number_format( (float) $order->get_total(), 2, '.', '' ),
				/* translators: %s: WooCommerce order number. */
				'concept'     => sprintf( __( 'Pedido %s', 'pressvitals-pay-with-codi' ), $order->get_order_number() ),
				'wp_order_id' => (string) $order->get_id(),
				'phone'       => 'push' === get_option( 'pvc_mode', 'qr' ) ? preg_replace( '/\D/', '', (string) $order->get_billing_phone() ) : '',
			)
		);
		if ( is_wp_error( $res ) || 201 !== $res['code'] ) {
			wc_add_notice( __( 'No se pudo iniciar el cobro CoDi®. Intenta de nuevo.', 'pressvitals-pay-with-codi' ), 'error' );
			return array( 'result' => 'failure' );
		}
		$order->update_meta_data( '_pvc_charge_id', sanitize_text_field( $res['data']['charge_id'] ) );
		$order->update_meta_data( '_pvc_qr_image', is_string( $res['data']['qr_image'] ?? null ) ? $res['data']['qr_image'] : '' );
		$order->update_meta_data( '_pvc_mode', sanitize_key( $res['data']['mode'] ?? 'qr' ) );
		$order->update_meta_data( '_pvc_expires_at', absint( $res['data']['expires_at'] ?? 0 ) );
		$order->update_status( 'pending', __( 'Esperando pago CoDi®.', 'pressvitals-pay-with-codi' ) );
		$order->save();
		return array(
			'result'   => 'success',
			'redirect' => $order->get_checkout_payment_url( true ),
		);
	}

	public function receipt_page( $order_id ): void {
		$order = wc_get_order( $order_id );
		wp_enqueue_style( 'pvc-checkout', PVC_URL . 'assets/css/pvc-checkout.css', array(), PVC_VERSION );
		wp_enqueue_script( 'pvc-checkout', PVC_URL . 'assets/js/pvc-checkout.js', array(), PVC_VERSION, true );
		wp_localize_script(
			'pvc-checkout',
			'PVC',
			array(
				'restUrl' => esc_url_raw( rest_url( PVC_REST_API::NS ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'push'    => false,
				'i18n'    => array(
					'scan'    => __( 'Escanea el QR con la app de tu banco (CoDi®).', 'pressvitals-pay-with-codi' ),
					'push'    => __( 'Revisa la notificación en tu celular.', 'pressvitals-pay-with-codi' ),
					'paid'    => __( '¡Pago recibido!', 'pressvitals-pay-with-codi' ),
					'expired'   => __( 'El cobro expiró. Intenta de nuevo.', 'pressvitals-pay-with-codi' ),
					'error'     => __( 'No se pudo crear el cobro.', 'pressvitals-pay-with-codi' ),
					'phone'     => '',
					'remaining' => __( 'Tiempo restante: ', 'pressvitals-pay-with-codi' ),
				),
			)
		);
		?>
		<div class="pvc-box" data-charge-id="<?php echo esc_attr( $order->get_meta( '_pvc_charge_id' ) ); ?>" data-mode="<?php echo esc_attr( $order->get_meta( '_pvc_mode' ) ); ?>" data-qr-image="<?php echo esc_attr( $order->get_meta( '_pvc_qr_image' ) ); ?>" data-expires-at="<?php echo esc_attr( $order->get_meta( '_pvc_expires_at' ) ); ?>" data-redirect="<?php echo esc_url( $this->get_return_url( $order ) ); ?>">
			<div class="pvc-panel" aria-live="polite"></div>
		</div>
		<?php
	}

	public static function on_payment( array $payload ): void {
		$orders = wc_get_orders(
			array(
				'limit'      => 1,
				'meta_key'   => '_pvc_charge_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => sanitize_text_field( $payload['charge_id'] ?? '' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		$order  = $orders ? $orders[0] : null;
		if ( ! $order || 'pvc_codi' !== $order->get_payment_method() || $order->is_paid() ) {
			return;
		}
		$order->payment_complete( sanitize_text_field( $payload['charge_id'] ) );
		/* translators: %s: CoDi charge ID. */
		$order->add_order_note( sprintf( __( 'CoDi® confirmado. Charge: %s', 'pressvitals-pay-with-codi' ), esc_html( $payload['charge_id'] ) ) );
	}
}
