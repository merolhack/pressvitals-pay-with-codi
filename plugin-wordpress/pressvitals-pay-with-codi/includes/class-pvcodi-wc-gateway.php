<?php
/**
 * Pasarela WooCommerce "Pagar con CoDi® (Pey)".
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PVCODI_WC_Gateway extends WC_Payment_Gateway {

	/**
	 * Configura la pasarela y sus hooks.
	 */
	public function __construct() {
		$this->id                 = 'pvcodi';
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
		add_action( 'pressvitals_codi_payment_status_changed', array( __CLASS__, 'on_status_change' ), 10, 2 );
	}

	/**
	 * Define los campos de configuración de WooCommerce.
	 */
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

	/**
	 * Inicia el cobro CoDi para una orden de WooCommerce.
	 *
	 * @param int $order_id ID de la orden.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		$res   = PVCODI_AWS_Client::create_charge(
			array(
				'amount'      => number_format( (float) $order->get_total(), 2, '.', '' ),
				/* translators: %s: WooCommerce order number. */
				'concept'     => sprintf( __( 'Pedido %s', 'pressvitals-pay-with-codi' ), $order->get_order_number() ),
				'wp_order_id' => (string) $order->get_id(),
				'phone'       => 'push' === get_option( 'pvcodi_mode', 'qr' ) ? preg_replace( '/\D/', '', (string) $order->get_billing_phone() ) : '',
			)
		);
		if ( is_wp_error( $res ) || 201 !== $res['code'] ) {
			wc_add_notice( __( 'No se pudo iniciar el cobro CoDi®. Intenta de nuevo.', 'pressvitals-pay-with-codi' ), 'error' );
			return array( 'result' => 'failure' );
		}
		$order->update_meta_data( '_pvcodi_charge_id', sanitize_text_field( $res['data']['charge_id'] ) );
		$order->update_meta_data( '_pvcodi_qr_image', is_string( $res['data']['qr_image'] ?? null ) ? $res['data']['qr_image'] : '' );
		$order->update_meta_data( '_pvcodi_mode', sanitize_key( $res['data']['mode'] ?? 'qr' ) );
		$order->update_meta_data( '_pvcodi_expires_at', absint( $res['data']['expires_at'] ?? 0 ) );
		$order->update_meta_data( '_pvcodi_amount', number_format( (float) $order->get_total(), 2, '.', '' ) );
		$order->update_meta_data( '_pvcodi_currency', strtoupper( (string) $order->get_currency() ) );
		$order->update_status( 'pending', __( 'Esperando pago CoDi®.', 'pressvitals-pay-with-codi' ) );
		$order->save();
		return array(
			'result'   => 'success',
			'redirect' => $order->get_checkout_payment_url( true ),
		);
	}

	/**
	 * Renderiza la página de pago (order-pay) con el QR CoDi y el token de estado.
	 *
	 * @param int $order_id ID de la orden.
	 */
	public function receipt_page( $order_id ): void {
		$order      = wc_get_order( $order_id );
		$charge_id  = (string) $order->get_meta( '_pvcodi_charge_id' );
		$expires_at = absint( $order->get_meta( '_pvcodi_expires_at' ) );

		wp_enqueue_style( 'pvcodi-checkout', PVCODI_URL . 'assets/css/pvcodi-checkout.css', array(), PVCODI_VERSION );
		wp_enqueue_script( 'pvcodi-checkout', PVCODI_URL . 'assets/js/pvcodi-checkout.js', array(), PVCODI_VERSION, true );
		wp_localize_script(
			'pvcodi-checkout',
			'pvcodiConfig',
			array(
				'restUrl' => esc_url_raw( rest_url( PVCODI_REST_API::NS ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'push'    => false,
				'i18n'    => array(
					'scan'      => __( 'Escanea el QR con la app de tu banco (CoDi®).', 'pressvitals-pay-with-codi' ),
					'push'      => __( 'Revisa la notificación en tu celular.', 'pressvitals-pay-with-codi' ),
					'paid'      => __( '¡Pago recibido!', 'pressvitals-pay-with-codi' ),
					'expired'   => __( 'El cobro expiró. Intenta de nuevo.', 'pressvitals-pay-with-codi' ),
					'error'     => __( 'No se pudo crear el cobro.', 'pressvitals-pay-with-codi' ),
					'phone'     => '',
					'remaining' => __( 'Tiempo restante: ', 'pressvitals-pay-with-codi' ),
				),
			)
		);
		?>
		<div class="pvcodi-box" data-charge-id="<?php echo esc_attr( $charge_id ); ?>" data-status-token="<?php echo esc_attr( PVCODI_REST_API::status_token( $charge_id, $expires_at ) ); ?>" data-mode="<?php echo esc_attr( $order->get_meta( '_pvcodi_mode' ) ); ?>" data-qr-image="<?php echo esc_attr( $order->get_meta( '_pvcodi_qr_image' ) ); ?>" data-expires-at="<?php echo esc_attr( (string) $expires_at ); ?>" data-redirect="<?php echo esc_url( $this->get_return_url( $order ) ); ?>">
			<div class="pvcodi-panel" aria-live="polite"></div>
		</div>
		<?php
	}

	/**
	 * Busca una orden de WooCommerce por el charge_id de CoDi.
	 *
	 * @param string $charge_id Identificador del cobro.
	 */
	private static function find_order_by_charge( string $charge_id ): ?WC_Order {
		if ( '' === $charge_id ) {
			return null;
		}
		$orders = wc_get_orders(
			array(
				'limit'      => 1,
				'meta_key'   => '_pvcodi_charge_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => sanitize_text_field( $charge_id ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return $orders && $orders[0] instanceof WC_Order ? $orders[0] : null;
	}

	/**
	 * Completa la orden solo cuando el estado es PAID y coinciden monto, moneda y referencia.
	 *
	 * @param array $payload Datos del pago confirmado.
	 */
	public static function on_payment( array $payload ): void {
		if ( 'PAID' !== strtoupper( sanitize_text_field( (string) ( $payload['status'] ?? '' ) ) ) ) {
			return;
		}
		$charge_id = sanitize_text_field( (string) ( $payload['charge_id'] ?? '' ) );
		$order     = self::find_order_by_charge( $charge_id );
		if ( ! $order || 'pvcodi' !== $order->get_payment_method() || $order->is_paid() ) {
			return;
		}

		$wp_order_id = sanitize_text_field( (string) ( $payload['wp_order_id'] ?? '' ) );
		if ( '' !== $wp_order_id && (string) $order->get_id() !== $wp_order_id ) {
			PVCODI_REST_API::log(
				'warning',
				'Order reference mismatch on PAID webhook',
				array(
					'charge_id' => $charge_id,
					'order_id'  => $order->get_id(),
				)
			);
			$order->add_order_note( __( 'CoDi® rechazado: la referencia del webhook no coincide con el pedido.', 'pressvitals-pay-with-codi' ) );
			return;
		}

		$payload_currency = strtoupper( sanitize_text_field( (string) ( $payload['currency'] ?? 'MXN' ) ) );
		if ( strtoupper( (string) $order->get_currency() ) !== $payload_currency ) {
			PVCODI_REST_API::log(
				'warning',
				'Currency mismatch on PAID webhook',
				array(
					'charge_id' => $charge_id,
					'order_id'  => $order->get_id(),
				)
			);
			$order->add_order_note( __( 'CoDi® rechazado: la moneda del webhook no coincide con el pedido.', 'pressvitals-pay-with-codi' ) );
			return;
		}

		if ( ! isset( $payload['amount_mxn'] ) || '' === (string) $payload['amount_mxn'] ) {
			PVCODI_REST_API::log(
				'warning',
				'Missing amount on PAID webhook',
				array(
					'charge_id' => $charge_id,
					'order_id'  => $order->get_id(),
				)
			);
			return;
		}
		$paid_amount  = number_format( (float) $payload['amount_mxn'], 2, '.', '' );
		$order_amount = number_format( (float) $order->get_total(), 2, '.', '' );
		if ( $paid_amount !== $order_amount ) {
			PVCODI_REST_API::log(
				'warning',
				'Amount mismatch on PAID webhook',
				array(
					'charge_id' => $charge_id,
					'order_id'  => $order->get_id(),
				)
			);
			$order->add_order_note( __( 'CoDi® rechazado: el monto del webhook no coincide con el pedido.', 'pressvitals-pay-with-codi' ) );
			return;
		}

		$order->payment_complete( $charge_id );
		/* translators: %s: CoDi charge ID. */
		$order->add_order_note( sprintf( __( 'CoDi® confirmado. Charge: %s', 'pressvitals-pay-with-codi' ), esc_html( $charge_id ) ) );
	}

	/**
	 * Actualiza el estado de la orden ante notificaciones no pagadas sin completar pago ni revertir órdenes pagadas.
	 *
	 * @param array  $payload Datos del webhook.
	 * @param string $status  Estado normalizado (FAILED, EXPIRED, CANCELLED).
	 */
	public static function on_status_change( array $payload, string $status ): void {
		$charge_id = sanitize_text_field( (string) ( $payload['charge_id'] ?? '' ) );
		$order     = self::find_order_by_charge( $charge_id );
		if ( ! $order || 'pvcodi' !== $order->get_payment_method() || $order->is_paid() ) {
			return;
		}
		if ( 'FAILED' === $status ) {
			$order->update_status( 'failed', __( 'El cobro CoDi® falló.', 'pressvitals-pay-with-codi' ) );
		} elseif ( 'EXPIRED' === $status || 'CANCELLED' === $status ) {
			$order->update_status( 'cancelled', __( 'El cobro CoDi® expiró o fue cancelado.', 'pressvitals-pay-with-codi' ) );
		}
	}
}
