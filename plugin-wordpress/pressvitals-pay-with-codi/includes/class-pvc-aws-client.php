<?php
/**
 * Cliente HTTP hacia AWS API Gateway (firmado HMAC-SHA256).
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PVC_AWS_Client {

	public static function secret(): string {
		if ( defined( 'PVC_SHARED_SECRET' ) ) {
			return (string) PVC_SHARED_SECRET;
		}
		return (string) get_option( 'pvc_shared_secret', '' );
	}

	public static function base_url(): string {
		return untrailingslashit( (string) get_option( 'pvc_api_url', '' ) );
	}

	public static function sign( string $timestamp, string $body, ?string $secret = null ): string {
		return hash_hmac( 'sha256', $timestamp . '.' . $body, $secret ?? self::secret() );
	}

	/**
	 * @return array|WP_Error Respuesta decodificada con clave 'code' y 'data'.
	 */
	private static function request( string $method, string $path, string $body = '' ) {
		$base = self::base_url();
		if ( '' === $base || '' === self::secret() ) {
			return new WP_Error( 'pvc_not_configured', __( 'PressVitals CoDi no está configurado.', 'pressvitals-pay-with-codi' ) );
		}
		$ts   = (string) time();
		$args = array(
			'method'  => $method,
			'timeout' => 15,
			'headers' => array(
				'Content-Type'             => 'application/json',
				'X-PressVitals-Timestamp'  => $ts,
				'X-PressVitals-Signature'  => self::sign( $ts, $body ),
			),
		);
		if ( '' !== $body ) {
			$args['body'] = $body;
		}
		$res = 'POST' === $method ? wp_remote_post( $base . $path, $args ) : wp_remote_get( $base . $path, $args );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		return array(
			'code' => (int) wp_remote_retrieve_response_code( $res ),
			'data' => is_array( $data ) ? $data : array(),
		);
	}

	/**
	 * @param array $payload amount (PESOS, string), concept, wp_order_id, phone, wp_site_id.
	 * @return array|WP_Error
	 */
	public static function create_charge( array $payload ) {
		$payload['wp_callback_url'] = rest_url( 'pressvitals-codi/v1/webhook' );
		$payload['wp_site_id']      = $payload['wp_site_id'] ?? wp_parse_url( home_url(), PHP_URL_HOST );
		return self::request( 'POST', '/v1/charges', wp_json_encode( $payload ) );
	}

	/** @return array|WP_Error */
	public static function get_status( string $charge_id ) {
		return self::request( 'GET', '/v1/charges/' . rawurlencode( $charge_id ) );
	}
}
