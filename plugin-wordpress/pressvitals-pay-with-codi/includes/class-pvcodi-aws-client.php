<?php
/**
 * Cliente HTTP hacia AWS API Gateway (firmado HMAC-SHA256).
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PVCODI_AWS_Client {

	/**
	 * Obtiene la llave compartida desde constante o base de datos.
	 */
	public static function secret(): string {
		if ( defined( 'PVCODI_SHARED_SECRET' ) ) {
			return (string) PVCODI_SHARED_SECRET;
		}
		if ( defined( 'PVC_SHARED_SECRET' ) ) {
			return (string) PVC_SHARED_SECRET;
		}
		return (string) get_option( 'pvcodi_shared_secret', '' );
	}

	/**
	 * Obtiene la URL base del API Gateway.
	 */
	public static function base_url(): string {
		return untrailingslashit( (string) get_option( 'pvcodi_api_url', '' ) );
	}

	/**
	 * Firma una petición con HMAC-SHA256.
	 */
	public static function sign( string $timestamp, string $body, ?string $secret = null ): string {
		return hash_hmac( 'sha256', $timestamp . '.' . $body, $secret ?? self::secret() );
	}

	/**
	 * Ejecuta una petición HTTP firmada hacia AWS API Gateway.
	 *
	 * @param string $method Método HTTP.
	 * @param string $path   Ruta del endpoint.
	 * @param string $body   Cuerpo JSON opcional.
	 * @return array|WP_Error Respuesta decodificada con claves 'code' y 'data'.
	 */
	private static function request( string $method, string $path, string $body = '' ) {
		$base = self::base_url();
		if ( '' === $base || '' === self::secret() ) {
			return new WP_Error( 'pvcodi_not_configured', __( 'PressVitals CoDi no está configurado.', 'pressvitals-pay-with-codi' ) );
		}
		$ts   = (string) time();
		$args = array(
			'method'  => $method,
			'timeout' => 15,
			'headers' => array(
				'Content-Type'            => 'application/json',
				'X-PressVitals-Timestamp' => $ts,
				'X-PressVitals-Signature' => self::sign( $ts, $body ),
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
	 * Crea un cobro CoDi en AWS.
	 *
	 * @param array $payload Datos del cobro (amount, concept, wp_order_id, phone, wp_site_id).
	 * @return array|WP_Error
	 */
	public static function create_charge( array $payload ) {
		$payload['wp_callback_url'] = rest_url( 'pressvitals-codi/v1/webhook' );
		$payload['wp_site_id']      = $payload['wp_site_id'] ?? wp_parse_url( home_url(), PHP_URL_HOST );
		return self::request( 'POST', '/v1/charges', wp_json_encode( $payload ) );
	}

	/**
	 * Consulta el estado de un cobro en AWS.
	 *
	 * @param string $charge_id Identificador del cobro.
	 * @return array|WP_Error
	 */
	public static function get_status( string $charge_id ) {
		return self::request( 'GET', '/v1/charges/' . rawurlencode( $charge_id ) );
	}
}
