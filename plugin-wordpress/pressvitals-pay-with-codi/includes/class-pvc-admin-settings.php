<?php
/**
 * Ajustes: Ajustes → PressVitals CoDi.
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PVC_Admin_Settings {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_pvc_test_connection', array( __CLASS__, 'test_connection' ) );
	}

	public static function menu(): void {
		add_options_page( 'PressVitals CoDi', 'PressVitals CoDi', 'manage_options', 'pvc-settings', array( __CLASS__, 'page' ) );
	}

	public static function register(): void {
		register_setting( 'pvc', 'pvc_api_url', array( 'sanitize_callback' => 'esc_url_raw' ) );
		register_setting( 'pvc', 'pvc_shared_secret', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting(
			'pvc',
			'pvc_mode',
			array(
				'sanitize_callback' => static function ( $v ) {
					return in_array( $v, array( 'qr', 'push' ), true ) ? $v : 'qr';
				},
			)
		);
	}

	public static function test_connection(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No autorizado.', 'pressvitals-pay-with-codi' ), 403 );
		}
		check_admin_referer( 'pvc_test' );
		$res = PVC_AWS_Client::get_status( 'connection-test' );
		// 404 firmado = AWS alcanzado y secreto válido; 401 = secreto incorrecto.
		$ok = ! is_wp_error( $res ) && 404 === $res['code'];
		wp_safe_redirect( add_query_arg( 'pvc_test', $ok ? 'ok' : 'fail', admin_url( 'options-general.php?page=pvc-settings' ) ) );
		exit;
	}

	public static function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$test = isset( $_GET['pvc_test'] ) ? sanitize_key( wp_unslash( $_GET['pvc_test'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap">
			<h1>PressVitals Pay with CoDi</h1>
			<?php if ( 'ok' === $test ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Conexión con AWS correcta.', 'pressvitals-pay-with-codi' ); ?></p></div>
			<?php elseif ( 'fail' === $test ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'Falló la conexión: revisa URL y secreto.', 'pressvitals-pay-with-codi' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'pvc' ); ?>
				<table class="form-table" role="presentation">
					<tr><th><label for="pvc_api_url"><?php esc_html_e( 'URL de API Gateway', 'pressvitals-pay-with-codi' ); ?></label></th>
						<td><input class="regular-text" id="pvc_api_url" name="pvc_api_url" type="url" value="<?php echo esc_attr( get_option( 'pvc_api_url', '' ) ); ?>"></td></tr>
					<tr><th><label for="pvc_shared_secret"><?php esc_html_e( 'Secret Key compartida', 'pressvitals-pay-with-codi' ); ?></label></th>
						<td><input class="regular-text" id="pvc_shared_secret" name="pvc_shared_secret" type="password" autocomplete="new-password" value="<?php echo esc_attr( get_option( 'pvc_shared_secret', '' ) ); ?>">
						<p class="description">
							<?php
							echo wp_kses_post(
								__( 'Alternativa: <code>define( \'PVC_SHARED_SECRET\', getenv( \'WP_SHARED_SECRET\' ) );</code> en wp-config.php.', 'pressvitals-pay-with-codi' )
							);
							?>
						</p></td></tr>
					<tr><th><?php esc_html_e( 'Modo', 'pressvitals-pay-with-codi' ); ?></th>
						<td><select name="pvc_mode">
							<option value="qr" <?php selected( get_option( 'pvc_mode', 'qr' ), 'qr' ); ?>><?php esc_html_e( 'QR CoDi®', 'pressvitals-pay-with-codi' ); ?></option>
							<option value="push" <?php selected( get_option( 'pvc_mode', 'qr' ), 'push' ); ?>><?php esc_html_e( 'Push al celular', 'pressvitals-pay-with-codi' ); ?></option>
						</select></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="pvc_test_connection">
				<?php wp_nonce_field( 'pvc_test' ); ?>
				<?php submit_button( __( 'Probar conexión con AWS', 'pressvitals-pay-with-codi' ), 'secondary' ); ?>
			</form>
		</div>
		<?php
	}
}
