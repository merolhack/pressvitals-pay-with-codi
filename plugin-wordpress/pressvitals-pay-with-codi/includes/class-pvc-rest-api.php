<?php
/**
 * REST API: create, status, webhook.
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PVC_REST_API {

	const NS = 'pressvitals-codi/v1';

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/** Token que liga monto/concepto/referencia para que el cliente no pueda alterarlos. */
	public static function token( string $amount, string $concept, string $reference ): string {
		return hash_hmac( 'sha256', $amount . '|' . $concept . '|' . $reference, wp_salt( 'auth' ) );
	}

	public static function register_routes(): void {
		register_rest_route(
			self::NS,
			'/create',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create' ),
				'permission_callback' => array( __CLASS__, 'check_nonce' ),
			)
		);
		register_rest_route(
			self::NS,
			'/status/(?P<id>[a-zA-Z0-9_-]+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'status' ),
				'permission_callback' => array( __CLASS__, 'check_nonce' ),
			)
		);
		register_rest_route(
			self::NS,
			'/webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'webhook' ),
				'permission_callback' => '__return_true', // Autenticado por firma HMAC en el callback.
			)
		);
	}

	public static function check_nonce( WP_REST_Request $request ): bool {
		return (bool) wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' );
	}

	public static function create( WP_REST_Request $request ) {
		$amount    = sanitize_text_field( (string) $request->get_param( 'amount' ) );
		$concept   = sanitize_text_field( (string) $request->get_param( 'concept' ) );
		$reference = sanitize_text_field( (string) $request->get_param( 'reference' ) );
		$token     = sanitize_text_field( (string) $request->get_param( 'token' ) );
		$phone     = preg_replace( '/\D/', '', (string) $request->get_param( 'phone' ) );

		if ( ! hash_equals( self::token( $amount, $concept, $reference ), $token ) ) {
			return new WP_Error( 'pvc_bad_token', __( 'Solicitud inválida.', 'pressvitals-pay-with-codi' ), array( 'status' => 403 ) );
		}
		$mode = get_option( 'pvc_mode', 'qr' );
		$res  = PVC_AWS_Client::create_charge(
			array(
				'amount'      => number_format( (float) $amount, 2, '.', '' ),
				'concept'     => $concept,
				'wp_order_id' => $reference,
				'phone'       => ( 'push' === $mode && 10 === strlen( $phone ) ) ? $phone : '',
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return new WP_REST_Response( $res['data'], 201 === $res['code'] ? 201 : 502 );
	}

	public static function status( WP_REST_Request $request ) {
		$res = PVC_AWS_Client::get_status( (string) $request['id'] );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		// El estado PAID viene de AWS (firmado). Sirve de respaldo si el callback no alcanza a WordPress (p. ej. localhost).
		if ( 200 === $res['code'] && 'PAID' === ( $res['data']['status'] ?? '' ) ) {
			self::complete(
				array(
					'charge_id'  => (string) $request['id'],
					'status'     => 'PAID',
					'amount_mxn' => $res['data']['amount_mxn'] ?? '',
				)
			);
		}
		return new WP_REST_Response( $res['data'], $res['code'] );
	}

	/** Dispara la acción una sola vez por cobro (webhook y polling pueden coincidir). */
	public static function complete( array $payload ): void {
		$key = 'pvc_done_' . md5( (string) $payload['charge_id'] );
		if ( get_transient( $key ) ) {
			return;
		}
		set_transient( $key, 1, DAY_IN_SECONDS );
		do_action( 'pressvitals_codi_payment_completed', $payload );
	}

	public static function webhook( WP_REST_Request $request ) {
		$body = $request->get_body();
		$ts   = (string) $request->get_header( 'X-PressVitals-Timestamp' );
		$sig  = (string) $request->get_header( 'X-PressVitals-Signature' );
		if ( '' === PVC_AWS_Client::secret() || '' === $sig || abs( time() - (int) $ts ) > 300
			|| ! hash_equals( PVC_AWS_Client::sign( $ts, $body ), $sig ) ) {
			return new WP_Error( 'pvc_forbidden', 'Forbidden', array( 'status' => 401 ) );
		}
		$payload = json_decode( $body, true );
		if ( ! is_array( $payload ) || empty( $payload['charge_id'] ) ) {
			return new WP_Error( 'pvc_bad_payload', 'Bad payload', array( 'status' => 400 ) );
		}
		self::complete( $payload );
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}
}
