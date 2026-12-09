<?php
/**
 * REST API: create, status, webhook.
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PVCODI_REST_API {

	const NS                   = 'pressvitals-codi/v1';
	const CREATE_TOKEN_TTL     = 3600;
	const STATUS_GRACE_SECONDS = 300;

	/**
	 * Inicializa las rutas REST.
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Token HMAC con expiración que liga monto, moneda, concepto, referencia y orden.
	 */
	public static function create_token( string $amount, string $currency, string $concept, string $reference, int $expires, int $order_id = 0 ): string {
		$payload = implode(
			'|',
			array(
				'create',
				$amount,
				strtoupper( $currency ),
				$concept,
				$reference,
				(string) $order_id,
				(string) $expires,
			)
		);
		return hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );
	}

	/**
	 * Token HMAC con expiración para autorizar consultas de estado de un cobro específico.
	 */
	public static function status_token( string $charge_id, int $expires ): string {
		$payload = implode( '|', array( 'status', $charge_id, (string) $expires ) );
		return hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );
	}

	/**
	 * Registra los endpoints REST del plugin.
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::NS,
			'/create',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create' ),
				'permission_callback' => array( __CLASS__, 'can_create_charge' ),
			)
		);
		register_rest_route(
			self::NS,
			'/status/(?P<id>[a-zA-Z0-9_-]+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'status' ),
				'permission_callback' => array( __CLASS__, 'can_check_status' ),
			)
		);
		register_rest_route(
			self::NS,
			'/webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'webhook' ),
				'permission_callback' => array( __CLASS__, 'verify_webhook_signature' ),
			)
		);
	}

	/**
	 * Autoriza la creación de cobros verificando nonce, token HMAC con expiración y orden/monto si aplica.
	 *
	 * @param WP_REST_Request $request Petición REST.
	 * @return true|WP_Error
	 */
	public static function can_create_charge( WP_REST_Request $request ) {
		if ( ! wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
			return new WP_Error( 'pvcodi_invalid_nonce', __( 'No autorizado.', 'pressvitals-pay-with-codi' ), array( 'status' => 401 ) );
		}

		$raw_currency = (string) $request->get_param( 'currency' );
		$amount       = sanitize_text_field( (string) $request->get_param( 'amount' ) );
		$currency     = strtoupper( sanitize_text_field( '' !== $raw_currency ? $raw_currency : 'MXN' ) );
		$concept      = sanitize_text_field( (string) $request->get_param( 'concept' ) );
		$reference    = sanitize_text_field( (string) $request->get_param( 'reference' ) );
		$token        = sanitize_text_field( (string) $request->get_param( 'token' ) );
		$expires      = absint( $request->get_param( 'expires' ) );
		$order_id     = absint( $request->get_param( 'order_id' ) );

		if ( '' === $token || $expires < time() ) {
			return new WP_Error( 'pvcodi_token_expired', __( 'Solicitud expirada.', 'pressvitals-pay-with-codi' ), array( 'status' => 403 ) );
		}

		if ( ! hash_equals( self::create_token( $amount, $currency, $concept, $reference, $expires, $order_id ), $token ) ) {
			return new WP_Error( 'pvcodi_bad_token', __( 'Solicitud inválida.', 'pressvitals-pay-with-codi' ), array( 'status' => 403 ) );
		}

		if ( $order_id > 0 ) {
			if ( ! function_exists( 'wc_get_order' ) ) {
				return new WP_Error( 'pvcodi_forbidden', __( 'No autorizado.', 'pressvitals-pay-with-codi' ), array( 'status' => 403 ) );
			}
			$order = wc_get_order( $order_id );
			if ( ! $order || ! $order->needs_payment() || 'pvcodi' !== $order->get_payment_method() ) {
				return new WP_Error( 'pvcodi_forbidden', __( 'No autorizado.', 'pressvitals-pay-with-codi' ), array( 'status' => 403 ) );
			}
			$order_key = sanitize_text_field( (string) $request->get_param( 'order_key' ) );
			$is_owner  = is_user_logged_in() && (int) $order->get_user_id() === get_current_user_id();
			$valid_key = '' !== $order_key && hash_equals( (string) $order->get_order_key(), $order_key );
			if ( ! current_user_can( 'manage_options' ) && ! $is_owner && ! $valid_key ) {
				return new WP_Error( 'pvcodi_forbidden', __( 'No autorizado.', 'pressvitals-pay-with-codi' ), array( 'status' => 403 ) );
			}
			$server_amount   = number_format( (float) $order->get_total(), 2, '.', '' );
			$server_currency = strtoupper( (string) $order->get_currency() );
			if ( $amount !== $server_amount || $currency !== $server_currency ) {
				return new WP_Error( 'pvcodi_amount_mismatch', __( 'Solicitud inválida.', 'pressvitals-pay-with-codi' ), array( 'status' => 403 ) );
			}
		}

		return true;
	}

	/**
	 * Autoriza la consulta de estado de un cobro mediante nonce y token HMAC ligado al charge_id.
	 *
	 * @param WP_REST_Request $request Petición REST.
	 * @return true|WP_Error
	 */
	public static function can_check_status( WP_REST_Request $request ) {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( ! wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
			return new WP_Error( 'pvcodi_invalid_nonce', __( 'No autorizado.', 'pressvitals-pay-with-codi' ), array( 'status' => 401 ) );
		}

		$charge_id   = sanitize_text_field( (string) $request['id'] );
		$raw_token   = (string) $request->get_header( 'X-PressVitals-Token' );
		$raw_expires = (string) $request->get_header( 'X-PressVitals-Expires' );
		$token       = sanitize_text_field( '' !== $raw_token ? $raw_token : (string) $request->get_param( 'token' ) );
		$expires     = absint( '' !== $raw_expires ? $raw_expires : $request->get_param( 'expires' ) );

		if ( '' === $charge_id || '' === $token || $expires < ( time() - self::STATUS_GRACE_SECONDS ) ) {
			return new WP_Error( 'pvcodi_forbidden', __( 'No autorizado.', 'pressvitals-pay-with-codi' ), array( 'status' => 403 ) );
		}

		if ( ! hash_equals( self::status_token( $charge_id, $expires ), $token ) ) {
			return new WP_Error( 'pvcodi_forbidden', __( 'No autorizado.', 'pressvitals-pay-with-codi' ), array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * Valida la firma HMAC-SHA256 de los webhooks entrantes desde AWS.
	 *
	 * @param WP_REST_Request $request Petición REST.
	 * @return true|WP_Error
	 */
	public static function verify_webhook_signature( WP_REST_Request $request ) {
		$body = $request->get_body();
		$ts   = (string) $request->get_header( 'X-PressVitals-Timestamp' );
		$sig  = (string) $request->get_header( 'X-PressVitals-Signature' );
		if ( '' === PVCODI_AWS_Client::secret() || '' === $sig || abs( time() - (int) $ts ) > 300
			|| ! hash_equals( PVCODI_AWS_Client::sign( $ts, $body ), $sig ) ) {
			return new WP_Error( 'pvcodi_forbidden', 'Forbidden', array( 'status' => 401 ) );
		}
		return true;
	}

	/**
	 * Crea un cobro CoDi de forma idempotente.
	 *
	 * @param WP_REST_Request $request Petición REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function create( WP_REST_Request $request ) {
		$amount    = number_format( (float) sanitize_text_field( (string) $request->get_param( 'amount' ) ), 2, '.', '' );
		$concept   = sanitize_text_field( (string) $request->get_param( 'concept' ) );
		$reference = sanitize_text_field( (string) $request->get_param( 'reference' ) );
		$token     = sanitize_text_field( (string) $request->get_param( 'token' ) );
		$order_id  = absint( $request->get_param( 'order_id' ) );
		$phone     = preg_replace( '/\D/', '', (string) $request->get_param( 'phone' ) );

		if ( $order_id > 0 && function_exists( 'wc_get_order' ) ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$amount    = number_format( (float) $order->get_total(), 2, '.', '' );
				$reference = (string) $order->get_id();
			}
		}

		$idem_key = 'pvcodi_idem_' . md5( $order_id > 0 ? 'order|' . $order_id : 'tok|' . $token );
		$cached   = get_transient( $idem_key );
		if ( is_array( $cached ) && ! empty( $cached['charge_id'] ) && absint( $cached['expires_at'] ?? 0 ) > time() ) {
			return new WP_REST_Response( $cached, 200 );
		}

		$mode = get_option( 'pvcodi_mode', 'qr' );
		$res  = PVCODI_AWS_Client::create_charge(
			array(
				'amount'      => $amount,
				'concept'     => $concept,
				'wp_order_id' => $reference,
				'phone'       => ( 'push' === $mode && 10 === strlen( $phone ) ) ? $phone : '',
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( 201 !== $res['code'] || empty( $res['data']['charge_id'] ) ) {
			return new WP_REST_Response( $res['data'], 502 );
		}

		$data                 = $res['data'];
		$charge_id            = sanitize_text_field( (string) $data['charge_id'] );
		$expires_at           = absint( $data['expires_at'] ?? ( time() + 600 ) );
		$data['status_token'] = self::status_token( $charge_id, $expires_at );

		set_transient( $idem_key, $data, max( 60, $expires_at - time() ) );
		return new WP_REST_Response( $data, 201 );
	}

	/**
	 * Consulta el estado del cobro en AWS y dispara la finalización solo si está PAID.
	 *
	 * @param WP_REST_Request $request Petición REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function status( WP_REST_Request $request ) {
		$charge_id = sanitize_text_field( (string) $request['id'] );
		$res       = PVCODI_AWS_Client::get_status( $charge_id );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$status = strtoupper( sanitize_text_field( (string) ( $res['data']['status'] ?? '' ) ) );
		if ( 200 === $res['code'] && 'PAID' === $status ) {
			self::complete(
				array(
					'charge_id'   => $charge_id,
					'status'      => 'PAID',
					'amount_mxn'  => $res['data']['amount_mxn'] ?? '',
					'currency'    => strtoupper( sanitize_text_field( (string) ( $res['data']['currency'] ?? 'MXN' ) ) ),
					'wp_order_id' => sanitize_text_field( (string) ( $res['data']['wp_order_id'] ?? '' ) ),
				)
			);
		}
		if ( 200 === $res['code'] ) {
			return new WP_REST_Response(
				array(
					'charge_id' => $charge_id,
					'status'    => $status,
				),
				200
			);
		}
		return new WP_REST_Response( $res['data'], $res['code'] );
	}

	/**
	 * Dispara la acción de pago completado una sola vez y únicamente para estado PAID.
	 *
	 * @param array $payload Datos normalizados del cobro.
	 */
	public static function complete( array $payload ): bool {
		$charge_id = sanitize_text_field( (string) ( $payload['charge_id'] ?? '' ) );
		$status    = strtoupper( sanitize_text_field( (string) ( $payload['status'] ?? '' ) ) );
		if ( '' === $charge_id || 'PAID' !== $status ) {
			return false;
		}
		$key = 'pvcodi_done_' . md5( $charge_id );
		if ( get_transient( $key ) ) {
			return false;
		}
		set_transient( $key, 1, DAY_IN_SECONDS );
		$payload['charge_id'] = $charge_id;
		$payload['status']    = 'PAID';
		do_action( 'pressvitals_codi_payment_completed', $payload );
		return true;
	}

	/**
	 * Procesa webhooks firmados desde AWS, completando pagos solo con estado PAID confirmado.
	 *
	 * @param WP_REST_Request $request Petición REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function webhook( WP_REST_Request $request ) {
		$payload = json_decode( $request->get_body(), true );
		if ( ! is_array( $payload ) || empty( $payload['charge_id'] ) || empty( $payload['status'] ) ) {
			return new WP_Error( 'pvcodi_bad_payload', 'Bad payload', array( 'status' => 400 ) );
		}

		$charge_id              = sanitize_text_field( (string) $payload['charge_id'] );
		$status                 = strtoupper( sanitize_text_field( (string) $payload['status'] ) );
		$payload['charge_id']   = $charge_id;
		$payload['status']      = $status;
		$payload['currency']    = strtoupper( sanitize_text_field( (string) ( $payload['currency'] ?? 'MXN' ) ) );
		$payload['wp_order_id'] = sanitize_text_field( (string) ( $payload['wp_order_id'] ?? '' ) );

		$ctx = array(
			'charge_id'   => $charge_id,
			'status'      => $status,
			'wp_order_id' => $payload['wp_order_id'],
		);

		if ( 'PAID' === $status ) {
			$completed     = self::complete( $payload );
			$ctx['result'] = $completed ? 'completed' : 'duplicate';
			self::log( 'info', 'Webhook PAID processed', $ctx );
			return new WP_REST_Response(
				array(
					'ok'     => true,
					'status' => 'PAID',
				),
				200
			);
		}

		if ( 'PENDING' === $status ) {
			$ctx['result'] = 'ignored_pending';
			self::log( 'info', 'Webhook PENDING ignored', $ctx );
			return new WP_REST_Response(
				array(
					'ok'      => true,
					'status'  => 'PENDING',
					'handled' => 'ignored',
				),
				200
			);
		}

		if ( in_array( $status, array( 'FAILED', 'EXPIRED', 'CANCELLED', 'CANCELED' ), true ) ) {
			$normalized    = 'CANCELED' === $status ? 'CANCELLED' : $status;
			$ctx['result'] = 'status_recorded';
			self::log( 'info', 'Webhook non-paid terminal status', $ctx );
			do_action( 'pressvitals_codi_payment_status_changed', $payload, $normalized );
			return new WP_REST_Response(
				array(
					'ok'      => true,
					'status'  => $normalized,
					'handled' => 'recorded',
				),
				200
			);
		}

		$ctx['result'] = 'ignored_unknown';
		self::log( 'warning', 'Webhook unknown status ignored', $ctx );
		return new WP_REST_Response(
			array(
				'ok'      => true,
				'status'  => $status,
				'handled' => 'ignored',
			),
			200
		);
	}

	/**
	 * Registra eventos de webhook/pago sin exponer secretos ni contaminar debug.log.
	 *
	 * @param string $level   Nivel de log.
	 * @param string $message Mensaje descriptivo.
	 * @param array  $context Contexto sanitizado.
	 */
	public static function log( string $level, string $message, array $context = array() ): void {
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->log(
				$level,
				$message . ' ' . wp_json_encode( $context ),
				array( 'source' => 'pressvitals-pay-with-codi' )
			);
		}
		do_action( 'pressvitals_codi_log', $level, $message, $context );
	}
}
